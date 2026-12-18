<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TransportAllocation;
use App\Models\TransportFuelLog;
use App\Models\TransportMaintenanceLog;
use App\Models\TransportRoute;
use App\Models\TransportStaff;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use App\Services\ActivityLogger;
use App\Services\StaffAccessScope;
use App\Services\TransportService;
use App\Support\ModuleRegistry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransportController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected TransportService $transportService) {}

    public function dashboard(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $activeYear = AcademicYear::active();
        $currentTenant = function_exists('tenant') ? tenant() : null;
        $hasFeesModule = ModuleRegistry::isEnabledFor($currentTenant, 'fees');
        $transportFeeHead = $this->transportService->resolveTransportFeeHead();

        $vehicles = TransportVehicle::orderBy('vehicle_code')->get();
        $routes = TransportRoute::with(['vehicle', 'driver', 'attendant', 'stops'])
            ->withCount([
                'activeAllocations as active_riders_count' => function ($q) use ($activeYear): void {
                    if ($activeYear) {
                        $q->where('academic_year_id', $activeYear->id);
                    }
                },
            ])
            ->orderBy('route_code')
            ->get();

        $totalCapacity = (int) $routes->where('status', TransportRoute::STATUS_ACTIVE)
            ->sum(fn (TransportRoute $r): int => (int) ($r->vehicle?->seating_capacity ?? 0));

        $activeRidersQuery = TransportAllocation::where('status', TransportAllocation::STATUS_ACTIVE)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        $totalRiders = (clone $activeRidersQuery)->count();
        $studentRiders = (clone $activeRidersQuery)->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)->count();
        $staffRiders = (clone $activeRidersQuery)->where('passenger_type', TransportAllocation::PASSENGER_STAFF)->count();
        $expectedMonthlyRevenue = (float) (clone $activeRidersQuery)->sum('monthly_fee');

        $monthStart = today()->startOfMonth()->toDateString();
        $monthEnd = today()->endOfMonth()->toDateString();
        $monthFuelCost = (float) TransportFuelLog::whereBetween('log_date', [$monthStart, $monthEnd])->sum('total_cost');
        $monthMaintCost = (float) TransportMaintenanceLog::whereBetween('service_date', [$monthStart, $monthEnd])->sum('cost');

        $compliance = $this->transportService->complianceAlerts(30);

        $recentAllocations = TransportAllocation::with(['student.class', 'student.section', 'staff', 'route', 'pickupStop'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $stats = [
            'total_vehicles' => $vehicles->count(),
            'active_vehicles' => $vehicles->where('status', TransportVehicle::STATUS_ACTIVE)->count(),
            'maintenance_vehicles' => $vehicles->where('status', TransportVehicle::STATUS_MAINTENANCE)->count(),
            'total_routes' => $routes->count(),
            'active_routes' => $routes->where('status', TransportRoute::STATUS_ACTIVE)->count(),
            'total_crew' => TransportStaff::where('status', TransportStaff::STATUS_ACTIVE)->count(),
            'total_riders' => $totalRiders,
            'student_riders' => $studentRiders,
            'staff_riders' => $staffRiders,
            'total_capacity' => $totalCapacity,
            'utilization_pct' => $totalCapacity > 0 ? round(min(100, ($totalRiders / $totalCapacity) * 100), 1) : 0.0,
            'expected_monthly_revenue' => $expectedMonthlyRevenue,
            'month_operating_cost' => round($monthFuelCost + $monthMaintCost, 2),
            'compliance_alerts' => $compliance['total_alerts'],
            'expired_alerts' => $compliance['expired_count'],
        ];

        return view('tenant.transport.dashboard', [
            'activeYear' => $activeYear,
            'stats' => $stats,
            'routes' => $routes,
            'compliance' => $compliance,
            'recentAllocations' => $recentAllocations,
            'hasFeesModule' => $hasFeesModule,
            'transportFeeHead' => $transportFeeHead,
            'canManage' => $user->hasPermission('can_manage_transport'),
        ]);
    }

    // ── FLEET / VEHICLES ───────────────────────────────────────────

    public function vehicles(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $status = (string) $request->input('status', '');
        $type = (string) $request->input('vehicle_type', '');

        $vehicles = TransportVehicle::withCount(['routes', 'fuelLogs', 'maintenanceLogs'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($type !== '', fn ($q) => $q->where('vehicle_type', $type))
            ->orderBy('vehicle_code')
            ->get();

        $compliance = $this->transportService->complianceAlerts(30);

        return view('tenant.transport.vehicles', [
            'vehicles' => $vehicles,
            'nextVehicleCode' => TransportVehicle::nextVehicleCode(),
            'vehicleTypes' => TransportVehicle::typeLabels(),
            'fuelTypes' => TransportVehicle::fuelTypeLabels(),
            'statusMeta' => TransportVehicle::statusMeta(),
            'compliance' => $compliance,
            'filters' => compact('status', 'type'),
            'canManage' => $user->hasPermission('can_manage_transport'),
        ]);
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateVehicle($request);
        $vehicle = TransportVehicle::create($validated);

        ActivityLogger::log(
            action: 'transport_vehicle_created',
            description: "Added transport vehicle {$vehicle->vehicle_code} ({$vehicle->registration_number})",
            subject: $vehicle
        );

        return redirect()
            ->route('tenant.transport.vehicles')
            ->with('success', __('transport.messages.vehicle_created'));
    }

    public function updateVehicle(Request $request, TransportVehicle $vehicle): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateVehicle($request, $vehicle->id);
        $vehicle->update($validated);

        ActivityLogger::log(
            action: 'transport_vehicle_updated',
            description: "Updated transport vehicle {$vehicle->vehicle_code} ({$vehicle->registration_number})",
            subject: $vehicle
        );

        return redirect()
            ->route('tenant.transport.vehicles')
            ->with('success', __('transport.messages.vehicle_updated'));
    }

    public function destroyVehicle(TransportVehicle $vehicle): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        if ($vehicle->activeRoutes()->exists()) {
            return back()->withErrors(['error' => __('transport.messages.vehicle_in_use')]);
        }

        ActivityLogger::log(
            action: 'transport_vehicle_deleted',
            description: "Removed transport vehicle {$vehicle->vehicle_code} ({$vehicle->registration_number})",
            subject: $vehicle
        );

        $vehicle->delete();

        return redirect()
            ->route('tenant.transport.vehicles')
            ->with('success', __('transport.messages.vehicle_deleted'));
    }

    // ── DRIVERS & ATTENDANTS / CREW ────────────────────────────────

    public function staff(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $role = (string) $request->input('role', '');
        $status = (string) $request->input('status', '');

        $crew = TransportStaff::with(['staffProfile'])
            ->withCount(['driverRoutes', 'attendantRoutes'])
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $schoolStaff = StaffProfile::whereIn('status', ['active', 'on_leave'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'first_name_hi', 'last_name', 'last_name_hi', 'phone', 'designation', 'id_proof_type', 'id_proof_number']);

        return view('tenant.transport.staff', [
            'crew' => $crew,
            'schoolStaff' => $schoolStaff,
            'roleLabels' => TransportStaff::roleLabels(),
            'statusMeta' => TransportStaff::statusMeta(),
            'filters' => compact('role', 'status'),
            'canManage' => $user->hasPermission('can_manage_transport'),
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateTransportStaff($request);
        $member = TransportStaff::create($validated);

        ActivityLogger::log(
            action: 'transport_staff_created',
            description: "Added transport {$member->role} {$member->name}",
            subject: $member
        );

        return redirect()
            ->route('tenant.transport.staff')
            ->with('success', __('transport.messages.staff_created'));
    }

    public function updateStaff(Request $request, TransportStaff $staffMember): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateTransportStaff($request);
        $staffMember->update($validated);

        ActivityLogger::log(
            action: 'transport_staff_updated',
            description: "Updated transport {$staffMember->role} {$staffMember->name}",
            subject: $staffMember
        );

        return redirect()
            ->route('tenant.transport.staff')
            ->with('success', __('transport.messages.staff_updated'));
    }

    public function destroyStaff(TransportStaff $staffMember): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        if ($staffMember->driverRoutes()->exists() || $staffMember->attendantRoutes()->exists()) {
            return back()->withErrors(['error' => __('transport.messages.staff_in_use')]);
        }

        ActivityLogger::log(
            action: 'transport_staff_deleted',
            description: "Removed transport crew member {$staffMember->name}",
            subject: $staffMember
        );

        $staffMember->delete();

        return redirect()
            ->route('tenant.transport.staff')
            ->with('success', __('transport.messages.staff_deleted'));
    }

    // ── ROUTES & STOPS ─────────────────────────────────────────────

    public function routes(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $activeYear = AcademicYear::active();

        $routes = TransportRoute::with(['vehicle', 'driver', 'attendant', 'stops'])
            ->withCount([
                'stops',
                'activeAllocations as active_riders_count' => function ($q) use ($activeYear): void {
                    if ($activeYear) {
                        $q->where('academic_year_id', $activeYear->id);
                    }
                },
            ])
            ->orderBy('route_code')
            ->get();

        $vehicles = TransportVehicle::where('status', '!=', TransportVehicle::STATUS_RETIRED)
            ->orderBy('vehicle_code')
            ->get();
        $drivers = TransportStaff::where('role', TransportStaff::ROLE_DRIVER)
            ->where('status', TransportStaff::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();
        $attendants = TransportStaff::whereIn('role', [TransportStaff::ROLE_ATTENDANT, TransportStaff::ROLE_SUPERVISOR])
            ->where('status', TransportStaff::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        return view('tenant.transport.routes', [
            'routes' => $routes,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'attendants' => $attendants,
            'activeYear' => $activeYear,
            'nextRouteCode' => TransportRoute::nextRouteCode(),
            'statusMeta' => TransportRoute::statusMeta(),
            'canManage' => $user->hasPermission('can_manage_transport'),
        ]);
    }

    public function showRoute(TransportRoute $route): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $activeYear = AcademicYear::active();
        $route->load([
            'vehicle',
            'driver',
            'attendant',
            'stops',
            'activeAllocations' => function ($q) use ($activeYear): void {
                $q->with(['student.class', 'student.section', 'student.familyDetail', 'staff', 'pickupStop', 'dropStop'])
                    ->when($activeYear, fn ($sq) => $sq->where('academic_year_id', $activeYear->id))
                    ->orderBy('passenger_type')
                    ->orderBy('seat_number');
            },
        ]);

        $canViewContactInfo = app(StaffAccessScope::class)->canViewStudentContactInfo($user);

        return view('tenant.transport.route-show', [
            'route' => $route,
            'activeYear' => $activeYear,
            'canManage' => $user->hasPermission('can_manage_transport'),
            'canViewContactInfo' => $canViewContactInfo,
        ]);
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateRoute($request);
        $route = TransportRoute::create($validated);

        ActivityLogger::log(
            action: 'transport_route_created',
            description: "Created transport route {$route->route_code} ({$route->name})",
            subject: $route
        );

        return redirect()
            ->route('tenant.transport.routes.show', $route)
            ->with('success', __('transport.messages.route_created'));
    }

    public function updateRoute(Request $request, TransportRoute $route): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateRoute($request, $route->id);
        $route->update($validated);

        ActivityLogger::log(
            action: 'transport_route_updated',
            description: "Updated transport route {$route->route_code} ({$route->name})",
            subject: $route
        );

        return back()->with('success', __('transport.messages.route_updated'));
    }

    public function destroyRoute(TransportRoute $route): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        if ($route->activeAllocations()->exists()) {
            return back()->withErrors(['error' => __('transport.messages.route_in_use')]);
        }

        ActivityLogger::log(
            action: 'transport_route_deleted',
            description: "Deleted transport route {$route->route_code} ({$route->name})",
            subject: $route
        );

        $route->delete();

        return redirect()
            ->route('tenant.transport.routes')
            ->with('success', __('transport.messages.route_deleted'));
    }

    public function storeStop(Request $request, TransportRoute $route): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateStop($request, $route);
        $stop = $route->stops()->create($validated);

        ActivityLogger::log(
            action: 'transport_stop_created',
            description: "Added stop {$stop->name} to route {$route->route_code}",
            subject: $stop
        );

        return redirect()
            ->route('tenant.transport.routes.show', $route)
            ->with('success', __('transport.messages.stop_created'));
    }

    public function updateStop(Request $request, TransportStop $stop): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $this->validateStop($request, $stop->route);
        $stop->update($validated);

        return redirect()
            ->route('tenant.transport.routes.show', $stop->transport_route_id)
            ->with('success', __('transport.messages.stop_updated'));
    }

    public function destroyStop(TransportStop $stop): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $hasActive = TransportAllocation::where('status', TransportAllocation::STATUS_ACTIVE)
            ->where(function ($q) use ($stop): void {
                $q->where('pickup_stop_id', $stop->id)->orWhere('drop_stop_id', $stop->id);
            })
            ->exists();

        if ($hasActive) {
            return back()->withErrors(['error' => __('transport.messages.stop_in_use')]);
        }

        $routeId = $stop->transport_route_id;
        $stop->delete();

        return redirect()
            ->route('tenant.transport.routes.show', $routeId)
            ->with('success', __('transport.messages.stop_deleted'));
    }

    // ── ALLOCATIONS & BUS PASSES ───────────────────────────────────

    public function allocations(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $yearId = $request->filled('academic_year_id')
            ? ($request->input('academic_year_id') === 'all' ? null : (int) $request->input('academic_year_id'))
            : $activeYear?->id;

        $routeId = $request->integer('route_id') ?: null;
        $passengerType = (string) $request->input('passenger_type', '');
        $status = (string) $request->input('status', 'active');
        $classId = $request->integer('class_id') ?: null;

        $allocations = TransportAllocation::with([
            'academicYear',
            'student.class',
            'student.section',
            'staff',
            'route.vehicle',
            'pickupStop',
            'dropStop',
        ])
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($routeId, fn ($q) => $q->where('transport_route_id', $routeId))
            ->when($passengerType !== '', fn ($q) => $q->where('passenger_type', $passengerType))
            ->when($status !== '' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($classId, function ($q) use ($classId): void {
                $q->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
                    ->whereHas('student', fn ($sq) => $sq->where('class_id', $classId));
            })
            ->orderByDesc('id')
            ->get();

        $routes = TransportRoute::with(['vehicle', 'stops'])
            ->withCount([
                'activeAllocations as active_riders_count' => function ($q) use ($activeYear): void {
                    if ($activeYear) {
                        $q->where('academic_year_id', $activeYear->id);
                    }
                },
            ])
            ->orderBy('route_code')
            ->get();

        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)->orderBy('order')->get()
            : SchoolClass::orderBy('order')->get();

        $currentTenant = function_exists('tenant') ? tenant() : null;
        $hasFeesModule = ModuleRegistry::isEnabledFor($currentTenant, 'fees');
        $transportFeeHead = $this->transportService->resolveTransportFeeHead();

        return view('tenant.transport.allocations', [
            'allocations' => $allocations,
            'routes' => $routes,
            'classes' => $classes,
            'activeYear' => $activeYear,
            'academicYears' => $academicYears,
            'selectedYearId' => $request->input('academic_year_id', $activeYear?->id),
            'filters' => compact('routeId', 'passengerType', 'status', 'classId'),
            'tripTypes' => TransportAllocation::tripTypeLabels(),
            'statusMeta' => TransportAllocation::statusMeta(),
            'hasFeesModule' => $hasFeesModule,
            'transportFeeHead' => $transportFeeHead,
            'canManage' => $user->hasPermission('can_manage_transport'),
        ]);
    }

    public function storeAllocation(Request $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_transport');

        $validated = $request->validate([
            'academic_year_id' => ['nullable', Rule::exists(AcademicYear::class, 'id')],
            'passenger_type' => ['required', Rule::in([TransportAllocation::PASSENGER_STUDENT, TransportAllocation::PASSENGER_STAFF])],
            'student_profile_id' => ['required_if:passenger_type,'.TransportAllocation::PASSENGER_STUDENT, 'nullable', Rule::exists(StudentProfile::class, 'id')],
            'staff_profile_id' => ['required_if:passenger_type,'.TransportAllocation::PASSENGER_STAFF, 'nullable', Rule::exists(StaffProfile::class, 'id')],
            'transport_route_id' => ['required', Rule::exists(TransportRoute::class, 'id')],
            'pickup_stop_id' => ['nullable', Rule::exists(TransportStop::class, 'id')],
            'drop_stop_id' => ['nullable', Rule::exists(TransportStop::class, 'id')],
            'trip_type' => ['required', Rule::in(array_keys(TransportAllocation::tripTypeLabels()))],
            'seat_number' => ['nullable', 'string', 'max:20'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'sync_fee_head' => ['nullable', 'boolean'],
            'allow_over_capacity' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['sync_fee_head'] = $request->boolean('sync_fee_head', $validated['passenger_type'] === TransportAllocation::PASSENGER_STUDENT);

        $allocation = $this->transportService->assignPassenger(
            $validated,
            $user,
            $request->boolean('allow_over_capacity')
        );

        ActivityLogger::log(
            action: 'transport_allocation_created',
            description: "Assigned {$allocation->passengerName()} ({$allocation->pass_number}) to route {$allocation->route?->route_code}",
            subject: $allocation
        );

        return redirect()
            ->route('tenant.transport.allocations')
            ->with('success', __('transport.messages.allocation_created', ['pass' => $allocation->pass_number]));
    }

    public function updateAllocation(Request $request, TransportAllocation $allocation): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_transport');

        $validated = $request->validate([
            'transport_route_id' => ['required', Rule::exists(TransportRoute::class, 'id')],
            'pickup_stop_id' => ['nullable', Rule::exists(TransportStop::class, 'id')],
            'drop_stop_id' => ['nullable', Rule::exists(TransportStop::class, 'id')],
            'trip_type' => ['required', Rule::in(array_keys(TransportAllocation::tripTypeLabels()))],
            'seat_number' => ['nullable', 'string', 'max:20'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'sync_fee_head' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(TransportAllocation::statusMeta()))],
            'allow_over_capacity' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['sync_fee_head'] = $request->boolean('sync_fee_head');

        $updated = $this->transportService->updateAllocation(
            $allocation,
            $validated,
            $user,
            $request->boolean('allow_over_capacity')
        );

        ActivityLogger::log(
            action: 'transport_allocation_updated',
            description: "Updated transport allocation {$updated->pass_number} ({$updated->passengerName()})",
            subject: $updated
        );

        return redirect()
            ->route('tenant.transport.allocations')
            ->with('success', __('transport.messages.allocation_updated'));
    }

    public function destroyAllocation(TransportAllocation $allocation): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        DB::connection('tenant')->transaction(function () use ($allocation): void {
            $allocation->update(['status' => TransportAllocation::STATUS_CANCELLED]);
            $this->transportService->syncStudentTransportFeeOverride($allocation->fresh('route'));
            $allocation->delete();
        });

        ActivityLogger::log(
            action: 'transport_allocation_removed',
            description: "Removed transport allocation {$allocation->pass_number} ({$allocation->passengerName()})",
            subject: $allocation
        );

        return redirect()
            ->route('tenant.transport.allocations')
            ->with('success', __('transport.messages.allocation_deleted'));
    }

    public function generateFeeDemands(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $validated = $request->validate([
            'billing_month' => ['required', 'date'],
            'route_id' => ['nullable', Rule::exists(TransportRoute::class, 'id')],
            'due_day' => ['nullable', 'integer', 'min:1', 'max:28'],
        ]);

        $targetMonth = Carbon::parse($validated['billing_month'])->startOfMonth();
        $result = $this->transportService->generateTransportFeeDemands(
            targetMonth: $targetMonth,
            routeId: ! empty($validated['route_id']) ? (int) $validated['route_id'] : null,
            dueDay: (int) ($validated['due_day'] ?? 10)
        );

        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }

        ActivityLogger::log(
            action: 'transport_fee_demands_generated',
            description: "Generated {$result['generated']} transport fee demands for {$result['period_label']}",
            properties: $result
        );

        return back()->with(
            'success',
            __('transport.messages.fee_demands_generated', [
                'generated' => $result['generated'],
                'skipped' => $result['skipped'],
                'period' => $result['period_label'],
            ])
        );
    }

    // ── AJAX HELPERS ───────────────────────────────────────────────

    public function searchPassengers(Request $request): JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $type = (string) $request->input('type', TransportAllocation::PASSENGER_STUDENT);
        $q = trim((string) $request->input('q', ''));
        $activeYearId = AcademicYear::active()?->id;

        if ($type === TransportAllocation::PASSENGER_STAFF) {
            $assignedStaffIds = TransportAllocation::where('passenger_type', TransportAllocation::PASSENGER_STAFF)
                ->where('status', TransportAllocation::STATUS_ACTIVE)
                ->when($activeYearId, fn ($sq) => $sq->where('academic_year_id', $activeYearId))
                ->pluck('staff_profile_id')
                ->filter()
                ->all();

            $staff = StaffProfile::whereIn('status', ['active', 'on_leave'])
                ->whereNotIn('id', $assignedStaffIds)
                ->when($q !== '', function ($query) use ($q): void {
                    $query->where(function ($sub) use ($q): void {
                        $sub->where('first_name', 'like', "%{$q}%")
                            ->orWhere('last_name', 'like', "%{$q}%")
                            ->orWhere('employee_code', 'like', "%{$q}%");
                    });
                })
                ->orderBy('first_name')
                ->limit(25)
                ->get()
                ->map(fn (StaffProfile $s): array => [
                    'id' => $s->id,
                    'name' => $s->full_name,
                    'subtitle' => trim(($s->employee_code ?: 'Staff').($s->designation ? ' · '.$s->designation : '')),
                    'text' => $s->full_name.' ['.$s->employee_code.']'.($s->designation ? ' — '.$s->designation : ''),
                ]);

            return response()->json(['results' => $staff]);
        }

        $assignedStudentIds = TransportAllocation::where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->when($activeYearId, fn ($sq) => $sq->where('academic_year_id', $activeYearId))
            ->pluck('student_profile_id')
            ->filter()
            ->all();

        $students = StudentProfile::with(['class', 'section', 'familyDetail'])
            ->where('status', 'active')
            ->whereNotIn('id', $assignedStudentIds)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('admission_number', 'like', "%{$q}%")
                        ->orWhereHas('familyDetail', fn ($fq) => $fq->where('father_name', 'like', "%{$q}%"));
                });
            })
            ->orderBy('first_name')
            ->limit(25)
            ->get()
            ->map(function (StudentProfile $s): array {
                $fatherName = trim((string) ($s->familyDetail?->father_name ?? ''));
                $fatherPart = $fatherName !== '' ? 'S/o / D/o: '.$fatherName : 'Father: —';

                return [
                    'id' => $s->id,
                    'name' => $s->full_name,
                    'father_name' => $fatherName,
                    'class_section' => $s->class_section,
                    'subtitle' => $fatherPart.' · '.$s->class_section,
                    'text' => $s->full_name.' ('.$fatherPart.') — '.$s->class_section,
                ];
            });

        return response()->json(['results' => $students]);
    }

    public function routeStops(TransportRoute $route): JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $stops = $route->activeStops()
            ->get(['id', 'name', 'name_hi', 'pickup_time', 'drop_time', 'monthly_fee', 'sort_order'])
            ->map(fn (TransportStop $stop): array => [
                'id' => $stop->id,
                'name' => $stop->displayName(),
                'pickup_time' => $stop->pickup_time,
                'drop_time' => $stop->drop_time,
                'monthly_fee' => (float) ($stop->monthly_fee > 0 ? $stop->monthly_fee : $route->default_monthly_fee),
            ]);

        return response()->json([
            'route_id' => $route->id,
            'default_monthly_fee' => (float) $route->default_monthly_fee,
            'capacity' => (int) ($route->vehicle?->seating_capacity ?? 0),
            'occupied' => $route->occupiedSeatsCount(AcademicYear::active()?->id),
            'stops' => $stops,
        ]);
    }

    // ── PRINT VIEWS (MANIFEST & BUS PASS) ──────────────────────────

    public function printManifest(TransportRoute $route): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $activeYear = AcademicYear::active();
        $route->load([
            'vehicle',
            'driver',
            'attendant',
            'stops',
            'activeAllocations' => function ($q) use ($activeYear): void {
                $q->with(['student.class', 'student.section', 'student.familyDetail', 'staff', 'pickupStop', 'dropStop'])
                    ->when($activeYear, fn ($sq) => $sq->where('academic_year_id', $activeYear->id))
                    ->orderBy('passenger_type')
                    ->orderBy('seat_number');
            },
        ]);

        return view('tenant.transport.manifest-print', [
            'route' => $route,
            'activeYear' => $activeYear,
            'canViewContactInfo' => app(StaffAccessScope::class)->canViewStudentContactInfo($user),
        ]);
    }

    public function printBusPass(TransportAllocation $allocation): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $allocation->load([
            'academicYear',
            'student.class',
            'student.section',
            'student.familyDetail',
            'staff',
            'route.vehicle',
            'route.driver',
            'route.attendant',
            'route.stops',
            'pickupStop',
            'dropStop',
        ]);

        return view('tenant.transport.pass-print', [
            'allocation' => $allocation,
        ]);
    }

    // ── FUEL & MAINTENANCE LOGS ────────────────────────────────────

    public function logs(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_transport', 'can_manage_transport');

        $vehicleId = $request->integer('vehicle_id') ?: null;
        $fromDate = $request->filled('from_date') ? Carbon::parse($request->input('from_date'))->toDateString() : null;
        $toDate = $request->filled('to_date') ? Carbon::parse($request->input('to_date'))->toDateString() : null;
        $tab = in_array($request->input('tab'), ['fuel', 'maintenance'], true) ? (string) $request->input('tab') : 'fuel';

        $vehicles = TransportVehicle::orderBy('vehicle_code')->get();

        $fuelLogs = TransportFuelLog::with(['vehicle', 'recordedBy'])
            ->when($vehicleId, fn ($q) => $q->where('transport_vehicle_id', $vehicleId))
            ->when($fromDate, fn ($q) => $q->whereDate('log_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('log_date', '<=', $toDate))
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->get();

        $maintenanceLogs = TransportMaintenanceLog::with(['vehicle', 'recordedBy'])
            ->when($vehicleId, fn ($q) => $q->where('transport_vehicle_id', $vehicleId))
            ->when($fromDate, fn ($q) => $q->whereDate('service_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('service_date', '<=', $toDate))
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->get();

        return view('tenant.transport.logs', [
            'tab' => $tab,
            'vehicles' => $vehicles,
            'fuelLogs' => $fuelLogs,
            'maintenanceLogs' => $maintenanceLogs,
            'categories' => TransportMaintenanceLog::categoryLabels(),
            'maintStatusMeta' => TransportMaintenanceLog::statusMeta(),
            'fuelTypes' => TransportVehicle::fuelTypeLabels(),
            'filters' => compact('vehicleId', 'fromDate', 'toDate'),
            'canManage' => $user->hasPermission('can_manage_transport'),
        ]);
    }

    public function storeFuelLog(Request $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_transport');

        $validated = $request->validate([
            'transport_vehicle_id' => ['required', Rule::exists(TransportVehicle::class, 'id')],
            'log_date' => ['required', 'date'],
            'fuel_type' => ['required', Rule::in(array_keys(TransportVehicle::fuelTypeLabels()))],
            'quantity_liters' => ['required', 'numeric', 'min:0.1'],
            'rate_per_liter' => ['required', 'numeric', 'min:0.1'],
            'total_cost' => ['nullable', 'numeric', 'min:0'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'distance_covered_km' => ['nullable', 'integer', 'min:0'],
            'fuel_station' => ['nullable', 'string', 'max:140'],
            'receipt_number' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $log = $this->transportService->recordFuelLog($validated, $user);

        ActivityLogger::log(
            action: 'transport_fuel_logged',
            description: "Logged {$log->quantity_liters}L fuel (₹{$log->total_cost}) for vehicle #{$log->transport_vehicle_id}",
            subject: $log
        );

        return redirect()
            ->route('tenant.transport.logs', ['tab' => 'fuel'])
            ->with('success', __('transport.messages.fuel_logged'));
    }

    public function destroyFuelLog(TransportFuelLog $fuelLog): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $fuelLog->delete();

        return redirect()
            ->route('tenant.transport.logs', ['tab' => 'fuel'])
            ->with('success', __('transport.messages.fuel_deleted'));
    }

    public function storeMaintenanceLog(Request $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_transport');

        $validated = $request->validate([
            'transport_vehicle_id' => ['required', Rule::exists(TransportVehicle::class, 'id')],
            'service_date' => ['required', 'date'],
            'category' => ['required', Rule::in(array_keys(TransportMaintenanceLog::categoryLabels()))],
            'title' => ['required', 'string', 'max:160'],
            'vendor_name' => ['nullable', 'string', 'max:140'],
            'invoice_number' => ['nullable', 'string', 'max:60'],
            'cost' => ['required', 'numeric', 'min:0'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'next_service_date' => ['nullable', 'date'],
            'next_service_odometer' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(array_keys(TransportMaintenanceLog::statusMeta()))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $log = $this->transportService->recordMaintenanceLog($validated, $user);

        ActivityLogger::log(
            action: 'transport_maintenance_logged',
            description: "Logged vehicle maintenance: {$log->title} (₹{$log->cost})",
            subject: $log
        );

        return redirect()
            ->route('tenant.transport.logs', ['tab' => 'maintenance'])
            ->with('success', __('transport.messages.maintenance_logged'));
    }

    public function destroyMaintenanceLog(TransportMaintenanceLog $maintenanceLog): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transport');

        $maintenanceLog->delete();

        return redirect()
            ->route('tenant.transport.logs', ['tab' => 'maintenance'])
            ->with('success', __('transport.messages.maintenance_deleted'));
    }

    // ── VALIDATION HELPERS ─────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function validateVehicle(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'vehicle_code' => ['required', 'string', 'max:40', Rule::unique(TransportVehicle::class, 'vehicle_code')->ignore($ignoreId)],
            'registration_number' => ['required', 'string', 'max:40', Rule::unique(TransportVehicle::class, 'registration_number')->ignore($ignoreId)],
            'name' => ['nullable', 'string', 'max:120'],
            'vehicle_type' => ['required', Rule::in(array_keys(TransportVehicle::typeLabels()))],
            'make_model' => ['nullable', 'string', 'max:120'],
            'seating_capacity' => ['required', 'integer', 'min:1', 'max:120'],
            'fuel_type' => ['required', Rule::in(array_keys(TransportVehicle::fuelTypeLabels()))],
            'current_odometer' => ['nullable', 'integer', 'min:0'],
            'gps_device_id' => ['nullable', 'string', 'max:80'],
            'gps_tracking_url' => ['nullable', 'url', 'max:255'],
            'insurance_provider' => ['nullable', 'string', 'max:120'],
            'insurance_policy_number' => ['nullable', 'string', 'max:80'],
            'insurance_expiry_date' => ['nullable', 'date'],
            'fitness_expiry_date' => ['nullable', 'date'],
            'pollution_expiry_date' => ['nullable', 'date'],
            'permit_expiry_date' => ['nullable', 'date'],
            'road_tax_expiry_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(TransportVehicle::statusMeta()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['vehicle_code'] = strtoupper(trim($validated['vehicle_code']));
        $validated['registration_number'] = strtoupper(trim($validated['registration_number']));
        $validated['current_odometer'] = (int) ($validated['current_odometer'] ?? 0);
        $validated['has_cctv'] = $request->boolean('has_cctv');
        $validated['has_first_aid'] = $request->boolean('has_first_aid');
        $validated['has_fire_extinguisher'] = $request->boolean('has_fire_extinguisher');
        $validated['has_speed_governor'] = $request->boolean('has_speed_governor');

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateTransportStaff(Request $request): array
    {
        $validated = $request->validate([
            'staff_profile_id' => ['nullable', Rule::exists(StaffProfile::class, 'id')],
            'role' => ['required', Rule::in(array_keys(TransportStaff::roleLabels()))],
            'employee_code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'license_number' => ['nullable', 'string', 'max:60'],
            'license_type' => ['nullable', 'string', 'max:40'],
            'license_expiry_date' => ['nullable', 'date'],
            'badge_number' => ['nullable', 'string', 'max:50'],
            'police_verification_date' => ['nullable', 'date'],
            'joining_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(TransportStaff::statusMeta()))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['police_verified'] = $request->boolean('police_verified');

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateRoute(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'route_code' => ['required', 'string', 'max:40', Rule::unique(TransportRoute::class, 'route_code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:140'],
            'name_hi' => ['nullable', 'string', 'max:140'],
            'vehicle_id' => ['nullable', Rule::exists(TransportVehicle::class, 'id')],
            'driver_id' => ['nullable', Rule::exists(TransportStaff::class, 'id')],
            'attendant_id' => ['nullable', Rule::exists(TransportStaff::class, 'id')],
            'start_point' => ['nullable', 'string', 'max:140'],
            'end_point' => ['nullable', 'string', 'max:140'],
            'morning_start_time' => ['nullable', 'string', 'max:10'],
            'afternoon_departure_time' => ['nullable', 'string', 'max:10'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'default_monthly_fee' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_keys(TransportRoute::statusMeta()))],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['route_code'] = strtoupper(trim($validated['route_code']));

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateStop(Request $request, TransportRoute $route): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'name_hi' => ['nullable', 'string', 'max:140'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'pickup_time' => ['nullable', 'string', 'max:10'],
            'drop_time' => ['nullable', 'string', 'max:10'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? ((int) $route->stops()->max('sort_order') + 1));
        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }
}
