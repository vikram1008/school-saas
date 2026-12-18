@php
    use App\Models\SchoolSettings;

    $orientation = 'landscape';
    $sch = $schoolSettings ?? SchoolSettings::current();
    $canViewContactInfo = $canViewContactInfo ?? true;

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

    $tripLabels = \App\Models\TransportAllocation::tripTypeLabels();
    $ridersCount = $route->activeAllocations->count();
    $capacity = (int) ($route->vehicle?->seating_capacity ?? 0);
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', 'Route Manifest — '.$route->route_code)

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

    .tr-m-sheet {
        padding: 18px 22px;
        color: #0f172a;
    }

    /* Simple Official School Header */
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
        letter-spacing: 0.02em;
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
        line-height: 1.35;
    }

    .tr-m-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 12px;
        padding: 9px 0 8px;
        border-bottom: 1px solid #cbd5e1;
        margin-bottom: 10px;
    }

    .tr-m-title {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #0f172a;
        margin: 0;
    }

    .tr-m-subtitle {
        font-size: 11px;
        color: #475569;
    }

    .tr-m-meta-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        margin-bottom: 12px;
    }

    .tr-m-meta-cell {
        padding: 7px 10px;
        border-right: 1px solid #cbd5e1;
    }

    .tr-m-meta-cell:last-child {
        border-right: none;
    }

    .tr-m-meta-k {
        font-size: 9.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 2px;
    }

    .tr-m-meta-v {
        font-size: 11.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }

    .tr-m-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
    }

    .tr-m-table th,
    .tr-m-table td {
        border: 1px solid #cbd5e1;
        padding: 6px 8px;
        vertical-align: middle;
    }

    .tr-m-table thead th {
        background: #f1f5f9;
        color: #1e293b;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        text-align: left;
        white-space: nowrap;
    }

    .tr-m-table tbody tr:nth-child(even) td {
        background: #fcfdff;
    }

    .tr-m-box {
        display: inline-block;
        width: 13px;
        height: 13px;
        border: 1px solid #64748b;
        vertical-align: middle;
    }

    .tr-m-sigs {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 28px;
        margin-top: 26px;
        padding-top: 8px;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .tr-m-sig {
        text-align: center;
        font-size: 11px;
        color: #334155;
        font-weight: 600;
    }

    .tr-m-sig-line {
        border-top: 1px solid #475569;
        margin-top: 24px;
        padding-top: 4px;
    }

    .tr-m-footer {
        margin-top: 14px;
        padding-top: 8px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        font-size: 10px;
        color: #64748b;
    }

    @media print {
        .tr-m-sheet {
            padding: 0;
        }
    }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <a href="javascript:void(0)" onclick="closePrintView('{{ route('tenant.transport.routes.show', $route) }}')" class="print-btn print-btn-outline">
            ← Back to Route
        </a>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            Print Route Manifest
        </button>
    </div>
@endsection

@section('sheet')
<div class="tr-m-sheet">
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

    <div class="tr-m-title-bar">
        <h2 class="tr-m-title">Route Transport Manifest — {{ $route->route_code }} ({{ $route->displayName() }})</h2>
        <div class="tr-m-subtitle">
            Session: <strong>{{ $activeYear?->name ?? date('Y') }}</strong> · Printed: <strong>{{ now()->format('d M Y') }}</strong>
        </div>
    </div>

    <div class="tr-m-meta-grid">
        <div class="tr-m-meta-cell">
            <div class="tr-m-meta-k">Route &amp; Timings</div>
            <div class="tr-m-meta-v">
                {{ $route->start_point ?: 'Origin' }} → {{ $route->end_point ?: 'Campus' }}
                @if($route->morning_start_time || $route->afternoon_departure_time)
                    <div style="font-weight:500;font-size:10.5px;color:#475569;">
                        Morn: {{ $route->morning_start_time ?: '—' }} · Aftn: {{ $route->afternoon_departure_time ?: '—' }}
                    </div>
                @endif
            </div>
        </div>
        <div class="tr-m-meta-cell">
            <div class="tr-m-meta-k">Vehicle</div>
            <div class="tr-m-meta-v">
                {{ $route->vehicle?->vehicle_code ?? 'Unassigned' }}
                @if($route->vehicle?->registration_number)
                    ({{ $route->vehicle->registration_number }})
                @endif
            </div>
        </div>
        <div class="tr-m-meta-cell">
            <div class="tr-m-meta-k">Driver &amp; Contact</div>
            <div class="tr-m-meta-v">
                {{ $route->driver?->displayName() ?? 'Unassigned' }}
                @if($route->driver?->phone)
                    <div style="font-weight:500;font-size:10.5px;color:#475569;">{{ $route->driver->phone }}</div>
                @endif
            </div>
        </div>
        <div class="tr-m-meta-cell">
            <div class="tr-m-meta-k">Attendant &amp; Occupancy</div>
            <div class="tr-m-meta-v">
                {{ $route->attendant?->displayName() ?? 'Unassigned' }}
                <div style="font-weight:500;font-size:10.5px;color:#475569;">
                    {{ $ridersCount }}{{ $capacity > 0 ? ' / '.$capacity.' seats' : ' active riders' }}
                </div>
            </div>
        </div>
    </div>

    <table class="tr-m-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 34px;">#</th>
                <th style="width: 98px;">Pass No.</th>
                <th>Commuter Name</th>
                <th>Father / Guardian</th>
                <th>Class / Role</th>
                <th>Pickup Stop</th>
                <th class="text-center" style="width: 72px;">Pickup</th>
                <th>Contact Phone</th>
                <th style="width: 82px;">Trip</th>
                <th class="text-center" style="width: 56px;">Morn</th>
                <th class="text-center" style="width: 56px;">Aftn</th>
            </tr>
        </thead>
        <tbody>
            @forelse($route->activeAllocations as $idx => $alloc)
                @php
                    $fatherName = $alloc->passenger_type === 'student'
                        ? ($alloc->student?->familyDetail?->father_name ?? '—')
                        : 'Staff';
                    $rawPhone = $alloc->passenger_type === 'student'
                        ? ($alloc->student?->familyDetail?->father_mobile ?? $alloc->student?->phone)
                        : $alloc->staff?->phone;
                    $displayPhone = $rawPhone ? ($canViewContactInfo ? $rawPhone : \App\Helpers\Helpers::maskPhone($rawPhone)) : '—';
                @endphp
                <tr>
                    <td class="text-center tabular-nums">{{ $idx + 1 }}</td>
                    <td class="font-mono">{{ $alloc->pass_number }}</td>
                    <td class="fw-bold">{{ $alloc->passengerName() }}</td>
                    <td>{{ $fatherName }}</td>
                    <td>{{ $alloc->passenger_type === 'student' ? $alloc->passengerContext() : 'Staff · '.$alloc->passengerContext() }}</td>
                    <td>{{ $alloc->pickupStop?->displayName() ?? 'Route Start' }}</td>
                    <td class="text-center tabular-nums">{{ $alloc->pickupStop?->pickup_time ?? '—' }}</td>
                    <td class="tabular-nums">{{ $displayPhone }}</td>
                    <td>{{ $tripLabels[$alloc->trip_type] ?? ucfirst(str_replace('_', ' ', $alloc->trip_type)) }}</td>
                    <td class="text-center"><span class="tr-m-box"></span></td>
                    <td class="text-center"><span class="tr-m-box"></span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center text-muted">No active commuters assigned to this route.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="tr-m-sigs">
        <div class="tr-m-sig"><div class="tr-m-sig-line">Driver Signature</div></div>
        <div class="tr-m-sig"><div class="tr-m-sig-line">Transport In-Charge</div></div>
        <div class="tr-m-sig"><div class="tr-m-sig-line">Principal / Authorized Signatory</div></div>
    </div>

    <div class="tr-m-footer">
        <span>{{ $sch?->school_name ?: config('app.name') }} · Transport Department</span>
        <span>Generated on {{ now()->format('d M Y, h:i A') }}</span>
    </div>
</div>
@endsection
