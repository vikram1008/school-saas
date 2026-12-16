<?php

namespace App\Services;

use App\Models\LeaveApplication;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use App\Models\SalaryComponent;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\StaffSalaryStructure;
use App\Models\StaffSalaryStructureItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(
        protected SchoolCalendarService $calendarService
    ) {}

    /**
     * Calculate monthly earning/deduction amounts and totals for a set of salary structure items.
     *
     * @param  list<array{salary_component_id: int|string, calculation_type?: string, rate_or_amount: float|int|string}>  $itemsInput
     * @return array{
     *     items: list<array{
     *         component: SalaryComponent,
     *         salary_component_id: int,
     *         calculation_type: string,
     *         rate_or_amount: float,
     *         monthly_amount: float
     *     }>,
     *     basic_salary: float,
     *     gross_salary: float,
     *     total_deductions: float,
     *     net_salary: float
     * }
     */
    public function computeStructureBreakdown(array $itemsInput): array
    {
        $componentIds = collect($itemsInput)
            ->pluck('salary_component_id')
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($componentIds->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Please select at least one salary component.',
            ]);
        }

        /** @var Collection<int, SalaryComponent> $components */
        $components = SalaryComponent::whereIn('id', $componentIds)
            ->get()
            ->keyBy('id');

        $normalized = [];
        foreach ($itemsInput as $row) {
            $componentId = (int) ($row['salary_component_id'] ?? 0);
            $component = $components->get($componentId);
            if (! $component) {
                continue;
            }

            $calcType = (string) ($row['calculation_type'] ?? $component->calculation_type);
            if (! in_array($calcType, [
                SalaryComponent::CALC_FIXED,
                SalaryComponent::CALC_PERCENT_BASIC,
                SalaryComponent::CALC_PERCENT_GROSS,
            ], true)) {
                $calcType = $component->calculation_type;
            }

            $rateOrAmount = max(0, round((float) ($row['rate_or_amount'] ?? 0), 2));

            // Deduplicate by component ID (last wins)
            $normalized[$componentId] = [
                'component' => $component,
                'salary_component_id' => $componentId,
                'calculation_type' => $calcType,
                'rate_or_amount' => $rateOrAmount,
                'monthly_amount' => 0.0,
            ];
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'items' => 'Please configure at least one valid salary component.',
            ]);
        }

        // Pass 1: Resolve Basic Salary
        $basicSalary = 0.0;
        foreach ($normalized as $entry) {
            /** @var SalaryComponent $component */
            $component = $entry['component'];
            if ($component->isBasic() && $entry['calculation_type'] === SalaryComponent::CALC_FIXED) {
                $basicSalary = $entry['rate_or_amount'];
                break;
            }
        }

        // Pass 2: Compute fixed & % of basic earnings
        $grossBeforeGrossPct = 0.0;
        foreach ($normalized as $id => $entry) {
            /** @var SalaryComponent $component */
            $component = $entry['component'];
            if ($component->type !== SalaryComponent::TYPE_EARNING) {
                continue;
            }

            if ($entry['calculation_type'] === SalaryComponent::CALC_FIXED) {
                $amount = $entry['rate_or_amount'];
            } elseif ($entry['calculation_type'] === SalaryComponent::CALC_PERCENT_BASIC) {
                $amount = round($basicSalary * ($entry['rate_or_amount'] / 100), 2);
            } else {
                continue;
            }

            $normalized[$id]['monthly_amount'] = $amount;
            $grossBeforeGrossPct = round($grossBeforeGrossPct + $amount, 2);
        }

        // Pass 3: Compute % of gross earnings (if any)
        $grossSalary = $grossBeforeGrossPct;
        foreach ($normalized as $id => $entry) {
            /** @var SalaryComponent $component */
            $component = $entry['component'];
            if ($component->type !== SalaryComponent::TYPE_EARNING || $entry['calculation_type'] !== SalaryComponent::CALC_PERCENT_GROSS) {
                continue;
            }

            $amount = round($grossBeforeGrossPct * ($entry['rate_or_amount'] / 100), 2);
            $normalized[$id]['monthly_amount'] = $amount;
            $grossSalary = round($grossSalary + $amount, 2);
        }

        if ($grossSalary <= 0) {
            throw ValidationException::withMessages([
                'items' => 'Total monthly gross earnings must be greater than zero.',
            ]);
        }

        // Pass 4: Compute deductions
        $totalDeductions = 0.0;
        foreach ($normalized as $id => $entry) {
            /** @var SalaryComponent $component */
            $component = $entry['component'];
            if ($component->type !== SalaryComponent::TYPE_DEDUCTION) {
                continue;
            }

            $amount = match ($entry['calculation_type']) {
                SalaryComponent::CALC_PERCENT_BASIC => round($basicSalary * ($entry['rate_or_amount'] / 100), 2),
                SalaryComponent::CALC_PERCENT_GROSS => round($grossSalary * ($entry['rate_or_amount'] / 100), 2),
                default => $entry['rate_or_amount'],
            };

            $normalized[$id]['monthly_amount'] = $amount;
            $totalDeductions = round($totalDeductions + $amount, 2);
        }

        $orderedItems = array_values($normalized);
        usort($orderedItems, static function (array $a, array $b): int {
            $typeCmp = strcmp($b['component']->type, $a['component']->type); // earnings first ('earning' > 'deduction' reversed)
            if ($a['component']->type !== $b['component']->type) {
                return $a['component']->type === SalaryComponent::TYPE_EARNING ? -1 : 1;
            }

            return ((int) $a['component']->sort_order) <=> ((int) $b['component']->sort_order);
        });

        $netSalary = max(0.0, round($grossSalary - $totalDeductions, 2));

        return [
            'items' => $orderedItems,
            'basic_salary' => $basicSalary,
            'gross_salary' => $grossSalary,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
        ];
    }

    /**
     * Assign or revise an effective-dated salary structure for a staff member.
     *
     * @param  list<array{salary_component_id: int|string, calculation_type?: string, rate_or_amount: float|int|string}>  $itemsInput
     * @param  array{bank_name?: ?string, bank_account_number?: ?string, ifsc_code?: ?string, uan_number?: ?string}  $bankDetails
     */
    public function assignSalaryStructure(
        StaffProfile $staff,
        string $effectiveFrom,
        array $itemsInput,
        ?string $notes = null,
        ?int $userId = null,
        array $bankDetails = []
    ): StaffSalaryStructure {
        $effectiveDate = Carbon::parse($effectiveFrom)->startOfDay();
        $effectiveDateStr = $effectiveDate->toDateString();
        $breakdown = $this->computeStructureBreakdown($itemsInput);

        return DB::connection('tenant')->transaction(function () use (
            $staff,
            $effectiveDate,
            $effectiveDateStr,
            $breakdown,
            $notes,
            $userId,
            $bankDetails
        ): StaffSalaryStructure {
            // Deactivate exact same-day active structure to prevent ambiguous duplicates
            StaffSalaryStructure::where('staff_profile_id', $staff->id)
                ->where('is_active', true)
                ->whereDate('effective_from', $effectiveDateStr)
                ->update([
                    'is_active' => false,
                    'updated_by' => $userId,
                ]);

            // Close prior open-ended or overlapping active structures ending the day before new effective_from
            $dayBefore = $effectiveDate->copy()->subDay()->toDateString();
            StaffSalaryStructure::where('staff_profile_id', $staff->id)
                ->where('is_active', true)
                ->whereDate('effective_from', '<', $effectiveDateStr)
                ->where(function ($q) use ($effectiveDateStr): void {
                    $q->whereNull('effective_to')
                        ->orWhereDate('effective_to', '>=', $effectiveDateStr);
                })
                ->update([
                    'effective_to' => $dayBefore,
                    'updated_by' => $userId,
                ]);

            $structure = StaffSalaryStructure::create([
                'staff_profile_id' => $staff->id,
                'effective_from' => $effectiveDateStr,
                'effective_to' => null,
                'gross_salary' => $breakdown['gross_salary'],
                'total_deductions' => $breakdown['total_deductions'],
                'net_salary' => $breakdown['net_salary'],
                'is_active' => true,
                'notes' => $notes ? trim($notes) : null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            foreach ($breakdown['items'] as $entry) {
                StaffSalaryStructureItem::create([
                    'staff_salary_structure_id' => $structure->id,
                    'salary_component_id' => $entry['salary_component_id'],
                    'calculation_type' => $entry['calculation_type'],
                    'rate_or_amount' => $entry['rate_or_amount'],
                    'monthly_amount' => $entry['monthly_amount'],
                ]);
            }

            $staffUpdates = [];
            foreach (['bank_name', 'bank_account_number', 'ifsc_code', 'uan_number'] as $bankKey) {
                if (array_key_exists($bankKey, $bankDetails)) {
                    $val = $bankDetails[$bankKey];
                    $staffUpdates[$bankKey] = $val !== null && trim((string) $val) !== '' ? trim((string) $val) : null;
                }
            }

            // Keep StaffProfile::$salary aligned with the currently effective structure
            $today = now()->toDateString();
            $currentEffective = $this->resolveEffectiveStructure($staff, $today, $today);
            if ($currentEffective) {
                $staffUpdates['salary'] = $currentEffective->gross_salary;
            } elseif ($effectiveDate->lessThanOrEqualTo(now()->endOfDay())) {
                $staffUpdates['salary'] = $breakdown['gross_salary'];
            }

            if ($staffUpdates !== []) {
                $staff->update($staffUpdates);
            }

            ActivityLogger::log(
                action: 'payroll_structure_assigned',
                description: "Salary structure assigned for {$staff->full_name} effective {$effectiveDateStr} (Gross: {$breakdown['gross_salary']}, Net: {$breakdown['net_salary']})",
                subject: $structure,
                properties: [
                    'staff_profile_id' => $staff->id,
                    'effective_from' => $effectiveDateStr,
                    'gross_salary' => $breakdown['gross_salary'],
                    'total_deductions' => $breakdown['total_deductions'],
                    'net_salary' => $breakdown['net_salary'],
                ]
            );

            return $structure->load(['items.component', 'staffProfile']);
        });
    }

    /**
     * Resolve the active salary structure effective for a given date range [periodStart, periodEnd].
     */
    public function resolveEffectiveStructure(StaffProfile $staff, string $periodStart, string $periodEnd): ?StaffSalaryStructure
    {
        return StaffSalaryStructure::with(['items.component'])
            ->where('staff_profile_id', $staff->id)
            ->effectiveForPeriod($periodStart, $periodEnd)
            ->first();
    }

    /**
     * Reconcile working days, StaffAttendance, and approved LeaveApplications for a staff member in a month.
     *
     * @param  list<string>  $workingDayDates
     * @param  Collection<int, StaffAttendance>|null  $attendanceRecords
     * @param  Collection<int, LeaveApplication>|null  $approvedLeaves
     * @return array{
     *     working_days: float,
     *     present_days: float,
     *     late_days: float,
     *     half_days: float,
     *     paid_leave_days: float,
     *     unpaid_leave_days: float,
     *     absent_days: float,
     *     lop_days: float,
     *     payable_days: float
     * }
     */
    public function calculateStaffAttendanceAndLeave(
        StaffProfile $staff,
        int $year,
        int $month,
        array $workingDayDates,
        ?Collection $attendanceRecords = null,
        ?Collection $approvedLeaves = null
    ): array {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        if ($attendanceRecords === null) {
            $attendanceRecords = StaffAttendance::where('staff_profile_id', $staff->id)
                ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get();
        }

        if ($approvedLeaves === null) {
            $approvedLeaves = LeaveApplication::forStaff()
                ->with('leaveType')
                ->where('applicant_id', $staff->id)
                ->where('status', 'approved')
                ->whereDate('from_date', '<=', $monthEnd->toDateString())
                ->whereDate('to_date', '>=', $monthStart->toDateString())
                ->get();
        }

        $attendanceByDate = $attendanceRecords->keyBy(
            static fn (StaffAttendance $record): string => $record->date instanceof \DateTimeInterface
                ? $record->date->format('Y-m-d')
                : substr((string) $record->date, 0, 10)
        );

        // Map each covered date in [monthStart, monthEnd] to 'paid' or 'unpaid' (prefer paid if overlapping)
        $leaveStatusByDate = [];
        foreach ($approvedLeaves as $leave) {
            $from = $leave->from_date->copy()->startOfDay();
            $to = $leave->to_date->copy()->startOfDay();
            $clampedStart = $from->greaterThan($monthStart) ? $from : $monthStart;
            $clampedEnd = $to->lessThan($monthEnd) ? $to : $monthEnd;
            $isPaid = (bool) ($leave->leaveType?->is_paid ?? true);

            for ($day = $clampedStart->copy(); $day->lessThanOrEqualTo($clampedEnd); $day->addDay()) {
                $key = $day->toDateString();
                if (! isset($leaveStatusByDate[$key]) || $isPaid) {
                    $leaveStatusByDate[$key] = $isPaid ? 'paid' : 'unpaid';
                }
            }
        }

        $joiningDateStr = $staff->joining_date?->toDateString();

        $presentDays = 0.0;
        $lateDays = 0.0;
        $halfDays = 0.0;
        $paidLeaveDays = 0.0;
        $unpaidLeaveDays = 0.0;
        $absentDays = 0.0;
        $lopDays = 0.0;

        foreach ($workingDayDates as $dateStr) {
            // Prorate mid-month joining: working days before joining_date count as LOP
            if ($joiningDateStr !== null && $dateStr < $joiningDateStr) {
                $lopDays += 1.0;

                continue;
            }

            /** @var ?StaffAttendance $att */
            $att = $attendanceByDate->get($dateStr);
            $leaveStatus = $leaveStatusByDate[$dateStr] ?? null;

            if ($att !== null) {
                switch ($att->status) {
                    case 'present':
                        $presentDays += 1.0;
                        break;
                    case 'late':
                        $presentDays += 1.0;
                        $lateDays += 1.0;
                        break;
                    case 'holiday':
                        // Holiday override has 0 LOP
                        break;
                    case 'half_day':
                        $halfDays += 1.0;
                        if ($leaveStatus === 'paid') {
                            $paidLeaveDays += 0.5;
                        } else {
                            $lopDays += 0.5;
                        }
                        break;
                    case 'absent':
                    case 'leave':
                        if ($leaveStatus === 'paid') {
                            $paidLeaveDays += 1.0;
                        } elseif ($leaveStatus === 'unpaid') {
                            $unpaidLeaveDays += 1.0;
                            $lopDays += 1.0;
                        } else {
                            $absentDays += 1.0;
                            $lopDays += 1.0;
                        }
                        break;
                }

                continue;
            }

            // No attendance record on this working day: check approved LeaveApplications
            if ($leaveStatus === 'paid') {
                $paidLeaveDays += 1.0;
            } elseif ($leaveStatus === 'unpaid') {
                $unpaidLeaveDays += 1.0;
                $lopDays += 1.0;
            }
        }

        $workingDays = (float) count($workingDayDates);
        $lopDays = min($workingDays, round($lopDays, 2));
        $payableDays = max(0.0, round($workingDays - $lopDays, 2));

        return [
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'late_days' => $lateDays,
            'half_days' => $halfDays,
            'paid_leave_days' => $paidLeaveDays,
            'unpaid_leave_days' => $unpaidLeaveDays,
            'absent_days' => $absentDays,
            'lop_days' => $lopDays,
            'payable_days' => $payableDays,
        ];
    }

    /**
     * Generate or refresh a draft monthly payroll run from calendar, attendance, leave, and salary structures.
     */
    public function generateMonthlyRun(int $year, int $month, ?int $userId = null, ?string $notes = null): PayrollRun
    {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $periodStartStr = $monthStart->toDateString();
        $periodEndStr = $monthEnd->toDateString();
        $periodLabel = $monthStart->format('F Y');

        $existingRun = PayrollRun::where('year', $year)->where('month', $month)->first();
        if ($existingRun && $existingRun->isLocked()) {
            throw ValidationException::withMessages([
                'month' => "Payroll for {$periodLabel} is already locked and cannot be regenerated.",
            ]);
        }

        $workingDayDates = $this->calendarService->getWorkingDayDates(
            $periodStartStr,
            $periodEndStr,
            forStaff: true
        );
        $workingDaysCount = count($workingDayDates);

        $staffList = StaffProfile::with(['user'])
            ->whereIn('status', ['active', 'on_leave'])
            ->where(function ($q) use ($periodEndStr): void {
                $q->whereNull('joining_date')
                    ->orWhereDate('joining_date', '<=', $periodEndStr);
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $eligiblePayloads = [];
        foreach ($staffList as $staff) {
            $structure = $this->resolveEffectiveStructure($staff, $periodStartStr, $periodEndStr);
            if (! $structure) {
                continue;
            }
            $eligiblePayloads[] = [
                'staff' => $staff,
                'structure' => $structure,
            ];
        }

        if ($eligiblePayloads === []) {
            throw ValidationException::withMessages([
                'month' => 'No active staff members have an effective salary structure for '.$periodLabel.'.',
            ]);
        }

        $staffIds = collect($eligiblePayloads)->pluck('staff.id')->all();

        $attendanceByStaff = StaffAttendance::whereIn('staff_profile_id', $staffIds)
            ->whereBetween('date', [$periodStartStr, $periodEndStr])
            ->get()
            ->groupBy('staff_profile_id');

        $leavesByStaff = LeaveApplication::forStaff()
            ->with('leaveType')
            ->whereIn('applicant_id', $staffIds)
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $periodEndStr)
            ->whereDate('to_date', '>=', $periodStartStr)
            ->get()
            ->groupBy('applicant_id');

        return DB::connection('tenant')->transaction(function () use (
            $existingRun,
            $year,
            $month,
            $periodLabel,
            $workingDaysCount,
            $workingDayDates,
            $eligiblePayloads,
            $attendanceByStaff,
            $leavesByStaff,
            $userId,
            $notes
        ): PayrollRun {
            if ($existingRun) {
                $run = PayrollRun::lockForUpdate()->findOrFail($existingRun->id);
                if ($run->isLocked()) {
                    throw ValidationException::withMessages([
                        'month' => "Payroll for {$periodLabel} is locked and cannot be regenerated.",
                    ]);
                }

                $run->update([
                    'working_days' => $workingDaysCount,
                    'notes' => $notes !== null ? (trim($notes) ?: null) : $run->notes,
                    'generated_by' => $userId,
                    'generated_at' => now(),
                ]);
            } else {
                $run = PayrollRun::create([
                    'year' => $year,
                    'month' => $month,
                    'period_label' => $periodLabel,
                    'status' => PayrollRun::STATUS_DRAFT,
                    'working_days' => $workingDaysCount,
                    'generated_by' => $userId,
                    'generated_at' => now(),
                    'notes' => $notes ? trim($notes) : null,
                ]);
            }

            $existingItemsByStaff = $run->items()->get()->keyBy('staff_profile_id');
            $keptStaffIds = [];

            foreach ($eligiblePayloads as $payload) {
                /** @var StaffProfile $staff */
                $staff = $payload['staff'];
                /** @var StaffSalaryStructure $structure */
                $structure = $payload['structure'];
                $keptStaffIds[] = $staff->id;

                $stats = $this->calculateStaffAttendanceAndLeave(
                    $staff,
                    $year,
                    $month,
                    $workingDayDates,
                    $attendanceByStaff->get($staff->id, collect()),
                    $leavesByStaff->get($staff->id, collect())
                );

                /** @var ?PayrollItem $existingItem */
                $existingItem = $existingItemsByStaff->get($staff->id);
                $bonusAdjustment = $existingItem ? (float) $existingItem->bonus_adjustment : 0.0;
                $deductionAdjustment = $existingItem ? (float) $existingItem->deduction_adjustment : 0.0;
                $adjustmentReason = $existingItem?->adjustment_reason;

                $amounts = $this->computePayrollItemAmounts(
                    (float) $structure->gross_salary,
                    (float) $structure->total_deductions,
                    $stats['working_days'],
                    $stats['lop_days'],
                    $bonusAdjustment,
                    $deductionAdjustment
                );

                $snapshot = $this->buildStaffSnapshot($staff);

                $itemAttributes = array_merge($stats, $amounts, [
                    'staff_salary_structure_id' => $structure->id,
                    'bonus_adjustment' => $bonusAdjustment,
                    'deduction_adjustment' => $deductionAdjustment,
                    'adjustment_reason' => $adjustmentReason,
                    'staff_snapshot' => $snapshot,
                ]);

                if ($existingItem) {
                    $existingItem->update($itemAttributes);
                    $item = $existingItem;
                } else {
                    $item = PayrollItem::create(array_merge($itemAttributes, [
                        'payroll_run_id' => $run->id,
                        'staff_profile_id' => $staff->id,
                        'payslip_number' => PayrollItem::generatePayslipNumber($year, $month),
                        'payment_status' => PayrollItem::PAYMENT_UNPAID,
                    ]));
                }

                $this->syncPayrollItemLines($item, $structure);
            }

            // Remove stale draft items for staff no longer eligible
            $run->items()->whereNotIn('staff_profile_id', $keptStaffIds)->delete();

            $this->recalculateRunTotals($run);

            ActivityLogger::log(
                action: $existingRun ? 'payroll_run_regenerated' : 'payroll_run_generated',
                description: ($existingRun ? 'Regenerated' : 'Generated')." draft payroll run for {$periodLabel} (".count($keptStaffIds).' staff)',
                subject: $run,
                properties: [
                    'payroll_run_id' => $run->id,
                    'year' => $year,
                    'month' => $month,
                    'staff_count' => count($keptStaffIds),
                ]
            );

            return $run->fresh(['items.staffProfile', 'items.lines']);
        });
    }

    /**
     * Update manual adjustments / LOP days on a draft payroll item.
     *
     * @param  array{lop_days?: float|int|string, bonus_adjustment?: float|int|string, deduction_adjustment?: float|int|string, adjustment_reason?: ?string}  $data
     */
    public function updateDraftItem(PayrollItem $item, array $data): PayrollItem
    {
        return DB::connection('tenant')->transaction(function () use ($item, $data): PayrollItem {
            $lockedItem = PayrollItem::with(['run', 'salaryStructure.items.component'])
                ->lockForUpdate()
                ->findOrFail($item->id);

            $run = PayrollRun::lockForUpdate()->findOrFail($lockedItem->payroll_run_id);
            if ($run->isLocked()) {
                throw ValidationException::withMessages([
                    'payroll' => 'This payroll run is locked and can no longer be modified.',
                ]);
            }

            $workingDays = (float) $lockedItem->working_days;
            $lopDays = array_key_exists('lop_days', $data)
                ? max(0.0, min($workingDays, round((float) $data['lop_days'], 2)))
                : (float) $lockedItem->lop_days;

            $bonusAdjustment = array_key_exists('bonus_adjustment', $data)
                ? max(0.0, round((float) $data['bonus_adjustment'], 2))
                : (float) $lockedItem->bonus_adjustment;

            $deductionAdjustment = array_key_exists('deduction_adjustment', $data)
                ? max(0.0, round((float) $data['deduction_adjustment'], 2))
                : (float) $lockedItem->deduction_adjustment;

            $adjustmentReason = array_key_exists('adjustment_reason', $data)
                ? (trim((string) $data['adjustment_reason']) ?: null)
                : $lockedItem->adjustment_reason;

            $payableDays = max(0.0, round($workingDays - $lopDays, 2));

            $amounts = $this->computePayrollItemAmounts(
                (float) $lockedItem->structure_gross,
                (float) $lockedItem->structure_deductions,
                $workingDays,
                $lopDays,
                $bonusAdjustment,
                $deductionAdjustment
            );

            $lockedItem->update(array_merge($amounts, [
                'lop_days' => $lopDays,
                'payable_days' => $payableDays,
                'bonus_adjustment' => $bonusAdjustment,
                'deduction_adjustment' => $deductionAdjustment,
                'adjustment_reason' => $adjustmentReason,
            ]));

            $this->syncPayrollItemLines($lockedItem, $lockedItem->salaryStructure);
            $this->recalculateRunTotals($run);

            ActivityLogger::log(
                action: 'payroll_item_adjusted',
                description: "Adjusted draft payslip {$lockedItem->payslip_number} (LOP: {$lopDays}d, Bonus: {$bonusAdjustment}, Extra Deduction: {$deductionAdjustment})",
                subject: $lockedItem,
                properties: [
                    'payroll_run_id' => $run->id,
                    'payroll_item_id' => $lockedItem->id,
                    'lop_days' => $lopDays,
                    'bonus_adjustment' => $bonusAdjustment,
                    'deduction_adjustment' => $deductionAdjustment,
                    'net_payable' => $lockedItem->net_payable,
                ]
            );

            return $lockedItem->fresh(['lines', 'staffProfile']);
        });
    }

    /**
     * Lock/finalize a draft payroll run so payslips become immutable and eligible for payment & staff portal access.
     */
    public function lockRun(PayrollRun $run, int $userId): PayrollRun
    {
        return DB::connection('tenant')->transaction(function () use ($run, $userId): PayrollRun {
            $lockedRun = PayrollRun::lockForUpdate()->findOrFail($run->id);

            if ($lockedRun->isLocked()) {
                throw ValidationException::withMessages([
                    'payroll' => 'Payroll run is already locked.',
                ]);
            }

            if ($lockedRun->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'payroll' => 'Cannot lock an empty payroll run.',
                ]);
            }

            $this->recalculateRunTotals($lockedRun);

            $lockedRun->update([
                'status' => PayrollRun::STATUS_LOCKED,
                'locked_by' => $userId,
                'locked_at' => now(),
            ]);

            ActivityLogger::log(
                action: 'payroll_run_locked',
                description: "Locked payroll run for {$lockedRun->period_label} (Net: {$lockedRun->total_net})",
                subject: $lockedRun,
                properties: [
                    'payroll_run_id' => $lockedRun->id,
                    'total_net' => $lockedRun->total_net,
                    'staff_count' => $lockedRun->total_staff_count,
                ]
            );

            return $lockedRun->fresh();
        });
    }

    /**
     * Delete a draft payroll run. Locked runs cannot be deleted.
     */
    public function deleteDraftRun(PayrollRun $run): void
    {
        DB::connection('tenant')->transaction(function () use ($run): void {
            $lockedRun = PayrollRun::lockForUpdate()->findOrFail($run->id);

            if ($lockedRun->isLocked()) {
                throw ValidationException::withMessages([
                    'payroll' => 'Locked payroll runs cannot be deleted.',
                ]);
            }

            ActivityLogger::log(
                action: 'payroll_run_deleted',
                description: "Deleted draft payroll run for {$lockedRun->period_label}",
                subject: $lockedRun,
                properties: ['payroll_run_id' => $lockedRun->id, 'period_label' => $lockedRun->period_label]
            );

            $lockedRun->delete();
        });
    }

    /**
     * Mark a single payslip in a locked payroll run as paid.
     *
     * @param  array{payment_date: string, payment_mode: string, payment_reference?: ?string, payment_notes?: ?string}  $data
     */
    public function markItemPaid(PayrollItem $item, array $data, int $userId): PayrollItem
    {
        return DB::connection('tenant')->transaction(function () use ($item, $data, $userId): PayrollItem {
            $lockedItem = PayrollItem::lockForUpdate()->findOrFail($item->id);
            $run = PayrollRun::lockForUpdate()->findOrFail($lockedItem->payroll_run_id);

            if (! $run->isLocked()) {
                throw ValidationException::withMessages([
                    'payroll' => 'Payroll run must be locked before marking salary payments.',
                ]);
            }

            $lockedItem->update([
                'payment_status' => PayrollItem::PAYMENT_PAID,
                'payment_date' => Carbon::parse($data['payment_date'])->toDateString(),
                'payment_mode' => $data['payment_mode'],
                'payment_reference' => ! empty($data['payment_reference']) ? trim((string) $data['payment_reference']) : null,
                'payment_notes' => ! empty($data['payment_notes']) ? trim((string) $data['payment_notes']) : null,
                'paid_by' => $userId,
                'paid_at' => now(),
            ]);

            $this->recalculateRunTotals($run);

            ActivityLogger::log(
                action: 'payroll_payment_recorded',
                description: "Marked payslip {$lockedItem->payslip_number} paid via {$data['payment_mode']}",
                subject: $lockedItem,
                properties: [
                    'payroll_run_id' => $run->id,
                    'payroll_item_id' => $lockedItem->id,
                    'net_payable' => $lockedItem->net_payable,
                    'payment_mode' => $data['payment_mode'],
                    'payment_reference' => $lockedItem->payment_reference,
                ]
            );

            return $lockedItem->fresh();
        });
    }

    /**
     * Bulk mark unpaid payslips in a locked payroll run as paid.
     *
     * @param  list<int>  $itemIds
     * @param  array{payment_date: string, payment_mode: string, payment_reference?: ?string, payment_notes?: ?string}  $data
     */
    public function bulkMarkPaid(PayrollRun $run, array $itemIds, array $data, int $userId): int
    {
        return DB::connection('tenant')->transaction(function () use ($run, $itemIds, $data, $userId): int {
            $lockedRun = PayrollRun::lockForUpdate()->findOrFail($run->id);

            if (! $lockedRun->isLocked()) {
                throw ValidationException::withMessages([
                    'payroll' => 'Payroll run must be locked before marking salary payments.',
                ]);
            }

            $query = PayrollItem::where('payroll_run_id', $lockedRun->id)
                ->where('payment_status', PayrollItem::PAYMENT_UNPAID);

            if ($itemIds !== []) {
                $query->whereIn('id', $itemIds);
            }

            $items = $query->lockForUpdate()->get();
            if ($items->isEmpty()) {
                return 0;
            }

            $paymentDate = Carbon::parse($data['payment_date'])->toDateString();
            $reference = ! empty($data['payment_reference']) ? trim((string) $data['payment_reference']) : null;
            $notes = ! empty($data['payment_notes']) ? trim((string) $data['payment_notes']) : null;
            $now = now();

            foreach ($items as $item) {
                $item->update([
                    'payment_status' => PayrollItem::PAYMENT_PAID,
                    'payment_date' => $paymentDate,
                    'payment_mode' => $data['payment_mode'],
                    'payment_reference' => $reference,
                    'payment_notes' => $notes,
                    'paid_by' => $userId,
                    'paid_at' => $now,
                ]);
            }

            $this->recalculateRunTotals($lockedRun);

            ActivityLogger::log(
                action: 'payroll_bulk_payment_recorded',
                description: "Marked {$items->count()} payslip(s) paid for {$lockedRun->period_label} via {$data['payment_mode']}",
                subject: $lockedRun,
                properties: [
                    'payroll_run_id' => $lockedRun->id,
                    'paid_count' => $items->count(),
                    'payment_mode' => $data['payment_mode'],
                ]
            );

            return $items->count();
        });
    }

    /**
     * Compute gross, LOP, deduction, and net amounts for a single payslip.
     *
     * @return array{
     *     structure_gross: float,
     *     structure_deductions: float,
     *     lop_deduction: float,
     *     gross_earnings: float,
     *     total_deductions: float,
     *     net_payable: float
     * }
     */
    protected function computePayrollItemAmounts(
        float $structureGross,
        float $structureDeductions,
        float $workingDays,
        float $lopDays,
        float $bonusAdjustment,
        float $deductionAdjustment
    ): array {
        $lopDeduction = $workingDays > 0 && $lopDays > 0
            ? min($structureGross, round(($structureGross / $workingDays) * $lopDays, 2))
            : 0.0;

        $grossEarnings = round($structureGross + $bonusAdjustment, 2);
        $totalDeductions = round($structureDeductions + $lopDeduction + $deductionAdjustment, 2);
        $netPayable = max(0.0, round($grossEarnings - $totalDeductions, 2));

        return [
            'structure_gross' => round($structureGross, 2),
            'structure_deductions' => round($structureDeductions, 2),
            'lop_deduction' => $lopDeduction,
            'gross_earnings' => $grossEarnings,
            'total_deductions' => $totalDeductions,
            'net_payable' => $netPayable,
        ];
    }

    /**
     * Rebuild payslip line items from the structure components, dynamic LOP, and manual adjustments.
     */
    protected function syncPayrollItemLines(PayrollItem $item, ?StaffSalaryStructure $structure): void
    {
        if ($structure) {
            $structure->loadMissing('items.component');
            $item->lines()->delete();

            $sortOrder = 1;
            foreach ($structure->items as $structureItem) {
                $component = $structureItem->component;
                if (! $component) {
                    continue;
                }

                PayrollItemLine::create([
                    'payroll_item_id' => $item->id,
                    'salary_component_id' => $component->id,
                    'name' => $component->name,
                    'name_hi' => $component->name_hi,
                    'type' => $component->type,
                    'amount' => $structureItem->monthly_amount,
                    'is_system_lop' => false,
                    'is_adjustment' => false,
                    'sort_order' => $sortOrder++,
                ]);
            }
        } else {
            // Preserve component lines if structure was soft-deleted, only rebuild LOP & adjustments
            $item->lines()
                ->where(function ($q): void {
                    $q->where('is_system_lop', true)->orWhere('is_adjustment', true);
                })
                ->delete();
        }

        $nextOrder = ((int) $item->lines()->max('sort_order')) + 1;

        if ((float) $item->bonus_adjustment > 0) {
            PayrollItemLine::create([
                'payroll_item_id' => $item->id,
                'salary_component_id' => null,
                'name' => $item->adjustment_reason ? "Bonus / Adjustment ({$item->adjustment_reason})" : 'Bonus / Extra Earning',
                'name_hi' => 'बोनस / अतिरिक्त भत्ता',
                'type' => SalaryComponent::TYPE_EARNING,
                'amount' => $item->bonus_adjustment,
                'is_system_lop' => false,
                'is_adjustment' => true,
                'sort_order' => $nextOrder++,
            ]);
        }

        if ((float) $item->lop_deduction > 0) {
            PayrollItemLine::create([
                'payroll_item_id' => $item->id,
                'salary_component_id' => null,
                'name' => 'Loss of Pay (LOP — '.rtrim(rtrim(number_format((float) $item->lop_days, 2, '.', ''), '0'), '.').' day(s))',
                'name_hi' => 'अवैतनिक अवकाश कटौती (LOP)',
                'type' => SalaryComponent::TYPE_DEDUCTION,
                'amount' => $item->lop_deduction,
                'is_system_lop' => true,
                'is_adjustment' => false,
                'sort_order' => $nextOrder++,
            ]);
        }

        if ((float) $item->deduction_adjustment > 0) {
            PayrollItemLine::create([
                'payroll_item_id' => $item->id,
                'salary_component_id' => null,
                'name' => $item->adjustment_reason ? "Other Deduction ({$item->adjustment_reason})" : 'Other Deduction Adjustment',
                'name_hi' => 'अन्य कटौती समायोजन',
                'type' => SalaryComponent::TYPE_DEDUCTION,
                'amount' => $item->deduction_adjustment,
                'is_system_lop' => false,
                'is_adjustment' => true,
                'sort_order' => $nextOrder++,
            ]);
        }
    }

    /**
     * Recompute aggregate totals on the parent PayrollRun.
     */
    protected function recalculateRunTotals(PayrollRun $run): void
    {
        $totals = PayrollItem::where('payroll_run_id', $run->id)
            ->selectRaw("
                count(*) as staff_count,
                coalesce(sum(gross_earnings), 0) as total_gross,
                coalesce(sum(total_deductions), 0) as total_deductions,
                coalesce(sum(net_payable), 0) as total_net,
                coalesce(sum(case when payment_status = 'paid' then net_payable else 0 end), 0) as total_paid
            ")
            ->first();

        $run->update([
            'total_staff_count' => (int) ($totals->staff_count ?? 0),
            'total_gross' => round((float) ($totals->total_gross ?? 0), 2),
            'total_deductions' => round((float) ($totals->total_deductions ?? 0), 2),
            'total_net' => round((float) ($totals->total_net ?? 0), 2),
            'total_paid' => round((float) ($totals->total_paid ?? 0), 2),
        ]);
    }

    /**
     * Snapshot immutable employee & bank metadata onto the payslip row.
     *
     * @return array<string, mixed>
     */
    protected function buildStaffSnapshot(StaffProfile $staff): array
    {
        return [
            'employee_code' => $staff->employee_code,
            'full_name' => $staff->full_name,
            'full_name_hi' => $staff->full_name_hi,
            'staff_type' => $staff->staff_type,
            'designation' => $staff->designation,
            'designation_hi' => $staff->designation_hi,
            'department' => $staff->department,
            'department_hi' => $staff->department_hi,
            'joining_date' => $staff->joining_date?->toDateString(),
            'pan_number' => $staff->pan_number,
            'bank_name' => $staff->bank_name,
            'bank_account_number' => $staff->bank_account_number,
            'ifsc_code' => $staff->ifsc_code,
            'uan_number' => $staff->uan_number,
        ];
    }
}
