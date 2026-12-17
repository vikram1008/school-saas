<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStore;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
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
            'item_id' => ['required', 'integer', Rule::exists(InventoryItem::class, 'id')],
            'store_id' => ['required', 'integer', Rule::exists(InventoryStore::class, 'id')],
            'movement_type' => [
                'required',
                Rule::in([
                    InventoryStockMovement::TYPE_OPENING_STOCK,
                    InventoryStockMovement::TYPE_ADJUSTMENT_IN,
                    InventoryStockMovement::TYPE_ADJUSTMENT_OUT,
                    InventoryStockMovement::TYPE_DAMAGED,
                    InventoryStockMovement::TYPE_LOST,
                ]),
            ],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'movement_date' => ['required', 'date'],
            'notes' => ['required', 'string', 'max:500'],
        ];
    }
}
