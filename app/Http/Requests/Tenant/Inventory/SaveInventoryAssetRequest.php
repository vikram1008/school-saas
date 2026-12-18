<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryAsset;
use App\Models\InventoryItem;
use App\Models\InventoryStore;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInventoryAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->guard('tenant')->user();

        return $user instanceof TenantUser && $user->hasPermission('can_manage_inventory');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'asset_tag' => $this->filled('asset_tag') ? Str::upper(trim((string) $this->input('asset_tag'))) : null,
            'assigned_staff_id' => $this->filled('assigned_staff_id') ? (int) $this->input('assigned_staff_id') : null,
            'purchase_cost' => $this->filled('purchase_cost') ? (float) $this->input('purchase_cost') : 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $assetId = $this->route('asset')?->id;

        return [
            'asset_tag' => [
                'nullable',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique(InventoryAsset::class, 'asset_tag')->ignore($assetId),
            ],
            'item_id' => [$assetId ? 'nullable' : 'required', 'integer', Rule::exists(InventoryItem::class, 'id')],
            'store_id' => ['required', 'integer', Rule::exists(InventoryStore::class, 'id')],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'warranty_expiry' => ['nullable', 'date'],
            'assigned_staff_id' => ['nullable', 'integer', Rule::exists(StaffProfile::class, 'id')],
            'assigned_location' => ['nullable', 'string', 'max:180'],
            'condition' => ['required', Rule::in(array_keys(InventoryAsset::conditionLabels()))],
            'status' => ['required', Rule::in(array_keys(InventoryAsset::statusLabels()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
