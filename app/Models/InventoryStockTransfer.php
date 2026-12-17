<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryStockTransfer extends Model
{
    protected $connection = 'tenant';

    protected $table = 'inventory_stock_transfers';

    protected $fillable = [
        'transfer_number',
        'from_store_id',
        'to_store_id',
        'transfer_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'from_store_id' => 'integer',
        'to_store_id' => 'integer',
        'transfer_date' => 'date',
        'created_by' => 'integer',
    ];

    public function fromStore(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'from_store_id');
    }

    public function toStore(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'to_store_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryStockTransferItem::class, 'stock_transfer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }
}
