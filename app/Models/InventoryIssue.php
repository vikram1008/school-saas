<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryIssue extends Model
{
    public const TYPE_CONSUMED = 'consumed';

    public const TYPE_RETURNABLE = 'returnable';

    public const RECIPIENT_STAFF = 'staff';

    public const RECIPIENT_DEPARTMENT = 'department';

    public const RECIPIENT_CLASS = 'class';

    public const RECIPIENT_OTHER = 'other';

    public const STATUS_CONSUMED = 'consumed';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_PARTIALLY_RETURNED = 'partially_returned';

    public const STATUS_RETURNED = 'returned';

    protected $connection = 'tenant';

    protected $table = 'inventory_issues';

    protected $fillable = [
        'issue_number',
        'store_id',
        'issue_date',
        'issue_type',
        'recipient_type',
        'staff_id',
        'class_id',
        'recipient_name',
        'department_name',
        'expected_return_date',
        'status',
        'purpose',
        'notes',
        'issued_by',
    ];

    protected $casts = [
        'store_id' => 'integer',
        'issue_date' => 'date',
        'staff_id' => 'integer',
        'class_id' => 'integer',
        'expected_return_date' => 'date',
        'issued_by' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'store_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryIssueItem::class, 'issue_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'issued_by');
    }

    public function recipientDisplayName(): string
    {
        if ($this->recipient_type === self::RECIPIENT_STAFF && $this->staff) {
            return $this->staff->full_name.' ('.$this->staff->employee_code.')';
        }

        if ($this->recipient_type === self::RECIPIENT_CLASS && $this->schoolClass) {
            return $this->schoolClass->name;
        }

        if ($this->recipient_type === self::RECIPIENT_DEPARTMENT && filled($this->department_name)) {
            return (string) $this->department_name;
        }

        return (string) ($this->recipient_name ?: $this->department_name ?: '—');
    }

    public function isReturnable(): bool
    {
        return $this->issue_type === self::TYPE_RETURNABLE;
    }

    public function isOverdue(): bool
    {
        return $this->isReturnable()
            && in_array($this->status, [self::STATUS_ISSUED, self::STATUS_PARTIALLY_RETURNED], true)
            && $this->expected_return_date !== null
            && $this->expected_return_date->isPast();
    }

    public function statusBadgeColor(): string
    {
        if ($this->isOverdue()) {
            return 'danger';
        }

        return match ($this->status) {
            self::STATUS_CONSUMED => 'info',
            self::STATUS_ISSUED => 'warning',
            self::STATUS_PARTIALLY_RETURNED => 'primary',
            self::STATUS_RETURNED => 'success',
            default => 'secondary',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_CONSUMED => __('inventory.issue_statuses.consumed'),
            self::STATUS_ISSUED => __('inventory.issue_statuses.issued'),
            self::STATUS_PARTIALLY_RETURNED => __('inventory.issue_statuses.partially_returned'),
            self::STATUS_RETURNED => __('inventory.issue_statuses.returned'),
        ];
    }
}
