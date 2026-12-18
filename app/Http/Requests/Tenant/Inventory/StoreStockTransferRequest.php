<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryStore;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockTransferRequest extends FormRequest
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
            'from_store_id' => ['required', 'integer', Rule::exists(InventoryStore::class, 'id')],
            'to_store_id' => ['required', 'integer', 'different:from_store_id', Rule::exists(InventoryStore::class, 'id')],
            'transfer_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', Rule::exists(InventoryItem::class, 'id')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
