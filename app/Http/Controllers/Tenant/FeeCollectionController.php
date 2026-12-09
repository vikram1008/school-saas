<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\FeeCollectionsExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Notifications\FeePaymentReceived;
use App\Services\ActivityLogger;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class FeeCollectionController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected FeeService $feeService) {}

    // Fee collection dashboard
    public function index(Request $request)
    {
        $user = $this->tenantUser();
        // Staff need at least one of the two fee permissions
        if ($user->isStaff() && ! $user->hasPermission('can_view_fee_reports') && ! $user->hasPermission('can_collect_fees')) {
            abort(403, "You don't have permission to access fee collections.");
        }

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        // Recent collections
        $recentCollections = FeeCollection::with(['student', 'items.demand.feeHead', 'items.feeHead'])
            ->latest()
            ->take(10)
            ->get();

        // Summary stats
        $stats = [
            'total_collected_today' => FeeCollection::whereDate('collection_date', today())->sum('total_amount'),
            'total_collected_month' => FeeCollection::whereMonth('collection_date', now()->month)->sum('total_amount'),
            'pending_demands' => FeeDemand::whereIn('status', ['pending', 'partial', 'overdue'])->count(),
            'overdue_demands' => FeeDemand::where('status', 'overdue')
                ->orWhere(fn ($q) => $q->where('status', 'pending')->where('due_date', '<', today()))
                ->count(),
        ];

        // Pass a flag so the view can hide collection buttons for view-only staff
        $canCollect = $user->hasPermission('can_collect_fees');

        return view('tenant.fees.collections.index', compact(
            'activeYear', 'classes', 'recentCollections', 'stats', 'canCollect'
        ));
    }

    // Show student fee ledger
    public function studentLedger(Request $request)
    {
        $user = $this->tenantUser();
        if ($user->isStaff() && ! $user->hasPermission('can_view_fee_reports') && ! $user->hasPermission('can_collect_fees')) {
            abort(403, "You don't have permission to view fee ledgers.");
        }

        $request->validate([
            'student_id' => ['required', Rule::exists(StudentProfile::class, 'id')],
        ]);

        $student = StudentProfile::with(['class', 'section'])->findOrFail($request->student_id);
        $activeYear = AcademicYear::active();
        $summary = $this->feeService->getStudentFeeSummary($student, $activeYear?->id);
        $collections = FeeCollection::with(['items.demand.feeHead', 'items.feeHead'])
            ->where('student_profile_id', $student->id)
            ->latest()
            ->get();

        return view('tenant.fees.collections.ledger', compact(
            'student', 'activeYear', 'summary', 'collections'
        ));
    }

    // Collect fee form
    public function create(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_collect_fees');

        $activeYear = AcademicYear::active();
        [$feeHeads, $headDefaultAmounts, $headDefaultPeriods] = $this->buildFeeHeadDefaults(null, $activeYear);
        $student = null;
        $demands = collect();

        if ($request->filled('student_id')) {
            $student = StudentProfile::with(['class', 'section', 'familyDetail'])
                ->findOrFail($request->student_id);

            $demands = FeeDemand::with('feeHead')
                ->where('student_profile_id', $student->id)
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->orderBy('due_date')
                ->get();

            [$feeHeads, $headDefaultAmounts, $headDefaultPeriods] = $this->buildFeeHeadDefaults($student, $activeYear);
        }

        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        return view('tenant.fees.collections.create', compact(
            'student',
            'demands',
            'classes',
            'activeYear',
            'feeHeads',
            'headDefaultAmounts',
            'headDefaultPeriods'
        ));
    }

    // Process payment
    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_collect_fees');

        [$validated, $demandIds, $amounts, $extraItems] = $this->validatePaymentPayload($request);

        $student = StudentProfile::findOrFail($validated['student_id']);

        $collection = $this->feeService->collectPayment(
            student: $student,
            demandIds: $demandIds,
            amounts: $amounts,
            paymentMode: $validated['payment_mode'],
            collectionDate: $validated['collection_date'],
            collectedBy: Auth::guard('tenant')->id(),
            reference: $request->payment_reference,
            notes: $request->notes,
            extraItems: $extraItems,
        );

        ActivityLogger::log(
            action: 'fee_collected',
            description: 'Fee payment of ₹'.number_format($collection->total_amount, 2)." collected for {$student->full_name} (Receipt: {$collection->receipt_number})",
            subject: $collection,
            properties: [
                'receipt_number' => $collection->receipt_number,
                'student_name' => $student->full_name,
                'total_amount' => (float) $collection->total_amount,
                'payment_mode' => $request->payment_mode,
            ]
        );

        try {
            $notifiableUsers = collect();
            if ($student->user) {
                $notifiableUsers->push($student->user);
            }
            if ($student->parents) {
                foreach ($student->parents as $parentProfile) {
                    if ($parentProfile->user) {
                        $notifiableUsers->push($parentProfile->user);
                    }
                }
            }
            if ($notifiableUsers->isNotEmpty()) {
                Notification::send($notifiableUsers->unique('id'), new FeePaymentReceived($collection));
            }
        } catch (\Throwable $e) {
            Log::warning('Fee payment notification failed: '.$e->getMessage());
        }

        return redirect()
            ->route('tenant.fees.collections.ledger', ['student_id' => $student->id])
            ->with('success', "Payment collected. Receipt: {$collection->receipt_number}")
            ->with('recent_receipt_id', $collection->id)
            ->with('recent_receipt_number', $collection->receipt_number);
    }

    /**
     * Edit an existing fee collection / receipt (school admin only).
     */
    public function edit(FeeCollection $feeCollection)
    {
        $this->requireAdmin();

        $feeCollection->load([
            'student.class',
            'student.section',
            'student.familyDetail',
            'items.demand.feeHead',
            'items.feeHead',
            'collectedBy',
        ]);

        $student = $feeCollection->student;
        $activeYear = AcademicYear::active();
        [$feeHeads, $headDefaultAmounts, $headDefaultPeriods] = $this->buildFeeHeadDefaults($student, $activeYear);

        $existingDemandItems = $feeCollection->items
            ->whereNotNull('fee_demand_id')
            ->keyBy('fee_demand_id');

        $demands = FeeDemand::with('feeHead')
            ->where('student_profile_id', $student->id)
            ->where(function ($q) use ($existingDemandItems, $activeYear): void {
                $q->where(function ($pending) use ($activeYear): void {
                    $pending->when($activeYear, fn ($ay) => $ay->where('academic_year_id', $activeYear->id))
                        ->whereIn('status', ['pending', 'partial', 'overdue']);
                });

                if ($existingDemandItems->isNotEmpty()) {
                    $q->orWhereIn('id', $existingDemandItems->keys()->all());
                }
            })
            ->orderBy('due_date')
            ->get();

        $existingExtraItems = $feeCollection->items
            ->whereNull('fee_demand_id')
            ->map(fn ($item) => [
                'fee_head_id' => $item->fee_head_id,
                'item_name' => $item->fee_head_id ? '' : ($item->item_name ?? ''),
                'period_label' => $item->period_label ?? '',
                'amount' => number_format((float) $item->amount_paid, 2, '.', ''),
            ])
            ->values()
            ->all();

        return view('tenant.fees.collections.edit', compact(
            'feeCollection',
            'student',
            'demands',
            'existingDemandItems',
            'existingExtraItems',
            'activeYear',
            'feeHeads',
            'headDefaultAmounts',
            'headDefaultPeriods'
        ));
    }

    /**
     * Update an existing fee collection / receipt (school admin only).
     */
    public function update(Request $request, FeeCollection $feeCollection)
    {
        $this->requireAdmin();

        $feeCollection->load(['student', 'items']);
        $previousTotal = (float) $feeCollection->total_amount;
        $previousMode = $feeCollection->payment_mode;
        $previousDate = $feeCollection->collection_date?->toDateString();

        [$validated, $demandIds, $amounts, $extraItems] = $this->validatePaymentPayload($request, requireStudentId: false);

        $updated = $this->feeService->updateCollection(
            collection: $feeCollection,
            demandIds: $demandIds,
            amounts: $amounts,
            paymentMode: $validated['payment_mode'],
            collectionDate: $validated['collection_date'],
            reference: $request->payment_reference,
            notes: $request->notes,
            extraItems: $extraItems,
        );

        ActivityLogger::log(
            action: 'fee_updated',
            description: "Fee receipt {$updated->receipt_number} for {$updated->student->full_name} updated by admin (₹".number_format($previousTotal, 2).' → ₹'.number_format($updated->total_amount, 2).')',
            subject: $updated,
            properties: [
                'receipt_number' => $updated->receipt_number,
                'student_name' => $updated->student->full_name,
                'old_total' => $previousTotal,
                'new_total' => (float) $updated->total_amount,
                'old_payment_mode' => $previousMode,
                'new_payment_mode' => $updated->payment_mode,
                'old_collection_date' => $previousDate,
                'new_collection_date' => $updated->collection_date?->toDateString(),
            ]
        );

        return redirect()
            ->route('tenant.fees.collections.ledger', ['student_id' => $updated->student_profile_id])
            ->with('success', "Receipt {$updated->receipt_number} updated successfully.")
            ->with('recent_receipt_id', $updated->id)
            ->with('recent_receipt_number', $updated->receipt_number);
    }

    /**
     * Build active fee heads and student/class default amounts for collection forms.
     *
     * @return array{0: Collection<int, FeeHead>, 1: array<int, float>, 2: array<int, string>}
     */
    protected function buildFeeHeadDefaults(?StudentProfile $student, ?AcademicYear $activeYear): array
    {
        $feeHeads = FeeHead::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $headDefaultAmounts = [];
        $headDefaultPeriods = [];

        foreach ($feeHeads as $head) {
            $headDefaultPeriods[$head->id] = $head->frequency === 'one_time'
                ? 'One Time'
                : $this->feeService->getPeriodLabel($head->frequency, now());
        }

        if ($student && $activeYear && $student->class_id) {
            $structures = FeeStructure::where('academic_year_id', $activeYear->id)
                ->where('class_id', $student->class_id)
                ->where('is_active', true)
                ->pluck('amount', 'fee_head_id');

            $overrides = StudentFeeOverride::where('student_profile_id', $student->id)
                ->where('academic_year_id', $activeYear->id)
                ->pluck('amount', 'fee_head_id');

            foreach ($feeHeads as $head) {
                if ($overrides->has($head->id)) {
                    $headDefaultAmounts[$head->id] = (float) $overrides->get($head->id);
                } elseif ($structures->has($head->id)) {
                    $headDefaultAmounts[$head->id] = (float) $structures->get($head->id);
                }
            }
        }

        return [$feeHeads, $headDefaultAmounts, $headDefaultPeriods];
    }

    /**
     * Validate payment submission payload shared across create and edit flows.
     *
     * @return array{0: array<string, mixed>, 1: array<int, int|string>, 2: array<int|string, mixed>, 3: array<int, array<string, mixed>>}
     */
    protected function validatePaymentPayload(Request $request, bool $requireStudentId = true): array
    {
        $rules = [
            'payment_mode' => ['required', 'in:cash,upi,bank_transfer,cheque,dd,online'],
            'collection_date' => ['required', 'date'],
            'demand_ids' => ['nullable', 'array'],
            'demand_ids.*' => [Rule::exists(FeeDemand::class, 'id')],
            'amounts' => ['nullable', 'array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0.01'],
            'extra_items' => ['nullable', 'array'],
            'extra_items.*.fee_head_id' => ['nullable', Rule::exists(FeeHead::class, 'id')],
            'extra_items.*.item_name' => ['nullable', 'string', 'max:120'],
            'extra_items.*.period_label' => ['nullable', 'string', 'max:80'],
            'extra_items.*.amount' => ['nullable', 'numeric', 'min:0.01'],
        ];

        if ($requireStudentId) {
            $rules['student_id'] = ['required', Rule::exists(StudentProfile::class, 'id')];
        }

        $validated = $request->validate($rules);

        $demandIds = array_values(array_filter($validated['demand_ids'] ?? []));
        $amounts = $validated['amounts'] ?? [];
        $extraItems = $validated['extra_items'] ?? [];

        $hasPositiveDemand = false;
        foreach ($demandIds as $index => $demandId) {
            $amt = (float) ($amounts[$demandId] ?? $amounts[(string) $demandId] ?? $amounts[$index] ?? 0);
            if ($amt > 0) {
                $hasPositiveDemand = true;
                break;
            }
        }

        $hasPositiveExtra = false;
        foreach ($extraItems as $rowIndex => $row) {
            $amt = (float) ($row['amount'] ?? 0);
            $hasHead = ! empty($row['fee_head_id']);
            $hasName = trim((string) ($row['item_name'] ?? '')) !== '';

            if ($amt > 0 && ! $hasHead && ! $hasName) {
                throw ValidationException::withMessages([
                    "extra_items.{$rowIndex}.item_name" => 'Please select a fee head or enter a fee name for every item with an amount.',
                ]);
            }

            if ($amt > 0 && ($hasHead || $hasName)) {
                $hasPositiveExtra = true;
            }
        }

        if (! $hasPositiveDemand && ! $hasPositiveExtra) {
            throw ValidationException::withMessages([
                'items' => 'Please select at least one pending demand or add at least one fee item.',
            ]);
        }

        return [$validated, $demandIds, $amounts, $extraItems];
    }

    // Receipt view
    public function receipt(FeeCollection $feeCollection)
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_fee_reports', 'can_collect_fees');

        $feeCollection->load([
            'student.class',
            'student.section',
            'student.familyDetail',
            'items.demand.feeHead',
            'items.feeHead',
            'collectedBy',
        ]);

        return view('tenant.fees.collections.receipt', compact('feeCollection'));
    }

    // Generate demands manually
    public function generateDemands()
    {
        $this->tenantUser()->authorizePermission('can_collect_fees');

        $result = $this->feeService->generateMonthlyDemands();

        // Handle error case (e.g. no active academic year)
        if (isset($result['error'])) {
            return redirect()
                ->route('tenant.fees.collections.index')
                ->withErrors(['error' => $result['error']]);
        }

        return redirect()
            ->route('tenant.fees.collections.index')
            ->with('success', "Generated: {$result['generated']} demands. Skipped: {$result['skipped']}.");
    }

    // Waive demand
    public function waiveDemand(Request $request, FeeDemand $demand)
    {
        $this->tenantUser()->authorizePermission('can_waive_fees');

        $request->validate([
            'waive_reason' => ['required', 'string', 'max:255'],
        ]);

        $this->feeService->waivedDemand($demand, $request->waive_reason);

        ActivityLogger::log(
            action: 'fee_demand_waived',
            description: "Waived fee demand #{$demand->id} ({$demand->period_label}): {$request->waive_reason}",
            subject: $demand,
            properties: [
                'student_profile_id' => $demand->student_profile_id,
                'waive_reason' => $request->waive_reason,
            ]
        );

        return back()->with('success', 'Fee demand waived.');
    }

    // Ajax — search students
    public function searchStudents(Request $request)
    {
        $user = $this->tenantUser();
        if ($user->isStaff() && ! $user->hasPermission('can_view_fee_reports') && ! $user->hasPermission('can_collect_fees')) {
            abort(403);
        }

        $search = $request->q;
        $students = StudentProfile::with(['class', 'section'])
            ->where('status', 'active')
            ->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            })
            ->take(10)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'text' => $s->full_name.' ('.$s->admission_number.') — '.$s->class_section,
            ]);

        return response()->json(['results' => $students]);
    }

    public function export(Request $request)
    {
        $user = $this->tenantUser();
        if ($user->isStaff() && ! $user->hasPermission('can_view_fee_reports') && ! $user->hasPermission('can_collect_fees')) {
            abort(403);
        }

        $filename = 'fee_collections_'.now()->format('Y_m_d_His').'.xlsx';

        return Excel::download(
            new FeeCollectionsExport(
                $request->from_date,
                $request->to_date,
                $request->payment_mode ?? $request->payment_method,
                $request->class_id
            ),
            $filename
        );
    }
}
