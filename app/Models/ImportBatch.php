<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ImportBatch extends Model
{
    public const TYPE_STUDENTS = 'students';

    public const TYPE_STAFF = 'staff';

    public const TYPE_FEE_BALANCES = 'fee_balances';

    public const STATUS_STAGED = 'staged';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $connection = 'tenant';

    protected $table = 'import_batches';

    protected $fillable = [
        'uuid',
        'type',
        'created_by',
        'original_filename',
        'file_size',
        'status',
        'options',
        'total_rows',
        'valid_rows',
        'collision_rows',
        'error_rows',
        'created_count',
        'updated_count',
        'skipped_count',
        'excluded_count',
        'committed_at',
        'summary',
    ];

    protected $casts = [
        'options' => 'array',
        'summary' => 'array',
        'committed_at' => 'datetime',
        'file_size' => 'integer',
        'total_rows' => 'integer',
        'valid_rows' => 'integer',
        'collision_rows' => 'integer',
        'error_rows' => 'integer',
        'created_count' => 'integer',
        'updated_count' => 'integer',
        'skipped_count' => 'integer',
        'excluded_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $batch): void {
            if (empty($batch->uuid)) {
                $batch->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportBatchRow::class, 'import_batch_id')->orderBy('row_number');
    }

    public function isStaged(): bool
    {
        return $this->status === self::STATUS_STAGED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function hasStartedCommit(): bool
    {
        return ! $this->isStaged()
            || (bool) ($this->summary['chunk_prepared'] ?? false)
            || $this->created_count > 0
            || $this->updated_count > 0;
    }

    public function recalculateCounts(): void
    {
        $stats = $this->rows()
            ->reorder()
            ->selectRaw("
                count(*) as total,
                sum(case when validation_status = 'valid' then 1 else 0 end) as valid_count,
                sum(case when validation_status = 'collision' then 1 else 0 end) as collision_count,
                sum(case when validation_status = 'error' then 1 else 0 end) as error_count
            ")
            ->first();

        $this->update([
            'total_rows' => (int) ($stats->total ?? 0),
            'valid_rows' => (int) ($stats->valid_count ?? 0),
            'collision_rows' => (int) ($stats->collision_count ?? 0),
            'error_rows' => (int) ($stats->error_count ?? 0),
        ]);
    }

    /**
     * Summarize planned actions based on current row resolutions while staged.
     *
     * @return array{create: int, update: int, skip: int, exclude: int, committable: int}
     */
    public function resolutionBreakdown(): array
    {
        $counts = $this->rows()
            ->reorder()
            ->selectRaw('resolution, count(*) as total')
            ->groupBy('resolution')
            ->pluck('total', 'resolution')
            ->all();

        $create = (int) ($counts[ImportBatchRow::RESOLUTION_CREATE] ?? 0);
        $update = (int) ($counts[ImportBatchRow::RESOLUTION_UPDATE] ?? 0);
        $skip = (int) ($counts[ImportBatchRow::RESOLUTION_SKIP] ?? 0);
        $exclude = (int) ($counts[ImportBatchRow::RESOLUTION_EXCLUDE] ?? 0);

        return [
            'create' => $create,
            'update' => $update,
            'skip' => $skip,
            'exclude' => $exclude,
            'committable' => $create + $update,
        ];
    }

    public function hasIssueReportRows(): bool
    {
        return $this->rows()
            ->reorder()
            ->where(function ($query): void {
                $query->whereIn('execution_status', [
                    ImportBatchRow::EXEC_FAILED,
                    ImportBatchRow::EXEC_EXCLUDED,
                    ImportBatchRow::EXEC_SKIPPED,
                ])->orWhereIn('validation_status', [
                    ImportBatchRow::VALIDATION_ERROR,
                    ImportBatchRow::VALIDATION_COLLISION,
                ]);
            })
            ->exists();
    }
}
