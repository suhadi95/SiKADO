<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;
use ZipArchive;

class AppUpdateService
{
    public const KEY_GITHUB_REPO = 'app_update_github_repo';

    public const KEY_GITHUB_BRANCH = 'app_update_github_branch';

    public const KEY_GITHUB_TOKEN = 'app_update_github_token';

    public const KEY_CURRENT_COMMIT = 'app_update_current_commit';

    public const KEY_CURRENT_COMMIT_MESSAGE = 'app_update_current_commit_message';

    public const KEY_LATEST_COMMIT = 'app_update_latest_commit';

    public const KEY_LATEST_COMMIT_MESSAGE = 'app_update_latest_commit_message';

    public const KEY_LATEST_COMMIT_DATE = 'app_update_latest_commit_date';

    public const KEY_LAST_CHECKED_AT = 'app_update_last_checked_at';

    public const KEY_LAST_DEPLOYED_AT = 'app_update_last_deployed_at';

    public const KEY_LAST_DEPLOY_STATUS = 'app_update_last_deploy_status';

    public const KEY_LAST_DEPLOY_LOG = 'app_update_last_deploy_log';

    public const DEFAULT_REPO = 'suhadi95/SiKADO';

    public const DEFAULT_BRANCH = 'persiapan_penelitian';

    /**
     * Direktori yang diganti penuh saat deploy (meniru .cpanel.yml).
     *
     * @var list<string>
     */
    protected const REPLACE_DIRECTORIES = [
        'app',
        'config',
        'database',
        'resources',
        'routes',
        'lang',
    ];

    /**
     * File root yang ikut diperbarui jika ada di arsip GitHub.
     *
     * @var list<string>
     */
    protected const ROOT_FILES = [
        'artisan',
        'composer.json',
        'composer.lock',
        '.cpanel.yml',
    ];

    /**
     * File/folder di dalam public/ yang tidak boleh ditimpa di server cPanel.
     *
     * @var list<string>
     */
    protected const PRESERVED_PUBLIC_ENTRIES = [
        '.htaccess',
        '.user.ini',
        'storage',
        'hot',
    ];

    public function getSettings(): array
    {
        $repo = (string) Setting::getValue(self::KEY_GITHUB_REPO, self::DEFAULT_REPO);
        $branch = (string) Setting::getValue(self::KEY_GITHUB_BRANCH, self::DEFAULT_BRANCH);
        $hasToken = filled(Setting::getEncrypted(self::KEY_GITHUB_TOKEN));
        $currentCommit = Setting::getValue(self::KEY_CURRENT_COMMIT) ?: $this->detectLocalGitCommit();
        $latestCommit = Setting::getValue(self::KEY_LATEST_COMMIT);

        return [
            'repo' => $repo,
            'branch' => $branch,
            'has_token' => $hasToken,
            'current_commit' => $currentCommit,
            'current_commit_short' => $currentCommit ? substr($currentCommit, 0, 7) : null,
            'current_commit_message' => Setting::getValue(self::KEY_CURRENT_COMMIT_MESSAGE),
            'latest_commit' => $latestCommit,
            'latest_commit_short' => $latestCommit ? substr($latestCommit, 0, 7) : null,
            'latest_commit_message' => Setting::getValue(self::KEY_LATEST_COMMIT_MESSAGE),
            'latest_commit_date' => $this->parseDate(Setting::getValue(self::KEY_LATEST_COMMIT_DATE)),
            'last_checked_at' => $this->parseDate(Setting::getValue(self::KEY_LAST_CHECKED_AT)),
            'last_deployed_at' => $this->parseDate(Setting::getValue(self::KEY_LAST_DEPLOYED_AT)),
            'last_deploy_status' => Setting::getValue(self::KEY_LAST_DEPLOY_STATUS),
            'last_deploy_log' => Setting::getValue(self::KEY_LAST_DEPLOY_LOG),
            'has_update' => filled($latestCommit) && $latestCommit !== $currentCommit,
        ];
    }

