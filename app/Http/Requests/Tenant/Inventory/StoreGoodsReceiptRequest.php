<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryGoodsReceipt;
use App\Models\InventoryItem;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventoryPurchaseOrderItem;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->guard('tenant')->user();

        return $user instanceof TenantUser && $user->hasPermission('can_manage_inventory');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'purchase_order_id' => ['nullable', 'integer', Rule::exists(InventoryPurchaseOrder::class, 'id')],
            'vendor_id' => ['nullable', 'integer', Rule::exists(InventoryVendor::class, 'id')],
            'store_id' => ['required_without:purchase_order_id', 'nullable', 'integer', Rule::exists(InventoryStore::class, 'id')],
            'receipt_type' => [
                'nullable',
                Rule::in([
                    InventoryGoodsReceipt::TYPE_PO_RECEIPT,
                    InventoryGoodsReceipt::TYPE_DIRECT_PURCHASE,
                    InventoryGoodsReceipt::TYPE_OPENING_STOCK,
                    InventoryGoodsReceipt::TYPE_DONATION,
                ]),
            ],
            'received_date' => ['required', 'date'],
            'invoice_number' => ['nullable', 'string', 'max:80'],
            'invoice_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['nullable', 'integer', Rule::exists(InventoryPurchaseOrderItem::class, 'id')],
            'items.*.item_id' => ['required', 'integer', Rule::exists(InventoryItem::class, 'id')],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
