<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->guard('tenant')->user();

        return $user instanceof TenantUser && $user->hasPermission('can_manage_inventory');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => Str::upper(trim((string) $this->input('sku'))),
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'preferred_vendor_id' => $this->filled('preferred_vendor_id') ? (int) $this->input('preferred_vendor_id') : null,
            'reorder_level' => $this->filled('reorder_level') ? (float) $this->input('reorder_level') : 0,
            'standard_cost' => $this->filled('standard_cost') ? (float) $this->input('standard_cost') : 0,
            'tax_rate' => $this->filled('tax_rate') ? (float) $this->input('tax_rate') : 0,
            'track_assets' => $this->boolean('track_assets'),
            'is_active' => $this->boolean('is_active', true),
            'opening_qty' => $this->filled('opening_qty') ? (float) $this->input('opening_qty') : 0,
            'opening_store_id' => $this->filled('opening_store_id') ? (int) $this->input('opening_store_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $itemId = $this->route('item')?->id;

        return [
            'sku' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique(InventoryItem::class, 'sku')->ignore($itemId),
            ],
            'barcode' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:180'],
            'name_hi' => ['nullable', 'string', 'max:180'],
            'category_id' => ['required', 'integer', Rule::exists(InventoryCategory::class, 'id')],
            'preferred_vendor_id' => ['nullable', 'integer', Rule::exists(InventoryVendor::class, 'id')],
            'item_type' => ['required', Rule::in([InventoryItem::TYPE_CONSUMABLE, InventoryItem::TYPE_FIXED_ASSET])],
            'unit' => ['required', Rule::in(array_keys(InventoryItem::unitOptions()))],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'track_assets' => ['boolean'],
            'rack_location' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'opening_qty' => ['nullable', 'numeric', 'min:0'],
            'opening_store_id' => ['nullable', 'integer', Rule::exists(InventoryStore::class, 'id')],
        ];
    }
}
