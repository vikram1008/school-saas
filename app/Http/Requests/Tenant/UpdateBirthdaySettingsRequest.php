<?php

namespace App\Http\Requests\Tenant;

use App\Models\PortalBanner;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBirthdaySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->guard('tenant')->user();

        return $user instanceof TenantUser && $user->hasPermission('can_manage_banners');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'student_birthday_enabled' => $this->boolean('student_birthday_enabled'),
            'parent_child_birthday_enabled' => $this->boolean('parent_child_birthday_enabled'),
            'staff_birthday_enabled' => $this->boolean('staff_birthday_enabled'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_birthday_enabled' => ['boolean'],
            'parent_child_birthday_enabled' => ['boolean'],
            'staff_birthday_enabled' => ['boolean'],
            'student_birthday_title' => ['nullable', 'string', 'max:255'],
            'student_birthday_title_hi' => ['nullable', 'string', 'max:255'],
            'student_birthday_message' => ['nullable', 'string', 'max:1000'],
            'student_birthday_message_hi' => ['nullable', 'string', 'max:1000'],
            'staff_birthday_title' => ['nullable', 'string', 'max:255'],
            'staff_birthday_title_hi' => ['nullable', 'string', 'max:255'],
            'staff_birthday_message' => ['nullable', 'string', 'max:1000'],
            'staff_birthday_message_hi' => ['nullable', 'string', 'max:1000'],
            'birthday_theme' => ['required', Rule::in(array_keys(PortalBanner::themes()))],
        ];
    }
}
