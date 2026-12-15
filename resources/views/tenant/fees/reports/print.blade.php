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
        ? ($filters['from_date'] ?: 'Start') . ' to ' . ($filters['to_date'] ?: 'Today')
        : 'All Dates';
    $classFilterLabel = $selectedClass
        ? $selectedClass->name . ($selectedSection ? ' - ' . $selectedSection->name : '')
        : 'All Classes';
    $modeFilterLabel = $filters['payment_mode']
        ? ($filters['paymentModes'][$filters['payment_mode']] ?? strtoupper($filters['payment_mode']))
        : 'All Modes';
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
        &larr; Back to Reports
    </a>
</div>
<div class="print-toolbar-end">
    <a href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'xlsx'])) }}" class="print-btn print-btn-outline-brand">
        Export Excel
    </a>
    <a href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'csv'])) }}" class="print-btn print-btn-light">
        Export CSV
    </a>
    <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
        Print / Save PDF
    </button>
    <button type="button" onclick="closePrintView(@js(route('tenant.fees.reports.index', $currentQuery)))" class="print-btn print-btn-outline">
        Close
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
        <span class="doc-pill doc-pill-brand">Generated: {{ now()->format('d M Y, h:i A') }}</span>
    </div>

    {{-- Applied Filters --}}
    <div class="fee-p-filters">
        <div>
            <div class="fee-p-filter-label">Academic Year</div>
            <div class="fee-p-filter-val">{{ $filters['academicYear']?->name ?? 'All Years' }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">Date Range</div>
            <div class="fee-p-filter-val">{{ $dateRangeLabel }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">Class / Section</div>
            <div class="fee-p-filter-val">{{ $classFilterLabel }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">Payment Mode</div>
            <div class="fee-p-filter-val">{{ $tab === 'defaulters' ? 'N/A (Dues)' : $modeFilterLabel }}</div>
        </div>
        <div>
            <div class="fee-p-filter-label">Fee Head</div>
            <div class="fee-p-filter-val">{{ $selectedFeeHead?->name ?? 'All Fee Heads' }}</div>
        </div>
    </div>

    @if($tab === 'daily')
        @php
            $summary = $report['summary'];
            $rows = $report['rows'];
        @endphp
        <div class="doc-grid-4" style="margin-bottom: 14px;">
            <div class="doc-stat-card">
                <p class="doc-stat-label">Grand Total ({{ $summary['receipt_count'] }} Rcpts)</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Cash</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['cash_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">UPI / Bank / Online</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['upi_total'] + $summary['bank_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Cheque / DD</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['cheque_total'], 2) }}</p>
            </div>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="text-start">Receipt No.</th>
                        <th class="text-start">Date</th>
                        <th class="text-start">Adm. No.</th>
                        <th class="text-start">Student</th>
                        <th class="text-start">Class</th>
                        <th class="text-start">Fee Heads</th>
                        <th class="text-start">Mode</th>
                        <th class="text-start">Collected By</th>
                        <th class="text-end">Amount</th>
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
                            <td>{{ strtoupper(str_replace('_', ' ', $row['payment_mode'])) }}</td>
                            <td>{{ $row['collected_by'] }}</td>
                            <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($row['filtered_amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted">No collections found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="8" class="text-end">Total ({{ $summary['receipt_count'] }} Receipts)</td>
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
                <p class="doc-stat-label">Total Collected</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['grand_total'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Receipts</p>
                <p class="doc-stat-value tabular-nums">{{ number_format($summary['receipt_count']) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Unique Students</p>
                <p class="doc-stat-value tabular-nums">{{ number_format($summary['student_count']) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Fee Heads / Classes</p>
                <p class="doc-stat-value tabular-nums">{{ $summary['fee_head_count'] }} / {{ $summary['class_count'] }}</p>
            </div>
        </div>

        <div class="doc-grid-2">
            <div>
                <h3 class="doc-section-title">Fee-Head-Wise Totals</h3>
                <div class="doc-table-wrap">
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th class="text-start">Fee Head</th>
                                <th class="text-center">Rcpts</th>
                                <th class="text-end">Share</th>
                                <th class="text-end">Total</th>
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
                                    <td colspan="4" class="text-center text-muted">No records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($feeHeadRows->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>Total</td>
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
                <h3 class="doc-section-title">Class-Wise Totals</h3>
                <div class="doc-table-wrap">
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th class="text-start">Class</th>
                                <th class="text-center">Rcpts</th>
                                <th class="text-end">Cash</th>
                                <th class="text-end">UPI</th>
                                <th class="text-end">Bank</th>
                                <th class="text-end">Cheque</th>
                                <th class="text-end">Total</th>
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
                                    <td colspan="7" class="text-center text-muted">No records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($classRows->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>Total</td>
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
                <p class="doc-stat-label">Defaulter Students</p>
                <p class="doc-stat-value tabular-nums">{{ number_format($summary['defaulter_count']) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Total Expected</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['total_expected'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Total Paid</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['total_paid'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Pending Balance</p>
                <p class="doc-stat-value text-danger tabular-nums">{{ $currency }}{{ number_format($summary['total_balance'], 2) }}</p>
            </div>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="text-start">Adm. No.</th>
                        <th class="text-start">Student Name</th>
                        <th class="text-start">Class / Section</th>
                        <th class="text-start">Pending Fee Heads</th>
                        <th class="text-center">Demands</th>
                        <th class="text-start">Earliest Due</th>
                        <th class="text-end">Expected</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance Due</th>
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
                            <td colspan="9" class="text-center text-muted">No pending dues or defaulters found.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-end">Total ({{ $summary['defaulter_count'] }} Students)</td>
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
                <p class="doc-stat-label">Annual Collection</p>
                <p class="doc-stat-value text-success tabular-nums">{{ $currency }}{{ number_format($summary['total_collected'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Cash + UPI</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['cash'] + $summary['upi'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Bank + Cheque</p>
                <p class="doc-stat-value tabular-nums">{{ $currency }}{{ number_format($summary['bank_online'] + $summary['cheque_dd'], 2) }}</p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Pending Demands</p>
                <p class="doc-stat-value text-danger tabular-nums">{{ $currency }}{{ number_format($summary['demand_balance'], 2) }}</p>
            </div>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="text-start">Month</th>
                        <th class="text-center">Receipts</th>
                        <th class="text-end">Cash</th>
                        <th class="text-end">UPI</th>
                        <th class="text-end">Bank / Online</th>
                        <th class="text-end">Cheque / DD</th>
                        <th class="text-end">Total Collected</th>
                        <th class="text-end">Demand Billed</th>
                        <th class="text-end">Demand Pending</th>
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
                        <td>Total ({{ $report['periodLabel'] }})</td>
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
        <div class="doc-sig-box"><div class="doc-sig-line">Prepared By (Accountant)</div></div>
        <div class="doc-sig-box"><div class="doc-sig-line">Checked By</div></div>
        <div class="doc-sig-box"><div class="doc-sig-line">Principal / Authorized Signatory</div></div>
    </div>
</div>
@endsection
