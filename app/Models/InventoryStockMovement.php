<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryStockMovement extends Model
{
    public const TYPE_OPENING_STOCK = 'opening_stock';

    public const TYPE_PURCHASE_GRN = 'purchase_grn';

    public const TYPE_DIRECT_IN = 'direct_in';

    public const TYPE_ISSUE_OUT = 'issue_out';

    public const TYPE_RETURN_IN = 'return_in';

    public const TYPE_TRANSFER_OUT = 'transfer_out';

    public const TYPE_TRANSFER_IN = 'transfer_in';

    public const TYPE_ADJUSTMENT_IN = 'adjustment_in';

    public const TYPE_ADJUSTMENT_OUT = 'adjustment_out';

    public const TYPE_DAMAGED = 'damaged';

    public const TYPE_LOST = 'lost';

    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    protected $connection = 'tenant';

    protected $table = 'inventory_stock_movements';

    protected $fillable = [
        'movement_number',
        'item_id',
        'store_id',
        'movement_type',
        'direction',
        'quantity',
        'unit_cost',
        'total_cost',
        'balance_after',
        'reference_type',
        'reference_id',
        'reference_code',
        'movement_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'store_id' => 'integer',
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'reference_id' => 'integer',
        'movement_date' => 'date',
        'created_by' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'store_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_OPENING_STOCK => __('inventory.movement_types.opening_stock'),
            self::TYPE_PURCHASE_GRN => __('inventory.movement_types.purchase_grn'),
            self::TYPE_DIRECT_IN => __('inventory.movement_types.direct_in'),
            self::TYPE_ISSUE_OUT => __('inventory.movement_types.issue_out'),
            self::TYPE_RETURN_IN => __('inventory.movement_types.return_in'),
            self::TYPE_TRANSFER_OUT => __('inventory.movement_types.transfer_out'),
            self::TYPE_TRANSFER_IN => __('inventory.movement_types.transfer_in'),
            self::TYPE_ADJUSTMENT_IN => __('inventory.movement_types.adjustment_in'),
            self::TYPE_ADJUSTMENT_OUT => __('inventory.movement_types.adjustment_out'),
            self::TYPE_DAMAGED => __('inventory.movement_types.damaged'),
            self::TYPE_LOST => __('inventory.movement_types.lost'),
        ];
    }

    public function badgeColor(): string
    {
        return match ($this->movement_type) {
            self::TYPE_PURCHASE_GRN, self::TYPE_OPENING_STOCK, self::TYPE_DIRECT_IN => 'success',
            self::TYPE_RETURN_IN, self::TYPE_TRANSFER_IN, self::TYPE_ADJUSTMENT_IN => 'info',
            self::TYPE_ISSUE_OUT, self::TYPE_TRANSFER_OUT => 'primary',
            self::TYPE_ADJUSTMENT_OUT => 'warning',
            self::TYPE_DAMAGED, self::TYPE_LOST => 'danger',
            default => 'secondary',
        };
    }
}
