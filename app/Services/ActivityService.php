<?php

namespace App\Services;

use App\Enums\ActivityFileType;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ActivityService
{
    public function __construct(
        protected GoogleDriveService $drive,
        protected FileNamingService $naming
    ) {}

    public function create(array $data, array $basicFiles = [], ?User $user = null): Activity
    {
        $user ??= auth()->user();

        if (! $user instanceof User) {
            throw new RuntimeException('Pengguna tidak terautentikasi.');
        }

        return DB::transaction(function () use ($data, $basicFiles, $user) {
            $activity = Activity::query()->create([
                'user_id' => $user->id,
                'category_id' => $data['category_id'],
                'activity_date' => $data['activity_date'],
                'name' => $data['name'],
                'requires_evidence' => (bool) ($data['requires_evidence'] ?? true),
                'notes' => $data['notes'] ?? null,
                'drive_sync_failed' => false,
            ]);

            $syncError = $this->syncDriveFolder($activity, $user);

            if ($basicFiles !== [] && $activity->drive_folder_id && ! $activity->drive_sync_failed) {
                app(ActivityFileService::class)->upload(
                    $activity,
                    ActivityFileType::Basic,
                    $basicFiles
                );
            }

            $activity = $activity->fresh(['category', 'files']);

            if ($syncError) {
                $activity->setAttribute('drive_sync_error', $syncError);
            }

            return $activity;
        });
    }

    public function update(Activity $activity, array $data): Activity
    {
        return DB::transaction(function () use ($activity, $data) {
            $oldFolderName = $activity->drive_folder_name;
            $user = $activity->user ?? auth()->user();

            $activity->fill([
                'category_id' => $data['category_id'],
                'activity_date' => $data['activity_date'],
                'name' => $data['name'],
                'requires_evidence' => (bool) ($data['requires_evidence'] ?? true),
                'notes' => $data['notes'] ?? null,
            ]);

            $activity->save();

            $newFolderName = $activity->drive_folder_name;
            $syncError = null;

            if ($activity->drive_folder_id && $oldFolderName !== $newFolderName) {
                try {
                    $folder = $this->drive->renameFolder($activity->drive_folder_id, $newFolderName);
                    $activity->update([
                        'drive_folder_url' => $folder['url'],
                        'drive_sync_failed' => false,
                    ]);
                } catch (Throwable $e) {
                    $syncError = $this->drive->friendlyError($e);
                    $activity->update(['drive_sync_failed' => true]);
                }
            } elseif (! $activity->drive_folder_id || $activity->drive_sync_failed) {
                $syncError = $this->syncDriveFolder($activity, $user instanceof User ? $user : null);
            }

            $activity = $activity->fresh(['category', 'files']);

            if ($syncError) {
                $activity->setAttribute('drive_sync_error', $syncError);
            }

            return $activity;
        });
    }

    public function delete(Activity $activity): void
    {
        DB::transaction(function () use ($activity) {
            $activity->load('files');

            foreach ($activity->files as $file) {
                if ($file->drive_file_id) {
                    try {
                        $this->drive->deleteFile($file->drive_file_id);
                    } catch (Throwable) {
                        // Best-effort Drive cleanup.
                    }
                }

                $file->delete();
            }

            if ($activity->drive_folder_id) {
                try {
                    $this->drive->deleteFolder($activity->drive_folder_id);
                } catch (Throwable) {
                    // Best-effort Drive cleanup.
                }
            }

            $activity->delete();
        });
    }

    /**
     * @return string|null Pesan error jika gagal, null jika sukses.
     */
    public function syncDriveFolder(Activity $activity, ?User $user = null): ?string
    {
        $user ??= $activity->user ?? auth()->user();

        try {
            if (! $user instanceof User || ! $this->drive->isConfigured($user)) {
                throw new RuntimeException('Google Drive belum dikonfigurasi. Atur ID folder di Pengaturan.');
            }

            if ($activity->drive_folder_id) {
                $folder = $this->drive->renameFolder(
                    $activity->drive_folder_id,
                    $activity->drive_folder_name
                );
            } else {
                $folder = $this->drive->createFolder(
                    $activity->drive_folder_name,
                    $user->drive_root_folder_id,
                    $user
                );
            }

            $activity->update([
                'drive_folder_id' => $folder['id'],
                'drive_folder_url' => $folder['url'],
                'drive_sync_failed' => false,
            ]);

            return null;
        } catch (Throwable $e) {
            $message = $this->drive->friendlyError($e);

            $activity->update([
                'drive_sync_failed' => true,
            ]);

            return $message;
        }
    }
}
