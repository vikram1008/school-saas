<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryGoodsReceipt extends Model
{
    public const TYPE_PO_RECEIPT = 'po_receipt';

    public const TYPE_DIRECT_PURCHASE = 'direct_purchase';

    public const TYPE_OPENING_STOCK = 'opening_stock';

    public const TYPE_DONATION = 'donation';

    protected $connection = 'tenant';

    protected $table = 'inventory_goods_receipts';

    protected $fillable = [
        'grn_number',
        'purchase_order_id',
        'vendor_id',
        'store_id',
        'receipt_type',
        'received_date',
        'invoice_number',
        'invoice_date',
        'subtotal',
        'tax_amount',
        'total_amount',
        'notes',
        'received_by',
    ];

    protected $casts = [
        'purchase_order_id' => 'integer',
        'vendor_id' => 'integer',
        'store_id' => 'integer',
        'received_date' => 'date',
        'invoice_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'received_by' => 'integer',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(InventoryPurchaseOrder::class, 'purchase_order_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(InventoryVendor::class, 'vendor_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(InventoryStore::class, 'store_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryGoodsReceiptItem::class, 'goods_receipt_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'received_by');
    }

    /**
     * @return array<string, string>
     */
    public static function receiptTypeLabels(): array
    {
        return [
            self::TYPE_PO_RECEIPT => __('inventory.receipt_types.po_receipt'),
            self::TYPE_DIRECT_PURCHASE => __('inventory.receipt_types.direct_purchase'),
            self::TYPE_OPENING_STOCK => __('inventory.receipt_types.opening_stock'),
            self::TYPE_DONATION => __('inventory.receipt_types.donation'),
        ];
    }
}
