<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Certificate - {{ $tc->tc_number }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Inter:wght@400;500;600;700&display=swap">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', Arial, sans-serif;
            font-size: 13px;
            color: #1e293b;
            background: #f1f5f9;
            padding: 20px;
        }
        .actions-bar {
            max-width: 800px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
        }
        .btn-primary {
            background-color: #4f46e5;
            color: #fff;
        }
        .btn-outline {
            background-color: #fff;
            border-color: #cbd5e1;
            color: #475569;
        }
        .certificate-sheet {
            max-width: 800px;
            min-height: 1050px;
            margin: 0 auto;
            background: #fff;
            padding: 30px 40px;
            border: 2px solid #0f172a;
            position: relative;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }
        .inner-border {
            border: 1px solid #94a3b8;
            padding: 20px;
            min-height: 100%;
        }
        .school-header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .school-logo {
            max-height: 65px;
            margin-bottom: 6px;
        }
        .school-name {
            font-family: 'Cinzel', serif;
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .school-sub {
            font-size: 11px;
            color: #475569;
            margin-top: 3px;
            line-height: 1.4;
        }
        .affiliation-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            font-weight: 600;
            color: #334155;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
        }
        .cert-title-wrap {
            text-align: center;
            margin: 15px 0;
        }
        .cert-title {
            display: inline-block;
            font-family: 'Cinzel', serif;
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 2px;
        }
        .cert-hindi-title {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }
        .meta-strip {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        .tc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .tc-table td {
            padding: 5px 4px;
            vertical-align: top;
            font-size: 12px;
            line-height: 1.45;
        }
        .tc-table .num {
            width: 32px;
            font-weight: 600;
            color: #475569;
        }
        .tc-table .label {
            width: 340px;
            color: #334155;
        }
        .tc-table .colon {
            width: 15px;
            font-weight: 600;
        }
        .tc-table .value {
            font-weight: 600;
            color: #0f172a;
            border-bottom: 1px dotted #94a3b8;
        }
        .signatures-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
        }
        .sig-box {
            font-size: 11px;
            font-weight: 600;
            color: #334155;
        }
        .sig-line {
            border-top: 1px solid #0f172a;
            margin-top: 45px;
            padding-top: 5px;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .actions-bar {
                display: none !important;
            }
            .certificate-sheet {
                border: 2px solid #000;
                box-shadow: none;
                margin: 0;
                width: 100%;
                max-width: 100%;
                padding: 20px 25px;
            }
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <div class="actions-bar">
        <button onclick="window.print()" class="btn btn-primary">
            🖨️ Print Transfer Certificate / प्रिंट करें
        </button>
        <button onclick="window.close()" class="btn btn-outline">
            ✕ Close Window
        </button>
    </div>

    <div class="certificate-sheet">
        <div class="inner-border">

            {{-- School Header --}}
            <div class="school-header">
                @if($school?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($school->logo) }}" alt="Logo" class="school-logo">
                @endif
                <div class="school-name">{{ $school?->school_name ?? 'School Name' }}</div>
                @if($school?->school_name_hi)
                    <div style="font-size:14px; font-weight:600; margin-top:2px;">{{ $school->school_name_hi }}</div>
                @endif
                <div class="school-sub">
                    {{ $school?->address_line1 ?? $school?->address }}
                    @if($school?->city), {{ $school->city }} @endif
                    @if($school?->state) - {{ $school->state }} @endif
                    @if($school?->pincode) ({{ $school->pincode }}) @endif
                    @if($school?->phone) | Phone: {{ $school->phone }} @endif
                    @if($school?->email) | Email: {{ $school->email }} @endif
                </div>

                <div class="affiliation-row">
                    <span>Board Affiliation: {{ $school?->board_affiliation ?? 'CBSE / State' }}</span>
                    <span>Affiliation No: {{ $school?->affiliation_number ?? '—' }}</span>
                    <span>School Code: {{ $school?->school_code ?? '—' }}</span>
                    <span>UDISE: {{ $school?->udise_code ?? '—' }}</span>
                </div>
            </div>

            {{-- Title --}}
            <div class="cert-title-wrap">
                <div class="cert-title">TRANSFER CERTIFICATE</div>
                <div class="cert-hindi-title">स्थानांतरण प्रमाण पत्र / विद्यालय त्याग प्रमाण पत्र</div>
            </div>

            {{-- Meta Row --}}
            <div class="meta-strip">
                <div><strong>TC No:</strong> {{ $tc->tc_number }}</div>
                <div><strong>Admission / SR No:</strong> {{ $tc->admission_number }}</div>
                <div><strong>Date of Issue:</strong> {{ $tc->issue_date?->format('d/m/Y') }}</div>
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
            <div class="signatures-grid">
                <div class="sig-box">
                    <div class="sig-line">Prepared by / Clerk</div>
                </div>
                <div class="sig-box">
                    <div class="sig-line">Checked by / In-Charge</div>
                </div>
                <div class="sig-box">
                    <div class="sig-line">
                        Principal Signature & Seal<br>
                        <small style="font-weight: normal; color:#64748b;">{{ $school?->principal_name }}</small>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