    public function updateConfig(array $data): void
    {
        $repo = trim((string) ($data['github_repo'] ?? ''));
        $branch = trim((string) ($data['github_branch'] ?? ''));

        if ($repo !== '') {
            Setting::setValue(self::KEY_GITHUB_REPO, $repo);
        }

        if ($branch !== '') {
            Setting::setValue(self::KEY_GITHUB_BRANCH, $branch);
        }

        if (! empty($data['clear_github_token'])) {
            Setting::setValue(self::KEY_GITHUB_TOKEN, null);
        } elseif (filled($data['github_token'] ?? null)) {
            Setting::setEncrypted(self::KEY_GITHUB_TOKEN, trim((string) $data['github_token']));
        }
    }

    /**
     * Cek commit terbaru di GitHub untuk repository & branch terkonfigurasi.
     *
     * @return array{sha: string, short_sha: string, message: string, date: ?string, has_update: bool}
     */
    public function checkForUpdates(): array
    {
        $repo = $this->getRepo();
        $branch = $this->getBranch();

        $response = $this->githubClient()
            ->get("https://api.github.com/repos/{$repo}/commits/{$branch}");

        if ($response->failed()) {
            throw new RuntimeException($this->formatGitHubError($response->status(), $response->json('message')));
        }

        $payload = $response->json();
        $sha = (string) ($payload['sha'] ?? '');

        if ($sha === '') {
            throw new RuntimeException('Respons GitHub tidak memuat hash commit.');
        }

        $fullMessage = (string) ($payload['commit']['message'] ?? '');
        $headline = strtok($fullMessage, "\r\n") ?: 'Tanpa pesan commit';
        $commitDate = $payload['commit']['committer']['date']
            ?? $payload['commit']['author']['date']
            ?? null;

        $currentCommit = Setting::getValue(self::KEY_CURRENT_COMMIT) ?: $this->detectLocalGitCommit();

        Setting::setValue(self::KEY_LATEST_COMMIT, $sha);
        Setting::setValue(self::KEY_LATEST_COMMIT_MESSAGE, $headline);
        Setting::setValue(self::KEY_LATEST_COMMIT_DATE, $commitDate);
        Setting::setValue(self::KEY_LAST_CHECKED_AT, now()->toIso8601String());

        return [
            'sha' => $sha,
            'short_sha' => substr($sha, 0, 7),
            'message' => $headline,
            'date' => $commitDate,
            'has_update' => $sha !== $currentCommit,
        ];
    }

    /**
     * Unduh versi terbaru dari GitHub, timpa file aplikasi, jalankan migrasi & bersihkan cache.
     *
     * @return array{sha: string, short_sha: string, message: string, composer_changed: bool, log: string}
     */
    public function deploy(?string $targetBasePath = null): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server ini.');
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $basePath = $targetBasePath ?: base_path();
        $repo = $this->getRepo();
        $branch = $this->getBranch();
        $logs = [];

        $latest = $this->checkForUpdates();
        $logs[] = "Commit terbaru: {$latest['short_sha']} — {$latest['message']}";

        $workDir = storage_path('app/updates/deploy_'.now()->format('Ymd_His').'_'.substr(md5((string) microtime(true)), 0, 6));
        $zipPath = $workDir.'/archive.zip';
        $extractDir = $workDir.'/extracted';

        File::ensureDirectoryExists($extractDir);

        try {
            $zipResponse = $this->githubClient(timeout: 120)
                ->withOptions(['sink' => $zipPath])
                ->get("https://api.github.com/repos/{$repo}/zipball/{$branch}");

            if ($zipResponse->failed() || ! File::exists($zipPath) || File::size($zipPath) === 0) {
                throw new RuntimeException($this->formatGitHubError($zipResponse->status(), 'Gagal mengunduh arsip ZIP dari GitHub.'));
            }

            $logs[] = 'Arsip GitHub berhasil diunduh ('.number_format(File::size($zipPath) / 1024, 1).' KB).';

            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new RuntimeException('Gagal membuka file arsip ZIP dari GitHub.');
            }

