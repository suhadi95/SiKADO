<?php

namespace App\Models;

use App\Enums\ActivityFileType;
use App\Enums\ActivityStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Activity extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'activity_date',
        'name',
        'requires_evidence',
        'notes',
        'drive_folder_id',
        'drive_folder_url',
        'drive_dasar_folder_id',
        'drive_dasar_folder_url',
        'drive_bukti_folder_id',
        'drive_bukti_folder_url',
        'drive_sync_failed',
        'merged_pdf_file_id',
        'merged_pdf_file_url',
        'merged_pdf_file_name',
        'merged_pdf_generated_at',
    ];

    protected $appends = [
        'status',
        'status_label',
        'evidence_count',
        'basic_count',
        'files_count',
        'drive_folder_name',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'requires_evidence' => 'boolean',
            'drive_sync_failed' => 'boolean',
            'merged_pdf_generated_at' => 'datetime',
        ];
    }

    public function hasMergedPdf(): bool
    {
        return filled($this->merged_pdf_file_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('drive_sync_failed', true)
                ->orWhereNull('drive_folder_id')
                ->orWhereNull('drive_dasar_folder_id')
                ->orWhereNull('drive_bukti_folder_id')
                ->orWhere(function (Builder $inner) {
                    $inner->where('requires_evidence', true)
                        ->whereDoesntHave('files', function (Builder $files) {
                            $files->where('type', ActivityFileType::Evidence->value);
                        });
                });
        });
    }

    public function files(): HasMany
    {
        return $this->hasMany(ActivityFile::class);
    }

    public function evidenceFiles(): HasMany
    {
        return $this->files()->where('type', ActivityFileType::Evidence->value);
    }

    public function basicFiles(): HasMany
    {
        return $this->files()->where('type', ActivityFileType::Basic->value);
    }

    public function getEvidenceCountAttribute(): int
    {
        if (array_key_exists('evidence_files_count', $this->attributes)) {
            return (int) $this->attributes['evidence_files_count'];
        }

        if ($this->relationLoaded('files')) {
            return $this->files
                ->where('type', ActivityFileType::Evidence)
                ->count();
        }

        return $this->evidenceFiles()->count();
    }

    public function getBasicCountAttribute(): int
    {
        if (array_key_exists('basic_files_count', $this->attributes)) {
            return (int) $this->attributes['basic_files_count'];
        }

        if ($this->relationLoaded('files')) {
            return $this->files
                ->where('type', ActivityFileType::Basic)
                ->count();
        }

        return $this->basicFiles()->count();
    }

    public function getFilesCountAttribute(): int
    {
        if (array_key_exists('files_count', $this->attributes)) {
            return (int) $this->attributes['files_count'];
        }

        if ($this->relationLoaded('files')) {
            return $this->files->count();
        }

        return $this->files()->count();
    }

    public function getStatusAttribute(): ActivityStatus
    {
        if ($this->hasDriveFolderIssue()) {
            return ActivityStatus::DriveFolderIssue;
        }

        if (! $this->requires_evidence) {
            return ActivityStatus::NoEvidenceRequired;
        }

        if ($this->evidence_count >= 1) {
            return ActivityStatus::Complete;
        }

        if ($this->basic_count === 0) {
            return ActivityStatus::MissingBasic;
        }

        return ActivityStatus::NeedsEvidence;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }

    public function getDriveFolderNameAttribute(): string
    {
        $date = $this->activity_date instanceof Carbon
            ? $this->activity_date
            : Carbon::parse($this->activity_date);

        return $date->format('y-m-d').' '.$this->name;
    }

    public function isPendingEvidence(): bool
    {
        return $this->requires_evidence && $this->evidence_count === 0;
    }

    public function hasDriveFolderIssue(): bool
    {
        return $this->drive_sync_failed
            || blank($this->drive_folder_id)
            || blank($this->drive_dasar_folder_id)
            || blank($this->drive_bukti_folder_id);
    }

    public function scopeNeedsEvidence(Builder $query): Builder
    {
        return $query
            ->where('requires_evidence', true)
            ->whereDoesntHave('files', function (Builder $q) {
                $q->where('type', ActivityFileType::Evidence->value);
            });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['name'] ?? null, function (Builder $q, string $name) {
                $q->where('name', 'like', '%'.$name.'%');
            })
            ->when($filters['category_id'] ?? null, function (Builder $q, $categoryId) {
                $q->where('category_id', $categoryId);
            })
            ->when($filters['user_id'] ?? null, function (Builder $q, $userId) {
                $q->where('user_id', $userId);
            })
            ->when($filters['month'] ?? null, function (Builder $q, $month) {
                $q->whereMonth('activity_date', (int) $month);
            })
            ->when($filters['quarter'] ?? null, function (Builder $q, $quarter) {
                $quarter = (int) $quarter;
                if ($quarter >= 1 && $quarter <= 4) {
                    $startMonth = ($quarter - 1) * 3 + 1;
                    $endMonth = $startMonth + 2;

                    $q->whereMonth('activity_date', '>=', $startMonth)
                        ->whereMonth('activity_date', '<=', $endMonth);
                }
            })
            ->when($filters['year'] ?? null, function (Builder $q, $year) {
                $q->whereYear('activity_date', (int) $year);
            })
            ->when($filters['date_from'] ?? null, function (Builder $q, string $dateFrom) {
                $q->whereDate('activity_date', '>=', $dateFrom);
            })
            ->when($filters['date_to'] ?? null, function (Builder $q, string $dateTo) {
                $q->whereDate('activity_date', '<=', $dateTo);
            })
            ->when($filters['status'] ?? null, function (Builder $q, string $status) {
                $this->applyStatusFilter($q, $status);
            });
    }

    public function scopeSortedByDate(Builder $query, ?string $sort = 'date_desc'): Builder
    {
        return match ($sort) {
            'date_asc' => $query->orderBy('activity_date')->orderBy('id'),
            default => $query->orderByDesc('activity_date')->orderByDesc('id'),
        };
    }

    protected function applyStatusFilter(Builder $query, string $status): void
    {
        match ($status) {
            ActivityStatus::DriveFolderIssue->value => $query->where(function (Builder $q) {
                $q->where('drive_sync_failed', true)
                    ->orWhereNull('drive_folder_id')
                    ->orWhereNull('drive_dasar_folder_id')
                    ->orWhereNull('drive_bukti_folder_id');
            }),
            ActivityStatus::NoEvidenceRequired->value => $query
                ->where('requires_evidence', false)
                ->where('drive_sync_failed', false)
                ->whereNotNull('drive_folder_id')
                ->whereNotNull('drive_dasar_folder_id')
                ->whereNotNull('drive_bukti_folder_id'),
            ActivityStatus::Complete->value => $query
                ->where('requires_evidence', true)
                ->where('drive_sync_failed', false)
                ->whereNotNull('drive_folder_id')
                ->whereNotNull('drive_dasar_folder_id')
                ->whereNotNull('drive_bukti_folder_id')
                ->whereHas('files', fn (Builder $q) => $q->where('type', ActivityFileType::Evidence->value)),
            ActivityStatus::MissingBasic->value => $query
                ->where('requires_evidence', true)
                ->where('drive_sync_failed', false)
                ->whereNotNull('drive_folder_id')
                ->whereNotNull('drive_dasar_folder_id')
                ->whereNotNull('drive_bukti_folder_id')
                ->whereDoesntHave('files', fn (Builder $q) => $q->where('type', ActivityFileType::Evidence->value))
                ->whereDoesntHave('files', fn (Builder $q) => $q->where('type', ActivityFileType::Basic->value)),
            ActivityStatus::NeedsEvidence->value => $query
                ->where('requires_evidence', true)
                ->where('drive_sync_failed', false)
                ->whereNotNull('drive_folder_id')
                ->whereNotNull('drive_dasar_folder_id')
                ->whereNotNull('drive_bukti_folder_id')
                ->whereDoesntHave('files', fn (Builder $q) => $q->where('type', ActivityFileType::Evidence->value))
                ->whereHas('files', fn (Builder $q) => $q->where('type', ActivityFileType::Basic->value)),
            default => null,
        };
    }
}
