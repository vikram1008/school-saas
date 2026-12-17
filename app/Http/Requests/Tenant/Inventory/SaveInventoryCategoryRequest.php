<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryCategory;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInventoryCategoryRequest extends FormRequest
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
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $categoryId = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique(InventoryCategory::class, 'code')->ignore($categoryId),
            ],
            'item_type' => ['required', Rule::in([InventoryCategory::TYPE_CONSUMABLE, InventoryCategory::TYPE_FIXED_ASSET])],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }
}
