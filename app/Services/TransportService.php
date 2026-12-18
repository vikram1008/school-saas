<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\StaffProfile;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Models\TransportAllocation;
use App\Models\TransportFuelLog;
use App\Models\TransportMaintenanceLog;
use App\Models\TransportRoute;
use App\Models\TransportStaff;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use App\Support\ModuleRegistry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportService
{
    public function resolveTransportFeeHead(): ?FeeHead
    {
        $tenant = function_exists('tenant') ? tenant() : null;
        if (! ModuleRegistry::isEnabledFor($tenant, 'fees')) {
            return null;
        }

        return FeeHead::where('is_active', true)
            ->where(function ($q): void {
                $q->where('name', 'Transport Fee')
                    ->orWhere('name', 'like', '%Transport%');
            })
            ->orderByRaw("CASE WHEN name = 'Transport Fee' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->first();
    }

    /**
     * Assign a student or staff member to a transport route and stop.
     *
     * @param  array<string, mixed>  $data
     */
    public function assignPassenger(array $data, ?TenantUser $actor = null, bool $allowOverCapacity = false): TransportAllocation
    {
        return DB::connection('tenant')->transaction(function () use ($data, $actor, $allowOverCapacity): TransportAllocation {
            $academicYearId = ! empty($data['academic_year_id'])
                ? (int) $data['academic_year_id']
                : AcademicYear::active()?->id;

            $passengerType = (string) ($data['passenger_type'] ?? TransportAllocation::PASSENGER_STUDENT);
            $route = TransportRoute::with('vehicle')->findOrFail((int) $data['transport_route_id']);

            $studentId = $passengerType === TransportAllocation::PASSENGER_STUDENT
                ? (int) ($data['student_profile_id'] ?? 0)
                : null;
            $staffId = $passengerType === TransportAllocation::PASSENGER_STAFF
                ? (int) ($data['staff_profile_id'] ?? 0)
                : null;

            $this->assertValidPassenger($passengerType, $studentId, $staffId, $academicYearId);

            $status = (string) ($data['status'] ?? TransportAllocation::STATUS_ACTIVE);
            if ($status === TransportAllocation::STATUS_ACTIVE && ! $allowOverCapacity) {
                $this->assertRouteHasCapacity($route, $academicYearId);
            }

            [$pickupStop, $dropStop] = $this->resolveValidatedStops(
                $route,
                ! empty($data['pickup_stop_id']) ? (int) $data['pickup_stop_id'] : null,
                ! empty($data['drop_stop_id']) ? (int) $data['drop_stop_id'] : null
            );

            $monthlyFee = $this->resolveAllocationMonthlyFee(
                $data['monthly_fee'] ?? null,
                $route,
                $pickupStop,
                $dropStop
            );

            $allocation = TransportAllocation::create([
                'academic_year_id' => $academicYearId,
                'passenger_type' => $passengerType,
                'student_profile_id' => $studentId ?: null,
                'staff_profile_id' => $staffId ?: null,
                'transport_route_id' => $route->id,
                'pickup_stop_id' => $pickupStop?->id,
                'drop_stop_id' => $dropStop?->id,
                'trip_type' => (string) ($data['trip_type'] ?? TransportAllocation::TRIP_BOTH),
                'seat_number' => isset($data['seat_number']) && trim((string) $data['seat_number']) !== '' ? trim((string) $data['seat_number']) : null,
                'pass_number' => TransportAllocation::nextPassNumber(),
                'effective_from' => $data['effective_from'] ?? today()->toDateString(),
                'effective_to' => $data['effective_to'] ?? null,
                'monthly_fee' => $monthlyFee,
                'sync_fee_head' => (bool) ($data['sync_fee_head'] ?? ($passengerType === TransportAllocation::PASSENGER_STUDENT)),
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'assigned_by' => $actor?->id,
            ]);

            $this->syncStudentTransportFeeOverride($allocation->load('route'));

            return $allocation->fresh(['student', 'staff', 'route.vehicle', 'pickupStop', 'dropStop', 'academicYear']);
        });
    }

    /**
     * Update an existing transport allocation and resync optional fee linkage.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAllocation(
        TransportAllocation $allocation,
        array $data,
        ?TenantUser $actor = null,
        bool $allowOverCapacity = false
    ): TransportAllocation {
        return DB::connection('tenant')->transaction(function () use ($allocation, $data, $allowOverCapacity): TransportAllocation {
            $route = TransportRoute::with('vehicle')->findOrFail((int) ($data['transport_route_id'] ?? $allocation->transport_route_id));
            $academicYearId = array_key_exists('academic_year_id', $data)
                ? (! empty($data['academic_year_id']) ? (int) $data['academic_year_id'] : null)
                : $allocation->academic_year_id;

            $status = (string) ($data['status'] ?? $allocation->status);

            if ($status === TransportAllocation::STATUS_ACTIVE) {
                $this->assertNoDuplicateActiveAllocation(
                    $allocation->passenger_type,
                    $allocation->student_profile_id,
                    $allocation->staff_profile_id,
                    $academicYearId,
                    ignoreAllocationId: $allocation->id
                );

                if (! $allowOverCapacity) {
                    $this->assertRouteHasCapacity($route, $academicYearId, ignoreAllocationId: $allocation->id);
                }
            }

            [$pickupStop, $dropStop] = $this->resolveValidatedStops(
                $route,
                array_key_exists('pickup_stop_id', $data)
                    ? (! empty($data['pickup_stop_id']) ? (int) $data['pickup_stop_id'] : null)
                    : $allocation->pickup_stop_id,
                array_key_exists('drop_stop_id', $data)
                    ? (! empty($data['drop_stop_id']) ? (int) $data['drop_stop_id'] : null)
                    : $allocation->drop_stop_id
            );

            $monthlyFee = array_key_exists('monthly_fee', $data)
                ? $this->resolveAllocationMonthlyFee($data['monthly_fee'], $route, $pickupStop, $dropStop)
                : (float) $allocation->monthly_fee;

            $allocation->update([
                'academic_year_id' => $academicYearId,
                'transport_route_id' => $route->id,
                'pickup_stop_id' => $pickupStop?->id,
                'drop_stop_id' => $dropStop?->id,
                'trip_type' => (string) ($data['trip_type'] ?? $allocation->trip_type),
                'seat_number' => array_key_exists('seat_number', $data)
                    ? (trim((string) $data['seat_number']) !== '' ? trim((string) $data['seat_number']) : null)
                    : $allocation->seat_number,
                'effective_from' => $data['effective_from'] ?? $allocation->effective_from,
                'effective_to' => array_key_exists('effective_to', $data) ? $data['effective_to'] : $allocation->effective_to,
                'monthly_fee' => $monthlyFee,
                'sync_fee_head' => array_key_exists('sync_fee_head', $data)
                    ? (bool) $data['sync_fee_head']
                    : $allocation->sync_fee_head,
                'status' => $status,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $allocation->notes,
            ]);

            $this->syncStudentTransportFeeOverride($allocation->fresh('route'));

            return $allocation->fresh(['student', 'staff', 'route.vehicle', 'pickupStop', 'dropStop', 'academicYear']);
        });
    }

    /**
     * Sync or remove the student's StudentFeeOverride for the Transport Fee head.
     */
    public function syncStudentTransportFeeOverride(TransportAllocation $allocation): void
    {
        if (
            $allocation->passenger_type !== TransportAllocation::PASSENGER_STUDENT
            || ! $allocation->student_profile_id
            || ! $allocation->academic_year_id
        ) {
            return;
        }

        $feeHead = $this->resolveTransportFeeHead();
        if (! $feeHead) {
            return;
        }

        if ($allocation->status === TransportAllocation::STATUS_ACTIVE && $allocation->sync_fee_head) {
            $routeLabel = $allocation->route?->route_code ?: ('#'.$allocation->transport_route_id);
            StudentFeeOverride::updateOrCreate(
                [
                    'student_profile_id' => $allocation->student_profile_id,
                    'fee_head_id' => $feeHead->id,
                    'academic_year_id' => $allocation->academic_year_id,
                ],
                [
                    'amount' => round((float) $allocation->monthly_fee, 2),
                    'reason' => "Transport Route: {$routeLabel} ({$allocation->pass_number})",
                ]
            );

            return;
        }

        StudentFeeOverride::where('student_profile_id', $allocation->student_profile_id)
            ->where('fee_head_id', $feeHead->id)
            ->where('academic_year_id', $allocation->academic_year_id)
            ->where('reason', 'like', 'Transport Route:%')
            ->delete();
    }

    /**
     * Generate Transport Fee demands idempotently for active transport-enrolled students.
     *
     * @return array{error?: string, generated?: int, skipped?: int, total_amount?: float, period_label?: string}
     */
    public function generateTransportFeeDemands(
        Carbon $targetMonth,
        ?int $routeId = null,
        ?int $academicYearId = null,
        int $dueDay = 10
    ): array {
        $feeHead = $this->resolveTransportFeeHead();
        if (! $feeHead) {
            return ['error' => 'Transport Fee head or Fees module is not active.'];
        }

        $academicYear = $academicYearId
            ? AcademicYear::find($academicYearId)
            : AcademicYear::active();

        if (! $academicYear) {
            return ['error' => 'No active academic year found.'];
        }

        $periodLabel = app(FeeService::class)->getPeriodLabel($feeHead->frequency ?: 'monthly', $targetMonth);
        $periodStart = $targetMonth->copy()->startOfMonth();
        $periodEnd = $targetMonth->copy()->endOfMonth();
        $resolvedDueDay = min(max(1, $dueDay), $targetMonth->daysInMonth);
        $dueDate = $targetMonth->copy()->day($resolvedDueDay)->startOfDay();

        $allocations = TransportAllocation::with(['student', 'route'])
            ->where('passenger_type', TransportAllocation::PASSENGER_STUDENT)
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->where('sync_fee_head', true)
            ->where('academic_year_id', $academicYear->id)
            ->when($routeId, fn ($q) => $q->where('transport_route_id', $routeId))
            ->get();

        $generated = 0;
        $skipped = 0;
        $totalAmount = 0.0;

        DB::connection('tenant')->transaction(function () use (
            $allocations,
            $feeHead,
            $academicYear,
            $periodLabel,
            $periodStart,
            $periodEnd,
            $dueDate,
            &$generated,
            &$skipped,
            &$totalAmount
        ): void {
            foreach ($allocations as $allocation) {
                $student = $allocation->student;
                if (! $student || $student->status !== 'active') {
                    $skipped++;

                    continue;
                }

                $exists = FeeDemand::where('student_profile_id', $student->id)
                    ->where('fee_head_id', $feeHead->id)
                    ->where('period_label', $periodLabel)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                $override = StudentFeeOverride::where('student_profile_id', $student->id)
                    ->where('fee_head_id', $feeHead->id)
                    ->where('academic_year_id', $academicYear->id)
                    ->first();

                $amount = round((float) ($override ? $override->amount : $allocation->monthly_fee), 2);
                if ($amount <= 0) {
                    $skipped++;

                    continue;
                }

                FeeDemand::create([
                    'student_profile_id' => $student->id,
                    'fee_head_id' => $feeHead->id,
                    'academic_year_id' => $academicYear->id,
                    'period_label' => $periodLabel,
                    'period_start' => $periodStart->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'amount_due' => $amount,
                    'amount_paid' => 0,
                    'balance' => $amount,
                    'fine_amount' => 0,
                    'status' => 'pending',
                ]);

                $generated++;
                $totalAmount = round($totalAmount + $amount, 2);
            }
        });

        return [
            'generated' => $generated,
            'skipped' => $skipped,
            'total_amount' => $totalAmount,
            'period_label' => $periodLabel,
        ];
    }

    /**
     * Record a vehicle fuel fill log and update odometer/mileage metrics.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordFuelLog(array $data, ?TenantUser $actor = null): TransportFuelLog
    {
        return DB::connection('tenant')->transaction(function () use ($data, $actor): TransportFuelLog {
            $vehicle = TransportVehicle::lockForUpdate()->findOrFail((int) $data['transport_vehicle_id']);

            $qty = round((float) $data['quantity_liters'], 2);
            $rate = round((float) $data['rate_per_liter'], 2);
            $totalCost = isset($data['total_cost']) && is_numeric($data['total_cost'])
                ? round((float) $data['total_cost'], 2)
                : round($qty * $rate, 2);

            $odometerKm = isset($data['odometer_km']) && $data['odometer_km'] !== ''
                ? (int) $data['odometer_km']
                : null;

            $distanceCovered = isset($data['distance_covered_km']) && $data['distance_covered_km'] !== ''
                ? (int) $data['distance_covered_km']
                : null;

            if ($odometerKm !== null && $distanceCovered === null) {
                $previousOdometer = TransportFuelLog::where('transport_vehicle_id', $vehicle->id)
                    ->whereNotNull('odometer_km')
                    ->whereDate('log_date', '<=', $data['log_date'])
                    ->orderByDesc('log_date')
                    ->orderByDesc('id')
                    ->value('odometer_km');

                $baseline = $previousOdometer !== null ? (int) $previousOdometer : (int) $vehicle->current_odometer;
                if ($baseline > 0 && $odometerKm > $baseline) {
                    $distanceCovered = $odometerKm - $baseline;
                }
            }

            $log = TransportFuelLog::create([
                'transport_vehicle_id' => $vehicle->id,
                'log_date' => $data['log_date'],
                'fuel_type' => (string) ($data['fuel_type'] ?? $vehicle->fuel_type ?? 'diesel'),
                'quantity_liters' => $qty,
                'rate_per_liter' => $rate,
                'total_cost' => $totalCost,
                'odometer_km' => $odometerKm,
                'distance_covered_km' => $distanceCovered,
                'fuel_station' => $data['fuel_station'] ?? null,
                'receipt_number' => $data['receipt_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor?->id,
            ]);

            if ($odometerKm !== null && $odometerKm > (int) $vehicle->current_odometer) {
                $vehicle->update(['current_odometer' => $odometerKm]);
            }

            return $log;
        });
    }

    /**
     * Record a vehicle maintenance/service log and update odometer if higher.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordMaintenanceLog(array $data, ?TenantUser $actor = null): TransportMaintenanceLog
    {
        return DB::connection('tenant')->transaction(function () use ($data, $actor): TransportMaintenanceLog {
            $vehicle = TransportVehicle::lockForUpdate()->findOrFail((int) $data['transport_vehicle_id']);

            $odometerKm = isset($data['odometer_km']) && $data['odometer_km'] !== ''
                ? (int) $data['odometer_km']
                : null;

            $log = TransportMaintenanceLog::create([
                'transport_vehicle_id' => $vehicle->id,
                'service_date' => $data['service_date'],
                'category' => (string) ($data['category'] ?? 'routine'),
                'title' => trim((string) $data['title']),
                'vendor_name' => $data['vendor_name'] ?? null,
                'invoice_number' => $data['invoice_number'] ?? null,
                'cost' => round((float) ($data['cost'] ?? 0), 2),
                'odometer_km' => $odometerKm,
                'next_service_date' => $data['next_service_date'] ?? null,
                'next_service_odometer' => isset($data['next_service_odometer']) && $data['next_service_odometer'] !== ''
                    ? (int) $data['next_service_odometer']
                    : null,
                'status' => (string) ($data['status'] ?? TransportMaintenanceLog::STATUS_COMPLETED),
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor?->id,
            ]);

            if ($odometerKm !== null && $odometerKm > (int) $vehicle->current_odometer) {
                $vehicle->update(['current_odometer' => $odometerKm]);
            }

            return $log;
        });
    }

    /**
     * Collect expired and expiring-soon compliance alerts across fleet vehicles and drivers.
     *
     * @return array{expired_count: int, expiring_count: int, total_alerts: int, items: Collection<int, array<string, mixed>>}
     */
    public function complianceAlerts(int $withinDays = 30): array
    {
        $items = collect();

        $vehicles = TransportVehicle::where('status', '!=', TransportVehicle::STATUS_RETIRED)
            ->orderBy('vehicle_code')
            ->get();

        foreach ($vehicles as $vehicle) {
            foreach ($vehicle->complianceIssues($withinDays) as $issue) {
                $items->push([
                    'entity_type' => 'vehicle',
                    'entity_id' => $vehicle->id,
                    'entity_name' => $vehicle->vehicle_code.' ('.$vehicle->registration_number.')',
                    'document' => $issue['document'],
                    'expiry_date' => $issue['date'],
                    'state' => $issue['state'],
                    'days_remaining' => $issue['days_remaining'],
                ]);
            }
        }

        $crew = TransportStaff::where('status', '!=', TransportStaff::STATUS_INACTIVE)
            ->whereNotNull('license_expiry_date')
            ->orderBy('name')
            ->get();

        $today = today();
        $cutoff = $today->copy()->addDays($withinDays);

        foreach ($crew as $member) {
            if ($member->license_expiry_date->lt($today)) {
                $items->push([
                    'entity_type' => 'staff',
                    'entity_id' => $member->id,
                    'entity_name' => $member->name.' ('.ucfirst($member->role).')',
                    'document' => 'Driving License',
                    'expiry_date' => $member->license_expiry_date,
                    'state' => 'expired',
                    'days_remaining' => (int) $today->diffInDays($member->license_expiry_date, false),
                ]);
            } elseif ($member->license_expiry_date->lte($cutoff)) {
                $items->push([
                    'entity_type' => 'staff',
                    'entity_id' => $member->id,
                    'entity_name' => $member->name.' ('.ucfirst($member->role).')',
                    'document' => 'Driving License',
                    'expiry_date' => $member->license_expiry_date,
                    'state' => 'expiring',
                    'days_remaining' => (int) $today->diffInDays($member->license_expiry_date, false),
                ]);
            }
        }

        $sorted = $items->sortBy('days_remaining')->values();

        return [
            'expired_count' => $sorted->where('state', 'expired')->count(),
            'expiring_count' => $sorted->where('state', 'expiring')->count(),
            'total_alerts' => $sorted->count(),
            'items' => $sorted,
        ];
    }

    /**
     * Validate passenger profile exists and has no active duplicate allocation.
     */
    protected function assertValidPassenger(
        string $passengerType,
        ?int $studentId,
        ?int $staffId,
        ?int $academicYearId
    ): void {
        if ($passengerType === TransportAllocation::PASSENGER_STUDENT) {
            if (! $studentId || ! StudentProfile::where('id', $studentId)->exists()) {
                throw ValidationException::withMessages([
                    'student_profile_id' => 'Please select a valid student.',
                ]);
            }
        } elseif ($passengerType === TransportAllocation::PASSENGER_STAFF) {
            if (! $staffId || ! StaffProfile::where('id', $staffId)->exists()) {
                throw ValidationException::withMessages([
                    'staff_profile_id' => 'Please select a valid staff member.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'passenger_type' => 'Invalid passenger type selected.',
            ]);
        }

        $this->assertNoDuplicateActiveAllocation($passengerType, $studentId, $staffId, $academicYearId);
    }

    protected function assertNoDuplicateActiveAllocation(
        string $passengerType,
        ?int $studentId,
        ?int $staffId,
        ?int $academicYearId,
        ?int $ignoreAllocationId = null
    ): void {
        $query = TransportAllocation::where('passenger_type', $passengerType)
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($ignoreAllocationId, fn ($q) => $q->where('id', '!=', $ignoreAllocationId));

        if ($passengerType === TransportAllocation::PASSENGER_STUDENT) {
            $query->where('student_profile_id', $studentId);
            $field = 'student_profile_id';
            $label = 'This student already has an active transport allocation for the selected academic year.';
        } else {
            $query->where('staff_profile_id', $staffId);
            $field = 'staff_profile_id';
            $label = 'This staff member already has an active transport allocation for the selected academic year.';
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([$field => $label]);
        }
    }

    protected function assertRouteHasCapacity(
        TransportRoute $route,
        ?int $academicYearId,
        ?int $ignoreAllocationId = null
    ): void {
        $capacity = (int) ($route->vehicle?->seating_capacity ?? 0);
        if ($capacity <= 0) {
            return;
        }

        $occupied = TransportAllocation::where('transport_route_id', $route->id)
            ->where('status', TransportAllocation::STATUS_ACTIVE)
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($ignoreAllocationId, fn ($q) => $q->where('id', '!=', $ignoreAllocationId))
            ->count();

        if ($occupied >= $capacity) {
            throw ValidationException::withMessages([
                'transport_route_id' => "Route {$route->route_code} has reached its vehicle seating capacity ({$occupied}/{$capacity}). Enable over-capacity override or assign another route.",
            ]);
        }
    }

    /**
     * @return array{0: ?TransportStop, 1: ?TransportStop}
     */
    protected function resolveValidatedStops(TransportRoute $route, ?int $pickupStopId, ?int $dropStopId): array
    {
        $pickupStop = null;
        if ($pickupStopId) {
            $pickupStop = TransportStop::where('id', $pickupStopId)
                ->where('transport_route_id', $route->id)
                ->first();

            if (! $pickupStop) {
                throw ValidationException::withMessages([
                    'pickup_stop_id' => 'Selected pickup stop does not belong to this route.',
                ]);
            }
        }

        $dropStop = null;
        if ($dropStopId) {
            $dropStop = TransportStop::where('id', $dropStopId)
                ->where('transport_route_id', $route->id)
                ->first();

            if (! $dropStop) {
                throw ValidationException::withMessages([
                    'drop_stop_id' => 'Selected drop stop does not belong to this route.',
                ]);
            }
        }

        return [$pickupStop, $dropStop ?? $pickupStop];
    }

    protected function resolveAllocationMonthlyFee(
        mixed $submittedFee,
        TransportRoute $route,
        ?TransportStop $pickupStop,
        ?TransportStop $dropStop
    ): float {
        if ($submittedFee !== null && $submittedFee !== '' && is_numeric($submittedFee)) {
            return round(max(0.0, (float) $submittedFee), 2);
        }

        if ($pickupStop && (float) $pickupStop->monthly_fee > 0) {
            return round((float) $pickupStop->monthly_fee, 2);
        }

        if ($dropStop && (float) $dropStop->monthly_fee > 0) {
            return round((float) $dropStop->monthly_fee, 2);
        }

        return round((float) ($route->default_monthly_fee ?? 0), 2);
    }
}
