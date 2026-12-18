<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryIssueItem extends Model
{
    protected $connection = 'tenant';

    protected $table = 'inventory_issue_items';

    protected $fillable = [
        'issue_id',
        'item_id',
        'quantity',
        'returned_qty',
        'damaged_qty',
        'lost_qty',
        'unit_cost',
        'total_cost',
        'last_returned_at',
        'return_notes',
    ];

    protected $casts = [
        'issue_id' => 'integer',
        'item_id' => 'integer',
        'quantity' => 'decimal:2',
        'returned_qty' => 'decimal:2',
        'damaged_qty' => 'decimal:2',
        'lost_qty' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'last_returned_at' => 'date',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(InventoryIssue::class, 'issue_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function settledQty(): float
    {
        return round((float) $this->returned_qty + (float) $this->damaged_qty + (float) $this->lost_qty, 2);
    }

    public function pendingReturnQty(): float
    {
        return max(0.0, round((float) $this->quantity - $this->settledQty(), 2));
    }
}
