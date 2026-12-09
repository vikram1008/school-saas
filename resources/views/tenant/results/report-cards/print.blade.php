@php
    use App\Models\SchoolSettings;
    use Illuminate\Support\Facades\Storage;

    $sch = $schoolSettings ?? SchoolSettings::current();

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

    $examPeriod = null;
    if ($exam->start_date) {
        $examPeriod = $exam->start_date->format('d M Y')
            . ($exam->end_date ? ' – ' . $exam->end_date->format('d M Y') : '');
    }
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Report Card — ' . $student->full_name)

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

        .rc-sheet {
            padding: 20px 24px;
            color: #0f172a;
        }

        /* Simple Standard School Header */
        .rc-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid #1e293b;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rc-logo {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rc-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .rc-logo-spacer {
            width: 52px;
            flex-shrink: 0;
        }

        .rc-school-center {
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .rc-school-name {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }

        .rc-school-name-hi {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin: 2px 0 0;
            line-height: 1.25;
        }

        .rc-school-sub {
            font-size: 11px;
            color: #475569;
            margin: 2px 0 0;
            line-height: 1.3;
        }

        /* Document Title Bar */
        .rc-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 6px 10px;
            margin: 10px 0;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rc-title-text {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #0f172a;
        }

        .rc-exam-meta {
            font-size: 12px;
            color: #1e293b;
            text-align: right;
        }

        /* Student Details Grid */
        .rc-info-grid {
            display: flex;
            align-items: stretch;
            border: 1px solid #cbd5e1;
            margin-bottom: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rc-info-cols {
            flex: 1;
            min-width: 0;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .rc-info-col {
            padding: 8px 12px;
        }

        .rc-info-col:first-child {
            border-right: 1px solid #cbd5e1;
        }

        .rc-info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .rc-info-table td {
            padding: 2px 0;
            font-size: 12px;
            vertical-align: top;
            line-height: 1.35;
        }

        .rc-info-key {
            color: #475569;
            width: 108px;
            padding-right: 8px;
        }

        .rc-info-val {
            color: #0f172a;
            font-weight: 600;
        }

        .rc-photo-col {
            width: 82px;
            flex-shrink: 0;
            border-left: 1px solid #cbd5e1;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rc-photo-col img {
            width: 68px;
            height: 82px;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            display: block;
        }

        /* Section Label */
        .rc-section-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #334155;
            margin: 0 0 5px;
        }

        /* Marks Table */
        .rc-marks-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #334155;
            margin-bottom: 12px;
        }

        .rc-marks-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 6px 8px;
            border: 1px solid #94a3b8;
            border-bottom: 1.5px solid #334155;
        }

        .rc-marks-table td {
            padding: 6px 8px;
            font-size: 12px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            color: #0f172a;
        }

        .rc-marks-table tfoot td {
            background: #f8fafc;
            border: 1px solid #94a3b8;
            border-top: 1.5px solid #334155;
            padding: 7px 8px;
            font-weight: 700;
            font-size: 12.5px;
        }

        /* Result Summary Strip */
        .rc-summary-strip {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            margin-bottom: 14px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rc-summary-cell {
            padding: 7px 8px;
            text-align: center;
            border-right: 1px solid #cbd5e1;
        }

        .rc-summary-cell:last-child {
            border-right: none;
        }

        .rc-summary-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 2px;
        }

        .rc-summary-val {
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }

        .rc-grade-desc {
            font-size: 10.5px;
            font-weight: 500;
            color: #475569;
        }

        /* Signatures & Footer */
        .rc-signatures {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 28px;
            align-items: start;
            text-align: center;
            margin-top: 14px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rc-sig-box {
            font-size: 11px;
            font-weight: 600;
            color: #334155;
        }

        .rc-sig-space {
            height: 38px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            margin-bottom: 4px;
        }

        .rc-sig-img {
            max-height: 36px;
            max-width: 125px;
            object-fit: contain;
            display: block;
        }

        .rc-sig-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
        }

        .rc-sig-name {
            font-weight: 400;
            font-size: 10.5px;
            color: #475569;
            margin-top: 1px;
        }

        .rc-footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 10.5px;
            color: #64748b;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            .print-sheet {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
            }

            .rc-sheet {
                padding: 4px 6px;
            }

            .rc-marks-table thead {
                display: table-header-group;
            }

            .rc-marks-table tr {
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
        <span>Print Report Card</span>
    </button>

    <div class="print-toolbar-end">
        @if(auth('tenant')->user()?->isParent())
            <a href="{{ route('tenant.parent-portal.results', $student->id) }}" class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Results</span>
            </a>
        @elseif(auth('tenant')->user()?->isStudent())
            <a href="{{ route('tenant.student.results') }}" class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Results</span>
            </a>
        @else
            <a href="{{ route('tenant.results.report-cards.index', array_filter(['exam_id' => $exam->id, 'class_id' => $student->class_id, 'section_id' => $student->section_id])) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Class Results</span>
            </a>
        @endif
        @php
            $rcFallbackUrl = auth('tenant')->user()?->isParent()
                ? route('tenant.parent-portal.results', $student->id)
                : (auth('tenant')->user()?->isStudent()
                    ? route('tenant.student.results')
                    : route('tenant.results.report-cards.index', array_filter(['exam_id' => $exam->id, 'class_id' => $student->class_id, 'section_id' => $student->section_id])));
        @endphp
        <button type="button" onclick="closePrintView(@js($rcFallbackUrl))" class="print-btn print-btn-light">
            Close
        </button>
    </div>
@endsection

@section('sheet')
    <div class="rc-sheet">

        {{-- Simple Standard School Header --}}
        <div class="rc-header">
            @if($sch?->logo)
                <div class="rc-logo">
                    <img src="{{ $sch->logo_url }}"
                         alt="{{ $sch->school_name }}"
                         onerror="this.closest('.rc-logo').style.display='none'">
                </div>
            @endif

            <div class="rc-school-center">
                <h1 class="rc-school-name">{{ $sch?->school_name ?: config('app.name') }}</h1>
                @if($sch?->school_name_hi)
                    <p class="rc-school-name-hi">{{ $sch->school_name_hi }}</p>
                @endif
                @if($sch?->full_address || $sch?->phone || $sch?->email)
                    <p class="rc-school-sub">
                        @if($sch?->full_address) {{ $sch->full_address }} @endif
                        @if($sch?->phone)
                            @if($sch?->full_address) · @endif Ph: {{ $sch->phone }}
                        @endif
                        @if($sch?->email)
                            @if($sch?->full_address || $sch?->phone) · @endif {{ $sch->email }}
                        @endif
                    </p>
                @endif
                @if(!empty($affiliationParts))
                    <p class="rc-school-sub" style="font-size: 10px;">
                        {{ implode('  ·  ', $affiliationParts) }}
                    </p>
                @endif
            </div>

            @if($sch?->logo)
                <div class="rc-logo-spacer" aria-hidden="true"></div>
            @endif
        </div>

        {{-- Report Card Title & Examination --}}
        <div class="rc-title-bar">
            <span class="rc-title-text">REPORT CARD / प्रगति पत्र</span>
            <span class="rc-exam-meta tabular-nums">
                <strong>{{ $exam->name }}</strong>
                @if($exam->academicYear?->name)
                    <span class="text-muted"> · Session: {{ $exam->academicYear->name }}</span>
                @endif
            </span>
        </div>

        {{-- Compact Student Information --}}
        <div class="rc-info-grid">
            <div class="rc-info-cols">
                <div class="rc-info-col">
                    <table class="rc-info-table">
                        <tr>
                            <td class="rc-info-key">Student Name</td>
                            <td class="rc-info-val">
                                {{ $student->full_name }}
                                @if($student->first_name_hi)
                                    <span class="text-muted" style="font-weight: 400; font-size: 11px;">
                                        ({{ $student->full_name_hi }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @if($student->familyDetail?->father_name)
                            <tr>
                                <td class="rc-info-key">Father's Name</td>
                                <td class="rc-info-val">{{ $student->familyDetail->father_name }}</td>
                            </tr>
                        @endif
                        @if($student->familyDetail?->mother_name)
                            <tr>
                                <td class="rc-info-key">Mother's Name</td>
                                <td class="rc-info-val">{{ $student->familyDetail->mother_name }}</td>
                            </tr>
                        @endif
                        @if($student->date_of_birth)
                            <tr>
                                <td class="rc-info-key">Date of Birth</td>
                                <td class="rc-info-val tabular-nums">{{ $student->date_of_birth->format('d M Y') }}</td>
                            </tr>
                        @endif
                    </table>
                </div>

                <div class="rc-info-col">
                    <table class="rc-info-table">
                        <tr>
                            <td class="rc-info-key">Admission No.</td>
                            <td class="rc-info-val font-mono tabular-nums">{{ $student->admission_number }}</td>
                        </tr>
                        @if($student->sr_number)
                            <tr>
                                <td class="rc-info-key">SR No.</td>
                                <td class="rc-info-val font-mono tabular-nums">{{ $student->sr_number }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="rc-info-key">Class / Section</td>
                            <td class="rc-info-val">{{ $student->class_section }}</td>
                        </tr>
                        @if($examPeriod)
                            <tr>
                                <td class="rc-info-key">Exam Period</td>
                                <td class="rc-info-val tabular-nums">{{ $examPeriod }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>

            @if($student->photo)
                <div class="rc-photo-col">
                    <img src="{{ Storage::url($student->photo) }}"
                         alt="{{ $student->full_name }}"
                         onerror="this.closest('.rc-photo-col').style.display='none'">
                </div>
            @endif
        </div>

        {{-- Marks Table --}}
        <p class="rc-section-label">Subject-Wise Marks / विषयवार अंक तालिका</p>
        <table class="rc-marks-table text-center">
            <thead>
                <tr>
                    <th style="width: 38px;">S.No.</th>
                    <th class="text-start">Subject / विषय</th>
                    <th style="width: 72px;">Max Marks</th>
                    <th style="width: 72px;">Pass Marks</th>
                    <th style="width: 88px;">Obtained</th>
                    <th style="width: 58px;">%</th>
                    <th style="width: 60px;">Grade</th>
                    <th style="width: 68px;">Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($result['subjects'] as $i => $sr)
                    <tr>
                        <td class="text-muted tabular-nums">{{ $i + 1 }}</td>
                        <td class="text-start">
                            <span class="fw-semibold text-dark">{{ $sr['subject']->subject_name }}</span>
                            @if($sr['subject']->subject_name_hi)
                                <span class="text-muted" style="font-size: 11px;"> / {{ $sr['subject']->subject_name_hi }}</span>
                            @endif
                        </td>
                        <td class="tabular-nums">{{ $sr['max'] }}</td>
                        <td class="tabular-nums">{{ $sr['pass_marks'] }}</td>
                        <td class="tabular-nums">
                            @if($sr['is_absent'])
                                <span class="text-muted fw-semibold">Absent</span>
                            @else
                                <span class="fw-bold">{{ $sr['obtained'] }}</span>
                            @endif
                        </td>
                        <td class="tabular-nums">{{ $sr['is_absent'] ? '—' : $sr['percentage'] . '%' }}</td>
                        <td class="fw-semibold">
                            @if($sr['grade'] && !$sr['is_absent'])
                                {{ $sr['grade']->grade }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if($sr['is_absent'])
                                <span class="text-muted fw-semibold">AB</span>
                            @elseif($sr['passed'])
                                <span>Pass</span>
                            @else
                                <span class="fw-bold text-danger">Fail</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-muted" style="padding: 14px;">No subjects configured for this exam.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end">Total / कुल</td>
                    <td class="tabular-nums">{{ $result['total_marks'] }} / {{ $result['total_max'] }}</td>
                    <td class="tabular-nums">{{ $result['overall_pct'] }}%</td>
                    <td>{{ $result['overall_grade']?->grade ?? '—' }}</td>
                    <td>{{ $result['overall_passed'] ? 'PASS' : 'FAIL' }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- Overall Result Summary --}}
        <div class="rc-summary-strip">
            <div class="rc-summary-cell">
                <div class="rc-summary-label">Total Marks</div>
                <div class="rc-summary-val tabular-nums">{{ $result['total_marks'] }} / {{ $result['total_max'] }}</div>
            </div>
            <div class="rc-summary-cell">
                <div class="rc-summary-label">Percentage</div>
                <div class="rc-summary-val tabular-nums">{{ $result['overall_pct'] }}%</div>
            </div>
            <div class="rc-summary-cell">
                <div class="rc-summary-label">Grade</div>
                <div class="rc-summary-val">
                    {{ $result['overall_grade']?->grade ?? '—' }}
                    @if($result['overall_grade']?->description)
                        <span class="rc-grade-desc">({{ $result['overall_grade']->description }})</span>
                    @endif
                </div>
            </div>
            <div class="rc-summary-cell">
                <div class="rc-summary-label">Attendance</div>
                <div class="rc-summary-val tabular-nums">{{ $result['attendance_pct'] }}%</div>
            </div>
            <div class="rc-summary-cell">
                <div class="rc-summary-label">Final Result</div>
                <div class="rc-summary-val {{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                    {{ $result['overall_passed'] ? 'PASS / उत्तीर्ण' : 'FAIL / अनुत्तीर्ण' }}
                </div>
            </div>
        </div>

        {{-- Signatures --}}
        <div class="rc-signatures">
            <div class="rc-sig-box">
                <div class="rc-sig-space"></div>
                <div class="rc-sig-line">Class Teacher</div>
            </div>
            <div class="rc-sig-box">
                <div class="rc-sig-space"></div>
                <div class="rc-sig-line">Parent / Guardian</div>
            </div>
            <div class="rc-sig-box">
                <div class="rc-sig-space">
                    @if($sch?->principal_signature_url)
                        <img src="{{ $sch->principal_signature_url }}"
                             alt="Principal Signature"
                             class="rc-sig-img">
                    @endif
                </div>
                <div class="rc-sig-line">
                    Principal
                    @if($sch?->principal_name)
                        <div class="rc-sig-name">{{ $sch->principal_name }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Simple Print Meta Footer --}}
        <div class="rc-footer">
            <span class="tabular-nums">Generated: {{ now()->format('d M Y') }} · {{ $sch?->school_name ?: config('app.name') }}</span>
            @if($sch?->website)
                <span>{{ $sch->website }}</span>
            @endif
        </div>

    </div>
@endsection
