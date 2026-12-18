@php
    use App\Helpers\Helpers;
    use App\Models\SchoolSettings;

    $orientation = 'landscape';
    $sch = $schoolSettings ?? SchoolSettings::current();
    $currency = Helpers::currencySymbol();
    $kpis = $analytics['kpis'];

    $affiliationParts = array_filter([
        $sch?->board_affiliation
            ? $sch->board_affiliation.($sch?->affiliation_number ? ' (Aff. No: '.$sch->affiliation_number.')' : '')
            : ($sch?->affiliation_number ? 'Aff. No: '.$sch->affiliation_number : null),
        $sch?->school_code ? 'School Code: '.$sch->school_code : null,
        $sch?->udise_code ? 'UDISE: '.$sch->udise_code : null,
    ]);

    $contactParts = array_filter([
        $sch?->full_address,
        $sch?->phone ? 'Ph: '.$sch->phone : null,
        $sch?->email,
    ]);
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', 'Transport Analytics Report')

@section('print-styles')
<style>
    @page {
        size: A4 landscape;
        margin: 8mm;
    }

    .print-sheet {
        border-radius: 4px;
        border-color: #94a3b8;
    }

    .tr-r-sheet {
        padding: 18px 22px;
        color: #0f172a;
    }

    .tr-p-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 10px;
        border-bottom: 2px solid #1e293b;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .tr-p-logo {
        width: 50px;
        height: 50px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .tr-p-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }

    .tr-p-logo-spacer {
        width: 50px;
        flex-shrink: 0;
    }

    .tr-p-school-center {
        flex: 1;
        min-width: 0;
        text-align: center;
    }

    .tr-p-school-name {
        font-size: 18px;
        font-weight: 700;
        text-transform: uppercase;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }

    .tr-p-school-hi {
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin: 2px 0 0;
    }

    .tr-p-school-meta {
        font-size: 10.5px;
        color: #475569;
        margin: 2px 0 0;
    }

    .tr-r-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 12px;
        padding: 9px 0 8px;
        border-bottom: 1px solid #cbd5e1;
        margin-bottom: 10px;
    }

    .tr-r-title {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin: 0;
    }

    .tr-r-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        margin-bottom: 12px;
    }

    .tr-r-kpi {
        padding: 8px 10px;
        border-right: 1px solid #cbd5e1;
    }

    .tr-r-kpi:last-child {
        border-right: none;
    }

    .tr-r-kpi-k {
        font-size: 9.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 2px;
    }

    .tr-r-kpi-v {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }

    .tr-r-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
    }

    .tr-r-table th,
    .tr-r-table td {
        border: 1px solid #cbd5e1;
        padding: 6px 8px;
        vertical-align: middle;
    }

    .tr-r-table thead th {
        background: #f1f5f9;
        color: #1e293b;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        text-align: left;
    }

    .tr-r-table tfoot td {
        background: #f8fafc;
        font-weight: 700;
    }

    .tr-r-footer {
        margin-top: 16px;
        padding-top: 8px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        font-size: 10px;
        color: #64748b;
    }

    @media print {
        .tr-r-sheet {
            padding: 0;
        }
    }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <a href="javascript:void(0)" onclick="closePrintView('{{ route('tenant.transport.reports.index') }}')" class="print-btn print-btn-outline">
            ← Back to Analytics
        </a>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            Print Report
        </button>
    </div>
@endsection

