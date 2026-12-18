<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryVendor;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInventoryVendorRequest extends FormRequest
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
            'gst_number' => $this->filled('gst_number') ? Str::upper(trim((string) $this->input('gst_number'))) : null,
            'pan_number' => $this->filled('pan_number') ? Str::upper(trim((string) $this->input('pan_number'))) : null,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $vendorId = $this->route('vendor')?->id;

        return [
            'name' => ['required', 'string', 'max:160'],
            'code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique(InventoryVendor::class, 'code')->ignore($vendorId),
            ],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }
}
