<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\TransportAllocation;
use App\Models\TransportFuelLog;
use App\Models\TransportMaintenanceLog;
use App\Models\TransportRoute;
use App\Models\TransportVehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransportReportService
{
    public function __construct(protected TransportService $transportService) {}

    /**
     * Normalize analytics and report filter parameters.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function resolveFilters(array $input): array
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $activeYear = $academicYears->firstWhere('is_active', true);

        $rawAcademicYear = $input['academic_year_id'] ?? null;
        $academicYear = null;
        $academicYearId = 'all';

        if ($rawAcademicYear === 'all') {
            $academicYearId = 'all';
        } elseif (is_numeric($rawAcademicYear)) {
            $matchedYear = $academicYears->firstWhere('id', (int) $rawAcademicYear);
            if ($matchedYear) {
                $academicYear = $matchedYear;
                $academicYearId = $matchedYear->id;
            }
        } elseif ($activeYear) {
            $academicYear = $activeYear;
            $academicYearId = $activeYear->id;
        }

        $fromDate = $this->parseDate($input['from_date'] ?? null);
        $toDate = $this->parseDate($input['to_date'] ?? null);

        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $routes = TransportRoute::with(['vehicle', 'driver', 'attendant'])
            ->orderBy('route_code')
            ->get();

        $routeId = is_numeric($input['route_id'] ?? null) ? (int) $input['route_id'] : null;
        if ($routeId && ! $routes->contains('id', $routeId)) {
            $routeId = null;
        }

        $vehicles = TransportVehicle::orderBy('vehicle_code')->get();
        $vehicleId = is_numeric($input['vehicle_id'] ?? null) ? (int) $input['vehicle_id'] : null;
        if ($vehicleId && ! $vehicles->contains('id', $vehicleId)) {
            $vehicleId = null;
        }

        return [
            'academicYears' => $academicYears,
            'activeYear' => $activeYear,
            'academicYear' => $academicYear,
            'academic_year_id' => $academicYearId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'routes' => $routes,
            'route_id' => $routeId,
            'vehicles' => $vehicles,
            'vehicle_id' => $vehicleId,
        ];
    }

    /**
     * Build the complete KPI, chart, compliance, and summary payload for the Transport Analytics dashboard.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAnalyticsDashboard(array $filters): array
    {
        /** @var AcademicYear|null $academicYear */
        $academicYear = $filters['academicYear'] ?? null;
        $routeId = $filters['route_id'] ?? null;
        $vehicleId = $filters['vehicle_id'] ?? null;
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;

        /** @var Collection<int, TransportRoute> $routes */
        $routes = $filters['routes'] ?? collect();
        /** @var Collection<int, TransportVehicle> $vehicles */
        $vehicles = $filters['vehicles'] ?? collect();

        $filteredRoutes = $routes
            ->when($routeId, fn (Collection $c) => $c->where('id', $routeId))
            ->when($vehicleId, fn (Collection $c) => $c->where('vehicle_id', $vehicleId))
            ->values();

        $filteredVehicles = $vehicles
            ->when($vehicleId, fn (Collection $c) => $c->where('id', $vehicleId))
            ->when($routeId && ! $vehicleId, function (Collection $c) use ($filteredRoutes): Collection {
                $routeVehicleIds = $filteredRoutes->pluck('vehicle_id')->filter()->all();

                return $c->whereIn('id', $routeVehicleIds);
            })
            ->values();

        $allocationsQuery = TransportAllocation::with(['student.class', 'staff', 'route', 'pickupStop'])
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->when($academicYear, fn ($q) => $q->where('academic_year_id', $academicYear->id))
            ->when($routeId, fn ($q) => $q->where('transport_route_id', $routeId))
            ->when($vehicleId, fn ($q) => $q->whereHas('route', fn ($rq) => $rq->where('vehicle_id', $vehicleId)));

        $activeAllocations = $allocationsQuery->get();

        $studentRidersCount = $activeAllocations->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)->count();
        $staffRidersCount = $activeAllocations->where('passenger_type', TransportAllocation::PASSENGER_STAFF)->count();
        $totalRidersCount = $activeAllocations->count();

        $activeVehicles = $filteredVehicles->where('status', TransportVehicle::STATUS_ACTIVE);
        $totalSeatCapacity = (int) $filteredRoutes
            ->where('status', TransportRoute::STATUS_ACTIVE)
            ->sum(fn (TransportRoute $r): int => (int) ($r->vehicle?->seating_capacity ?? 0));

        if ($totalSeatCapacity <= 0) {
            $totalSeatCapacity = (int) $activeVehicles->sum('seating_capacity');
        }

        $utilizationRate = $totalSeatCapacity > 0
            ? round(min(100.0, ($totalRidersCount / $totalSeatCapacity) * 100), 1)
            : 0.0;

        $monthlyExpectedRevenue = round((float) $activeAllocations->sum('monthly_fee'), 2);

        // Fuel & Maintenance aggregates for date/vehicle filter
        $vehicleIdsForLogs = $filteredVehicles->pluck('id')->all();

        $fuelLogsQuery = TransportFuelLog::query()
            ->when($vehicleIdsForLogs !== [], fn ($q) => $q->whereIn('transport_vehicle_id', $vehicleIdsForLogs))
            ->when($vehicleIdsForLogs === [] && ($vehicleId || $routeId), fn ($q) => $q->whereRaw('0 = 1'))
            ->when($fromDate, fn ($q) => $q->whereDate('log_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('log_date', '<=', $toDate));

        $maintenanceLogsQuery = TransportMaintenanceLog::query()
            ->when($vehicleIdsForLogs !== [], fn ($q) => $q->whereIn('transport_vehicle_id', $vehicleIdsForLogs))
            ->when($vehicleIdsForLogs === [] && ($vehicleId || $routeId), fn ($q) => $q->whereRaw('0 = 1'))
            ->when($fromDate, fn ($q) => $q->whereDate('service_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('service_date', '<=', $toDate));

        $fuelTotals = (clone $fuelLogsQuery)
            ->selectRaw('COALESCE(SUM(total_cost), 0) as total_cost, COALESCE(SUM(quantity_liters), 0) as total_liters, COALESCE(SUM(distance_covered_km), 0) as total_distance, COUNT(*) as log_count')
            ->first();

        $maintenanceTotals = (clone $maintenanceLogsQuery)
            ->selectRaw('COALESCE(SUM(cost), 0) as total_cost, COUNT(*) as log_count')
            ->first();

        $fuelCost = round((float) ($fuelTotals->total_cost ?? 0), 2);
        $fuelLiters = round((float) ($fuelTotals->total_liters ?? 0), 2);
        $fuelDistance = (int) ($fuelTotals->total_distance ?? 0);
        $avgMileage = $fuelLiters > 0 && $fuelDistance > 0 ? round($fuelDistance / $fuelLiters, 2) : 0.0;

        $maintenanceCost = round((float) ($maintenanceTotals->total_cost ?? 0), 2);
        $totalOperatingCost = round($fuelCost + $maintenanceCost, 2);

        // Optional Transport Fee billed & collected
        $transportFeeHead = $this->transportService->resolveTransportFeeHead();
        $feeBilled = 0.0;
        $feeCollected = 0.0;
        $feePending = 0.0;
        $allocatedStudentIds = $activeAllocations
            ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
            ->pluck('student_profile_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($transportFeeHead) {
            $demandQuery = FeeDemand::where('fee_head_id', $transportFeeHead->id)
                ->where('status', '!=', 'waived')
                ->when($academicYear, fn ($q) => $q->where('academic_year_id', $academicYear->id))
                ->when($fromDate, fn ($q) => $q->whereDate('due_date', '>=', $fromDate))
                ->when($toDate, fn ($q) => $q->whereDate('due_date', '<=', $toDate))
                ->when($routeId || $vehicleId, function ($q) use ($allocatedStudentIds): void {
                    if ($allocatedStudentIds === []) {
                        $q->whereRaw('0 = 1');
                    } else {
                        $q->whereIn('student_profile_id', $allocatedStudentIds);
                    }
                });

            $demandStats = $demandQuery->selectRaw('
                COALESCE(SUM(amount_due), 0) as billed,
                COALESCE(SUM(amount_paid), 0) as paid,
                COALESCE(SUM(balance), 0) as balance
            ')->first();

            $feeBilled = round((float) ($demandStats->billed ?? 0), 2);
            $feePending = round((float) ($demandStats->balance ?? 0), 2);

            $collectionQuery = FeeCollectionItem::query()
                ->join('fee_collections', 'fee_collections.id', '=', 'fee_collection_items.fee_collection_id')
                ->leftJoin('fee_demands', 'fee_demands.id', '=', 'fee_collection_items.fee_demand_id')
                ->where(function ($q) use ($transportFeeHead): void {
                    $q->where('fee_collection_items.fee_head_id', $transportFeeHead->id)
                        ->orWhere('fee_demands.fee_head_id', $transportFeeHead->id);
                })
                ->when($academicYear?->start_date && $academicYear?->end_date && ! $fromDate && ! $toDate, function ($q) use ($academicYear): void {
                    $q->whereBetween(DB::raw('DATE(fee_collections.collection_date)'), [
                        $academicYear->start_date->toDateString(),
                        $academicYear->end_date->toDateString(),
                    ]);
                })
                ->when($fromDate, fn ($q) => $q->whereDate('fee_collections.collection_date', '>=', $fromDate))
                ->when($toDate, fn ($q) => $q->whereDate('fee_collections.collection_date', '<=', $toDate))
                ->when($routeId || $vehicleId, function ($q) use ($allocatedStudentIds): void {
                    if ($allocatedStudentIds === []) {
                        $q->whereRaw('0 = 1');
                    } else {
                        $q->whereIn('fee_collections.student_profile_id', $allocatedStudentIds);
                    }
                });

            $feeCollected = round((float) ($collectionQuery->sum('fee_collection_items.amount_paid') ?? 0), 2);
        }

        $compliance = $this->transportService->complianceAlerts(30);

        $routeSummary = $this->buildRouteSummary($filteredRoutes, $activeAllocations);

        return [
            'filters' => [
                'academic_year_id' => $filters['academic_year_id'],
                'academic_year_label' => $academicYear?->name ?? __('transport.reports.all_academic_years'),
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'route_id' => $routeId,
                'vehicle_id' => $vehicleId,
            ],
            'kpis' => [
                'total_vehicles' => $filteredVehicles->count(),
                'active_vehicles' => $activeVehicles->count(),
                'total_routes' => $filteredRoutes->count(),
                'active_routes' => $filteredRoutes->where('status', TransportRoute::STATUS_ACTIVE)->count(),
                'total_capacity' => $totalSeatCapacity,
                'total_riders' => $totalRidersCount,
                'student_riders' => $studentRidersCount,
                'staff_riders' => $staffRidersCount,
                'utilization_rate' => $utilizationRate,
                'monthly_expected_revenue' => $monthlyExpectedRevenue,
                'fee_billed' => $feeBilled,
                'fee_collected' => $feeCollected,
                'fee_pending' => $feePending,
                'fuel_cost' => $fuelCost,
                'fuel_liters' => $fuelLiters,
                'avg_mileage' => $avgMileage,
                'maintenance_cost' => $maintenanceCost,
                'total_operating_cost' => $totalOperatingCost,
                'net_balance' => round($feeCollected - $totalOperatingCost, 2),
                'compliance_alerts_count' => $compliance['total_alerts'],
                'expired_alerts_count' => $compliance['expired_count'],
            ],
            'charts' => [
                'route_occupancy' => $this->buildRouteOccupancyChart($routeSummary),
                'monthly_economics' => $this->buildMonthlyEconomicsChart(
                    $filters,
                    $vehicleIdsForLogs,
                    $allocatedStudentIds,
                    $transportFeeHead?->id
                ),
                'expense_breakdown' => $this->buildExpenseBreakdownChart($fuelCost, $maintenanceLogsQuery),
                'class_adoption' => $this->buildClassAdoptionChart($activeAllocations),
            ],
            'route_summary' => $routeSummary,
            'compliance_alerts' => $compliance['items']->take(10)->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, TransportRoute>  $routes
     * @param  Collection<int, TransportAllocation>  $activeAllocations
     * @return list<array<string, mixed>>
     */
    protected function buildRouteSummary(Collection $routes, Collection $activeAllocations): array
    {
        $grouped = $activeAllocations->groupBy('transport_route_id');

        return $routes->map(function (TransportRoute $route) use ($grouped): array {
            /** @var Collection<int, TransportAllocation> $riders */
            $riders = $grouped->get($route->id, collect());
            $students = $riders->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)->count();
            $staff = $riders->where('passenger_type', TransportAllocation::PASSENGER_STAFF)->count();
            $assigned = $riders->count();
            $capacity = (int) ($route->vehicle?->seating_capacity ?? 0);
            $available = $capacity > 0 ? max(0, $capacity - $assigned) : 0;
            $utilization = $capacity > 0 ? round(min(100.0, ($assigned / $capacity) * 100), 1) : 0.0;

            return [
                'id' => $route->id,
                'route_code' => $route->route_code,
                'name' => $route->displayName(),
                'vehicle_code' => $route->vehicle?->vehicle_code ?? 'Unassigned',
                'registration_number' => $route->vehicle?->registration_number ?? '—',
                'driver_name' => $route->driver?->displayName() ?? 'Unassigned',
                'driver_phone' => $route->driver?->phone ?? '—',
                'capacity' => $capacity,
                'assigned' => $assigned,
                'available' => $available,
                'students' => $students,
                'staff' => $staff,
                'utilization' => $utilization,
                'expected_monthly_fee' => round((float) $riders->sum('monthly_fee'), 2),
                'status' => $route->status,
            ];
        })->values()->all();
    }

    /**
     * @param  list<array<string, mixed>>  $routeSummary
     * @return array<string, mixed>
     */
    protected function buildRouteOccupancyChart(array $routeSummary): array
    {
        return [
            'labels' => array_map(fn (array $r): string => $r['route_code'].' · '.$r['name'], $routeSummary),
            'assigned' => array_map(fn (array $r): int => (int) $r['assigned'], $routeSummary),
            'available' => array_map(fn (array $r): int => (int) $r['available'], $routeSummary),
            'capacity' => array_map(fn (array $r): int => (int) $r['capacity'], $routeSummary),
            'utilization' => array_map(fn (array $r): float => (float) $r['utilization'], $routeSummary),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<int>  $vehicleIdsForLogs
     * @param  list<int>  $allocatedStudentIds
     * @return array<string, mixed>
     */
    protected function buildMonthlyEconomicsChart(
        array $filters,
        array $vehicleIdsForLogs,
        array $allocatedStudentIds,
        ?int $transportFeeHeadId
    ): array {
        /** @var AcademicYear|null $academicYear */
        $academicYear = $filters['academicYear'] ?? null;
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        $routeId = $filters['route_id'] ?? null;
        $vehicleId = $filters['vehicle_id'] ?? null;
        $today = today();

        if ($fromDate && $toDate) {
            $monthStart = Carbon::parse($fromDate)->startOfMonth();
            $monthEnd = Carbon::parse($toDate)->startOfMonth();
        } elseif ($academicYear?->start_date && $academicYear?->end_date) {
            $monthStart = $academicYear->start_date->copy()->startOfMonth();
            $monthEnd = $academicYear->end_date->copy()->startOfMonth();
        } else {
            $monthEnd = $today->copy()->startOfMonth();
            $monthStart = $monthEnd->copy()->subMonths(5);
        }

        $startStr = $monthStart->toDateString();
        $endStr = $monthEnd->copy()->endOfMonth()->toDateString();

        $fuelMonthly = [];
        $fuelRows = TransportFuelLog::query()
            ->when($vehicleIdsForLogs !== [], fn ($q) => $q->whereIn('transport_vehicle_id', $vehicleIdsForLogs))
            ->when($vehicleIdsForLogs === [] && ($vehicleId || $routeId), fn ($q) => $q->whereRaw('0 = 1'))
            ->whereBetween(DB::raw('DATE(log_date)'), [$startStr, $endStr])
            ->selectRaw('DATE(log_date) as d, COALESCE(SUM(total_cost), 0) as total')
            ->groupByRaw('DATE(log_date)')
            ->get();

        foreach ($fuelRows as $row) {
            $ym = substr((string) $row->d, 0, 7);
            $fuelMonthly[$ym] = round(($fuelMonthly[$ym] ?? 0.0) + (float) $row->total, 2);
        }

        $maintMonthly = [];
        $maintRows = TransportMaintenanceLog::query()
            ->when($vehicleIdsForLogs !== [], fn ($q) => $q->whereIn('transport_vehicle_id', $vehicleIdsForLogs))
            ->when($vehicleIdsForLogs === [] && ($vehicleId || $routeId), fn ($q) => $q->whereRaw('0 = 1'))
            ->whereBetween(DB::raw('DATE(service_date)'), [$startStr, $endStr])
            ->selectRaw('DATE(service_date) as d, COALESCE(SUM(cost), 0) as total')
            ->groupByRaw('DATE(service_date)')
            ->get();

        foreach ($maintRows as $row) {
            $ym = substr((string) $row->d, 0, 7);
            $maintMonthly[$ym] = round(($maintMonthly[$ym] ?? 0.0) + (float) $row->total, 2);
        }

        $collectedMonthly = [];
        if ($transportFeeHeadId) {
            $colRows = FeeCollectionItem::query()
                ->join('fee_collections', 'fee_collections.id', '=', 'fee_collection_items.fee_collection_id')
                ->leftJoin('fee_demands', 'fee_demands.id', '=', 'fee_collection_items.fee_demand_id')
                ->where(function ($q) use ($transportFeeHeadId): void {
                    $q->where('fee_collection_items.fee_head_id', $transportFeeHeadId)
                        ->orWhere('fee_demands.fee_head_id', $transportFeeHeadId);
                })
                ->whereBetween(DB::raw('DATE(fee_collections.collection_date)'), [$startStr, $endStr])
                ->when($routeId || $vehicleId, function ($q) use ($allocatedStudentIds): void {
                    if ($allocatedStudentIds === []) {
                        $q->whereRaw('0 = 1');
                    } else {
                        $q->whereIn('fee_collections.student_profile_id', $allocatedStudentIds);
                    }
                })
                ->selectRaw('DATE(fee_collections.collection_date) as d, COALESCE(SUM(fee_collection_items.amount_paid), 0) as total')
                ->groupByRaw('DATE(fee_collections.collection_date)')
                ->get();

            foreach ($colRows as $row) {
                $ym = substr((string) $row->d, 0, 7);
                $collectedMonthly[$ym] = round(($collectedMonthly[$ym] ?? 0.0) + (float) $row->total, 2);
            }
        }

        $labels = [];
        $feeCollectedSeries = [];
        $fuelSeries = [];
        $maintenanceSeries = [];

        $cursor = $monthStart->copy();
        $guard = 0;

        while ($cursor->lte($monthEnd) && $guard < 18) {
            $ym = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
            $feeCollectedSeries[] = round((float) ($collectedMonthly[$ym] ?? 0.0), 2);
            $fuelSeries[] = round((float) ($fuelMonthly[$ym] ?? 0.0), 2);
            $maintenanceSeries[] = round((float) ($maintMonthly[$ym] ?? 0.0), 2);
            $cursor->addMonth();
            $guard++;
        }

        return [
            'labels' => $labels,
            'fee_collected' => $feeCollectedSeries,
            'fuel_cost' => $fuelSeries,
            'maintenance_cost' => $maintenanceSeries,
        ];
    }

    /**
     * @param  Builder<TransportMaintenanceLog>  $maintenanceLogsQuery
     * @return array<string, mixed>
     */
    protected function buildExpenseBreakdownChart(float $fuelCost, $maintenanceLogsQuery): array
    {
        $categoryLabels = TransportMaintenanceLog::categoryLabels();
        $groupedMaint = (clone $maintenanceLogsQuery)
            ->selectRaw('category, COALESCE(SUM(cost), 0) as total')
            ->groupBy('category')
            ->get();

        $labels = [];
        $amounts = [];

        if ($fuelCost > 0) {
            $labels[] = 'Fuel Expenses';
            $amounts[] = round($fuelCost, 2);
        }

        foreach ($groupedMaint as $row) {
            $amt = round((float) $row->total, 2);
            if ($amt <= 0) {
                continue;
            }
            $labels[] = $categoryLabels[$row->category] ?? ucfirst((string) $row->category);
            $amounts[] = $amt;
        }

        return [
            'labels' => $labels,
            'amounts' => $amounts,
            'total' => round(array_sum($amounts), 2),
        ];
    }

    /**
     * @param  Collection<int, TransportAllocation>  $activeAllocations
     * @return array<string, mixed>
     */
    protected function buildClassAdoptionChart(Collection $activeAllocations): array
    {
        $studentAllocations = $activeAllocations
            ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
            ->filter(fn (TransportAllocation $a): bool => $a->student !== null);

        $byGroup = $studentAllocations
            ->groupBy(fn (TransportAllocation $a): string => $a->student?->class?->name ?? 'Unassigned')
            ->map(fn (Collection $group, string $name): array => [
                'name' => $name,
                'order' => (int) ($group->first()?->student?->class?->order ?? 999),
                'count' => $group->count(),
            ])
            ->sortBy('order')
            ->values();

        return [
            'labels' => $byGroup->pluck('name')->all(),
            'counts' => $byGroup->pluck('count')->all(),
        ];
    }

    protected function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
