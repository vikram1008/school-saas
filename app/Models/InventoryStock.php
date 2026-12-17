<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryStock extends Model
{
    protected $connection = 'tenant';

    protected $table = 'inventory_stocks';

    protected $fillable = [
        'item_id',
        'store_id',
        'quantity_on_hand',
        'issued_out_quantity',
        'avg_unit_cost',
        'last_movement_at',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'store_id' => 'integer',
        'quantity_on_hand' => 'decimal:2',
        'issued_out_quantity' => 'decimal:2',
        'avg_unit_cost' => 'decimal:2',
        'last_movement_at' => 'datetime',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'store_id');
    }

    public function stockValue(): float
    {
        return round((float) $this->quantity_on_hand * (float) $this->avg_unit_cost, 2);
    }
}
