<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;

class RecordIssueReturnRequest extends FormRequest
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
            'return_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.returned_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.damaged_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.lost_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.return_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
