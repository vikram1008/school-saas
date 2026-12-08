@php
    use App\Models\SchoolSettings;
    use Illuminate\Support\Facades\Storage;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $overallGradeColor = $result['overall_grade']->color ?? 'secondary';
    $allowedPillColors = ['primary', 'success', 'danger', 'warning', 'info', 'secondary'];
    $overallGradePill = in_array($overallGradeColor, $allowedPillColors, true) ? $overallGradeColor : 'secondary';
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Report Card — ' . $student->full_name)

@section('print-styles')
    <style>
        .rc-student-layout {
            display: flex;
            align-items: stretch;
            gap: 16px;
            margin-bottom: 18px;
        }

        .rc-student-info {
            flex: 1;
            min-width: 0;
        }

        .rc-photo-panel {
            width: 126px;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            padding: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rc-photo-frame {
            width: 88px;
            height: 104px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rc-photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .rc-photo-caption {
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-top: 6px;
        }

        .rc-generated-meta {
            text-align: center;
            color: #64748b;
            font-size: 10.5px;
            margin: 14px 0 0;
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
    {{-- School Header --}}
    @include('tenant.partials.print-header', [
        'sch' => $sch,
        'badgeLabel' => 'REPORT CARD',
        'badgePillText' => $result['overall_passed'] ? 'PASS' : 'FAIL',
        'badgePillClass' => $result['overall_passed'] ? 'doc-pill-success' : 'doc-pill-danger',
        'badgeMain' => 'प्रगति पत्र',
        'badgeSub' => $exam->name,
    ])

    {{-- Summary Strip (always 4 fixed columns) --}}
    <div class="doc-summary-strip doc-cols-4">
        <div>
            <div class="doc-summary-label">Examination</div>
            <div class="doc-summary-val">{{ $exam->name }}</div>
        </div>
        <div>
            <div class="doc-summary-label">Class / Section</div>
            <div class="doc-summary-val">{{ $student->class_section }}</div>
        </div>
        <div>
            <div class="doc-summary-label">Admission No</div>
            <div class="doc-summary-val">
                <span class="doc-code-pill tabular-nums">{{ $student->admission_number }}</span>
            </div>
        </div>
        <div class="text-end">
            <div class="doc-summary-label">Final Result</div>
            <div class="doc-summary-val">
                <span class="doc-pill {{ $result['overall_passed'] ? 'doc-pill-success' : 'doc-pill-danger' }}">
                    {{ $result['overall_passed'] ? 'PASS / उत्तीर्ण' : 'FAIL / अनुत्तीर्ण' }}
                </span>
            </div>
        </div>
    </div>

    <div class="doc-body">
        {{-- Student Info + Photo (always fixed horizontal layout) --}}
        <div class="rc-student-layout">
            <div class="rc-student-info">
                <div class="doc-panel doc-panel-muted">
                    <h2 class="doc-section-title">Student Profile / छात्र विवरण</h2>
                    <table class="doc-meta-table">
                        <tr>
                            <td class="doc-meta-key" style="width: 145px;">Student Name</td>
                            <td class="doc-meta-val fw-bold">{{ $student->full_name }}</td>
                        </tr>
                        @if($student->first_name_hi)
                            <tr>
                                <td class="doc-meta-key">छात्र का नाम</td>
                                <td class="doc-meta-val">{{ $student->full_name_hi }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="doc-meta-key">Admission No.</td>
                            <td class="doc-meta-val font-mono tabular-nums">{{ $student->admission_number }}</td>
                        </tr>
                        <tr>
                            <td class="doc-meta-key">Class / Section</td>
                            <td class="doc-meta-val">{{ $student->class_section }}</td>
                        </tr>
                        @if($student->familyDetail?->father_name)
                            <tr>
                                <td class="doc-meta-key">Father's Name</td>
                                <td class="doc-meta-val">{{ $student->familyDetail->father_name }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="doc-meta-key">Exam</td>
                            <td class="doc-meta-val fw-semibold">{{ $exam->name }}</td>
                        </tr>
                        @if($exam->start_date)
                            <tr>
                                <td class="doc-meta-key">Exam Period</td>
                                <td class="doc-meta-val tabular-nums">
                                    {{ $exam->start_date?->format('d M Y') }}
                                    @if($exam->end_date)
                                        — {{ $exam->end_date->format('d M Y') }}
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>

            <div class="rc-photo-panel">
                <div class="rc-photo-frame">
                    @if($student->photo)
                        <img src="{{ Storage::url($student->photo) }}"
                             alt="{{ $student->full_name }}"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        <span class="text-muted" style="display: none; font-size: 11px;">Photo</span>
                    @else
                        <span class="text-muted" style="font-size: 11px;">Photo</span>
                    @endif
                </div>
                <span class="rc-photo-caption">Student Photo</span>
            </div>
        </div>

        {{-- Marks Table --}}
        <h2 class="doc-section-title" style="margin-bottom: 8px;">Subject-Wise Performance / विषयवार अंक तालिका</h2>
        <div class="doc-table-wrap" style="margin-bottom: 18px;">
            <table class="doc-table doc-table-bordered text-center">
                <thead>
                    <tr>
                        <th class="text-start" style="width: 36px;">#</th>
                        <th class="text-start">Subject / विषय</th>
                        <th style="width: 78px;">Max Marks</th>
                        <th style="width: 78px;">Pass Marks</th>
                        <th style="width: 102px;">Obtained</th>
                        <th style="width: 66px;">%</th>
                        <th style="width: 68px;">Grade</th>
                        <th style="width: 72px;">Result</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($result['subjects'] as $i => $sr)
                        @php
                            $subjectGradeColor = $sr['grade']->color ?? 'secondary';
                            $subjectGradePill = in_array($subjectGradeColor, $allowedPillColors, true) ? $subjectGradeColor : 'secondary';
                        @endphp
                        <tr class="{{ !$sr['passed'] && !$sr['is_absent'] ? 'doc-row-danger' : '' }}">
                            <td class="text-start text-muted tabular-nums">{{ $i + 1 }}</td>
                            <td class="text-start">
                                <div class="fw-semibold text-dark">{{ $sr['subject']->subject_name }}</div>
                                @if($sr['subject']->subject_name_hi)
                                    <div class="text-muted" style="font-size: 11px;">{{ $sr['subject']->subject_name_hi }}</div>
                                @endif
                            </td>
                            <td class="tabular-nums">{{ $sr['max'] }}</td>
                            <td class="tabular-nums">{{ $sr['pass_marks'] }}</td>
                            <td class="tabular-nums">
                                @if($sr['is_absent'])
                                    <span class="doc-pill doc-pill-secondary">Absent</span>
                                @else
                                    <strong class="text-dark">{{ $sr['obtained'] }}</strong>
                                @endif
                            </td>
                            <td class="tabular-nums">{{ $sr['is_absent'] ? '—' : $sr['percentage'] . '%' }}</td>
                            <td>
                                @if($sr['grade'] && !$sr['is_absent'])
                                    <span class="doc-pill doc-pill-{{ $subjectGradePill }}">
                                        {{ $sr['grade']->grade }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($sr['is_absent'])
                                    <span class="doc-pill doc-pill-secondary">AB</span>
                                @elseif($sr['passed'])
                                    <span class="doc-pill doc-pill-success">Pass</span>
                                @else
                                    <span class="doc-pill doc-pill-danger">Fail</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-muted">No subjects configured for this exam.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end text-dark">Total / कुल</td>
                        <td class="text-brand tabular-nums">
                            {{ $result['total_marks'] }} / {{ $result['total_max'] }}
                        </td>
                        <td class="tabular-nums text-dark">{{ $result['overall_pct'] }}%</td>
                        <td>
                            @if($result['overall_grade'])
                                <span class="doc-pill doc-pill-{{ $overallGradePill }}">
                                    {{ $result['overall_grade']->grade }}
                                </span>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="doc-pill {{ $result['overall_passed'] ? 'doc-pill-success' : 'doc-pill-danger' }}">
                                {{ $result['overall_passed'] ? 'PASS' : 'FAIL' }}
                            </span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Summary Row (always 4 fixed columns) --}}
        <div class="doc-grid-4">
            <div class="doc-stat-card">
                <p class="doc-stat-label">Total Marks</p>
                <p class="doc-stat-value text-brand tabular-nums">
                    {{ $result['total_marks'] }}/{{ $result['total_max'] }}
                </p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Percentage</p>
                <p class="doc-stat-value tabular-nums {{ $result['overall_pct'] >= 75 ? 'text-success' : ($result['overall_pct'] >= 33 ? 'text-warning' : 'text-danger') }}">
                    {{ $result['overall_pct'] }}%
                </p>
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Grade</p>
                <p class="doc-stat-value">
                    {{ $result['overall_grade']?->grade ?? '—' }}
                </p>
                @if($result['overall_grade']?->description)
                    <p class="text-muted" style="font-size: 10.5px; margin: 2px 0 0;">
                        {{ $result['overall_grade']->description }}
                    </p>
                @endif
            </div>
            <div class="doc-stat-card">
                <p class="doc-stat-label">Attendance</p>
                <p class="doc-stat-value tabular-nums {{ $result['attendance_pct'] >= 75 ? 'text-success' : 'text-danger' }}">
                    {{ $result['attendance_pct'] }}%
                </p>
            </div>
        </div>

        <div class="doc-perforation"></div>

        {{-- Teacher / Parent / Principal Signatures (always 3 fixed columns) --}}
        <div class="doc-signatures-3" style="margin-top: 8px;">
            <div class="doc-sig-box">
                <div class="doc-sig-line">Class Teacher</div>
            </div>
            <div class="doc-sig-box">
                <div class="doc-sig-line">Parent Signature</div>
            </div>
            <div class="doc-sig-box">
                @if($sch?->principal_signature_url)
                    <img src="{{ $sch->principal_signature_url }}"
                         alt="Principal Signature"
                         style="max-height: 40px; max-width: 130px; object-fit: contain; display: block; margin: 0 auto 4px;">
                    <div class="doc-sig-line" style="margin-top: 4px;">
                        Principal
                        @if($sch?->principal_name)
                            <div class="text-muted" style="font-weight: 400; font-size: 10.5px;">{{ $sch->principal_name }}</div>
                        @endif
                    </div>
                @else
                    <div class="doc-sig-line">
                        Principal
                        @if($sch?->principal_name)
                            <div class="text-muted" style="font-weight: 400; font-size: 10.5px;">{{ $sch->principal_name }}</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <p class="rc-generated-meta tabular-nums">
            Generated: {{ now()->format('d M Y') }} · {{ $sch?->school_name ?: config('app.name') }}
        </p>
    </div>

    {{-- Bottom Affiliation / Contact Strip --}}
    @include('tenant.partials.print-footer-strip', ['sch' => $sch])
@endsection
