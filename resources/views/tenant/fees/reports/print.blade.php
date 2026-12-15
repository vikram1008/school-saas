@php
    use App\Helpers\Helpers;
    use App\Models\SchoolSettings;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $currency = Helpers::currencySymbol();

    $affiliationParts = [];
    if ($sch?->board_affiliation) {
        $affiliationParts[] = $sch->board_affiliation . ($sch->affiliation_number ? ' (Aff. No: ' . $sch->affiliation_number . ')' : '');
    } elseif ($sch?->affiliation_number) {
        $affiliationParts[] = 'Aff. No: ' . $sch->affiliation_number;
    }
    if ($sch?->school_code) {
        $affiliationParts[] = 'School Code: ' . $sch->school_code;
    }
    if ($sch?->udise_code) {
        $affiliationParts[] = 'UDISE: ' . $sch->udise_code;
    }

    $currentQuery = array_filter([
        'tab' => $tab,
        'academic_year_id' => $filters['academic_year_id'],
        'from_date' => $filters['from_date'],
        'to_date' => $filters['to_date'],
        'class_id' => $filters['class_id'],
        'section_id' => $filters['section_id'],
        'payment_mode' => $filters['payment_mode'],
        'fee_head_id' => $filters['fee_head_id'],
    ], static fn ($v) => $v !== null && $v !== '');

    $selectedClass = $filters['class_id'] ? $filters['classes']->firstWhere('id', $filters['class_id']) : null;
    $selectedSection = $filters['section_id'] ? $filters['sections']->firstWhere('id', $filters['section_id']) : null;
    $selectedFeeHead = $filters['fee_head_id'] ? $filters['feeHeads']->firstWhere('id', $filters['fee_head_id']) : null;
    $dateRangeLabel = ($filters['from_date'] || $filters['to_date'])
        ? ($filters['from_date'] ?: __('fees.reports.filters.scope_start')) . ' - ' . ($filters['to_date'] ?: __('fees.reports.filters.scope_latest'))
        : __('fees.reports.print.all_dates');
    $classFilterLabel = $selectedClass
        ? $selectedClass->name . ($selectedSection ? ' - ' . $selectedSection->name : '')
        : __('fees.reports.filters.all_classes');
    $modeKey = $filters['payment_mode'];
    $modeFilterLabel = $modeKey
        ? (__('fees.payment_modes.' . $modeKey) !== 'fees.payment_modes.' . $modeKey
            ? __('fees.payment_modes.' . $modeKey)
            : ($filters['paymentModes'][$modeKey] ?? strtoupper($modeKey)))
        : __('fees.reports.print.all_modes');
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', $reportTitle)

@section('print-styles')
<style>
    .fee-p-sheet {
        padding: 20px 24px;
        color: #0f172a;
    }

    .fee-p-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 10px;
        border-bottom: 2px solid #1e293b;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .fee-p-logo {
        width: 52px;
        height: 52px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .fee-p-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }

    .fee-p-logo-spacer {
        width: 52px;
        flex-shrink: 0;
    }

    .fee-p-school-center {
        flex: 1;
        min-width: 0;
        text-align: center;
    }

    .fee-p-school-name {
        font-size: 18px;
        font-weight: 700;
        text-transform: uppercase;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }

    .fee-p-school-meta {
        font-size: 11px;
        color: #475569;
        margin: 3px 0 0;
    }

    .fee-p-title-band {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        margin-bottom: 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .fee-p-title {
        font-size: 15px;
        font-weight: 700;
        margin: 0;
    }

    .fee-p-filters {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 14px;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        font-size: 11.5px;
    }

    .fee-p-filter-label {
        font-size: 10px;
        text-transform: uppercase;
        color: #64748b;
        font-weight: 700;
    }

    .fee-p-filter-val {
        font-weight: 600;
        color: #0f172a;
    }
</style>
@endsection

@section('toolbar')
<div class="print-toolbar-group">
    <a href="{{ route('tenant.fees.reports.index', $currentQuery) }}" class="print-btn print-btn-outline">
        &larr; {{ __('fees.reports.print.back_to_reports') }}
    </a>
</div>
<div class="print-toolbar-end">
    <a href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'xlsx'])) }}" class="print-btn print-btn-outline-brand">
        {{ __('fees.reports.print.export_excel') }}
    </a>
    <a href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'csv'])) }}" class="print-btn print-btn-light">
        {{ __('fees.reports.print.export_csv') }}
    </a>
    <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
        {{ __('fees.reports.print.print_pdf') }}
    </button>
    <button type="button" onclick="closePrintView(@js(route('tenant.fees.reports.index', $currentQuery)))" class="print-btn print-btn-outline">
        {{ __('fees.reports.print.close') }}
    </button>
