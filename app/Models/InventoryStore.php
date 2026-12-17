<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryStore extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'inventory_stores';

    protected $fillable = [
        'name',
        'name_hi',
        'code',
        'location',
        'in_charge_staff_id',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'in_charge_staff_id' => 'integer',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function inChargeStaff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'in_charge_staff_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class, 'store_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryStockMovement::class, 'store_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderByDesc('is_default')->orderBy('name');
    }
}
