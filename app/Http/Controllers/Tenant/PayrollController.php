<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\LeaveType;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SalaryComponent;
use App\Models\StaffProfile;
use App\Services\ActivityLogger;
use App\Services\PayrollService;
use App\Services\SchoolCalendarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected PayrollService $payrollService,
        protected SchoolCalendarService $calendarService
    ) {}

    /**
     * Monthly payroll runs dashboard.
     */
    public function index(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_payroll', 'can_manage_payroll');

        $selectedYear = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $selectedMonth = max(1, min(12, (int) $request->input('month', now()->month)));

        $runs = PayrollRun::with(['generatedBy', 'lockedBy'])
            ->withCount([
                'items as paid_items_count' => fn ($q) => $q->where('payment_status', PayrollItem::PAYMENT_PAID),
            ])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $activeStaffCount = StaffProfile::whereIn('status', ['active', 'on_leave'])->count();
        $configuredStructuresCount = StaffProfile::whereIn('status', ['active', 'on_leave'])
            ->whereHas('salaryStructures', fn ($q) => $q->where('is_active', true))
            ->count();

        $latestRun = $runs->first();
        $calendarPreview = $this->calendarService->getMonthSummary($selectedYear, $selectedMonth, forStaff: true);

        $months = collect(range(1, 12))->mapWithKeys(static fn (int $m): array => [
            $m => Carbon::createFromDate(2026, $m, 1)->format('F'),
        ]);

        return view('tenant.payroll.index', [
            'runs' => $runs,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'months' => $months,
            'activeStaffCount' => $activeStaffCount,
            'configuredStructuresCount' => $configuredStructuresCount,
            'latestRun' => $latestRun,
            'calendarPreview' => $calendarPreview,
            'canManage' => $user->hasPermission('can_manage_payroll'),
        ]);
    }

    /**
     * Salary components / pay heads and staff leave-type paid/LOP rules.
     */
    public function components(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_payroll', 'can_manage_payroll');

        $components = SalaryComponent::ordered()->get();
        $staffLeaveTypes = LeaveType::forStaff()->orderBy('sort_order')->orderBy('id')->get();

        return view('tenant.payroll.components', [
            'components' => $components,
            'earningsCount' => $components->where('type', SalaryComponent::TYPE_EARNING)->count(),
            'deductionsCount' => $components->where('type', SalaryComponent::TYPE_DEDUCTION)->count(),
            'staffLeaveTypes' => $staffLeaveTypes,
            'canManage' => $user->hasPermission('can_manage_payroll'),
        ]);
    }

    public function storeComponent(Request $request): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_payroll');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique(SalaryComponent::class, 'code')],
            'type' => ['required', Rule::in([SalaryComponent::TYPE_EARNING, SalaryComponent::TYPE_DEDUCTION])],
            'calculation_type' => ['required', Rule::in([
                SalaryComponent::CALC_FIXED,
                SalaryComponent::CALC_PERCENT_BASIC,
                SalaryComponent::CALC_PERCENT_GROSS,
            ])],
            'default_value' => ['required', 'numeric', 'min:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'is_statutory' => ['nullable', 'boolean'],
        ]);

        $component = SalaryComponent::create([
            'name' => trim($validated['name']),
            'name_hi' => isset($validated['name_hi']) && trim((string) $validated['name_hi']) !== '' ? trim((string) $validated['name_hi']) : null,
            'code' => Str::upper(trim($validated['code'])),
            'type' => $validated['type'],
            'calculation_type' => $validated['calculation_type'],
            'default_value' => round((float) $validated['default_value'], 2),
            'is_taxable' => $request->boolean('is_taxable', $validated['type'] === SalaryComponent::TYPE_EARNING),
            'is_statutory' => $request->boolean('is_statutory', false),
            'is_system' => false,
            'is_active' => true,
            'sort_order' => ((int) SalaryComponent::max('sort_order')) + 1,
        ]);

        ActivityLogger::log(
            action: 'payroll_component_created',
            description: "Created salary component {$component->name} ({$component->code})",
            subject: $component
        );

        return redirect()
            ->route('tenant.payroll.components')
            ->with('success', __('payroll.messages.component_created'));
    }

    public function updateComponent(Request $request, SalaryComponent $component): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_payroll');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'type' => ['required', Rule::in([SalaryComponent::TYPE_EARNING, SalaryComponent::TYPE_DEDUCTION])],
            'calculation_type' => ['required', Rule::in([
                SalaryComponent::CALC_FIXED,
                SalaryComponent::CALC_PERCENT_BASIC,
                SalaryComponent::CALC_PERCENT_GROSS,
            ])],
            'default_value' => ['required', 'numeric', 'min:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'is_statutory' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $component->update([
            'name' => trim($validated['name']),
            'name_hi' => isset($validated['name_hi']) && trim((string) $validated['name_hi']) !== '' ? trim((string) $validated['name_hi']) : null,
            'type' => $validated['type'],
            'calculation_type' => $validated['calculation_type'],
            'default_value' => round((float) $validated['default_value'], 2),
            'is_taxable' => $request->boolean('is_taxable', false),
            'is_statutory' => $request->boolean('is_statutory', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'payroll_component_updated',
            description: "Updated salary component {$component->name} ({$component->code})",
            subject: $component
        );

        return redirect()
            ->route('tenant.payroll.components')
            ->with('success', __('payroll.messages.component_updated'));
    }

    public function destroyComponent(SalaryComponent $component): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_payroll');

        if ($component->structureItems()->exists()) {
            return back()->withErrors(['error' => __('payroll.messages.component_in_use')]);
        }

        ActivityLogger::log(
            action: 'payroll_component_deleted',
            description: "Deleted salary component {$component->name} ({$component->code})",
            subject: $component
        );

        $component->delete();

        return redirect()
            ->route('tenant.payroll.components')
            ->with('success', __('payroll.messages.component_deleted'));
    }

    public function toggleLeaveTypePaid(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_payroll');

        if (! $leaveType->applicable_to_staff) {
            abort(404);
        }

        $isPaid = $request->has('is_paid')
            ? $request->boolean('is_paid')
            : ! $leaveType->is_paid;

        $leaveType->update(['is_paid' => $isPaid]);

        ActivityLogger::log(
            action: 'leave_type_paid_toggled',
            description: "Updated leave type {$leaveType->name} to ".($isPaid ? 'Paid' : 'Unpaid / LOP'),
            subject: $leaveType,
            properties: ['is_paid' => $isPaid]
        );

        return redirect()
            ->route('tenant.payroll.components')
            ->with('success', __('payroll.messages.leave_type_updated'));
    }

    /**
     * List staff salary structures.
     */
    public function structures(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_payroll', 'can_manage_payroll');

        $staffType = $request->input('staff_type', '');

        $staffList = StaffProfile::with(['activeSalaryStructure.items.component'])
            ->whereIn('status', ['active', 'on_leave'])
            ->when($staffType !== '', fn ($q) => $q->where('staff_type', $staffType))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $configuredCount = $staffList->filter(fn (StaffProfile $s): bool => $s->activeSalaryStructure !== null)->count();

        return view('tenant.payroll.structures', [
            'staffList' => $staffList,
            'staffType' => $staffType,
            'configuredCount' => $configuredCount,
            'unconfiguredCount' => max(0, $staffList->count() - $configuredCount),
            'canManage' => $user->hasPermission('can_manage_payroll'),
        ]);
    }

    /**
     * Edit/assign effective-dated salary structure & bank details for a specific staff member.
     */
    public function staffStructure(StaffProfile $staff): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_payroll', 'can_manage_payroll');

        $staff->load([
            'salaryStructures.items.component',
            'salaryStructures.creator',
        ]);

        $currentStructure = $staff->salaryStructures->firstWhere('is_active', true);
        $existingComponentIds = $currentStructure
            ? $currentStructure->items->pluck('salary_component_id')->all()
            : [];

        $components = SalaryComponent::query()
            ->where(function ($q) use ($existingComponentIds): void {
                $q->where('is_active', true);
                if ($existingComponentIds !== []) {
                    $q->orWhereIn('id', $existingComponentIds);
                }
            })
            ->ordered()
            ->get();

        return view('tenant.payroll.structure-edit', [
            'staff' => $staff,
            'components' => $components,
            'currentStructure' => $currentStructure,
            'structureHistory' => $staff->salaryStructures,
            'canManage' => $user->hasPermission('can_manage_payroll'),
        ]);
    }

    public function storeStructure(Request $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_payroll');

        $validated = $request->validate([
            'staff_profile_id' => ['required', 'integer', Rule::exists(StaffProfile::class, 'id')],
            'effective_from' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:40'],
            'ifsc_code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'uan_number' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.salary_component_id' => ['required', 'integer', Rule::exists(SalaryComponent::class, 'id')],
            'items.*.calculation_type' => ['required', Rule::in([
                SalaryComponent::CALC_FIXED,
                SalaryComponent::CALC_PERCENT_BASIC,
                SalaryComponent::CALC_PERCENT_GROSS,
            ])],
            'items.*.rate_or_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.enabled' => ['nullable', 'boolean'],
        ], [
            'ifsc_code.regex' => 'IFSC code must be an 11-character valid format (e.g. SBIN0001234).',
        ]);

        $staff = StaffProfile::findOrFail((int) $validated['staff_profile_id']);

        $selectedItems = collect($validated['items'])
            ->filter(static function (array $row): bool {
                $enabled = ! array_key_exists('enabled', $row) || filter_var($row['enabled'], FILTER_VALIDATE_BOOL);

                return $enabled && (float) ($row['rate_or_amount'] ?? 0) > 0;
            })
            ->values()
            ->all();

        $this->payrollService->assignSalaryStructure(
            staff: $staff,
            effectiveFrom: $validated['effective_from'],
            itemsInput: $selectedItems,
            notes: $validated['notes'] ?? null,
            userId: $user->id,
            bankDetails: [
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'ifsc_code' => isset($validated['ifsc_code']) && $validated['ifsc_code'] !== '' ? Str::upper($validated['ifsc_code']) : null,
                'uan_number' => $validated['uan_number'] ?? null,
            ]
        );

        return redirect()
            ->route('tenant.payroll.structures.staff', $staff)
            ->with('success', __('payroll.messages.structure_saved'));
    }

    public function generateRun(Request $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_payroll');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $run = $this->payrollService->generateMonthlyRun(
            year: (int) $validated['year'],
            month: (int) $validated['month'],
            userId: $user->id,
            notes: $validated['notes'] ?? null
        );

        return redirect()
            ->route('tenant.payroll.runs.show', $run)
            ->with('success', __('payroll.messages.run_generated', ['period' => $run->period_label]));
    }

    public function showRun(PayrollRun $payrollRun): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_payroll', 'can_manage_payroll');

        $payrollRun->load([
            'generatedBy',
            'lockedBy',
            'items.staffProfile',
            'items.lines',
            'items.paidBy',
        ]);

        $paidCount = $payrollRun->items->where('payment_status', PayrollItem::PAYMENT_PAID)->count();
        $unpaidCount = $payrollRun->items->where('payment_status', PayrollItem::PAYMENT_UNPAID)->count();

        return view('tenant.payroll.run', [
            'run' => $payrollRun,
            'paidCount' => $paidCount,
            'unpaidCount' => $unpaidCount,
            'paymentModes' => PayrollItem::paymentModeLabels(),
            'canManage' => $user->hasPermission('can_manage_payroll'),
        ]);
    }

    public function updateItem(Request $request, PayrollRun $payrollRun, PayrollItem $payrollItem): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_payroll');

        if ((int) $payrollItem->payroll_run_id !== (int) $payrollRun->id) {
            abort(404);
        }

        if ($payrollRun->isLocked()) {
            throw ValidationException::withMessages([
                'payroll' => __('payroll.messages.run_already_locked'),
            ]);
        }

        $validated = $request->validate([
            'lop_days' => ['required', 'numeric', 'min:0', 'max:'.(float) $payrollItem->working_days],
            'bonus_adjustment' => ['nullable', 'numeric', 'min:0'],
            'deduction_adjustment' => ['nullable', 'numeric', 'min:0'],
            'adjustment_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->payrollService->updateDraftItem($payrollItem, [
            'lop_days' => (float) $validated['lop_days'],
            'bonus_adjustment' => (float) ($validated['bonus_adjustment'] ?? 0),
            'deduction_adjustment' => (float) ($validated['deduction_adjustment'] ?? 0),
            'adjustment_reason' => $validated['adjustment_reason'] ?? null,
        ]);

        return redirect()
            ->route('tenant.payroll.runs.show', $payrollRun)
            ->with('success', __('payroll.messages.item_updated'));
    }

    public function lockRun(PayrollRun $payrollRun): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_payroll');

        $this->payrollService->lockRun($payrollRun, $user->id);

        return redirect()
            ->route('tenant.payroll.runs.show', $payrollRun)
            ->with('success', __('payroll.messages.run_locked'));
    }

    public function destroyRun(PayrollRun $payrollRun): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_payroll');

        $this->payrollService->deleteDraftRun($payrollRun);

        return redirect()
            ->route('tenant.payroll.index')
            ->with('success', __('payroll.messages.run_deleted'));
    }

    public function markPaid(Request $request, PayrollRun $payrollRun, PayrollItem $payrollItem): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_payroll');

        if ((int) $payrollItem->payroll_run_id !== (int) $payrollRun->id) {
            abort(404);
        }

        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', Rule::in(array_keys(PayrollItem::paymentModeLabels()))],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'payment_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $this->payrollService->markItemPaid($payrollItem, $validated, $user->id);

        return redirect()
            ->route('tenant.payroll.runs.show', $payrollRun)
            ->with('success', __('payroll.messages.payment_recorded'));
    }

    public function bulkMarkPaid(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_payroll');

        $validated = $request->validate([
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', Rule::in(array_keys(PayrollItem::paymentModeLabels()))],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'payment_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $itemIds = array_values(array_filter(array_map('intval', $validated['item_ids'] ?? [])));

        $count = $this->payrollService->bulkMarkPaid($payrollRun, $itemIds, $validated, $user->id);

        return redirect()
            ->route('tenant.payroll.runs.show', $payrollRun)
            ->with('success', __('payroll.messages.bulk_payment_recorded', ['count' => $count]));
    }

    /**
     * Printable A4 Payslip PDF (Admin / Payroll Staff).
     */
    public function printPayslip(PayrollItem $payrollItem): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_payroll', 'can_manage_payroll');

        $payrollItem->load(['run', 'staffProfile', 'lines', 'paidBy']);

        return view('tenant.payroll.payslip-print', [
            'item' => $payrollItem,
            'run' => $payrollItem->run,
            'isSelfService' => false,
        ]);
    }

    /**
     * Staff Portal: "My Payslips" self-service list (finalized/locked runs only).
     */
    public function myPayslips(Request $request): View
    {
        $user = $this->tenantUser();
        if (! $user->isStaffOrAdmin()) {
            abort(403, 'Only staff members can access personal payslips.');
        }

        $staffProfile = StaffProfile::where('user_id', $user->id)->first();
        $selectedYear = $request->filled('year') ? max(2020, min(2100, (int) $request->input('year'))) : null;

        $payslips = $staffProfile
            ? PayrollItem::with(['run'])
                ->where('staff_profile_id', $staffProfile->id)
                ->whereHas('run', function ($q) use ($selectedYear): void {
                    $q->where('status', PayrollRun::STATUS_LOCKED)
                        ->when($selectedYear !== null, fn ($yq) => $yq->where('year', $selectedYear));
                })
                ->join('payroll_runs', 'payroll_items.payroll_run_id', '=', 'payroll_runs.id')
                ->orderByDesc('payroll_runs.year')
                ->orderByDesc('payroll_runs.month')
                ->select('payroll_items.*')
                ->get()
            : collect();

        $availableYears = $staffProfile
            ? PayrollRun::where('status', PayrollRun::STATUS_LOCKED)
                ->whereHas('items', fn ($q) => $q->where('staff_profile_id', $staffProfile->id))
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
            : collect();

        $summary = [
            'count' => $payslips->count(),
            'total_gross' => round((float) $payslips->sum('gross_earnings'), 2),
            'total_deductions' => round((float) $payslips->sum('total_deductions'), 2),
            'total_net' => round((float) $payslips->sum('net_payable'), 2),
            'paid_count' => $payslips->where('payment_status', PayrollItem::PAYMENT_PAID)->count(),
        ];

        return view('tenant.payroll.my-payslips', [
            'staffProfile' => $staffProfile,
            'payslips' => $payslips,
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
            'summary' => $summary,
        ]);
    }

    /**
     * Staff Portal: Printable A4 Payslip PDF for the authenticated staff member (locked runs only).
     */
    public function myPayslipPrint(PayrollItem $payrollItem): View
    {
        $user = $this->tenantUser();
        if (! $user->isStaffOrAdmin()) {
            abort(403, 'Only staff members can access personal payslips.');
        }

        $staffProfile = StaffProfile::where('user_id', $user->id)->first();
        if (! $staffProfile || (int) $payrollItem->staff_profile_id !== (int) $staffProfile->id) {
            abort(403, 'You can only view your own payslips.');
        }

        $payrollItem->load(['run', 'staffProfile', 'lines', 'paidBy']);

        if (! $payrollItem->run || ! $payrollItem->run->isLocked()) {
            abort(403, 'This payslip is not finalized yet.');
        }

        return view('tenant.payroll.payslip-print', [
            'item' => $payrollItem,
            'run' => $payrollItem->run,
            'isSelfService' => true,
        ]);
    }
}
