<?php

namespace App\Services;

use App\Enums\ActivityFileType;
use App\Models\Activity;
use App\Models\ActivityFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ActivityFileService
{
    public function __construct(
        protected GoogleDriveService $drive,
        protected FileNamingService $naming
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, ActivityFile>
     */
    public function upload(Activity $activity, ActivityFileType $type, array $files): array
    {
        if (! $activity->drive_folder_id || $activity->drive_sync_failed) {
            $error = app(ActivityService::class)->syncDriveFolder($activity);
            $activity->refresh();

            if ($error || ! $activity->drive_folder_id || $activity->drive_sync_failed) {
                throw new RuntimeException(
                    $error ?: 'Folder Google Drive kegiatan bermasalah. Periksa pengaturan folder Drive Anda.'
                );
            }
        }

        return DB::transaction(function () use ($activity, $type, $files) {
            $created = [];
            $existingNames = $activity->files()->pluck('stored_name')->all();

            foreach ($files as $file) {
                $storedName = $this->naming->storedFileName(
                    $activity,
                    $type,
                    $file->getClientOriginalName(),
                    $existingNames
                );

                try {
                    $uploaded = $this->drive->uploadFile(
                        $activity->drive_folder_id,
                        $file,
                        $storedName
                    );
                } catch (Throwable $e) {
                    if ($e instanceof RuntimeException) {
                        throw $e;
                    }

                    throw new RuntimeException(
                        'Gagal mengunggah file ke Google Drive: '.$this->drive->friendlyError($e),
                        0,
                        $e
                    );
                }

                $activityFile = ActivityFile::query()->create([
                    'activity_id' => $activity->id,
                    'type' => $type->value,
                    'original_name' => $file->getClientOriginalName(),
                    'stored_name' => $storedName,
                    'drive_file_id' => $uploaded['id'],
                    'mime_type' => $uploaded['mime_type'] ?? $file->getMimeType(),
                    'size' => $uploaded['size'] ?? $file->getSize(),
                ]);

                $existingNames[] = $storedName;
                $created[] = $activityFile;
            }

            return $created;
        });
    }
}
