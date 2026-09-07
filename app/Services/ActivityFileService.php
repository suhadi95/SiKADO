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

        return DB::transaction(function () use ($activity, $basicListed, $evidenceListed) {
            $basicCount = $this->replaceCache($activity, ActivityFileType::Basic, $basicListed);
            $evidenceCount = $this->replaceCache($activity, ActivityFileType::Evidence, $evidenceListed);

            return [
                'basic' => $basicCount,
                'evidence' => $evidenceCount,
            ];
        });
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
