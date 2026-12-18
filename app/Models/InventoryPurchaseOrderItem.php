<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryPurchaseOrderItem extends Model
{
    protected $connection = 'tenant';

    protected $table = 'inventory_purchase_order_items';

    protected $fillable = [
        'purchase_order_id',
        'item_id',
        'ordered_qty',
        'received_qty',
        'unit_price',
        'tax_rate',
        'tax_amount',
        'line_total',
    ];

    protected $casts = [
        'purchase_order_id' => 'integer',
        'item_id' => 'integer',
        'ordered_qty' => 'decimal:2',
        'received_qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(InventoryPurchaseOrder::class, 'purchase_order_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function pendingQty(): float
    {
        return max(0.0, round((float) $this->ordered_qty - (float) $this->received_qty, 2));
    }
}
