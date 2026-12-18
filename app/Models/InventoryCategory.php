<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryCategory extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    public const TYPE_CONSUMABLE = 'consumable';

    public const TYPE_FIXED_ASSET = 'fixed_asset';

    protected $connection = 'tenant';

    protected $table = 'inventory_categories';

    protected $fillable = [
        'name',
        'name_hi',
        'code',
        'item_type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('name');
    }

    /**
     * @return array<string, string>
     */
    public static function itemTypeLabels(): array
    {
        return [
            self::TYPE_CONSUMABLE => __('inventory.item_types.consumable'),
            self::TYPE_FIXED_ASSET => __('inventory.item_types.fixed_asset'),
        ];
    }
}
