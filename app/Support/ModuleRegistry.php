<?php

namespace App\Support;

use App\Models\Tenant;

class ModuleRegistry
{
    /**
     * Staff permission ability keys mapped to their parent school modules.
     * An empty list means the ability belongs to the Core platform.
     *
     * @var array<string, list<string>>
     */
    private const STAFF_PERMISSION_MODULES = [
        'can_mark_student_attendance' => ['student_attendance'],
        'can_mark_staff_attendance' => ['staff_attendance'],
        'can_view_attendance_reports' => ['student_attendance'],
        'can_view_staff_attendance_reports' => ['staff_attendance'],
        'can_enter_marks' => ['exams_results'],
        'can_view_exams' => ['exams_results'],
        'can_manage_exams' => ['exams_results'],
        'can_view_report_cards' => ['exams_results'],
        'can_manage_timetable' => ['timetable'],
        'can_view_timetable' => ['timetable'],
        'can_view_homework' => ['homework'],
        'can_manage_homework' => ['homework'],
        'can_post_notices' => ['notices'],
        'can_view_notices' => ['notices'],
        'can_view_calendar' => ['school_calendar'],
        'can_manage_calendar' => ['school_calendar'],
        'can_manage_banners' => ['portal_banners'],
        'can_collect_fees' => ['fees'],
        'can_waive_fees' => ['fees'],
        'can_view_fee_reports' => ['fees'],
        'can_manage_fee_setup' => ['fees'],
        'can_view_payroll' => ['payroll'],
        'can_manage_payroll' => ['payroll'],
        'can_view_students' => [],
        'can_view_student_contact_info' => [],
        'can_view_all_classes' => [],
        'can_manage_students' => [],
        'can_promote_students' => ['student_promotion'],
        'can_manage_transfer_certificates' => ['transfer_certificates'],
        'can_generate_id_cards' => ['id_cards'],
        'can_view_staff' => [],
        'can_view_staff_sensitive_info' => [],
        'can_view_parents' => [],
        'can_manage_parents' => [],
        'can_manage_library' => ['library'],
        'can_view_inventory' => ['inventory'],
        'can_manage_inventory' => ['inventory'],
        'can_view_transport' => ['transport'],
        'can_manage_transport' => ['transport'],
        'can_approve_student_leave' => ['leave'],
    ];

    /**
     * Core platform feature metadata (always enabled).
     *
     * @return array<string, array{label: string, description: string, icon: string, category: string}>
     */
    public static function core(): array
    {
        return config('modules.core', []);
    }

    /**
     * All configurable school modules.
     *
     * @return array<string, array{label: string, description: string, icon: string, color: string, category: string, default_enabled: bool}>
     */
    public static function all(): array
    {
        return config('modules.modules', []);
    }

    /**
     * All configurable module keys in display order.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * Configurable modules grouped by category, preserving module keys.
     *
     * @return array<string, array<string, array{label: string, description: string, icon: string, color: string, category: string, default_enabled: bool}>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::all() as $key => $meta) {
            $category = $meta['category'] ?? 'General';
            $groups[$category][$key] = $meta;
        }

        return $groups;
    }

    /**
     * Default enabled/disabled map for all configurable modules.
     *
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::all() as $key => $meta) {
            $defaults[$key] = (bool) ($meta['default_enabled'] ?? true);
        }

        return $defaults;
    }

    /**
     * Metadata for a single module key.
     *
     * @return array{label: string, description: string, icon: string, color: string, category: string, default_enabled: bool}|null
     */
    public static function meta(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Human-readable label for a module key.
     */
    public static function label(string $key): string
    {
        return self::meta($key)['label'] ?? ucfirst(str_replace('_', ' ', $key));
    }

    /**
     * Normalize a stored or submitted module map against known module keys.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, bool>
     */
    public static function resolve(?array $stored): array
    {
        $defaults = self::defaults();

        if (! is_array($stored)) {
            return $defaults;
        }

        $resolved = [];
        foreach ($defaults as $key => $default) {
            $resolved[$key] = array_key_exists($key, $stored)
                ? (bool) $stored[$key]
                : $default;
        }

        return $resolved;
    }

    /**
     * Build a normalized boolean map from checkbox form input.
     *
     * @param  array<string, mixed>  $submitted
     * @return array<string, bool>
     */
    public static function fromFormInput(array $submitted): array
    {
        $normalized = [];

        foreach (self::keys() as $key) {
            $normalized[$key] = filter_var($submitted[$key] ?? false, FILTER_VALIDATE_BOOL);
        }

        return $normalized;
    }

    /**
     * Check whether a single module is enabled for the given tenant.
     * When tenancy is not initialized ($tenant === null), falls back to default config.
     */
    public static function isEnabledFor(?Tenant $tenant, string $module): bool
    {
        if (array_key_exists($module, self::core())) {
            return true;
        }

        $meta = self::meta($module);
        if ($meta === null) {
            return false;
        }

        if ($tenant === null) {
            return (bool) ($meta['default_enabled'] ?? true);
        }

        $stored = $tenant->enabled_modules;
        if (is_array($stored) && array_key_exists($module, $stored)) {
            return (bool) $stored[$module];
        }

        return (bool) ($meta['default_enabled'] ?? true);
    }

    /**
     * Check whether at least one of the provided modules is enabled for the given tenant.
     */
    public static function anyEnabledFor(?Tenant $tenant, string ...$modules): bool
    {
        foreach ($modules as $module) {
            if (self::isEnabledFor($tenant, $module)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the school module keys required for a StaffPermission ability.
     *
     * @return list<string>
     */
    public static function modulesForStaffAbility(string $ability): array
    {
        return self::STAFF_PERMISSION_MODULES[$ability] ?? [];
    }

    /**
     * Check whether a StaffPermission ability is permitted at the school module level.
     */
    public static function staffAbilityAllowedFor(?Tenant $tenant, string $ability): bool
    {
        $requiredModules = self::modulesForStaffAbility($ability);

        if ($requiredModules === []) {
            return true;
        }

        return self::anyEnabledFor($tenant, ...$requiredModules);
    }
}