            $zip->extractTo($extractDir);
            $zip->close();

            $sourceRoot = $this->resolveExtractedRoot($extractDir);

            if (! File::exists($sourceRoot.'/artisan') || ! File::exists($sourceRoot.'/composer.json')) {
                throw new RuntimeException('Struktur arsip GitHub tidak valid (file artisan atau composer.json tidak ditemukan).');
            }

            $oldComposerHash = File::exists($basePath.'/composer.lock')
                ? md5_file($basePath.'/composer.lock')
                : null;
            $newComposerHash = File::exists($sourceRoot.'/composer.lock')
                ? md5_file($sourceRoot.'/composer.lock')
                : null;
            $composerChanged = $oldComposerHash !== null
                && $newComposerHash !== null
                && $oldComposerHash !== $newComposerHash;

            $isLiveDeployment = $targetBasePath === null;

            if ($isLiveDeployment) {
                Artisan::call('down');
            }

            try {
                $this->syncApplicationFiles($sourceRoot, $basePath);
                $logs[] = 'File aplikasi dan aset publik berhasil diperbarui.';

                if ($isLiveDeployment) {
                    Artisan::call('migrate', ['--force' => true]);
                    $migrateOutput = trim(Artisan::output());
                    $logs[] = 'Migrasi database: '.($migrateOutput !== '' ? $migrateOutput : 'Selesai.');

                    Artisan::call('optimize:clear');
                    $logs[] = 'Cache aplikasi (config, route, view) berhasil dibersihkan.';
                }
            } finally {
                if ($isLiveDeployment) {
                    Artisan::call('up');
                }
            }

            if ($composerChanged) {
                $logs[] = 'PERHATIAN: composer.lock berubah. Jalankan "composer install --no-dev" jika ada dependensi baru.';
            }

            $logText = implode("\n", $logs);

            Setting::setValue(self::KEY_CURRENT_COMMIT, $latest['sha']);
            Setting::setValue(self::KEY_CURRENT_COMMIT_MESSAGE, $latest['message']);
            Setting::setValue(self::KEY_LAST_DEPLOYED_AT, now()->toIso8601String());
            Setting::setValue(self::KEY_LAST_DEPLOY_STATUS, 'berhasil');
            Setting::setValue(self::KEY_LAST_DEPLOY_LOG, $logText);

