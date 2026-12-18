<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryAsset extends Model
{
    use SoftDeletes;

    public const CONDITION_NEW = 'new';

    public const CONDITION_GOOD = 'good';

    public const CONDITION_FAIR = 'fair';

    public const CONDITION_UNDER_REPAIR = 'under_repair';

    public const CONDITION_DAMAGED = 'damaged';

    public const CONDITION_RETIRED = 'retired';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_LOST = 'lost';

    public const STATUS_RETIRED = 'retired';

    protected $connection = 'tenant';

    protected $table = 'inventory_assets';

    protected $fillable = [
        'asset_tag',
        'item_id',
        'store_id',
        'serial_number',
        'purchase_date',
        'purchase_cost',
        'warranty_expiry',
        'assigned_staff_id',
        'assigned_location',
        'condition',
        'status',
        'notes',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'store_id' => 'integer',
        'purchase_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'warranty_expiry' => 'date',
        'assigned_staff_id' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'store_id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'assigned_staff_id');
    }

    public function isWarrantyExpired(): bool
    {
        return $this->warranty_expiry !== null && $this->warranty_expiry->isPast();
    }

    public function isWarrantyExpiringSoon(int $days = 30): bool
    {
        return $this->warranty_expiry !== null
            && ! $this->warranty_expiry->isPast()
            && $this->warranty_expiry->lte(now()->addDays($days));
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE => 'success',
            self::STATUS_ASSIGNED => 'primary',
            self::STATUS_MAINTENANCE => 'warning',
            self::STATUS_LOST, self::STATUS_RETIRED => 'danger',
            default => 'secondary',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function conditionLabels(): array
    {
        return [
            self::CONDITION_NEW => __('inventory.asset_conditions.new'),
            self::CONDITION_GOOD => __('inventory.asset_conditions.good'),
            self::CONDITION_FAIR => __('inventory.asset_conditions.fair'),
            self::CONDITION_UNDER_REPAIR => __('inventory.asset_conditions.under_repair'),
            self::CONDITION_DAMAGED => __('inventory.asset_conditions.damaged'),
            self::CONDITION_RETIRED => __('inventory.asset_conditions.retired'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_AVAILABLE => __('inventory.asset_statuses.available'),
            self::STATUS_ASSIGNED => __('inventory.asset_statuses.assigned'),
            self::STATUS_MAINTENANCE => __('inventory.asset_statuses.maintenance'),
            self::STATUS_LOST => __('inventory.asset_statuses.lost'),
            self::STATUS_RETIRED => __('inventory.asset_statuses.retired'),
        ];
    }
}
