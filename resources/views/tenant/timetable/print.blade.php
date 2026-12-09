@php
    use App\Models\SchoolSettings;
    use App\Models\TimetableSlot;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $classLabel = $class?->name ?: 'All Classes';
    $sectionLabel = $section ? 'Section ' . $section->name : 'All Sections';

    $metaParts = array_filter([
        $classLabel,
        $section ? $sectionLabel : null,
        $activeYear?->name ? 'Session: ' . $activeYear->name : null,
        isset($student) ? 'Student: ' . $student->full_name : null,
    ]);

    $schoolSubParts = array_filter([
        $sch?->school_name_hi,
        $sch?->full_address,
        $sch?->phone,
    ]);

    $affiliationParts = array_filter([
        $sch?->board_affiliation ? $sch->board_affiliation . ($sch?->affiliation_number ? ' (Aff. ' . $sch->affiliation_number . ')' : '') : ($sch?->affiliation_number ? 'Affiliation No: ' . $sch->affiliation_number : null),
        $sch?->school_code ? 'School Code: ' . $sch->school_code : null,
        $sch?->udise_code ? 'UDISE: ' . $sch->udise_code : null,
    ]);
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', 'Timetable — ' . ($class?->name ?? 'Class'))

@section('print-styles')
    <style>
        @page {
            size: A4 landscape;
            margin: 7mm;
        }

        .tt-simple-header {
            background: #ffffff;
            color: #0f172a;
            padding: 12px 18px 10px;
            border-bottom: 2px solid #1e293b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .tt-school-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .tt-school-logo {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            object-fit: contain;
            display: block;
        }

        .tt-school-title {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.2;
            color: #0f172a;
            margin: 0;
        }

        .tt-school-sub {
            font-size: 10.5px;
            color: #475569;
            margin: 2px 0 0;
            line-height: 1.3;
        }

        .tt-doc-title-box {
            text-align: right;
            flex-shrink: 0;
        }

        .tt-doc-kicker {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }

        .tt-doc-meta {
            font-size: 11px;
            font-weight: 600;
            color: #334155;
            margin: 2px 0 0;
        }

        .tt-simple-body {
            padding: 12px 18px 14px;
        }

        .tt-table-wrap {
            border: 1px solid #94a3b8;
        }

        .tt-table {
            table-layout: fixed;
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            font-size: 11px;
        }

        .tt-table th,
        .tt-table td {
            border: 1px solid #cbd5e1;
        }

        .tt-table thead th {
            background: #f8fafc;
            color: #0f172a;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 5px 4px;
            border-bottom: 1.5px solid #94a3b8;
        }

        .tt-period-name {
            padding: 4px 5px !important;
            font-weight: 700;
            color: #0f172a;
            font-size: 10.5px;
            line-height: 1.2;
        }

        .tt-time-cell {
            padding: 4px 4px !important;
            color: #475569;
            font-size: 9.5px;
            line-height: 1.25;
            white-space: nowrap;
        }

        .tt-period-cell {
            vertical-align: middle !important;
            padding: 4px 5px !important;
            line-height: 1.2;
        }

        .tt-break-cell {
            background: #f8fafc !important;
            color: #334155;
            font-weight: 700;
            font-size: 10px;
            letter-spacing: 0.04em;
            padding: 4px 8px !important;
        }

        .tt-subject {
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .tt-subject-hi {
            font-size: 9.5px;
            color: #475569;
            line-height: 1.15;
        }

        .tt-teacher {
            font-size: 9.5px;
            color: #334155;
            margin-top: 2px;
            line-height: 1.15;
        }

        .tt-room {
            font-size: 9px;
            color: #64748b;
            line-height: 1.15;
        }

        .tt-simple-footer {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .tt-footer-note {
            font-size: 10px;
            color: #64748b;
            margin: 0;
            line-height: 1.35;
        }

        .tt-signature-box {
            text-align: center;
            min-width: 155px;
        }

        .tt-signature-line {
            border-top: 1px solid #64748b;
            width: 145px;
            margin: 16px auto 3px;
        }

        .tt-signature-label {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #475569;
            margin: 0;
        }

        @media print {
            .print-sheet {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
            }

            .tt-simple-header {
                padding: 4px 0 8px !important;
            }

            .tt-simple-body {
                padding: 8px 0 0 !important;
            }

            .tt-table-wrap {
                overflow: visible !important;
                break-inside: auto !important;
                page-break-inside: auto !important;
            }

            .tt-table thead {
                display: table-header-group;
            }

            .tt-table tr {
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
        <span>Print Timetable</span>
    </button>
    <div class="print-toolbar-end">
        @if(auth('tenant')->user()?->isParent() && isset($student))
            <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Timetable</span>
            </a>
        @elseif(auth('tenant')->user()?->isStudent())
            <a href="{{ route('tenant.student.timetable') }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Timetable</span>
            </a>
        @elseif(auth('tenant')->user()?->hasPermission('can_manage_timetable'))
            <a href="{{ route('tenant.timetable.index', array_filter(['class_id' => $class?->id, 'section_id' => $section?->id])) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Timetable</span>
            </a>
        @elseif(auth('tenant')->user()?->hasPermission('can_view_timetable'))
            <a href="{{ route('tenant.timetable.teacher') }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Timetable</span>
            </a>
        @endif
        @php
            $ttFallbackUrl = auth('tenant')->user()?->isParent() && isset($student)
                ? route('tenant.parent-portal.timetable', $student->id)
                : (auth('tenant')->user()?->isStudent()
                    ? route('tenant.student.timetable')
                    : (auth('tenant')->user()?->hasPermission('can_manage_timetable')
                        ? route('tenant.timetable.index', array_filter(['class_id' => $class?->id, 'section_id' => $section?->id]))
                        : (auth('tenant')->user()?->hasPermission('can_view_timetable')
                            ? route('tenant.timetable.teacher')
                            : route('tenant.dashboard'))));
        @endphp
        <button type="button" onclick="closePrintView(@js($ttFallbackUrl))" class="print-btn print-btn-light">
            Close
        </button>
    </div>
@endsection

@section('sheet')
    {{-- Simple Clean Print Header --}}
    <div class="tt-simple-header">
        <div class="tt-school-brand">
            @if($sch?->logo)
                <img src="{{ $sch->logo_url }}"
                     alt="{{ $sch->school_name }}"
                     class="tt-school-logo"
                     onerror="this.style.display='none'">
            @endif
            <div>
                <h1 class="tt-school-title">{{ $sch?->school_name ?: config('app.name') }}</h1>
                @if(! empty($schoolSubParts))
                    <p class="tt-school-sub">{{ implode(' · ', $schoolSubParts) }}</p>
                @endif
            </div>
        </div>

        <div class="tt-doc-title-box">
            <p class="tt-doc-kicker">TIME TABLE / समय-सारणी</p>
            <p class="tt-doc-meta">{{ implode(' · ', $metaParts) }}</p>
        </div>
    </div>

    <div class="tt-simple-body">
        <div class="tt-table-wrap">
            <table class="tt-table text-center">
                <thead>
                    <tr>
                        <th style="width: 86px;">Period</th>
                        <th style="width: 78px;">Time</th>
                        @foreach($days as $dayName)
                            <th>{{ $dayName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($slots->unique('period_number')->sortBy('period_number') as $slot)
                        <tr>
                            <td class="tt-period-name">
                                {{ $slot->period_name ?: ('Period ' . $slot->period_number) }}
                            </td>
                            <td class="tt-time-cell tabular-nums">
                                @if($slot->start_time || $slot->end_time)
                                    {{ TimetableSlot::formatDisplayTime($slot->start_time) }}<br>{{ TimetableSlot::formatDisplayTime($slot->end_time) }}
                                @else
                                    —
                                @endif
                            </td>
                            @if($slot->is_break)
                                <td colspan="{{ count($days) }}" class="tt-break-cell">
                                    ——— {{ $slot->period_name }} ———
                                </td>
                            @else
                                @foreach($days as $dayNum => $dayName)
                                    @php $entry = $grid[$slot->period_number][$dayNum] ?? null; @endphp
                                    <td class="tt-period-cell">
                                        @if($entry)
                                            <div class="tt-subject">{{ $entry->subject_name }}</div>
                                            @if($entry->subject_name_hi)
                                                <div class="tt-subject-hi">{{ $entry->subject_name_hi }}</div>
                                            @endif
                                            @if($entry->teacher)
                                                <div class="tt-teacher">{{ $entry->teacher->full_name }}</div>
                                            @endif
                                            @if($entry->room_number)
                                                <div class="tt-room">Room: {{ $entry->room_number }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($days) + 2 }}" class="text-muted" style="padding: 16px;">No timetable slots configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="tt-simple-footer">
            <div>
                <p class="tt-footer-note tabular-nums">
                    Generated: {{ now()->format('d M Y') }} · {{ $sch?->school_name ?: config('app.name') }}
                </p>
                @if(! empty($affiliationParts))
                    <p class="tt-footer-note">{{ implode(' · ', $affiliationParts) }}</p>
                @endif
            </div>
            <div class="tt-signature-box">
                @if($sch?->principal_signature_url)
                    <img src="{{ $sch->principal_signature_url }}"
                         alt="Principal Signature"
                         style="max-height: 28px; max-width: 120px; object-fit: contain; display: block; margin: 0 auto 3px;">
                @else
                    <div class="tt-signature-line"></div>
                @endif
                <p class="tt-signature-label">Principal / Academic In-Charge</p>
            </div>
        </div>
    </div>
@endsection