</div>
@endsection

@section('sheet')
<div class="fee-p-sheet">
    {{-- School Header --}}
    <div class="fee-p-header">
        <div class="fee-p-logo">
            @if($sch?->logo)
                <img src="{{ asset('storage/' . $sch->logo) }}" alt="School Logo">
            @endif
        </div>
        <div class="fee-p-school-center">
            <h1 class="fee-p-school-name">{{ $sch?->school_name ?? tenant('school_name') ?? 'School Accounts' }}</h1>
            @if($sch?->address || $sch?->city)
                <p class="fee-p-school-meta">{{ collect([$sch?->address, $sch?->city, $sch?->state, $sch?->pincode])->filter()->implode(', ') }}</p>
            @endif
            @if($affiliationParts !== [])
                <p class="fee-p-school-meta">{{ implode(' | ', $affiliationParts) }}</p>
            @endif
        </div>
        <div class="fee-p-logo-spacer"></div>
    </div>

    <div class="fee-p-title-band">
        <h2 class="fee-p-title">{{ $reportTitle }}</h2>
        <span class="doc-pill doc-pill-brand">{{ __('fees.reports.print.generated_at', ['datetime' => now()->format('d M Y, h:i A')]) }}</span>
    </div>

    {{-- Applied Filters --}}
    <div class="fee-p-filters">
        <div>
            <div class="fee-p-filter-label">{{ __('fees.metrics.academic_year') }}</div>
            <div class="fee-p-filter-val">{{ $filters['academicYear']?->name ?? __('fees.metrics.all_academic_years') }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">{{ __('fees.metrics.from_date') }} / {{ __('fees.metrics.to_date') }}</div>
            <div class="fee-p-filter-val">{{ $dateRangeLabel }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">{{ __('fees.reports.daily.col_class_section') }}</div>
            <div class="fee-p-filter-val">{{ $classFilterLabel }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">{{ __('fees.reports.filters.payment_mode') }}</div>
            <div class="fee-p-filter-val">{{ $tab === 'defaulters' ? __('fees.reports.print.na_dues') : $modeFilterLabel }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">{{ __('fees.reports.filters.fee_head') }}</div>
            <div class="fee-p-filter-val">{{ $selectedFeeHead?->name ?? __('fees.reports.filters.all_fee_heads') }}</div>
        </div>
    </div>

    @if($tab === 'daily')
        @php
            $summary = $report['summary'];
            $rows = $report['rows'];
        @endphp
        <div class="doc-grid-4" style="margin-bottom: 14px;">
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.print.grand_total_rcpts', ['count' => $summary['receipt_count']]) }}</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.payment_modes.cash') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['cash_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.print.upi_bank_online') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['upi_total'] + $summary['bank_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.print.cheque_dd') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['cheque_total'], 2) }}</p>
            </div>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="text-start">{{ __('fees.reports.daily.col_receipt') }}</th>
                        <th class="text-start">{{ __('fees.reports.daily.col_date') }}</th>
                        <th class="text-start">{{ __('fees.reports.print.adm_no') }}</th>
                        <th class="text-start">{{ __('fees.reports.daily.col_student') }}</th>
                        <th class="text-start">{{ __('fees.reports.print.class') }}</th>
                        <th class="text-start">{{ __('fees.reports.daily.col_fee_heads') }}</th>
                        <th class="text-start">{{ __('fees.reports.daily.col_mode') }}</th>
                        <th class="text-start">{{ __('fees.reports.daily.col_collected_by') }}</th>
                        <th class="text-end">{{ __('fees.reports.daily.col_amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="font-mono fw-semibold">{{ $row['receipt_number'] }}</td>
                            <td>{{ $row['collection_date']?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $row['student']?->admission_number ?? '—' }}</td>
                            <td class="fw-semibold">{{ $row['student']?->full_name ?? '—' }}</td>
                            <td>{{ $row['student']?->class_section ?: '—' }}</td>
                            <td>{{ $row['head_summary'] }}</td>
                            <td>{{ __('fees.payment_modes.' . $row['payment_mode']) !== 'fees.payment_modes.' . $row['payment_mode'] ? __('fees.payment_modes.' . $row['payment_mode']) : strtoupper(str_replace('_', ' ', $row['payment_mode'])) }}</td>
                            <td>{{ $row['collected_by'] }}</td>
                            <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($row['filtered_amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted">{{ __('fees.reports.print.no_collections') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="8" class="text-end">{{ __('fees.reports.print.total_receipts', ['count' => $summary['receipt_count']]) }}</td>
                            <td class="text-end text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @elseif($tab === 'summary')
        @php
            $summary = $report['summary'];
            $feeHeadRows = $report['feeHeadRows'];
            $classRows = $report['classRows'];
        @endphp
        <div class="doc-grid-4" style="margin-bottom: 14px;">
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.summary.total_collected') }}</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.summary.total_receipts') }}</p>
                <p class="doc-stat-value tabular-nums">{{ number_format($summary['receipt_count']) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.summary.unique_students') }}</p>
                <p class="doc-stat-value tabular-nums">{{ number_format($summary['student_count']) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.summary.fee_heads_active') }} / {{ __('fees.reports.summary.classes_covered') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $summary['fee_head_count'] }} / {{ $summary['class_count'] }}</p>
            </div>
        </div>

        <div class="doc-grid-2">
            <div>
                <h3 class="doc-section-title">{{ __('fees.reports.summary.head_table_title') }}</h3>
                <div class="doc-table-wrap">
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th class="text-start">{{ __('fees.reports.summary.col_fee_head') }}</th>
                                <th class="text-center">{{ __('fees.reports.summary.col_rcpts') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_share') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($feeHeadRows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['name'] }}</td>
                                    <td class="text-center">{{ $row['receipt_count'] }}</td>
                                    <td class="text-end">{{ number_format($row['share_percent'], 1) }}%</td>
                                    <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($row['total'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">{{ __('fees.reports.print.no_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($feeHeadRows->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>{{ __('fees.reports.summary.total_row') }}</td>
                                    <td class="text-center">{{ $summary['receipt_count'] }}</td>
                                    <td class="text-end">100%</td>
                                    <td class="text-end text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <div>
                <h3 class="doc-section-title">{{ __('fees.reports.summary.class_table_title') }}</h3>
                <div class="doc-table-wrap">
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th class="text-start">{{ __('fees.reports.summary.col_class') }}</th>
                                <th class="text-center">{{ __('fees.reports.summary.col_rcpts') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_cash') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_upi') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_bank_online') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_cheque_dd') }}</th>
                                <th class="text-end">{{ __('fees.reports.summary.col_total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($classRows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['class_name'] }}</td>
                                    <td class="text-center">{{ $row['receipt_count'] }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['cash'], 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['upi'], 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['bank_online'], 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['cheque_dd'], 2) }}</td>
                                    <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($row['total'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">{{ __('fees.reports.print.no_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($classRows->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>{{ __('fees.reports.summary.total_row') }}</td>
                                    <td class="text-center">{{ $summary['receipt_count'] }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($classRows->sum('cash'), 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($classRows->sum('upi'), 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($classRows->sum('bank_online'), 2) }}</td>
                                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format($classRows->sum('cheque_dd'), 2) }}</td>
                                    <td class="text-end text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @elseif($tab === 'defaulters')
        @php
            $summary = $report['summary'];
            $rows = $report['rows'];
        @endphp
        <div class="doc-grid-4" style="margin-bottom: 14px;">
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.defaulters.students_with_dues') }}</p>
                <p class="doc-stat-value tabular-nums">{{ number_format($summary['defaulter_count']) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.defaulters.expected_demands') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['total_expected'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.defaulters.paid_against') }}</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['total_paid'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.defaulters.pending_balance') }}</p>
                <p class="doc-stat-value text-danger tabular-nums">{{ $currency }}{{ number_format($summary['total_balance'], 2) }}</p>
            </div>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="text-start">{{ __('fees.reports.print.adm_no') }}</th>
                        <th class="text-start">{{ __('fees.reports.print.student_name') }}</th>
                        <th class="text-start">{{ __('fees.reports.defaulters.col_class_section') }}</th>
                        <th class="text-start">{{ __('fees.reports.defaulters.col_pending_heads') }}</th>
                        <th class="text-center">{{ __('fees.reports.defaulters.col_demands') }}</th>
                        <th class="text-start">{{ __('fees.reports.defaulters.col_earliest_due') }}</th>
                        <th class="text-end">{{ __('fees.reports.defaulters.col_expected') }}</th>
                        <th class="text-end">{{ __('fees.reports.defaulters.paid_against') }}</th>
                        <th class="text-end">{{ __('fees.reports.defaulters.col_balance_due') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="font-mono">{{ $row['admission_number'] }}</td>
                            <td class="fw-semibold">{{ $row['student_name'] }}</td>
                            <td>{{ $row['class_section'] }}</td>
                            <td>{{ $row['pending_heads'] ?: '—' }}</td>
                            <td class="text-center">{{ $row['pending_demands_count'] }}</td>
                            <td>{{ $row['earliest_due_date']?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['expected_amount'], 2) }}</td>
                            <td class="text-end text-success tabular-nums">{{ $currency }}{{ number_format($row['paid_amount'], 2) }}</td>
                            <td class="text-end fw-bold text-danger tabular-nums">{{ $currency }}{{ number_format($row['balance_amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted">{{ __('fees.reports.print.no_defaulters') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-end">{{ __('fees.reports.print.total_students', ['count' => $summary['defaulter_count']]) }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($summary['total_expected'], 2) }}</td>
                            <td class="text-end text-success tabular-nums">{{ $currency }}{{ number_format($summary['total_paid'], 2) }}</td>
                            <td class="text-end text-danger tabular-nums">{{ $currency }}{{ number_format($summary['total_balance'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @else
        @php
            $summary = $report['summary'];
            $rows = $report['rows'];
        @endphp
        <div class="doc-grid-4" style="margin-bottom: 14px;">
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.monthly.annual_collection') }}</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['total_collected'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.monthly.cash_and_upi') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['cash'] + $summary['upi'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.monthly.bank_and_cheque') }}</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['bank_online'] + $summary['cheque_dd'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">{{ __('fees.reports.monthly.col_demand_pending') }}</p>
                <p class="doc-stat-value text-danger tabular-nums">{{ $currency }}{{ number_format($summary['demand_balance'], 2) }}</p>
            </div>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="text-start">{{ __('fees.reports.monthly.col_month') }}</th>
                        <th class="text-center">{{ __('fees.reports.monthly.col_receipts') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_cash') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_upi') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_bank_online') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_cheque_dd') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_total_collected') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_demand_billed') }}</th>
                        <th class="text-end">{{ __('fees.reports.monthly.col_demand_pending') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['month_label'] }}</td>
                            <td class="text-center">{{ $row['receipt_count'] }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['cash'], 2) }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['upi'], 2) }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['bank_online'], 2) }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['cheque_dd'], 2) }}</td>
                            <td class="text-end fw-bold text-success tabular-nums">{{ $currency }}{{ number_format($row['total_collected'], 2) }}</td>
                            <td class="text-end tabular-nums">{{ $currency }}{{ number_format($row['demand_expected'], 2) }}</td>
                            <td class="text-end text-danger tabular-nums">{{ $currency }}{{ number_format($row['demand_balance'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>{{ __('fees.reports.monthly.total_period', ['period' => $report['periodLabel']]) }}</td>
                        <td class="text-center">{{ $summary['receipt_count'] }}</td>
                        <td class="text-end tabular-nums">{{ $currency }}{{ number_format($summary['cash'], 2) }}</td>
                        <td class="text-end tabular-nums">{{ $currency }}{{ number_format($summary['upi'], 2) }}</td>
                        <td class="text-end tabular-nums">{{ $currency }}{{ number_format($summary['bank_online'], 2) }}</td>
                        <td class="text-end tabular-nums">{{ $currency }}{{ number_format($summary['cheque_dd'], 2) }}</td>
                        <td class="text-end text-success tabular-nums">{{ $currency }}{{ number_format($summary['total_collected'], 2) }}</td>
                        <td class="text-end tabular-nums">{{ $currency }}{{ number_format($summary['demand_expected'], 2) }}</td>
                        <td class="text-end text-danger tabular-nums">{{ $currency }}{{ number_format($summary['demand_balance'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    <div class="doc-signatures-3">
        <div class="doc-sig-box"><div class="doc-sig-line">{{ __('fees.reports.print.sig_prepared') }}</div></div>
        <div class="doc-sig-box"><div class="doc-sig-line">{{ __('fees.reports.print.sig_checked') }}</div></div>
        <div class="doc-sig-box"><div class="doc-sig-line">{{ __('fees.reports.print.sig_principal') }}</div></div>
    </div>
</div>
@endsection
