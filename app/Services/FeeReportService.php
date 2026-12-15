<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\SchoolClass;
use App\Models\Section;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FeeReportService
{
    public const VALID_TABS = ['daily', 'summary', 'defaulters', 'monthly'];

    /**
     * Normalize request filter parameters and resolve dropdown options.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function resolveFilters(array $input, ?string $forcedTab = null): array
    {
        $tab = $forcedTab ?? (string) ($input['tab'] ?? 'daily');
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'daily';
        }

        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $activeYear = $academicYears->firstWhere('is_active', true);

        $rawAcademicYear = $input['academic_year_id'] ?? null;
        $hasExplicitDates = array_key_exists('from_date', $input) || array_key_exists('to_date', $input);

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
        } elseif (in_array($tab, ['monthly', 'defaulters'], true) || ! $hasExplicitDates) {
            if ($activeYear) {
                $academicYear = $activeYear;
                $academicYearId = $activeYear->id;
            }
        }

        $fromDate = $this->parseDate($input['from_date'] ?? null);
        $toDate = $this->parseDate($input['to_date'] ?? null);

        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $classesQuery = SchoolClass::query()->orderBy('order')->orderBy('name');
        if ($academicYear) {
            $classesQuery->where('academic_year_id', $academicYear->id);
        }
        $classes = $classesQuery->get();

        $classId = is_numeric($input['class_id'] ?? null) ? (int) $input['class_id'] : null;
        if ($classId && ! $classes->contains('id', $classId)) {
            $classId = SchoolClass::where('id', $classId)->exists() ? $classId : null;
        }

        $sectionsByClass = $classes->isNotEmpty()
            ? Section::whereIn('class_id', $classes->pluck('id'))
                ->orderBy('order')
                ->orderBy('name')
                ->get()
                ->groupBy('class_id')
            : collect();

        $sections = $classId
            ? ($sectionsByClass->get($classId) ?? Section::where('class_id', $classId)->orderBy('order')->get())
            : collect();

        $sectionId = is_numeric($input['section_id'] ?? null) ? (int) $input['section_id'] : null;
        if ($sectionId && (! $classId || ! $sections->contains('id', $sectionId))) {
            $sectionId = null;
        }

        $paymentModes = FeeCollection::paymentModeLabels();
        $rawPaymentMode = (string) ($input['payment_mode'] ?? $input['payment_method'] ?? '');
        $paymentMode = array_key_exists($rawPaymentMode, $paymentModes) ? $rawPaymentMode : null;

        $feeHeads = FeeHead::withTrashed()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $feeHeadId = is_numeric($input['fee_head_id'] ?? null) ? (int) $input['fee_head_id'] : null;
        if ($feeHeadId && ! $feeHeads->contains('id', $feeHeadId)) {
            $feeHeadId = null;
        }

        return [
            'tab' => $tab,
            'academicYears' => $academicYears,
            'activeYear' => $activeYear,
            'academicYear' => $academicYear,
            'academic_year_id' => $academicYearId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'classes' => $classes,
            'class_id' => $classId,
            'sections' => $sections,
            'sectionsByClass' => $sectionsByClass,
            'section_id' => $sectionId,
            'paymentModes' => $paymentModes,
            'payment_mode' => $paymentMode,
            'feeHeads' => $feeHeads,
            'fee_head_id' => $feeHeadId,
        ];
    }

    /**
     * Build the Daily Fee Collection Report dataset (receipt-wise & payment-mode totals).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDailyReport(array $filters): array
    {
        $collections = $this->queryCollections($filters)
            ->orderByDesc('collection_date')
            ->orderByDesc('id')
            ->get();

        $feeHeadId = $filters['fee_head_id'] ?? null;
        $modeKeys = array_keys(FeeCollection::paymentModeLabels());

        $modeTotals = [];
        foreach ($modeKeys as $mode) {
            $modeTotals[$mode] = [
                'mode' => $mode,
                'label' => FeeCollection::paymentModeLabels()[$mode] ?? strtoupper($mode),
                'count' => 0,
                'amount' => 0.0,
            ];
        }

        $rows = collect();
        $grandTotal = 0.0;

        foreach ($collections as $collection) {
            $amount = $this->effectiveAmountForCollection($collection, $feeHeadId);
            if ($feeHeadId && $amount <= 0) {
                continue;
            }

            $matchingItems = $this->matchingItemsForCollection($collection, $feeHeadId);
            $mode = (string) $collection->payment_mode;

            if (! isset($modeTotals[$mode])) {
                $modeTotals[$mode] = [
                    'mode' => $mode,
                    'label' => strtoupper(str_replace('_', ' ', $mode)),
                    'count' => 0,
                    'amount' => 0.0,
                ];
            }

            $modeTotals[$mode]['count']++;
            $modeTotals[$mode]['amount'] = round($modeTotals[$mode]['amount'] + $amount, 2);
            $grandTotal = round($grandTotal + $amount, 2);

            $headSummary = $matchingItems
                ->map(fn (FeeCollectionItem $item): string => $item->display_name)
                ->filter()
                ->unique()
                ->implode(', ');

            $rows->push([
                'collection' => $collection,
                'receipt_number' => $collection->receipt_number,
                'collection_date' => $collection->collection_date,
                'student' => $collection->student,
                'payment_mode' => $mode,
                'payment_reference' => $collection->payment_reference,
                'collected_by' => $collection->collectedBy?->name ?? 'System',
                'head_summary' => $headSummary !== '' ? $headSummary : 'Fee Payment',
                'filtered_amount' => $amount,
                'receipt_total' => (float) $collection->total_amount,
                'notes' => $collection->notes,
            ]);
        }

        return [
            'rows' => $rows,
            'modeTotals' => $modeTotals,
            'summary' => [
                'receipt_count' => $rows->count(),
                'grand_total' => $grandTotal,
                'cash_total' => $modeTotals['cash']['amount'] ?? 0.0,
                'upi_total' => $modeTotals['upi']['amount'] ?? 0.0,
                'bank_total' => round(($modeTotals['bank_transfer']['amount'] ?? 0.0) + ($modeTotals['online']['amount'] ?? 0.0), 2),
                'cheque_total' => round(($modeTotals['cheque']['amount'] ?? 0.0) + ($modeTotals['dd']['amount'] ?? 0.0), 2),
            ],
        ];
    }

    /**
     * Compute Daily Fee Collection KPIs & mode totals via SQL aggregation (no full model hydration).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDailyStats(array $filters): array
    {
        $modeKeys = array_keys(FeeCollection::paymentModeLabels());
        $modeTotals = [];
        foreach ($modeKeys as $mode) {
            $modeTotals[$mode] = [
                'mode' => $mode,
                'label' => FeeCollection::paymentModeLabels()[$mode] ?? strtoupper($mode),
                'count' => 0,
                'amount' => 0.0,
            ];
        }

        $feeHeadId = $filters['fee_head_id'] ?? null;

        if ($feeHeadId) {
            $collectionIdsSub = $this->queryCollections($filters, withRelations: false)
                ->select('fee_collections.id');

            $grouped = FeeCollectionItem::query()
                ->join('fee_collections', 'fee_collections.id', '=', 'fee_collection_items.fee_collection_id')
                ->leftJoin('fee_demands', 'fee_demands.id', '=', 'fee_collection_items.fee_demand_id')
                ->whereIn('fee_collections.id', $collectionIdsSub)
                ->where(function ($q) use ($feeHeadId): void {
                    $q->where('fee_collection_items.fee_head_id', $feeHeadId)
                        ->orWhere('fee_demands.fee_head_id', $feeHeadId);
                })
                ->selectRaw('fee_collections.payment_mode, COUNT(DISTINCT fee_collections.id) as receipt_count, COALESCE(SUM(fee_collection_items.amount_paid), 0) as total_amount')
                ->groupBy('fee_collections.payment_mode')
                ->get();
        } else {
            $grouped = $this->queryCollections($filters, withRelations: false)
                ->selectRaw('payment_mode, COUNT(*) as receipt_count, COALESCE(SUM(total_amount), 0) as total_amount')
                ->groupBy('payment_mode')
                ->get();
        }

        $grandTotal = 0.0;
        $receiptCount = 0;

        foreach ($grouped as $row) {
            $mode = (string) $row->payment_mode;
            $count = (int) $row->receipt_count;
            $amount = round((float) $row->total_amount, 2);

            if (! isset($modeTotals[$mode])) {
                $modeTotals[$mode] = [
                    'mode' => $mode,
                    'label' => strtoupper(str_replace('_', ' ', $mode)),
                    'count' => 0,
                    'amount' => 0.0,
                ];
            }

            $modeTotals[$mode]['count'] = $count;
            $modeTotals[$mode]['amount'] = $amount;
            $receiptCount += $count;
            $grandTotal = round($grandTotal + $amount, 2);
        }

        return [
            'modeTotals' => $modeTotals,
            'summary' => [
                'receipt_count' => $receiptCount,
                'grand_total' => $grandTotal,
                'cash_total' => $modeTotals['cash']['amount'] ?? 0.0,
                'upi_total' => $modeTotals['upi']['amount'] ?? 0.0,
                'bank_total' => round(($modeTotals['bank_transfer']['amount'] ?? 0.0) + ($modeTotals['online']['amount'] ?? 0.0), 2),
                'cheque_total' => round(($modeTotals['cheque']['amount'] ?? 0.0) + ($modeTotals['dd']['amount'] ?? 0.0), 2),
            ],
        ];
    }

    /**
     * Paginate Daily Fee Collection rows for server-side DataTables.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dtParams
     * @return array<string, mixed>
     */
    public function paginateDailyDataTable(array $filters, array $dtParams): array
    {
        $feeHeadId = $filters['fee_head_id'] ?? null;

        $baseQuery = $this->queryCollections($filters, withRelations: false);
        $recordsTotal = (clone $baseQuery)->count();

        $query = $this->queryCollections($filters, withRelations: true);

        $search = trim((string) ($dtParams['search'] ?? ''));
        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function (Builder $q) use ($like): void {
                $q->where('receipt_number', 'like', $like)
                    ->orWhere('payment_reference', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereHas('student', function (Builder $sq) use ($like): void {
                        $sq->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('admission_number', 'like', $like);
                    })
                    ->orWhereHas('collectedBy', fn (Builder $uq) => $uq->where('name', 'like', $like));
            });
        }

        $recordsFiltered = (clone $query)->count();

        $sortColumn = (string) ($dtParams['order_col'] ?? 'collection_date');
        $sortDir = strtolower((string) ($dtParams['order_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($sortColumn) {
            'receipt_number' => $query->orderBy('receipt_number', $sortDir)->orderBy('id', $sortDir),
            'payment_mode' => $query->orderBy('payment_mode', $sortDir)->orderByDesc('id'),
            'total_amount' => $query->orderBy('total_amount', $sortDir)->orderByDesc('id'),
            default => $query->orderBy('collection_date', $sortDir)->orderBy('id', $sortDir),
        };

        $start = max(0, (int) ($dtParams['start'] ?? 0));
        $requestedLength = (int) ($dtParams['length'] ?? 20);
        $length = $requestedLength === -1 ? 100 : min(max($requestedLength, 1), 100);

        $collections = $query->offset($start)->limit($length)->get();

        $rows = $collections->map(function (FeeCollection $collection) use ($feeHeadId): array {
            $amount = $this->effectiveAmountForCollection($collection, $feeHeadId);
            $matchingItems = $this->matchingItemsForCollection($collection, $feeHeadId);
            $headSummary = $matchingItems
                ->map(fn (FeeCollectionItem $item): string => $item->display_name)
                ->filter()
                ->unique()
                ->implode(', ');

            return [
                'id' => $collection->id,
                'receipt_number' => $collection->receipt_number,
                'collection_date' => $collection->collection_date?->format('d M Y') ?? '—',
                'student_name' => $collection->student?->full_name ?? '—',
                'admission_number' => $collection->student?->admission_number ?? '—',
                'class_section' => $collection->student?->class_section ?: '—',
                'head_summary' => $headSummary !== '' ? $headSummary : 'Fee Payment',
                'payment_mode' => (string) $collection->payment_mode,
                'payment_mode_label' => strtoupper(str_replace('_', ' ', (string) $collection->payment_mode)),
                'payment_reference' => $collection->payment_reference,
                'collected_by' => $collection->collectedBy?->name ?? 'System',
                'filtered_amount' => $amount,
                'receipt_total' => (float) $collection->total_amount,
                'is_head_filtered' => $feeHeadId !== null && abs((float) $collection->total_amount - $amount) > 0.009,
                'receipt_url' => route('tenant.fees.receipt', $collection, false),
            ];
        })->values();

        return [
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ];
    }

    /**
     * Build the Fee Collection Summary dataset (fee-head-wise and class-wise totals).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSummaryReport(array $filters): array
    {
        $collections = $this->queryCollections($filters)->get();
        $feeHeadId = $filters['fee_head_id'] ?? null;

        $headBuckets = [];
        $classBuckets = [];
        $grandTotal = 0.0;
        $receiptCount = 0;
        $uniqueStudentIds = [];

        foreach ($collections as $collection) {
            $collectionAmount = $this->effectiveAmountForCollection($collection, $feeHeadId);
            if ($feeHeadId && $collectionAmount <= 0) {
                continue;
            }

            $receiptCount++;
            $grandTotal = round($grandTotal + $collectionAmount, 2);
            if ($collection->student_profile_id) {
                $uniqueStudentIds[$collection->student_profile_id] = true;
            }

            // Class-wise aggregation
            $class = $collection->student?->class;
            $classKey = $class ? (string) $class->id : 'unassigned';
            if (! isset($classBuckets[$classKey])) {
                $classBuckets[$classKey] = [
                    'class_id' => $class?->id,
                    'class_name' => $class?->name ?? 'Unassigned Class',
                    'class_order' => $class?->order ?? 9999,
                    'receipt_count' => 0,
                    'student_ids' => [],
                    'cash' => 0.0,
                    'upi' => 0.0,
                    'bank_online' => 0.0,
                    'cheque_dd' => 0.0,
                    'total' => 0.0,
                ];
            }

            $classBuckets[$classKey]['receipt_count']++;
            if ($collection->student_profile_id) {
                $classBuckets[$classKey]['student_ids'][$collection->student_profile_id] = true;
            }
            $classBuckets[$classKey]['total'] = round($classBuckets[$classKey]['total'] + $collectionAmount, 2);

            $mode = (string) $collection->payment_mode;
            if ($mode === 'cash') {
                $classBuckets[$classKey]['cash'] = round($classBuckets[$classKey]['cash'] + $collectionAmount, 2);
            } elseif ($mode === 'upi') {
                $classBuckets[$classKey]['upi'] = round($classBuckets[$classKey]['upi'] + $collectionAmount, 2);
            } elseif (in_array($mode, ['bank_transfer', 'online'], true)) {
                $classBuckets[$classKey]['bank_online'] = round($classBuckets[$classKey]['bank_online'] + $collectionAmount, 2);
            } elseif (in_array($mode, ['cheque', 'dd'], true)) {
                $classBuckets[$classKey]['cheque_dd'] = round($classBuckets[$classKey]['cheque_dd'] + $collectionAmount, 2);
            }

            // Fee-head-wise aggregation
            $matchingItems = $this->matchingItemsForCollection($collection, $feeHeadId);

            if ($matchingItems->isEmpty()) {
                $headKey = 'unassigned';
                if (! isset($headBuckets[$headKey])) {
                    $headBuckets[$headKey] = [
                        'fee_head_id' => null,
                        'name' => 'General / Unitemized Receipts',
                        'frequency' => '—',
                        'item_count' => 0,
                        'receipt_ids' => [],
                        'total' => 0.0,
                    ];
                }
                $headBuckets[$headKey]['item_count']++;
                $headBuckets[$headKey]['receipt_ids'][$collection->id] = true;
                $headBuckets[$headKey]['total'] = round($headBuckets[$headKey]['total'] + $collectionAmount, 2);

                continue;
            }

            foreach ($matchingItems as $item) {
                $resolvedHead = $item->feeHead ?? $item->demand?->feeHead;
                $resolvedHeadId = $item->fee_head_id ?? $item->demand?->fee_head_id;

                if ($resolvedHeadId) {
                    $headKey = 'head_'.$resolvedHeadId;
                    $headName = $resolvedHead?->name ?? ($item->item_name ?: 'Fee Head #'.$resolvedHeadId);
                    $frequency = $resolvedHead?->frequency
                        ? ucwords(str_replace('_', ' ', $resolvedHead->frequency))
                        : '—';
                } else {
                    $headKey = 'custom_'.mb_strtolower(trim((string) ($item->item_name ?: 'Custom Fee')));
                    $headName = $item->item_name ?: 'Custom / Direct Fee';
                    $frequency = 'Direct / Custom';
                }

                if (! isset($headBuckets[$headKey])) {
                    $headBuckets[$headKey] = [
                        'fee_head_id' => $resolvedHeadId,
                        'name' => $headName,
                        'frequency' => $frequency,
                        'item_count' => 0,
                        'receipt_ids' => [],
                        'total' => 0.0,
                    ];
                }

                $itemAmount = (float) $item->amount_paid;
                $headBuckets[$headKey]['item_count']++;
                $headBuckets[$headKey]['receipt_ids'][$collection->id] = true;
                $headBuckets[$headKey]['total'] = round($headBuckets[$headKey]['total'] + $itemAmount, 2);
            }
        }

        $feeHeadRows = collect($headBuckets)
            ->map(function (array $row) use ($grandTotal): array {
                $row['receipt_count'] = count($row['receipt_ids']);
                unset($row['receipt_ids']);
                $row['share_percent'] = $grandTotal > 0
                    ? round(($row['total'] / $grandTotal) * 100, 1)
                    : 0.0;

                return $row;
            })
            ->sortByDesc('total')
            ->values();

        $classRows = collect($classBuckets)
            ->map(function (array $row) use ($grandTotal): array {
                $row['student_count'] = count($row['student_ids']);
                unset($row['student_ids']);
                $row['share_percent'] = $grandTotal > 0
                    ? round(($row['total'] / $grandTotal) * 100, 1)
                    : 0.0;

                return $row;
            })
            ->sortBy('class_order')
            ->values();

        return [
            'feeHeadRows' => $feeHeadRows,
            'classRows' => $classRows,
            'summary' => [
                'receipt_count' => $receiptCount,
                'student_count' => count($uniqueStudentIds),
                'fee_head_count' => $feeHeadRows->count(),
                'class_count' => $classRows->count(),
                'grand_total' => $grandTotal,
            ],
        ];
    }

    /**
     * Build the Pending Dues / Defaulters Report dataset (student-wise expected vs paid vs balance).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDefaultersReport(array $filters): array
    {
        $demands = $this->queryDemands($filters)
            ->orderBy('due_date')
            ->get();

        $today = today();

        $rows = $demands
            ->groupBy('student_profile_id')
            ->map(function (Collection $studentDemands) use ($today): ?array {
                $student = $studentDemands->first()?->student;
                if (! $student) {
                    return null;
                }

                $expected = round((float) $studentDemands->sum('amount_due'), 2);
                $paid = round((float) $studentDemands->sum('amount_paid'), 2);
                $balance = round((float) $studentDemands->sum('balance'), 2);

                if ($balance <= 0) {
                    return null;
                }

                $unpaidDemands = $studentDemands->filter(fn (FeeDemand $d): bool => (float) $d->balance > 0);
                $overdueDemands = $unpaidDemands->filter(function (FeeDemand $d) use ($today): bool {
                    return $d->status === 'overdue'
                        || ($d->due_date !== null && $d->due_date->lt($today));
                });

                $overdueBalance = round((float) $overdueDemands->sum('balance'), 2);
                $earliestDueDate = $unpaidDemands
                    ->pluck('due_date')
                    ->filter()
                    ->sort()
                    ->first();

                $pendingHeads = $unpaidDemands
                    ->map(fn (FeeDemand $d): string => $d->feeHead?->name ?? 'Fee')
                    ->unique()
                    ->implode(', ');

                return [
                    'student' => $student,
                    'admission_number' => $student->admission_number,
                    'student_name' => $student->full_name,
                    'class_name' => $student->class?->name ?? '—',
                    'section_name' => $student->section?->name ?? '—',
                    'class_section' => $student->class_section ?: '—',
                    'pending_demands_count' => $unpaidDemands->count(),
                    'overdue_demands_count' => $overdueDemands->count(),
                    'earliest_due_date' => $earliestDueDate,
                    'pending_heads' => $pendingHeads,
                    'expected_amount' => $expected,
                    'paid_amount' => $paid,
                    'balance_amount' => $balance,
                    'overdue_balance' => $overdueBalance,
                ];
            })
            ->filter()
            ->sortByDesc('balance_amount')
            ->values();

        return [
            'rows' => $rows,
            'summary' => [
                'defaulter_count' => $rows->count(),
                'total_expected' => round((float) $rows->sum('expected_amount'), 2),
                'total_paid' => round((float) $rows->sum('paid_amount'), 2),
                'total_balance' => round((float) $rows->sum('balance_amount'), 2),
                'total_overdue_balance' => round((float) $rows->sum('overdue_balance'), 2),
            ],
        ];
    }

    /**
     * Compute Pending Dues / Defaulters summary KPIs via SQL aggregation.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDefaultersStats(array $filters): array
    {
        $todayStr = today()->toDateString();
        $subQuery = $this->defaultersAggregateQuery($filters, $todayStr);

        $totals = DB::connection('tenant')
            ->query()
            ->fromSub($subQuery, 'defaulter_students')
            ->selectRaw('
                COUNT(*) as defaulter_count,
                SUM(CASE WHEN overdue_demands_count > 0 THEN 1 ELSE 0 END) as overdue_students_count,
                COALESCE(SUM(expected_amount), 0) as total_expected,
                COALESCE(SUM(paid_amount), 0) as total_paid,
                COALESCE(SUM(balance_amount), 0) as total_balance,
                COALESCE(SUM(overdue_balance), 0) as total_overdue_balance
            ')
            ->first();

        return [
            'summary' => [
                'defaulter_count' => (int) ($totals->defaulter_count ?? 0),
                'overdue_students_count' => (int) ($totals->overdue_students_count ?? 0),
                'total_expected' => round((float) ($totals->total_expected ?? 0), 2),
                'total_paid' => round((float) ($totals->total_paid ?? 0), 2),
                'total_balance' => round((float) ($totals->total_balance ?? 0), 2),
                'total_overdue_balance' => round((float) ($totals->total_overdue_balance ?? 0), 2),
            ],
        ];
    }

    /**
     * Paginate Student-Wise Pending Dues / Defaulters rows for server-side DataTables.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dtParams
     * @return array<string, mixed>
     */
    public function paginateDefaultersDataTable(array $filters, array $dtParams): array
    {
        $todayStr = today()->toDateString();

        $totalSub = $this->defaultersAggregateQuery($filters, $todayStr);
        $recordsTotal = DB::connection('tenant')
            ->query()
            ->fromSub($totalSub, 'def_total')
            ->count();

        $search = trim((string) ($dtParams['search'] ?? ''));
        $overdueOnly = (bool) ($dtParams['overdue_only'] ?? false);

        $filteredSub = $this->defaultersAggregateQuery($filters, $todayStr, $search, $overdueOnly);
        $recordsFiltered = DB::connection('tenant')
            ->query()
            ->fromSub($filteredSub, 'def_filtered')
            ->count();

        $sortColumn = (string) ($dtParams['order_col'] ?? 'balance_amount');
        $sortDir = strtolower((string) ($dtParams['order_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $orderedQuery = DB::connection('tenant')
            ->query()
            ->fromSub($filteredSub, 'def_rows');

        match ($sortColumn) {
            'student_name' => $orderedQuery->orderBy('first_name', $sortDir)->orderBy('last_name', $sortDir),
            'earliest_due_date' => $orderedQuery->orderBy('earliest_due_date', $sortDir),
            'expected_amount' => $orderedQuery->orderBy('expected_amount', $sortDir),
            'paid_amount' => $orderedQuery->orderBy('paid_amount', $sortDir),
            default => $orderedQuery->orderBy('balance_amount', $sortDir)->orderBy('first_name')->orderBy('last_name'),
        };

        $start = max(0, (int) ($dtParams['start'] ?? 0));
        $requestedLength = (int) ($dtParams['length'] ?? 20);
        $length = $requestedLength === -1 ? 100 : min(max($requestedLength, 1), 100);

        $pageRows = $orderedQuery->offset($start)->limit($length)->get();
        $studentIds = $pageRows->pluck('student_profile_id')->map(fn ($id): int => (int) $id)->all();

        $headsByStudent = collect();
        if ($studentIds !== []) {
            $headsByStudent = $this->queryDemands($filters)
                ->whereIn('student_profile_id', $studentIds)
                ->where('balance', '>', 0)
                ->get()
                ->groupBy('student_profile_id')
                ->map(fn (Collection $demands): string => $demands
                    ->map(fn (FeeDemand $d): string => $d->feeHead?->name ?? 'Fee')
                    ->unique()
                    ->implode(', '));
        }

        $data = $pageRows->map(function ($row) use ($headsByStudent): array {
            $studentId = (int) $row->student_profile_id;
            $expected = round((float) $row->expected_amount, 2);
            $paid = round((float) $row->paid_amount, 2);
            $balance = round((float) $row->balance_amount, 2);
            $overdueBalance = round((float) $row->overdue_balance, 2);
            $recoveryPct = $expected > 0 ? (int) round(($paid / $expected) * 100) : 0;

            $classSection = trim(
                ($row->class_name ?: '')
                .(filled($row->section_name) ? ' - '.$row->section_name : '')
            );

            $earliestDue = $row->earliest_due_date
                ? Carbon::parse($row->earliest_due_date)->format('d M Y')
                : '—';

            $studentName = trim(($row->first_name ?? '').' '.($row->last_name ?? ''));

            return [
                'student_id' => $studentId,
                'admission_number' => $row->admission_number,
                'student_name' => $studentName !== '' ? $studentName : '—',
                'class_section' => $classSection !== '' ? $classSection : '—',
                'pending_heads' => $headsByStudent->get($studentId, '—'),
                'pending_demands_count' => (int) $row->pending_demands_count,
                'overdue_demands_count' => (int) $row->overdue_demands_count,
                'earliest_due_date' => $earliestDue,
                'expected_amount' => $expected,
                'paid_amount' => $paid,
                'recovery_pct' => $recoveryPct,
                'balance_amount' => $balance,
                'overdue_balance' => $overdueBalance,
                'ledger_url' => route('tenant.fees.collections.ledger', ['student_id' => $studentId], false),
                'collect_url' => route('tenant.fees.collections.create', ['student_id' => $studentId], false),
            ];
        })->values();

        return [
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ];
    }

    /**
     * Build the Monthly Financial Summary dataset (month-by-month breakdown for the academic year).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildMonthlyReport(array $filters): array
    {
        /** @var AcademicYear|null $academicYear */
        $academicYear = $filters['academicYear'] ?? null;

        if ($academicYear?->start_date && $academicYear?->end_date) {
            $periodStart = $academicYear->start_date->copy()->startOfMonth();
            $periodEnd = $academicYear->end_date->copy()->startOfMonth();
        } else {
            $fyStartYear = now()->month >= 4 ? now()->year : now()->year - 1;
            $periodStart = Carbon::create($fyStartYear, 4, 1)->startOfMonth();
            $periodEnd = $periodStart->copy()->addMonths(11);
        }

        $buckets = [];
        $cursor = $periodStart->copy();
        $guard = 0;

        while ($cursor->lte($periodEnd) && $guard < 24) {
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'month_key' => $key,
                'month_label' => $cursor->format('F Y'),
                'short_label' => $cursor->format('M Y'),
                'receipt_count' => 0,
                'cash' => 0.0,
                'upi' => 0.0,
                'bank_transfer' => 0.0,
                'cheque' => 0.0,
                'dd' => 0.0,
                'online' => 0.0,
                'total_collected' => 0.0,
                'demand_expected' => 0.0,
                'demand_balance' => 0.0,
            ];
            $cursor->addMonth();
            $guard++;
        }

        $collections = $this->queryCollections($filters)->get();
        $feeHeadId = $filters['fee_head_id'] ?? null;

        foreach ($collections as $collection) {
            if (! $collection->collection_date) {
                continue;
            }

            $key = $collection->collection_date->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }

            $amount = $this->effectiveAmountForCollection($collection, $feeHeadId);
            if ($feeHeadId && $amount <= 0) {
                continue;
            }

            $buckets[$key]['receipt_count']++;
            $mode = (string) $collection->payment_mode;
            if (array_key_exists($mode, $buckets[$key])) {
                $buckets[$key][$mode] = round($buckets[$key][$mode] + $amount, 2);
            }
            $buckets[$key]['total_collected'] = round($buckets[$key]['total_collected'] + $amount, 2);
        }

        $demands = $this->queryDemands($filters)->get();
        foreach ($demands as $demand) {
            $date = $demand->due_date ?? $demand->period_start;
            if (! $date) {
                continue;
            }

            $key = $date->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['demand_expected'] = round($buckets[$key]['demand_expected'] + (float) $demand->amount_due, 2);
            $buckets[$key]['demand_balance'] = round($buckets[$key]['demand_balance'] + (float) $demand->balance, 2);
        }

        $rows = collect(array_values($buckets))->map(function (array $row): array {
            $row['bank_online'] = round($row['bank_transfer'] + $row['online'], 2);
            $row['cheque_dd'] = round($row['cheque'] + $row['dd'], 2);

            return $row;
        });

        return [
            'rows' => $rows,
            'periodLabel' => $academicYear?->name ?? ($periodStart->format('M Y').' – '.$periodEnd->format('M Y')),
            'summary' => [
                'receipt_count' => (int) $rows->sum('receipt_count'),
                'cash' => round((float) $rows->sum('cash'), 2),
                'upi' => round((float) $rows->sum('upi'), 2),
                'bank_online' => round((float) $rows->sum('bank_online'), 2),
                'cheque_dd' => round((float) $rows->sum('cheque_dd'), 2),
                'total_collected' => round((float) $rows->sum('total_collected'), 2),
                'demand_expected' => round((float) $rows->sum('demand_expected'), 2),
                'demand_balance' => round((float) $rows->sum('demand_balance'), 2),
            ],
        ];
    }

    /**
     * Build the base FeeCollection query scoped by active filters.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function queryCollections(array $filters, bool $withRelations = true): Builder
    {
        $query = FeeCollection::query();

        if ($withRelations) {
            $query->with([
                'student.class',
                'student.section',
                'collectedBy',
                'items.demand.feeHead',
                'items.feeHead',
            ]);
        }

        /** @var AcademicYear|null $academicYear */
        $academicYear = $filters['academicYear'] ?? null;
        if ($academicYear) {
            $query->where(function (Builder $q) use ($academicYear): void {
                if ($academicYear->start_date && $academicYear->end_date) {
                    $q->whereBetween('collection_date', [
                        $academicYear->start_date->toDateString(),
                        $academicYear->end_date->toDateString(),
                    ]);
                }

                $q->orWhereHas('items.demand', fn (Builder $dq) => $dq->where('academic_year_id', $academicYear->id));
            });
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('collection_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('collection_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['payment_mode'])) {
            $query->where('payment_mode', $filters['payment_mode']);
        }

        if (! empty($filters['class_id']) || ! empty($filters['section_id'])) {
            $classId = $filters['class_id'] ?? null;
            $sectionId = $filters['section_id'] ?? null;

            $query->whereHas('student', function (Builder $sq) use ($classId, $sectionId): void {
                if ($classId) {
                    $sq->where('class_id', $classId);
                }
                if ($sectionId) {
                    $sq->where('section_id', $sectionId);
                }
            });
        }

        if (! empty($filters['fee_head_id'])) {
            $feeHeadId = (int) $filters['fee_head_id'];
            $query->whereHas('items', function (Builder $iq) use ($feeHeadId): void {
                $iq->where('fee_head_id', $feeHeadId)
                    ->orWhereHas('demand', fn (Builder $dq) => $dq->where('fee_head_id', $feeHeadId));
            });
        }

        return $query;
    }

    /**
     * Build the base FeeDemand query (excluding waived demands) scoped by active filters.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function queryDemands(array $filters): Builder
    {
        $query = FeeDemand::with(['student.class', 'student.section', 'feeHead', 'academicYear'])
            ->where('status', '!=', 'waived')
            ->whereHas('student');

        /** @var AcademicYear|null $academicYear */
        $academicYear = $filters['academicYear'] ?? null;
        if ($academicYear) {
            $query->where('academic_year_id', $academicYear->id);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('due_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('due_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['fee_head_id'])) {
            $query->where('fee_head_id', (int) $filters['fee_head_id']);
        }

        if (! empty($filters['class_id']) || ! empty($filters['section_id'])) {
            $classId = $filters['class_id'] ?? null;
            $sectionId = $filters['section_id'] ?? null;

            $query->whereHas('student', function (Builder $sq) use ($classId, $sectionId): void {
                if ($classId) {
                    $sq->where('class_id', $classId);
                }
                if ($sectionId) {
                    $sq->where('section_id', $sectionId);
                }
            });
        }

        return $query;
    }

    /**
     * Build a portable student-level aggregate query for pending dues & defaulters.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function defaultersAggregateQuery(
        array $filters,
        string $todayStr,
        string $search = '',
        bool $overdueOnly = false
    ): \Illuminate\Database\Query\Builder {
        $query = DB::connection('tenant')
            ->table('fee_demands')
            ->join('student_profiles', function ($join): void {
                $join->on('student_profiles.id', '=', 'fee_demands.student_profile_id')
                    ->whereNull('student_profiles.deleted_at');
            })
            ->leftJoin('classes', 'classes.id', '=', 'student_profiles.class_id')
            ->leftJoin('sections', 'sections.id', '=', 'student_profiles.section_id')
            ->where('fee_demands.status', '!=', 'waived');

        /** @var AcademicYear|null $academicYear */
        $academicYear = $filters['academicYear'] ?? null;
        if ($academicYear) {
            $query->where('fee_demands.academic_year_id', $academicYear->id);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('fee_demands.due_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('fee_demands.due_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['fee_head_id'])) {
            $query->where('fee_demands.fee_head_id', (int) $filters['fee_head_id']);
        }

        if (! empty($filters['class_id'])) {
            $query->where('student_profiles.class_id', (int) $filters['class_id']);
        }

        if (! empty($filters['section_id'])) {
            $query->where('student_profiles.section_id', (int) $filters['section_id']);
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like): void {
                $q->where('student_profiles.first_name', 'like', $like)
                    ->orWhere('student_profiles.last_name', 'like', $like)
                    ->orWhere('student_profiles.admission_number', 'like', $like)
                    ->orWhere('classes.name', 'like', $like);
            });
        }

        $query->groupBy(
            'fee_demands.student_profile_id',
            'student_profiles.admission_number',
            'student_profiles.first_name',
            'student_profiles.last_name',
            'classes.name',
            'sections.name'
        )
            ->selectRaw("
                fee_demands.student_profile_id,
                student_profiles.admission_number,
                student_profiles.first_name,
                student_profiles.last_name,
                classes.name as class_name,
                sections.name as section_name,
                COALESCE(SUM(fee_demands.amount_due), 0) as expected_amount,
                COALESCE(SUM(fee_demands.amount_paid), 0) as paid_amount,
                COALESCE(SUM(fee_demands.balance), 0) as balance_amount,
                SUM(CASE WHEN fee_demands.balance > 0 THEN 1 ELSE 0 END) as pending_demands_count,
                SUM(CASE WHEN fee_demands.balance > 0 AND (fee_demands.status = 'overdue' OR fee_demands.due_date < ?) THEN 1 ELSE 0 END) as overdue_demands_count,
                COALESCE(SUM(CASE WHEN fee_demands.balance > 0 AND (fee_demands.status = 'overdue' OR fee_demands.due_date < ?) THEN fee_demands.balance ELSE 0 END), 0) as overdue_balance,
                MIN(CASE WHEN fee_demands.balance > 0 THEN fee_demands.due_date ELSE NULL END) as earliest_due_date
            ", [$todayStr, $todayStr])
            ->havingRaw('COALESCE(SUM(fee_demands.balance), 0) > 0');

        if ($overdueOnly) {
            $query->havingRaw("SUM(CASE WHEN fee_demands.balance > 0 AND (fee_demands.status = 'overdue' OR fee_demands.due_date < ?) THEN 1 ELSE 0 END) > 0", [$todayStr]);
        }

        return $query;
    }

    /**
     * Return collection items matching the selected fee head (or all items if no fee head filter).
     *
     * @return Collection<int, FeeCollectionItem>
     */
    protected function matchingItemsForCollection(FeeCollection $collection, ?int $feeHeadId): Collection
    {
        $items = $collection->items;

        if (! $feeHeadId) {
            return $items;
        }

        return $items->filter(function (FeeCollectionItem $item) use ($feeHeadId): bool {
            $resolvedId = $item->fee_head_id ?? $item->demand?->fee_head_id;

            return $resolvedId !== null && (int) $resolvedId === $feeHeadId;
        })->values();
    }

    /**
     * Compute the effective collection amount after applying an optional fee head filter.
     */
    protected function effectiveAmountForCollection(FeeCollection $collection, ?int $feeHeadId): float
    {
        if (! $feeHeadId) {
            return round((float) $collection->total_amount, 2);
        }

        return round((float) $this->matchingItemsForCollection($collection, $feeHeadId)->sum('amount_paid'), 2);
    }

    /**
     * Parse a YYYY-MM-DD date string safely.
     */
    protected function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
