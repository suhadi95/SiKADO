<?php

namespace App\Services;

use App\Models\User;
use Google\Client as GoogleClient;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

class GoogleDriveService
{
    protected ?Drive $drive = null;

    public function __construct(
        protected SettingService $settings
    ) {}

    public function hasApiCredentials(): bool
    {
        return $this->settings->hasApiCredentials();
    }

    public function isConfigured(?User $user = null): bool
    {
        return $this->settings->isConfiguredForUser($user);
    }

    public function getClient(): GoogleClient
    {
        // OAuth dipakai untuk Drive pribadi (punya kuota unggah).
        // Service Account tidak punya kuota di Gmail pribadi — sering gagal unggah file.
        if ($this->settings->hasOAuthCredentials()) {
            return $this->getOAuthClient();
        }

        if ($this->settings->hasServiceAccount()) {
            return $this->getServiceAccountClient();
        }

        throw new RuntimeException('Kredensial Google Drive belum dikonfigurasi.');
    }

    protected function getServiceAccountClient(): GoogleClient
    {
        $credentials = $this->settings->getCredentialsArray();

        if (! $credentials) {
            throw new RuntimeException('Kredensial Google Drive belum dikonfigurasi.');
        }

        $client = new GoogleClient;
        $client->setApplicationName(config('app.name', 'SiKADO'));
        $client->setScopes([Drive::DRIVE]);
        $client->setAuthConfig($credentials);
        $client->setAccessType('offline');

        return $client;
    }

    protected function getOAuthClient(): GoogleClient
    {
        $client = new GoogleClient;
        $client->setApplicationName(config('app.name', 'SiKADO'));
        $client->setClientId($this->settings->getOAuthClientId());
        $client->setClientSecret($this->settings->getOAuthClientSecret());
        $client->setAccessType('offline');
        $client->setScopes([Drive::DRIVE]);

        $token = $client->fetchAccessTokenWithRefreshToken(
            $this->settings->getOAuthRefreshToken()
        );

        if (isset($token['error'])) {
            $message = $token['error_description'] ?? $token['error'];
            throw new RuntimeException('OAuth Google Drive tidak valid: '.$message);
        }

        $client->setAccessToken($token);

        return $client;
    }

    public function getDrive(): Drive
    {
        if ($this->drive) {
            return $this->drive;
        }

        return $this->drive = new Drive($this->getClient());
    }

    public function resetClient(): void
    {
        $this->drive = null;
    }

    /**
     * Uji kredensial API Google (tanpa folder user) — untuk admin.
     */
    public function testApiConnection(): array
    {
        try {
            $this->resetClient();

            if (! $this->settings->hasBuiltInCredentials()) {
                throw new RuntimeException(
                    'Kredensial Google Drive belum lengkap. Isi Client ID, Client Secret, dan Refresh Token OAuth di Pengaturan Google API.'
                );
            }

            $about = $this->getDrive()->about->get([
                'fields' => 'user(displayName,emailAddress)',
            ]);

            $user = $about->getUser();
            $email = $user?->getEmailAddress();
            $label = $email ?: ($user?->getDisplayName() ?: 'Akun Google');

            $authLabel = $this->settings->usesOAuth()
                ? 'OAuth akun Google'
                : 'Service Account';

            $message = 'Kredensial API valid ('.$authLabel.'). Terhubung sebagai: '.$label;
            $this->settings->markApiConnection(
                'terhubung',
                $message,
                $email ?: $this->settings->getServiceAccountEmail()
            );

            return [
                'success' => true,
                'message' => $message,
            ];
        } catch (Throwable $e) {
            $message = $this->friendlyError($e);
            $this->settings->markApiConnection('gagal', $message);

            return [
                'success' => false,
                'message' => $message,
            ];
        }
    }

    /**
     * Uji koneksi ke folder Drive milik dosen.
     */
    public function testUserFolderConnection(User $user): array
    {
        try {
            $this->resetClient();

            if (! $this->settings->hasBuiltInCredentials()) {
                throw new RuntimeException('Kredensial Google Drive belum dikonfigurasi di server. Hubungi administrator.');
            }

            $rootFolderId = $user->drive_root_folder_id;

            if (! $rootFolderId) {
                throw new RuntimeException('ID folder Google Drive belum diisi.');
            }

            $file = $this->getDrive()->files->get($rootFolderId, [
                'fields' => 'id,name,mimeType,webViewLink',
                'supportsAllDrives' => true,
            ]);

            if ($file->getMimeType() !== 'application/vnd.google-apps.folder') {
                throw new RuntimeException('ID yang dimasukkan bukan folder Google Drive.');
            }

            $this->uploadProbeFile($rootFolderId);

            $authLabel = $this->settings->usesOAuth()
                ? 'OAuth akun Google'
                : 'Service Account';

            $message = 'Koneksi berhasil ke folder: '.$file->getName().' ('.$authLabel.'). Uji unggah file berhasil.';
            $user->markDriveConnection('terhubung', $message);

            return [
                'success' => true,
                'message' => $message,
                'folder' => [
                    'id' => $file->getId(),
                    'name' => $file->getName(),
                    'url' => $file->getWebViewLink() ?: 'https://drive.google.com/drive/folders/'.$file->getId(),
                ],
            ];
        } catch (Throwable $e) {
            $message = $this->friendlyError($e);
            $user->markDriveConnection('gagal', $message);

            return [
                'success' => false,
                'message' => $message,
            ];
        }
    }

