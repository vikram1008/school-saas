<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\StaffPermission;
use App\Models\TenantUser;
use App\Support\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('tenant.staff.permissions.edit', compact('staffUser', 'permissions', 'grouped'));
    }

    public function update(Request $request, int $userId): RedirectResponse
    {
        $staffUser = TenantUser::whereIn('role', TenantUser::STAFF_ROLES)
            ->findOrFail($userId);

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
            StaffPermission::defaultsForRole($staffUser->role)
        );

        return redirect()
            ->route('tenant.staff.permissions.edit', $userId)
            ->with('success', "Default permissions applied for {$staffUser->name}.");
    }
}
