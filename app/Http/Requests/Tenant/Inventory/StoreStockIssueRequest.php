<?php

namespace App\Http\Requests\Tenant\Inventory;

use App\Models\InventoryIssue;
use App\Models\InventoryItem;
use App\Models\InventoryStore;
use App\Models\SchoolClass;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockIssueRequest extends FormRequest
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
            'store_id' => ['required', 'integer', Rule::exists(InventoryStore::class, 'id')],
            'issue_date' => ['required', 'date'],
            'issue_type' => ['required', Rule::in([InventoryIssue::TYPE_CONSUMED, InventoryIssue::TYPE_RETURNABLE])],
            'recipient_type' => [
                'required',
                Rule::in([
                    InventoryIssue::RECIPIENT_STAFF,
                    InventoryIssue::RECIPIENT_DEPARTMENT,
                    InventoryIssue::RECIPIENT_CLASS,
                    InventoryIssue::RECIPIENT_OTHER,
                ]),
            ],
            'staff_id' => ['required_if:recipient_type,staff', 'nullable', 'integer', Rule::exists(StaffProfile::class, 'id')],
            'class_id' => ['required_if:recipient_type,class', 'nullable', 'integer', Rule::exists(SchoolClass::class, 'id')],
            'department_name' => ['required_if:recipient_type,department', 'nullable', 'string', 'max:120'],
            'recipient_name' => ['required_if:recipient_type,other', 'nullable', 'string', 'max:150'],
            'expected_return_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', Rule::exists(InventoryItem::class, 'id')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
