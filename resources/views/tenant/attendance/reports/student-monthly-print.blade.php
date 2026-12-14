@php
    use App\Models\SchoolSettings;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $classLabel = $selectedClass?->name ?? 'Class';
    $sectionLabel = $selectedSection ? 'Section ' . $selectedSection->name : 'All Sections';
    $monthYearLabel = ($months[$month] ?? '') . ' ' . $year;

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

    $backUrl = route('tenant.attendance.reports.students.monthly', array_filter([
        'month' => $month,
        'year' => $year,
        'class_id' => $classId,
        'section_id' => $sectionId,
        'threshold' => $threshold,
    ]));
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Monthly Attendance Report — ' . $classLabel . ' (' . $monthYearLabel . ')')

@section('print-styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        .print-sheet {
            border-radius: 4px;
            border-color: #94a3b8;
        }

        .att-print-sheet {
            padding: 20px 24px;
            color: #0f172a;
        }

        /* Simple Standard School Header (matching Fee Receipt & Report Card) */
        .att-p-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid #1e293b;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .att-p-logo {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .att-p-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .att-p-logo-spacer {
            width: 52px;
            flex-shrink: 0;
        }

        .att-p-school-center {
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .att-p-school-name {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }

        .att-p-school-name-hi {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin: 2px 0 0;
            line-height: 1.25;
        }

        .att-p-school-sub {
            font-size: 11px;
            color: #475569;
            margin: 2px 0 0;
            line-height: 1.3;
        }

        .att-p-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 7px 10px;
            margin: 10px 0 12px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .att-p-title-text {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #0f172a;
        }

        .att-p-meta-right {
            font-size: 12px;
            color: #1e293b;
            text-align: right;
        }

        .att-p-summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            border: 1px solid #cbd5e1;
            margin-bottom: 12px;
            background: #ffffff;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .att-p-summary-cell {
            padding: 8px 10px;
            border-right: 1px solid #cbd5e1;
        }

        .att-p-summary-cell:last-child {
            border-right: none;
        }

        .att-p-summary-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 2px;
        }

        .att-p-summary-val {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
        }

        .att-p-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #334155;
            font-size: 12px;
        }

        .att-p-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 7px 8px;
            border: 1px solid #94a3b8;
            border-bottom: 1.5px solid #334155;
        }

        .att-p-table td {
            padding: 6.5px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }

        .att-p-row-defaulter td {
            background: #fef2f2 !important;
        }

        .att-p-status {
            display: inline-block;
            font-size: 10.5px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
        }

        .att-p-status-regular {
            color: #15803d;
            border-color: #bbf7d0;
            background: #f0fdf4;
        }

        .att-p-status-defaulter {
            color: #b91c1c;
            border-color: #fecaca;
            background: #fef2f2;
        }

        .att-p-note {
            margin-top: 10px;
            font-size: 10.5px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .att-p-signatures {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            text-align: center;
            margin-top: 24px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .att-p-sig-box {
            font-size: 11px;
            color: #334155;
            font-weight: 600;
        }

        .att-p-sig-line {
            border-top: 1px solid #64748b;
            padding-top: 5px;
            margin-top: 32px;
        }

        .att-p-footer-strip {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 10px;
            color: #64748b;
            text-align: center;
        }

        @media print {
            .print-sheet {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
            }

            .att-print-sheet {
                padding: 4px 6px;
            }

            .att-p-table thead {
                display: table-header-group;
            }

            .att-p-table tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
@endsection

@section('toolbar')
    <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Print Attendance Report</span>
    </button>

    <div class="print-toolbar-end">
        <a href="{{ $backUrl }}" class="print-btn print-btn-outline">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Back to Report</span>
        </a>
        <button type="button" onclick="closePrintView(@js($backUrl))" class="print-btn print-btn-light">
            Close
        </button>
    </div>
@endsection

@section('sheet')
    <div class="att-print-sheet">

        {{-- Simple Standard School Header --}}
        <div class="att-p-header">
            @if($sch?->logo)
                <div class="att-p-logo">
                    <img src="{{ $sch->logo_url }}"
                         alt="{{ $sch->school_name }}"
                         onerror="this.closest('.att-p-logo').style.display='none'">
                </div>
            @endif

            <div class="att-p-school-center">
                <h1 class="att-p-school-name">{{ $sch?->school_name ?: config('app.name') }}</h1>
                @if($sch?->school_name_hi)
                    <p class="att-p-school-name-hi">{{ $sch->school_name_hi }}</p>
                @endif
                @if($sch?->full_address || $sch?->phone || $sch?->email)
                    <p class="att-p-school-sub">
                        @if($sch?->full_address) {{ $sch->full_address }} @endif
                        @if($sch?->phone)
                            @if($sch?->full_address) · @endif Ph: {{ $sch->phone }}
                        @endif
                        @if($sch?->email)
                            @if($sch?->full_address || $sch?->phone) · @endif {{ $sch->email }}
                        @endif
                    </p>
                @endif
                @if(! empty($affiliationParts))
                    <p class="att-p-school-sub" style="font-size: 10px;">
                        {{ implode('  ·  ', $affiliationParts) }}
                    </p>
                @endif
            </div>

            @if($sch?->logo)
                <div class="att-p-logo-spacer"></div>
            @endif
        </div>

        {{-- Title Bar --}}
        <div class="att-p-title-bar">
            <span class="att-p-title-text">Monthly Attendance Report</span>
            <span class="att-p-meta-right">
                <strong>{{ $monthYearLabel }}</strong>
                &nbsp;|&nbsp;
                {{ $classLabel }} ({{ $sectionLabel }})
                @if($activeYear?->name)
                    &nbsp;|&nbsp; Session: <strong>{{ $activeYear->name }}</strong>
                @endif
            </span>
        </div>

        {{-- Summary Strip --}}
        <div class="att-p-summary-grid">
            <div class="att-p-summary-cell">
                <div class="att-p-summary-label">Total Students</div>
                <div class="att-p-summary-val tabular-nums">{{ $reportSummary['total_students'] }}</div>
            </div>
            <div class="att-p-summary-cell">
                <div class="att-p-summary-label">Working Days</div>
                <div class="att-p-summary-val tabular-nums">{{ $workingDays }}</div>
            </div>
            <div class="att-p-summary-cell">
                <div class="att-p-summary-label">Class Average</div>
                <div class="att-p-summary-val tabular-nums">{{ $reportSummary['average_percentage'] }}%</div>
            </div>
            <div class="att-p-summary-cell">
                <div class="att-p-summary-label">Below {{ $threshold }}% (Defaulters)</div>
                <div class="att-p-summary-val tabular-nums text-danger">{{ $reportSummary['defaulters'] }}</div>
            </div>
        </div>

        {{-- Register Table --}}
        <table class="att-p-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 36px;">#</th>
                    <th style="width: 100px;">Adm. No.</th>
                    <th>Student Name</th>
                    @if(! $sectionId)
                        <th class="text-center" style="width: 64px;">Section</th>
                    @endif
                    <th class="text-center" style="width: 58px;">Present</th>
                    <th class="text-center" style="width: 56px;">Absent</th>
                    <th class="text-center" style="width: 48px;">Late</th>
                    <th class="text-center" style="width: 58px;">Half Day</th>
                    <th class="text-center" style="width: 52px;">Leave</th>
                    <th class="text-center" style="width: 68px;">Rate %</th>
                    <th class="text-center" style="width: 78px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData as $i => $data)
                    @php
                        $student = $data['student'];
                        $pct = $data['percentage'];
                        $isDefaulter = $pct < $threshold && $workingDays > 0;
                    @endphp
                    <tr class="{{ $isDefaulter ? 'att-p-row-defaulter' : '' }}">
                        <td class="text-center tabular-nums text-muted">{{ $i + 1 }}</td>
                        <td class="font-mono tabular-nums" style="font-size: 11px;">
                            {{ $student->admission_number ?: '—' }}
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $student->full_name }}</div>
                            @if($student->first_name_hi)
                                <div class="text-muted" style="font-size: 10.5px;">{{ $student->full_name_hi }}</div>
                            @endif
                        </td>
                        @if(! $sectionId)
                            <td class="text-center">{{ $student->section?->name ?? '—' }}</td>
                        @endif
                        <td class="text-center tabular-nums fw-bold text-success">{{ $data['present'] }}</td>
                        <td class="text-center tabular-nums fw-bold text-danger">{{ $data['absent'] }}</td>
                        <td class="text-center tabular-nums">{{ $data['late'] }}</td>
                        <td class="text-center tabular-nums">{{ $data['halfDay'] }}</td>
                        <td class="text-center tabular-nums">{{ $data['leave'] }}</td>
                        <td class="text-center tabular-nums fw-bold">{{ $pct }}%</td>
                        <td class="text-center">
                            @if($workingDays === 0)
                                <span class="att-p-status">No Data</span>
                            @elseif($isDefaulter)
                                <span class="att-p-status att-p-status-defaulter">Defaulter</span>
                            @else
                                <span class="att-p-status att-p-status-regular">Regular</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $sectionId ? 10 : 11 }}" class="text-center text-muted" style="padding: 18px;">
                            No active students or attendance records found for the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="att-p-note">
            <span>Note: Present count includes Late and Half Day attendances. Highlighted rows indicate attendance below {{ $threshold }}%.</span>
            <span class="tabular-nums">Printed: {{ now()->format('d M Y, h:i A') }}</span>
        </div>

        <div class="att-p-signatures">
            <div class="att-p-sig-box">
                <div class="att-p-sig-line">Class Teacher</div>
            </div>
            <div class="att-p-sig-box">
                <div class="att-p-sig-line">Attendance In-Charge</div>
            </div>
            <div class="att-p-sig-box">
                @if($sch?->principal_signature_url)
                    <img src="{{ $sch->principal_signature_url }}"
                         alt="Principal Signature"
                         style="max-height: 28px; max-width: 120px; object-fit: contain; display: block; margin: 4px auto 0;">
                    <div style="border-top: 1px solid #64748b; padding-top: 5px;">Principal</div>
                @else
                    <div class="att-p-sig-line">Principal</div>
                @endif
            </div>
        </div>

        @if(! empty($affiliationParts) || $sch?->website)
            <div class="att-p-footer-strip">
                {{ implode('  ·  ', array_filter([...$affiliationParts, $sch?->website])) }}
            </div>
        @endif

    </div>
@endsection
