<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_admin',
        'is_active',
        'drive_root_folder_id',
        'drive_connection_status',
        'drive_connection_message',
        'drive_last_checked_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'drive_last_checked_at' => 'datetime',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin || (bool) $this->is_admin;
    }

    public function isDosen(): bool
    {
        return $this->role === UserRole::Dosen;
    }

    public function hasDriveFolder(): bool
    {
        return filled($this->drive_root_folder_id);
    }

    public function isDriveConnected(): bool
    {
        return $this->drive_connection_status === 'terhubung' && $this->hasDriveFolder();
    }

    public function markDriveConnection(string $status, ?string $message = null): void
    {
        $this->forceFill([
            'drive_connection_status' => $status,
            'drive_connection_message' => $message,
            'drive_last_checked_at' => now(),
        ])->save();
    }

    public function getDriveFolderUrlAttribute(): ?string
    {
        return $this->drive_root_folder_id
            ? 'https://drive.google.com/drive/folders/'.$this->drive_root_folder_id
            : null;
    }

    public function getDriveSettings(): array
    {
        return [
            'root_folder_id' => $this->drive_root_folder_id,
            'root_folder_url' => $this->drive_folder_url,
            'connection_status' => $this->drive_connection_status ?? 'belum_dikonfigurasi',
            'connection_message' => $this->drive_connection_message,
            'last_checked_at' => $this->drive_last_checked_at instanceof Carbon
                ? $this->drive_last_checked_at
                : ($this->drive_last_checked_at ? Carbon::parse($this->drive_last_checked_at) : null),
        ];
    }
}