            return [
                'sha' => $latest['sha'],
                'short_sha' => $latest['short_sha'],
                'message' => $latest['message'],
                'composer_changed' => $composerChanged,
                'log' => $logText,
            ];
        } catch (Throwable $e) {
            Setting::setValue(self::KEY_LAST_DEPLOYED_AT, now()->toIso8601String());
            Setting::setValue(self::KEY_LAST_DEPLOY_STATUS, 'gagal');
            Setting::setValue(self::KEY_LAST_DEPLOY_LOG, $e->getMessage());

            throw $e;
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    protected function syncApplicationFiles(string $sourceRoot, string $targetBasePath): void
    {
        foreach (self::REPLACE_DIRECTORIES as $dir) {
            $sourceDir = $sourceRoot.'/'.$dir;
            if (! File::isDirectory($sourceDir)) {
                continue;
            }

            $targetDir = $targetBasePath.'/'.$dir;
            File::deleteDirectory($targetDir);
            File::copyDirectory($sourceDir, $targetDir);
        }

        // Bootstrap: perbarui file bootstrap tanpa menghapus bootstrap/cache.
        $sourceBootstrap = $sourceRoot.'/bootstrap';
        if (File::isDirectory($sourceBootstrap)) {
            $targetBootstrap = $targetBasePath.'/bootstrap';
            File::ensureDirectoryExists($targetBootstrap);

            foreach (File::files($sourceBootstrap) as $file) {
                File::copy($file->getPathname(), $targetBootstrap.'/'.$file->getFilename());
            }

            foreach (File::directories($sourceBootstrap) as $subDir) {
                $name = basename($subDir);
                if ($name === 'cache') {
                    continue;
                }
                File::deleteDirectory($targetBootstrap.'/'.$name);
                File::copyDirectory($subDir, $targetBootstrap.'/'.$name);
            }
        }

        // Public: pertahankan .htaccess, .user.ini, storage symlink, dan hot.
        $sourcePublic = $sourceRoot.'/public';
        if (File::isDirectory($sourcePublic)) {
            $targetPublic = $targetBasePath.'/public';
            File::ensureDirectoryExists($targetPublic);

            foreach (File::files($sourcePublic) as $file) {
                $filename = $file->getFilename();
                if (in_array($filename, self::PRESERVED_PUBLIC_ENTRIES, true)) {
                    continue;
                }
                File::copy($file->getPathname(), $targetPublic.'/'.$filename);
            }

            foreach (File::directories($sourcePublic) as $subDir) {
                $name = basename($subDir);
                if (in_array($name, self::PRESERVED_PUBLIC_ENTRIES, true)) {
                    continue;
                }
                File::deleteDirectory($targetPublic.'/'.$name);
                File::copyDirectory($subDir, $targetPublic.'/'.$name);
            }
        }

        foreach (self::ROOT_FILES as $file) {
            $sourceFile = $sourceRoot.'/'.$file;
            if (File::exists($sourceFile)) {
                File::copy($sourceFile, $targetBasePath.'/'.$file);
            }
        }
    }

    protected function resolveExtractedRoot(string $extractDir): string
    {
        $directories = File::directories($extractDir);

        if (count($directories) === 1) {
            return $directories[0];
        }

        return $extractDir;
    }

    protected function githubClient(int $timeout = 20): PendingRequest
    {
        $client = Http::timeout($timeout)
            ->withHeaders([
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'SiKADO-Updater',
                'X-GitHub-Api-Version' => '2022-11-28',
            ]);

        $token = Setting::getEncrypted(self::KEY_GITHUB_TOKEN);
        if (filled($token)) {
            $client = $client->withToken((string) $token);
        }

        return $client;
    }

    protected function getRepo(): string
    {
        $repo = trim((string) Setting::getValue(self::KEY_GITHUB_REPO, self::DEFAULT_REPO));

        if (! preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo)) {
            throw new RuntimeException('Format repository GitHub tidak valid. Gunakan format owner/repo (contoh: suhadi95/SiKADO).');
        }

        return $repo;
    }

    protected function getBranch(): string
    {
        $branch = trim((string) Setting::getValue(self::KEY_GITHUB_BRANCH, self::DEFAULT_BRANCH));

        if ($branch === '' || preg_match('/\s/', $branch)) {
            throw new RuntimeException('Nama branch GitHub tidak valid.');
        }

        return $branch;
    }

    protected function detectLocalGitCommit(): ?string
    {
        $headFile = base_path('.git/HEAD');
        if (! is_readable($headFile)) {
            return null;
        }

        $head = trim((string) file_get_contents($headFile));
        if ($head === '') {
            return null;
        }

        if (str_starts_with($head, 'ref: ')) {
            $refPath = base_path('.git/'.substr($head, 5));
            if (is_readable($refPath)) {
                return trim((string) file_get_contents($refPath)) ?: null;
            }

            return null;
        }

        return $head;
    }

    protected function formatGitHubError(int $status, ?string $apiMessage = null): string
    {
        return match ($status) {
            401 => 'Token GitHub tidak valid atau kedaluwarsa.',
            403 => 'Akses GitHub ditolak atau terkena batas rate-limit. Isi Personal Access Token jika perlu.',
            404 => 'Repository atau branch tidak ditemukan di GitHub. Pastikan nama owner/repo, branch, atau token akses (untuk repo private) sudah benar.',
            default => 'Gagal terhubung ke GitHub (HTTP '.$status.')'.($apiMessage ? ': '.$apiMessage : '.'),
        };
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