    /** @deprecated Gunakan testUserFolderConnection() atau testApiConnection() */
    public function testConnection(?User $user = null): array
    {
        $user ??= auth()->user();

        if ($user instanceof User) {
            return $this->testUserFolderConnection($user);
        }

        return $this->testApiConnection();
    }

    public function createFolder(string $name, ?string $parentId = null, ?User $user = null): array
    {
        $parentId ??= $this->resolveRootFolderId($user);

        if (! $parentId) {
            throw new RuntimeException('ID folder Google Drive belum dikonfigurasi. Atur di Pengaturan.');
        }

        $metadata = new DriveFile([
            'name' => $this->sanitizeDriveName($name),
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$parentId],
        ]);

        try {
            $folder = $this->getDrive()->files->create($metadata, [
                'fields' => 'id,name,webViewLink',
                'supportsAllDrives' => true,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }

        return [
            'id' => $folder->getId(),
            'name' => $folder->getName(),
            'url' => $folder->getWebViewLink() ?: 'https://drive.google.com/drive/folders/'.$folder->getId(),
        ];
    }

    public function renameFolder(string $folderId, string $name): array
    {
        $metadata = new DriveFile([
            'name' => $this->sanitizeDriveName($name),
        ]);

        try {
            $folder = $this->getDrive()->files->update($folderId, $metadata, [
                'fields' => 'id,name,webViewLink',
                'supportsAllDrives' => true,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }

        return [
            'id' => $folder->getId(),
            'name' => $folder->getName(),
            'url' => $folder->getWebViewLink() ?: 'https://drive.google.com/drive/folders/'.$folder->getId(),
        ];
    }

    /**
     * List non-folder files inside a Drive folder.
     *
     * @return array<int, array{id: string, name: string, mime_type: ?string, size: int, url: ?string}>
     */
    public function listFilesInFolder(string $folderId): array
    {
        $files = [];
        $pageToken = null;

        try {
            do {
                $response = $this->getDrive()->files->listFiles([
                    'q' => sprintf(
                        "'%s' in parents and mimeType != 'application/vnd.google-apps.folder' and trashed = false",
                        $folderId
                    ),
                    'spaces' => 'drive',
                    'fields' => 'nextPageToken, files(id, name, mimeType, size, webViewLink)',
                    'pageSize' => 100,
                    'pageToken' => $pageToken,
                    'supportsAllDrives' => true,
                    'includeItemsFromAllDrives' => true,
                ]);

                foreach ($response->getFiles() ?? [] as $file) {
                    $files[] = [
                        'id' => $file->getId(),
                        'name' => $file->getName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => (int) ($file->getSize() ?: 0),
                        'url' => $file->getWebViewLink(),
                    ];
                }

                $pageToken = $response->getNextPageToken();
            } while ($pageToken);
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }

        return $files;
    }

    public function uploadFile(string $folderId, UploadedFile $file, string $storedName): array
    {
        $storedName = $this->sanitizeDriveName($storedName);
        $path = $file->getRealPath() ?: $file->getPathname();
        $content = @file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException('Gagal membaca file yang diunggah dari perangkat.');
        }

        $mimeType = $file->getMimeType() ?: 'application/octet-stream';

        $metadata = new DriveFile([
            'name' => $storedName,
            'parents' => [$folderId],
        ]);

        try {
            $uploaded = $this->getDrive()->files->create($metadata, [
                'data' => $content,
                'mimeType' => $mimeType,
                'uploadType' => 'multipart',
                'fields' => 'id,name,mimeType,size,webViewLink',
                'supportsAllDrives' => true,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }

        return [
            'id' => $uploaded->getId(),
            'name' => $uploaded->getName(),
            'mime_type' => $uploaded->getMimeType(),
            'size' => (int) ($uploaded->getSize() ?: $file->getSize()),
            'url' => $uploaded->getWebViewLink(),
        ];
    }

    public function deleteFile(string $fileId): void
    {
        try {
            $this->getDrive()->files->delete($fileId, [
                'supportsAllDrives' => true,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }
    }

    public function downloadFileContent(string $fileId, ?string $mimeType = null): string
    {
        try {
            if ($mimeType && str_starts_with($mimeType, 'application/vnd.google-apps.')) {
                $response = $this->getDrive()->files->export($fileId, 'application/pdf', [
                    'alt' => 'media',
                ]);
            } else {
                $response = $this->getDrive()->files->get($fileId, [
                    'alt' => 'media',
                    'supportsAllDrives' => true,
                ]);
            }

            if ($response instanceof \Psr\Http\Message\ResponseInterface) {
                return (string) $response->getBody();
            }

            return (string) $response;
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }
    }

    /**
     * @return array{id: string, name: string, mime_type: ?string, size: int, url: ?string}
     */
    public function uploadPdfContent(string $folderId, string $fileName, string $pdfContent): array
    {
        $fileName = $this->sanitizeDriveName($fileName);

        $metadata = new DriveFile([
            'name' => $fileName,
            'parents' => [$folderId],
        ]);

        try {
            $uploaded = $this->getDrive()->files->create($metadata, [
                'data' => $pdfContent,
                'mimeType' => 'application/pdf',
                'uploadType' => 'multipart',
                'fields' => 'id,name,mimeType,size,webViewLink',
                'supportsAllDrives' => true,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyError($e), 0, $e);
        }

        return [
            'id' => $uploaded->getId(),
            'name' => $uploaded->getName(),
            'mime_type' => $uploaded->getMimeType(),
            'size' => (int) ($uploaded->getSize() ?: strlen($pdfContent)),
            'url' => $uploaded->getWebViewLink() ?: 'https://drive.google.com/file/d/'.$uploaded->getId().'/view',
        ];
    }

    public function deleteFolder(string $folderId): void
    {
        $this->deleteFile($folderId);
    }

    public function getRootFolderUrl(?User $user = null): ?string
    {
        $folderId = $this->resolveRootFolderId($user);

        return $folderId
            ? 'https://drive.google.com/drive/folders/'.$folderId
            : null;
    }

    protected function resolveRootFolderId(?User $user = null): ?string
    {
        $user ??= auth()->user();

        if ($user instanceof User && filled($user->drive_root_folder_id)) {
            return $user->drive_root_folder_id;
        }

        return null;
    }

    protected function uploadProbeFile(string $folderId): void
    {
        $metadata = new DriveFile([
            'name' => 'SiKADO-probe-'.now()->format('YmdHis').'.txt',
            'parents' => [$folderId],
        ]);

        $uploaded = $this->getDrive()->files->create($metadata, [
            'data' => 'SiKADO connection test',
            'mimeType' => 'text/plain',
            'uploadType' => 'multipart',
            'fields' => 'id',
            'supportsAllDrives' => true,
        ]);

        $this->deleteFile($uploaded->getId());
    }

    protected function sanitizeDriveName(string $name): string
    {
        $name = preg_replace('/[\\\\\/]+/', ' ', $name) ?? $name;
        $name = preg_replace('/\s+/', ' ', trim($name)) ?? trim($name);
        $name = $name !== '' ? $name : 'file';

        if (mb_strlen($name) > 240) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $basename = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 220);

            $name = $extension !== ''
                ? $basename.'.'.$extension
                : $basename;
        }

        return $name;
    }

    public function friendlyError(Throwable $e): string
    {
        $message = $e->getMessage();

        if ($e instanceof GoogleServiceException) {
            $errors = $e->getErrors();
            if (! empty($errors[0]['message'])) {
                $message = $errors[0]['message'];
            }
        }

        if (str_contains($message, 'storageQuotaExceeded')
            || str_contains($message, 'Service Accounts do not have storage quota')) {
            return 'Upload gagal: Service Account tidak punya kuota di Google Drive pribadi. Pastikan Refresh Token OAuth sudah diisi di Pengaturan Admin agar unggah memakai akun Google (bukan Service Account).';
        }

        if (str_contains($message, 'File not found') || str_contains($message, '404')) {
            return 'Folder tidak ditemukan. Pastikan ID folder benar dan folder dibagikan ke “siapa saja yang memiliki link” dengan akses Editor.';
        }

        if (str_contains($message, 'invalid_grant') || str_contains($message, 'Invalid credentials')) {
            return 'Kredensial OAuth tidak valid. Perbarui Client ID, Client Secret, dan Refresh Token di Pengaturan Admin.';
        }

        if (str_contains($message, 'Insufficient Permission') || str_contains($message, '403')) {
            return 'Akses ditolak. Bagikan folder ke “siapa saja yang memiliki link” sebagai Editor, lalu coba lagi.';
        }

        if (str_contains($message, 'Gagal terhubung ke Google Drive:')) {
            return $message;
        }

        return 'Gagal terhubung ke Google Drive: '.$message;
    }
}
