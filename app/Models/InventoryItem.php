<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    public const TYPE_CONSUMABLE = 'consumable';

    public const TYPE_FIXED_ASSET = 'fixed_asset';

    protected $connection = 'tenant';

    protected $table = 'inventory_items';

    protected $fillable = [
        'sku',
        'barcode',
        'name',
        'name_hi',
        'category_id',
        'preferred_vendor_id',
        'item_type',
        'unit',
        'reorder_level',
        'standard_cost',
        'tax_rate',
        'track_assets',
        'rack_location',
        'description',
        'is_active',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'preferred_vendor_id' => 'integer',
        'reorder_level' => 'decimal:2',
        'standard_cost' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'track_assets' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    public function preferredVendor(): BelongsTo
    {
        return $this->belongsTo(InventoryVendor::class, 'preferred_vendor_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class, 'item_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryStockMovement::class, 'item_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(InventoryAsset::class, 'item_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('name');
    }

    public function totalQuantity(): float
    {
        if ($this->relationLoaded('stocks')) {
            return round((float) $this->stocks->sum('quantity_on_hand'), 2);
        }

        return round((float) $this->stocks()->sum('quantity_on_hand'), 2);
    }

    public function totalValuation(): float
    {
        if ($this->relationLoaded('stocks')) {
            return round((float) $this->stocks->sum(
                fn (InventoryStock $stock): float => (float) $stock->quantity_on_hand * (float) $stock->avg_unit_cost
            ), 2);
        }

        return round((float) $this->stocks()
            ->selectRaw('COALESCE(SUM(quantity_on_hand * avg_unit_cost), 0) as total_val')
            ->value('total_val'), 2);
    }

    public function stockHealthStatus(): string
    {
        $qty = $this->totalQuantity();
        if ($qty <= 0) {
            return 'out_of_stock';
        }
        if ((float) $this->reorder_level > 0 && $qty <= (float) $this->reorder_level) {
            return 'low_stock';
        }

        return 'healthy';
    }

    /**
     * @return array<string, string>
     */
    public static function unitOptions(): array
    {
        return [
            'pcs' => __('inventory.units.pcs'),
            'box' => __('inventory.units.box'),
            'pack' => __('inventory.units.pack'),
            'ream' => __('inventory.units.ream'),
            'set' => __('inventory.units.set'),
            'dozen' => __('inventory.units.dozen'),
            'kg' => __('inventory.units.kg'),
            'litre' => __('inventory.units.litre'),
            'bottle' => __('inventory.units.bottle'),
            'meter' => __('inventory.units.meter'),
        ];
    }

    public function barcodeValue(): string
    {
        return filled($this->barcode) ? (string) $this->barcode : (string) $this->sku;
    }
}
