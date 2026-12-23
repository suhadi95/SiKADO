<?php

namespace App\Services;

use App\Enums\ActivityFileType;
use App\Models\Activity;
use App\Models\ActivityFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ActivityFileService
{
    public function __construct(
        protected GoogleDriveService $drive
    ) {}

    /**
     * Sinkronkan daftar file dari folder Drive Dasar & Bukti ke cache DB.
     *
     * @return array{basic: int, evidence: int}
     */
    public function syncFiles(Activity $activity): array
    {
        if ($activity->hasDriveFolderIssue()) {
            $error = app(ActivityService::class)->syncDriveFolder($activity);
            $activity->refresh();

            if ($error || $activity->hasDriveFolderIssue()) {
                throw new RuntimeException(
                    $error ?: 'Folder Google Drive kegiatan bermasalah. Periksa pengaturan folder Drive Anda.'
                );
            }
        }

        try {
            $basicListed = $this->drive->listFilesInFolder($activity->drive_dasar_folder_id);
            $evidenceListed = $this->drive->listFilesInFolder($activity->drive_bukti_folder_id);
            $rootFiles = $activity->drive_folder_id
                ? $this->drive->listFilesInFolder($activity->drive_folder_id)
                : [];
        } catch (Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException(
                'Gagal membaca isi folder Google Drive: '.$this->drive->friendlyError($e),
                0,
                $e
            );
        }

        return DB::transaction(function () use ($activity, $basicListed, $evidenceListed, $rootFiles) {
            $basicCount = $this->replaceCache($activity, ActivityFileType::Basic, $basicListed);
            $evidenceCount = $this->replaceCache($activity, ActivityFileType::Evidence, $evidenceListed);
            $this->syncMergedPdfStatus($activity, $rootFiles);

            return [
                'basic' => $basicCount,
                'evidence' => $evidenceCount,
            ];
        });
    }

    /**
     * @param  array<int, array{id: string, name: string, mime_type: ?string, size: int, url: ?string}>  $rootFiles
     */
    protected function syncMergedPdfStatus(Activity $activity, array $rootFiles): void
    {
        $pdfFiles = collect($rootFiles)->filter(
            fn (array $f) => ($f['mime_type'] ?? null) === 'application/pdf'
                || str_ends_with(strtolower($f['name']), '.pdf')
        );

        if ($activity->merged_pdf_file_id) {
            $existing = $pdfFiles->firstWhere('id', $activity->merged_pdf_file_id);

            if (! $existing) {
                $activity->update([
                    'merged_pdf_file_id' => null,
                    'merged_pdf_file_url' => null,
                    'merged_pdf_file_name' => null,
                    'merged_pdf_generated_at' => null,
                ]);
            } elseif ($existing['url'] && $existing['url'] !== $activity->merged_pdf_file_url) {
                $activity->update([
                    'merged_pdf_file_url' => $existing['url'],
                    'merged_pdf_file_name' => $existing['name'],
                ]);
            }

            return;
        }

        $detected = $pdfFiles->first(
            fn (array $f) => str_starts_with($f['name'], 'Laporan_')
        );

        if ($detected) {
            $activity->update([
                'merged_pdf_file_id' => $detected['id'],
                'merged_pdf_file_url' => $detected['url'] ?: 'https://drive.google.com/file/d/'.$detected['id'].'/view',
                'merged_pdf_file_name' => $detected['name'],
                'merged_pdf_generated_at' => $activity->merged_pdf_generated_at ?? now(),
            ]);
        }
    }

    /**
     * Sinkronkan semua kegiatan milik user.
     *
     * @return array{synced: int, failed: int, basic: int, evidence: int, errors: array<int, string>}
     */
    public function syncAllForUser(User $user): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $result = [
            'synced' => 0,
            'failed' => 0,
            'basic' => 0,
            'evidence' => 0,
            'errors' => [],
        ];

        $activities = Activity::query()
            ->forUser($user)
            ->whereNotNull('drive_folder_id')
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get();

        foreach ($activities as $activity) {
            try {
                $counts = $this->syncFiles($activity);
                $result['synced']++;
                $result['basic'] += $counts['basic'];
                $result['evidence'] += $counts['evidence'];
            } catch (Throwable $e) {
                $result['failed']++;
                if (count($result['errors']) < 3) {
                    $result['errors'][] = $activity->name.': '.$e->getMessage();
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<int, array{id: string, name: string, mime_type: ?string, size: int, url: ?string}>  $listed
     */
    protected function replaceCache(Activity $activity, ActivityFileType $type, array $listed): int
    {
        $activity->files()
            ->where('type', $type->value)
            ->forceDelete();

        foreach ($listed as $file) {
            ActivityFile::query()->create([
                'activity_id' => $activity->id,
                'type' => $type->value,
                'original_name' => $file['name'],
                'stored_name' => $file['name'],
                'drive_file_id' => $file['id'],
                'mime_type' => $file['mime_type'],
                'size' => $file['size'],
            ]);
        }

        return count($listed);
    }
}
