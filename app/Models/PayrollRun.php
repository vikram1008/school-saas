<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_LOCKED = 'locked';

    protected $connection = 'tenant';

    protected $table = 'payroll_runs';

    protected $fillable = [
        'year',
        'month',
        'period_label',
        'status',
        'working_days',
        'total_staff_count',
        'total_gross',
        'total_deductions',
        'total_net',
        'total_paid',
        'notes',
        'generated_by',
        'generated_at',
        'locked_by',
        'locked_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'working_days' => 'integer',
        'total_staff_count' => 'integer',
        'total_gross' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'total_net' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'generated_at' => 'datetime',
        'locked_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'payroll_run_id');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'generated_by');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'locked_by');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_LOCKED;
    }

    public function paymentProgressStatus(): string
    {
        if ($this->total_staff_count <= 0) {
            return 'unpaid';
        }

        if ((float) $this->total_paid <= 0) {
            return 'unpaid';
        }

        if ((float) $this->total_paid >= (float) $this->total_net) {
            return 'paid';
        }

        return 'partial';
    }
}
