@php
    $sch = $school ?? $schoolSettings ?? \App\Models\SchoolSettings::current();
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Transfer Certificate — ' . $tc->tc_number)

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
        <span>Print Transfer Certificate / प्रिंट करें</span>
    </button>
    <div class="print-toolbar-end">
        <button type="button" onclick="closePrintView(@js(route('tenant.students.tc.show', $tc)))" class="print-btn print-btn-outline">
            Close Window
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
                <div class="tc-school-name">{{ $sch?->school_name ?? 'School Name' }}</div>
                @if($sch?->school_name_hi)
                    <div style="font-size: 14px; font-weight: 600; margin-top: 2px;">{{ $sch->school_name_hi }}</div>
                @endif
                <div class="tc-school-sub">
                    {{ $sch?->address_line1 ?? $sch?->address }}
                    @if($sch?->city), {{ $sch->city }} @endif
                    @if($sch?->state) - {{ $sch->state }} @endif
                    @if($sch?->pincode) ({{ $sch->pincode }}) @endif
                    @if($sch?->phone) | Phone: {{ $sch->phone }} @endif
                    @if($sch?->email) | Email: {{ $sch->email }} @endif
                </div>

                <div class="tc-affiliation-row">
                    <span>Board: {{ $sch?->board_affiliation ?? 'CBSE / State' }}</span>
                    <span>Affiliation No: {{ $sch?->affiliation_number ?? '—' }}</span>
                    <span>School Code: {{ $sch?->school_code ?? '—' }}</span>
                    <span>UDISE: {{ $sch?->udise_code ?? '—' }}</span>
                </div>
            </div>

            {{-- Title --}}
            <div class="tc-cert-title-wrap">
                <div class="tc-cert-title">TRANSFER CERTIFICATE</div>
                <div class="tc-cert-hindi-title">स्थानांतरण प्रमाण पत्र / विद्यालय त्याग प्रमाण पत्र</div>
            </div>

            {{-- Meta Row --}}
            <div class="tc-meta-strip">
                <div class="tabular-nums"><strong>TC No:</strong> {{ $tc->tc_number }}</div>
                <div class="tabular-nums"><strong>Admission / SR No:</strong> {{ $tc->admission_number }}</div>
                <div class="tabular-nums"><strong>Date of Issue:</strong> {{ $tc->issue_date?->format('d/m/Y') }}</div>
            </div>

            {{-- Data Table --}}
            <table class="tc-table">
                <tbody>
                    <tr>
                        <td class="num">1.</td>
                        <td class="label">Name of Student / छात्र का नाम</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ strtoupper($tc->student_name) }}
                            @if($tc->student_name_hi) ({{ $tc->student_name_hi }}) @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="num">2.</td>
                        <td class="label">Father's / Guardian's Name / पिता का नाम</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->father_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="num">3.</td>
                        <td class="label">Mother's Name / माता का नाम</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->mother_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="num">4.</td>
                        <td class="label">Nationality / राष्ट्रीयता</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->nationality }}</td>
                    </tr>
                    <tr>
                        <td class="num">5.</td>
                        <td class="label">Whether student belongs to SC / ST / OBC / General</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->caste_category ?? 'General' }}</td>
                    </tr>
                    <tr>
                        <td class="num">6.</td>
                        <td class="label">Date of first admission in school with Class</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $tc->date_of_admission?->format('d/m/Y') ?? '—' }}
                            @if($tc->class_admitted) (Class: {{ $tc->class_admitted }}) @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="num">7.</td>
                        <td class="label">Date of Birth (in Christian Era) according to Admission Register</td>
                        <td class="colon">:</td>
                        <td class="value">
                            <strong>{{ $tc->dob?->format('d/m/Y') ?? '—' }}</strong>
                            @if($tc->dob_words) <br><small>({{ $tc->dob_words }})</small> @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="num">8.</td>
                        <td class="label">Class in which student last studied / अंतिम उत्तीर्ण कक्षा</td>
                        <td class="colon">:</td>
                        <td class="value"><strong>{{ $tc->class_left }}</strong></td>
                    </tr>
                    <tr>
                        <td class="num">9.</td>
                        <td class="label">School / Board Annual Examination last taken with result</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->exam_last_taken ?? 'Annual Exam' }} ({{ $tc->exam_result ?? 'Passed' }})</td>
                    </tr>
                    <tr>
                        <td class="num">10.</td>
                        <td class="label">Whether failed, if so once / twice in same class</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->whether_failed ?? 'No' }}</td>
                    </tr>
                    <tr>
                        <td class="num">11.</td>
                        <td class="label">Subjects Studied / अध्ययन किए गए विषय</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->subjects_studied ?? 'As per curriculum' }}</td>
                    </tr>
                    <tr>
                        <td class="num">12.</td>
                        <td class="label">Whether qualified for promotion to higher class</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->promoted_to_class ?? 'Yes' }}</td>
                    </tr>
                    <tr>
                        <td class="num">13.</td>
                        <td class="label">Month up to which school dues / fees have been paid</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->fee_paid_up_to_month ?? 'All Clear' }}</td>
                    </tr>
                    <tr>
                        <td class="num">14.</td>
                        <td class="label">Any fee concession availed of, nature of such concession</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->concessions_details ?? 'None' }}</td>
                    </tr>
                    <tr>
                        <td class="num">15.</td>
                        <td class="label">Total number of working days in the academic session</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->working_days_total }}</td>
                    </tr>
                    <tr>
                        <td class="num">16.</td>
                        <td class="label">Total number of working days student was present</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->working_days_present }}</td>
                    </tr>
                    <tr>
                        <td class="num">17.</td>
                        <td class="label">General Conduct / सामान्य आचरण</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->general_conduct }}</td>
                    </tr>
                    <tr>
                        <td class="num">18.</td>
                        <td class="label">Date of application for certificate / आवेदन की तिथि</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->application_date?->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="num">19.</td>
                        <td class="label">Date of issue of certificate / निर्गमन की तिथि</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $tc->issue_date?->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="num">20.</td>
                        <td class="label">Reason for leaving the school / विद्यालय छोड़ने का कारण</td>
                        <td class="colon">:</td>
                        <td class="value"><strong>{{ $tc->reason_for_leaving }}</strong></td>
                    </tr>
                    @if($tc->remarks)
                        <tr>
                            <td class="num">21.</td>
                            <td class="label">Any other remarks / अन्य विवरण</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $tc->remarks }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>

            {{-- Signature Blocks --}}
            <div class="tc-signatures-grid">
                <div class="tc-sig-box">
                    <div class="tc-sig-line">Prepared by / Clerk</div>
                </div>
                <div class="tc-sig-box">
                    <div class="tc-sig-line">Checked by / In-Charge</div>
                </div>
                <div class="tc-sig-box">
                    <div class="tc-sig-line">
                        Principal Signature &amp; Seal<br>
                        <small style="font-weight: 400; color: #64748b;">{{ $sch?->principal_name }}</small>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
