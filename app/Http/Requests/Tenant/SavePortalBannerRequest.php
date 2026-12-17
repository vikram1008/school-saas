<?php

namespace App\Http\Requests\Tenant;

use App\Models\PortalBanner;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePortalBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->guard('tenant')->user();

        return $user instanceof TenantUser && $user->hasPermission('can_manage_banners');
    }

    protected function prepareForValidation(): void
    {
        $category = $this->input('category', PortalBanner::CATEGORY_OCCASION);
        $isPermanent = $category === PortalBanner::CATEGORY_PERMANENT || $this->boolean('is_permanent');

        $this->merge([
            'is_permanent' => $isPermanent,
            'is_published' => $this->boolean('is_published'),
            'is_dismissible' => $category === PortalBanner::CATEGORY_EMERGENCY ? false : $this->boolean('is_dismissible'),
            'start_date' => $this->filled('start_date') ? $this->input('start_date') : null,
            'start_time' => $this->filled('start_time') ? $this->input('start_time') : null,
            'end_date' => $isPermanent || ! $this->filled('end_date') ? null : $this->input('end_date'),
            'end_time' => $isPermanent || ! $this->filled('end_time') ? null : $this->input('end_time'),
            'cta_url' => $this->filled('cta_url') ? trim((string) $this->input('cta_url')) : null,
            'priority' => $this->filled('priority') ? (int) $this->input('priority') : 10,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(PortalBanner::categories()))],
            'title' => ['required', 'string', 'max:255'],
            'title_hi' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'message_hi' => ['nullable', 'string', 'max:2000'],
            'cta_label' => ['nullable', 'string', 'max:100'],
            'cta_label_hi' => ['nullable', 'string', 'max:100'],
            'cta_url' => ['nullable', 'string', 'max:500'],
            'display_mode' => ['required', Rule::in([PortalBanner::DISPLAY_THEME, PortalBanner::DISPLAY_IMAGE])],
            'theme_preset' => ['required', Rule::in(array_keys(PortalBanner::themes()))],
            'icon' => ['nullable', 'string', 'max:60'],
            'banner_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'remove_image' => ['nullable', 'boolean'],
            'portal_audiences' => ['required', 'array', 'min:1'],
            'portal_audiences.*' => ['string', Rule::in(array_keys(PortalBanner::portals()))],
            'target_scope' => ['required', Rule::in(array_keys(PortalBanner::scopes()))],
            'target_class_ids' => ['nullable', 'array'],
            'target_class_ids.*' => ['integer', Rule::exists(SchoolClass::class, 'id')],
            'target_section_ids' => ['nullable', 'array'],
            'target_section_ids.*' => ['integer', Rule::exists(Section::class, 'id')],
            'target_student_ids' => ['nullable', 'array'],
            'target_student_ids.*' => ['integer', Rule::exists(StudentProfile::class, 'id')],
            'target_staff_roles' => ['nullable', 'array'],
            'target_staff_roles.*' => ['string', Rule::in(TenantUser::STAFF_ROLES)],
            'target_staff_ids' => ['nullable', 'array'],
            'target_staff_ids.*' => ['integer', Rule::exists(StaffProfile::class, 'id')],
            'priority' => ['required', 'integer', 'min:0', 'max:100'],
            'is_dismissible' => ['boolean'],
            'is_published' => ['boolean'],
            'is_permanent' => ['boolean'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $scope = $this->input('target_scope');

                if ($scope === PortalBanner::SCOPE_CLASSES && empty($this->input('target_class_ids', []))) {
                    $validator->errors()->add('target_class_ids', __('banners.validation.select_classes'));
                }

                if ($scope === PortalBanner::SCOPE_SECTIONS && empty($this->input('target_section_ids', []))) {
                    $validator->errors()->add('target_section_ids', __('banners.validation.select_sections'));
                }

                if ($scope === PortalBanner::SCOPE_STUDENTS && empty($this->input('target_student_ids', []))) {
                    $validator->errors()->add('target_student_ids', __('banners.validation.select_students'));
                }

                if ($scope === PortalBanner::SCOPE_STAFF_ROLES && empty($this->input('target_staff_roles', []))) {
                    $validator->errors()->add('target_staff_roles', __('banners.validation.select_staff_roles'));
                }

                if ($scope === PortalBanner::SCOPE_STAFF_MEMBERS && empty($this->input('target_staff_ids', []))) {
                    $validator->errors()->add('target_staff_ids', __('banners.validation.select_staff_members'));
                }

                if ($this->input('start_date') && $this->input('end_date')) {
                    $startStr = $this->input('start_date').' '.($this->input('start_time') ?: '00:00');
                    $endStr = $this->input('end_date').' '.($this->input('end_time') ?: '23:59');
                    if ($endStr <= $startStr) {
                        $validator->errors()->add('end_date', __('banners.validation.expiry_after_start'));
                    }
                }

                if ($this->filled('cta_url')) {
                    $url = (string) $this->input('cta_url');
                    if (! str_starts_with($url, '/') && ! filter_var($url, FILTER_VALIDATE_URL)) {
                        $validator->errors()->add('cta_url', __('banners.validation.invalid_cta_url'));
                    }
                }
            },
        ];
    }
}