@section('sheet')
<div class="tr-r-sheet">
    <header class="tr-p-header">
        @if($sch?->logo)
            <div class="tr-p-logo">
                <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.tr-p-logo').style.display='none'">
            </div>
        @else
            <div class="tr-p-logo-spacer"></div>
        @endif

        <div class="tr-p-school-center">
            <h1 class="tr-p-school-name">{{ $sch?->school_name ?: config('app.name') }}</h1>
            @if($sch?->school_name_hi)
                <p class="tr-p-school-hi">{{ $sch->school_name_hi }}</p>
            @endif
            @if($contactParts !== [])
                <p class="tr-p-school-meta">{{ implode(' · ', $contactParts) }}</p>
            @endif
            @if($affiliationParts !== [])
                <p class="tr-p-school-meta">{{ implode(' · ', $affiliationParts) }}</p>
            @endif
        </div>

        <div class="tr-p-logo-spacer"></div>
    </header>

    <div class="tr-r-title-bar">
        <h2 class="tr-r-title">Transport Fleet &amp; Economics Summary Report</h2>
        <div class="small text-muted">
            Session: <strong>{{ $analytics['filters']['academic_year_label'] }}</strong> · Printed: <strong>{{ now()->format('d M Y') }}</strong>
        </div>
    </div>

    <div class="tr-r-kpis">
        <div class="tr-r-kpi">
            <div class="tr-r-kpi-k">Fleet Occupancy</div>
            <div class="tr-r-kpi-v tabular-nums">{{ $kpis['total_riders'] }} / {{ $kpis['total_capacity'] }} ({{ $kpis['utilization_rate'] }}%)</div>
        </div>
        <div class="tr-r-kpi">
            <div class="tr-r-kpi-k">Transport Fee Collected</div>
            <div class="tr-r-kpi-v text-success tabular-nums">{{ $currency }}{{ number_format($kpis['fee_collected'], 2) }}</div>
        </div>
        <div class="tr-r-kpi">
            <div class="tr-r-kpi-k">Operating Cost (Fuel + Maint.)</div>
            <div class="tr-r-kpi-v text-danger tabular-nums">{{ $currency }}{{ number_format($kpis['total_operating_cost'], 2) }}</div>
        </div>
        <div class="tr-r-kpi">
            <div class="tr-r-kpi-k">Net Surplus &amp; Alerts</div>
            <div class="tr-r-kpi-v tabular-nums">{{ $currency }}{{ number_format($kpis['net_balance'], 2) }} · {{ $kpis['compliance_alerts_count'] }} Alerts</div>
        </div>
    </div>

    <table class="tr-r-table">
        <thead>
            <tr>
                <th>Route Code</th>
                <th>Route Name</th>
                <th>Vehicle</th>
                <th>Driver</th>
                <th class="text-center">Capacity</th>
                <th class="text-center">Assigned</th>
                <th class="text-center">Utilization</th>
                <th class="text-end">Expected Monthly Fare</th>
            </tr>
        </thead>
        <tbody>
            @forelse($analytics['route_summary'] as $row)
                <tr>
                    <td class="font-mono fw-semibold">{{ $row['route_code'] }}</td>
                    <td class="fw-bold">{{ $row['name'] }}</td>
                    <td>{{ $row['vehicle_code'] }} ({{ $row['registration_number'] }})</td>
                    <td>{{ $row['driver_name'] }}</td>
                    <td class="text-center tabular-nums">{{ $row['capacity'] }}</td>
                    <td class="text-center tabular-nums">{{ $row['assigned'] }}</td>
                    <td class="text-center tabular-nums">{{ $row['utilization'] }}%</td>
                    <td class="text-end fw-bold tabular-nums">{{ $currency }}{{ number_format($row['expected_monthly_fee'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">No routes matched the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($analytics['route_summary']))
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end">Totals</td>
                    <td class="text-center tabular-nums">{{ collect($analytics['route_summary'])->sum('capacity') }}</td>
                    <td class="text-center tabular-nums">{{ collect($analytics['route_summary'])->sum('assigned') }}</td>
                    <td class="text-center tabular-nums">{{ $kpis['utilization_rate'] }}%</td>
                    <td class="text-end tabular-nums">{{ $currency }}{{ number_format(collect($analytics['route_summary'])->sum('expected_monthly_fee'), 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="tr-r-footer">
        <span>{{ $sch?->school_name ?: config('app.name') }} · Transport Analytics</span>
        <span>Generated on {{ now()->format('d M Y, h:i A') }}</span>
    </div>
</div>
@endsection
