<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Services\InventoryAnalyticsService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryDashboardController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected InventoryAnalyticsService $analyticsService,
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $filters = $this->analyticsService->resolveFilters($request->all());
        $dashboard = $this->analyticsService->buildDashboard($filters);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($dashboard);
        }

        return view('tenant.inventory.dashboard', [
            'filters' => $filters,
            'dashboard' => $dashboard,
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function metricsData(Request $request): JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $filters = $this->analyticsService->resolveFilters($request->all());

        return response()->json($this->analyticsService->buildDashboard($filters));
    }

    public function seedStarter(): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        $result = $this->inventoryService->seedStarterCatalog();

        return back()->with('success', __('inventory.messages.starter_seeded', $result));
    }
}
