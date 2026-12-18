<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryVendor extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'inventory_vendors';

    protected $fillable = [
        'name',
        'code',
        'contact_person',
        'phone',
        'email',
        'gst_number',
        'pan_number',
        'address',
        'payment_terms',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function preferredItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'preferred_vendor_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(InventoryPurchaseOrder::class, 'vendor_id');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(InventoryGoodsReceipt::class, 'vendor_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('name');
    }
}
