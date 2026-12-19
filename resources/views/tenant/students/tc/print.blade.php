@php
    $sch = $school ?? $schoolSettings ?? \App\Models\SchoolSettings::current();
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', __('student.tc.print_title') . ' — ' . $tc->tc_number)

@push('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&display=swap">
@endpush

@section('print-styles')
    <style>
        .print-sheet {
            border-radius: 6px;
            border-color: #94a3b8;
        }

        .certificate-sheet {
            background: #ffffff;
            padding: 24px 30px;
            border: 2px solid #0f172a;
            min-height: 1030px;
            display: flex;
            flex-direction: column;
        }

        .inner-border {
            border: 1px solid #94a3b8;
            padding: 18px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .tc-school-header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .tc-school-logo {
            max-height: 62px;
            margin: 0 auto 6px;
            display: block;
        }

        .tc-school-name {
            font-family: 'Cinzel', Georgia, 'Times New Roman', serif;
            font-size: 21px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .tc-school-sub {
            font-size: 11px;
            color: #475569;
            margin-top: 3px;
            line-height: 1.4;
        }

        .tc-affiliation-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
            font-size: 10.5px;
            font-weight: 600;
            color: #334155;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
            text-align: center;
        }

        .tc-cert-title-wrap {
            text-align: center;
            margin: 12px 0;
        }

        .tc-cert-title {
            display: inline-block;
            font-family: 'Cinzel', Georgia, 'Times New Roman', serif;
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 2px;
        }

        .tc-cert-hindi-title {
            font-size: 12px;
            color: #64748b;
            margin-top: 3px;
        }

        .tc-meta-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            font-size: 12px;
            font-weight: 600;
            gap: 12px;
        }

        .tc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .tc-table td {
            padding: 5px 4px;
            vertical-align: top;
            font-size: 12px;
            line-height: 1.42;
        }

        .tc-table .num {
            width: 30px;
            font-weight: 600;
            color: #475569;
        }

        .tc-table .label {
            width: 335px;
            color: #334155;
        }

        .tc-table .colon {
            width: 14px;
            font-weight: 600;
        }

        .tc-table .value {
            font-weight: 600;
            color: #0f172a;
            border-bottom: 1px dotted #94a3b8;
        }

        .tc-signatures-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            text-align: center;
            margin-top: auto;
            padding-top: 20px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .tc-sig-box {
            font-size: 11px;
            font-weight: 600;
            color: #334155;
        }

        .tc-sig-line {
            border-top: 1px solid #0f172a;
            margin-top: 42px;
            padding-top: 5px;
        }

        @media print {
            .print-sheet {
                border: none !important;
                border-radius: 0 !important;
            }

            .certificate-sheet {
                border: 2px solid #000000 !important;
                padding: 18px 22px;
                min-height: 0;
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
        <span>{{ __('student.tc.print_certificate') }}</span>
    </button>
    <div class="print-toolbar-end">
        <button type="button" onclick="closePrintView(@js(route('tenant.students.tc.show', $tc)))" class="print-btn print-btn-outline">
            {{ __('student.tc.close_window') }}
        </button>
    </div>
@endsection

@section('sheet')
    <div class="certificate-sheet">
        <div class="inner-border">

            {{-- School Header --}}
            <div class="tc-school-header">
                @if($sch?->logo)
                    <img src="{{ $sch->logo_url }}"
                         alt="{{ $sch->school_name }}"
                         class="tc-school-logo"
                         onerror="this.style.display='none'">
                @endif
                <div class="tc-school-name">{{ \App\Support\LocaleManager::localizedValue($sch, 'school_name', __('student.tc.school_name')) }}</div>
                <div class="tc-school-sub">
                    {{ $sch?->address_line1 ?? $sch?->address }}
                    @if($sch?->city), {{ $sch->city }} @endif
                    @if($sch?->state) - {{ $sch->state }} @endif
                    @if($sch?->pincode) ({{ $sch->pincode }}) @endif
                    @if($sch?->phone) | {{ __('student.tc.phone') }}: {{ $sch->phone }} @endif
                    @if($sch?->email) | Email: {{ $sch->email }} @endif
                </div>

                <div class="tc-affiliation-row">
                    <span>{{ __('student.tc.board') }}: {{ $sch?->board_affiliation ?? 'CBSE / State' }}</span>
                    <span>{{ __('student.tc.affiliation_no') }}: {{ $sch?->affiliation_number ?? '—' }}</span>
                    <span>{{ __('student.tc.school_code') }}: {{ $sch?->school_code ?? '—' }}</span>
                    <span>UDISE: {{ $sch?->udise_code ?? '—' }}</span>
                </div>
            </div>

            {{-- Title --}}
            <div class="tc-cert-title-wrap">
                <div class="tc-cert-title">{{ __('student.tc.print_title') }}</div>
            </div>

            {{-- Meta Row --}}
            <div class="tc-meta-strip">
                <div class="tabular-nums"><strong>{{ __('student.tc.tc_number') }}:</strong> {{ $tc->tc_number }}</div>
                <div class="tabular-nums"><strong>{{ __('student.tc.admission_sr_no') }}:</strong> {{ $tc->admission_number }}</div>
                <div class="tabular-nums"><strong>{{ __('student.tc.date_of_issue_label') }}:</strong> {{ $tc->issue_date?->format('d/m/Y') }}</div>
            </div>

            {{-- Data Table --}}
            <table class="tc-table">
                <tbody>
                    <tr>
                        <td class="num">1.</td>
                        <td class="label">{{ __('student.tc.name_of_student') }}</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ mb_strtoupper($tc->localized('student_name')) }}
                        </td>
                    </tr>
                    <tr>
                        <td class="num">2.</td>
                        <td class="label">{{ __('student.tc.father_guardian_name') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->father_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="num">3.</td>
                        <td class="label">{{ __('student.tc.mother_name') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->mother_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="num">4.</td>
                        <td class="label">{{ __('student.tc.nationality_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->nationality }}</td>
                    </tr>
                    <tr>
                        <td class="num">5.</td>
                        <td class="label">{{ __('student.tc.category_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->caste_category ?? __('student.admin.general') }}</td>
                    </tr>
                    <tr>
                        <td class="num">6.</td>
                        <td class="label">{{ __('student.tc.first_admission_class') }}</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $tc->date_of_admission?->format('d/m/Y') ?? '—' }}
                            @if($tc->class_admitted) ({{ __('student.admin.class') }}: {{ $tc->class_admitted }}) @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="num">7.</td>
                        <td class="label">{{ __('student.tc.dob_register') }}</td>
                        <td class="colon">:</td>
                        <td class="value">
                            <strong>{{ $tc->dob?->format('d/m/Y') ?? '—' }}</strong>
                            @if($tc->dob_words) <br><small>({{ $tc->dob_words }})</small> @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="num">8.</td>
                        <td class="label">{{ __('student.tc.class_last_studied_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value"><strong>{{ $tc->class_left }}</strong></td>
                    </tr>
                    <tr>
                        <td class="num">9.</td>
                        <td class="label">{{ __('student.tc.annual_exam_result') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->exam_last_taken ?? __('student.tc.annual_exam_last_taken') }} ({{ match($tc->exam_result) {
                            'Passed' => __('student.actions.passed'),
                            'Detained' => __('student.tc.detained'),
                            'Appearing' => __('student.tc.appearing'),
                            'N/A' => __('student.tc.not_applicable'),
                            default => $tc->exam_result ?? __('student.tc.not_applicable'),
                        } }})</td>
                    </tr>
                    <tr>
                        <td class="num">10.</td>
                        <td class="label">{{ __('student.tc.failed_same_class') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->whether_failed ?? __('student.tc.none') }}</td>
                    </tr>
                    <tr>
                        <td class="num">11.</td>
                        <td class="label">{{ __('student.tc.subjects_studied_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->subjects_studied ?? __('student.tc.subjects_studied') }}</td>
                    </tr>
                    <tr>
                        <td class="num">12.</td>
                        <td class="label">{{ __('student.tc.qualified_higher_class') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->promoted_to_class ?? __('student.admin.yes') }}</td>
                    </tr>
                    <tr>
                        <td class="num">13.</td>
                        <td class="label">{{ __('student.tc.fees_paid_month') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->fee_paid_up_to_month ?? __('student.statuses.paid') }}</td>
                    </tr>
                    <tr>
                        <td class="num">14.</td>
                        <td class="label">{{ __('student.tc.fee_concession_availed') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->concessions_details ?? __('student.tc.none') }}</td>
                    </tr>
                    <tr>
                        <td class="num">15.</td>
                        <td class="label">{{ __('student.tc.academic_working_days') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->working_days_total }}</td>
                    </tr>
                    <tr>
                        <td class="num">16.</td>
                        <td class="label">{{ __('student.tc.student_days_present') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->working_days_present }}</td>
                    </tr>
                    <tr>
                        <td class="num">17.</td>
                        <td class="label">{{ __('student.tc.conduct_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ match($tc->general_conduct) {
                            'Exemplary' => __('student.tc.exemplary'),
                            'Good' => __('student.tc.good'),
                            'Satisfactory' => __('student.tc.satisfactory'),
                            default => $tc->general_conduct,
                        } }}</td>
                    </tr>
                    <tr>
                        <td class="num">18.</td>
                        <td class="label">{{ __('student.tc.application_date_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->application_date?->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="num">19.</td>
                        <td class="label">{{ __('student.tc.issue_date_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->issue_date?->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="num">20.</td>
                        <td class="label">{{ __('student.tc.leaving_reason_label') }}</td>
                        <td class="colon">:</td>
                        <td class="value"><strong>{{ $tc->reason_for_leaving }}</strong></td>
                    </tr>
                    @if($tc->remarks)
                        <tr>
                            <td class="num">21.</td>
                            <td class="label">{{ __('student.tc.other_remarks_label') }}</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $tc->remarks }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>

            {{-- Signature Blocks --}}
            <div class="tc-signatures-grid">
                <div class="tc-sig-box">
                    <div class="tc-sig-line">{{ __('student.tc.prepared_by') }}</div>
                </div>
                <div class="tc-sig-box">
                    <div class="tc-sig-line">{{ __('student.tc.checked_by') }}</div>
                </div>
                <div class="tc-sig-box">
                    <div class="tc-sig-line">
                        {{ __('student.tc.principal_signature') }}<br>
                        <small style="font-weight: 400; color: #64748b;">{{ $sch?->principal_name }}</small>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
