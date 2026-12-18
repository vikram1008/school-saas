<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryStore;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInventoryStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->guard('tenant')->user();

        return $user instanceof TenantUser && $user->hasPermission('can_manage_inventory');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'in_charge_staff_id' => $this->filled('in_charge_staff_id') ? (int) $this->input('in_charge_staff_id') : null,
            'is_default' => $this->boolean('is_default'),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $storeId = $this->route('store')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique(InventoryStore::class, 'code')->ignore($storeId),
            ],
            'location' => ['nullable', 'string', 'max:180'],
            'in_charge_staff_id' => ['nullable', 'integer', Rule::exists(StaffProfile::class, 'id')],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
