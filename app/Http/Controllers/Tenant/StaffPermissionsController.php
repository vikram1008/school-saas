<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StaffPermission;
use App\Models\TenantUser;
use App\Support\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffPermissionsController extends Controller
{
    public function index(): View
    {
        $staffMembers = TenantUser::whereIn('role', TenantUser::STAFF_ROLES)
            ->where('is_active', true)
            ->with('staffPermission')
            ->orderBy('name')
            ->get();

        $currentTenant = function_exists('tenant') ? tenant() : null;
        $availablePermissionKeys = collect(array_keys(StaffPermission::permissionMeta()))
            ->filter(fn (string $key): bool => ModuleRegistry::staffAbilityAllowedFor($currentTenant, $key))
            ->values()
            ->all();

        return view('tenant.staff.permissions.index', compact('staffMembers', 'availablePermissionKeys'));
    }

    public function edit(int $userId): View
    {
        $staffUser = TenantUser::whereIn('role', TenantUser::STAFF_ROLES)
            ->findOrFail($userId);

        $permissions = $staffUser->resolvedPermissions();
        $permissionMeta = StaffPermission::permissionMeta();
        $currentTenant = function_exists('tenant') ? tenant() : null;

        // Only expose permissions whose parent module is enabled for this school
        $grouped = collect($permissionMeta)
            ->filter(fn (array $meta, string $key): bool => ModuleRegistry::staffAbilityAllowedFor($currentTenant, $key))
            ->map(fn (array $meta, string $key): array => array_merge($meta, [
                'key' => $key,
            ]))
            ->groupBy('group');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)->orderBy('order')->get()
            : SchoolClass::orderBy('order')->get();

        return view('tenant.staff.permissions.edit', compact('staffUser', 'permissions', 'grouped', 'classes'));
    }

    public function update(Request $request, int $userId): RedirectResponse
    {
        $staffUser = TenantUser::whereIn('role', TenantUser::STAFF_ROLES)
            ->findOrFail($userId);

        $request->validate([
            'allowed_class_ids' => ['nullable', 'array'],
            'allowed_class_ids.*' => ['integer', Rule::exists(SchoolClass::class, 'id')],
        ]);

        $permissionKeys = array_keys(StaffPermission::permissionMeta());
        $currentTenant = function_exists('tenant') ? tenant() : null;

        // Build data for modules enabled at school level; preserve existing values for disabled modules
        $data = [];
        foreach ($permissionKeys as $key) {
            if (! ModuleRegistry::staffAbilityAllowedFor($currentTenant, $key)) {
                continue;
            }
            $data[$key] = $request->boolean($key);
        }

        $allowedClassIds = array_values(array_unique(array_map('intval', $request->input('allowed_class_ids', []))));
        $data['allowed_class_ids'] = $allowedClassIds !== [] ? $allowedClassIds : null;

        StaffPermission::updateOrCreate(
            ['user_id' => $staffUser->id],
            $data
        );

        return redirect()
            ->route('tenant.staff.permissions.index')
            ->with('success', "Permissions updated for {$staffUser->name}.");
    }

    public function applyDefaults(int $userId): RedirectResponse
    {
        $staffUser = TenantUser::whereIn('role', TenantUser::STAFF_ROLES)
            ->findOrFail($userId);

        StaffPermission::updateOrCreate(
            ['user_id' => $staffUser->id],
            array_merge(
                StaffPermission::defaultsForRole($staffUser->role),
                ['allowed_class_ids' => null]
            )
        );

        return redirect()
            ->route('tenant.staff.permissions.edit', $userId)
            ->with('success', "Default permissions applied for {$staffUser->name}.");
    }
}
