@php
    use App\Models\PayrollItem;
    use App\Models\SalaryComponent;
    use App\Models\SchoolSettings;
    use App\Support\LocaleManager;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $currencySymbol = $sch?->currency_symbol ?: '₹';
    $paymentModeLabels = PayrollItem::paymentModeLabels();
    $snap = $item->staff_snapshot ?? [];
    $staff = $item->staffProfile;

    $employeeName = LocaleManager::usesHindiColumns() && ! empty($snap['full_name_hi'])
        ? $snap['full_name_hi']
        : ($snap['full_name'] ?? $staff?->full_name ?? 'Staff');
    $employeeCode = $snap['employee_code'] ?? $staff?->employee_code ?? '—';
    $designation = LocaleManager::usesHindiColumns() && ! empty($snap['designation_hi'])
        ? $snap['designation_hi']
        : ($snap['designation'] ?? $staff?->designation ?? '—');
    $department = LocaleManager::usesHindiColumns() && ! empty($snap['department_hi'])
        ? $snap['department_hi']
        : ($snap['department'] ?? $staff?->department ?? '—');
    $panNumber = $snap['pan_number'] ?? $staff?->pan_number;
    $bankName = $snap['bank_name'] ?? $staff?->bank_name;
    $accountNo = $snap['bank_account_number'] ?? $staff?->bank_account_number;
    $ifscCode = $snap['ifsc_code'] ?? $staff?->ifsc_code;
    $uanNumber = $snap['uan_number'] ?? $staff?->uan_number;
    $joiningDate = $snap['joining_date'] ?? $staff?->joining_date?->toDateString();

    $earningLines = $item->lines->where('type', SalaryComponent::TYPE_EARNING)->values();
    $deductionLines = $item->lines->where('type', SalaryComponent::TYPE_DEDUCTION)->values();
    $maxLineRows = max($earningLines->count(), $deductionLines->count(), 1);

    $formatAmountInWords = static function (float $amount): string {
        $ones = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
            14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
            18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
        ];
        $twoDigits = static function (int $num) use ($ones, $tens): string {
            if ($num === 0) {
                return '';
            }
            if ($num < 20) {
                return $ones[$num];
            }

            return trim($tens[intdiv($num, 10)].' '.$ones[$num % 10]);
        };
        $toIndianWords = static function (int $num) use ($ones, $twoDigits): string {
            if ($num === 0) {
                return 'Zero';
            }
            $parts = [];
            if ($num >= 10000000) {
                $crores = intdiv($num, 10000000);
                $parts[] = ($crores >= 100 ? $twoDigits(intdiv($crores, 100)).' Hundred ' : '').$twoDigits($crores % 100).' Crore';
                $num %= 10000000;
            }
            if ($num >= 100000) {
                $parts[] = $twoDigits(intdiv($num, 100000)).' Lakh';
                $num %= 100000;
            }
            if ($num >= 1000) {
                $parts[] = $twoDigits(intdiv($num, 1000)).' Thousand';
                $num %= 1000;
            }
            if ($num >= 100) {
                $parts[] = $ones[intdiv($num, 100)].' Hundred';
                $num %= 100;
            }
            if ($num > 0) {
                $parts[] = $twoDigits($num);
            }

            return trim((string) preg_replace('/\s+/', ' ', implode(' ', $parts)));
        };

        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        if ($paise === 100) {
            $rupees++;
            $paise = 0;
        }
        $result = 'Rupees '.$toIndianWords($rupees);
        if ($paise > 0) {
            $result .= ' and '.$toIndianWords($paise).' Paise';
        }

        return $result.' Only';
    };

    $amountInWords = ($sch?->currency_code === null || strtoupper((string) $sch->currency_code) === 'INR')
        ? $formatAmountInWords((float) $item->net_payable)
        : null;

    $backUrl = $isSelfService
        ? route('tenant.payroll.my-payslips')
        : route('tenant.payroll.runs.show', $run);
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Payslip — '.$item->payslip_number)

@section('print-styles')
    <style>
        .print-sheet {
            border-radius: 4px;
            border-color: #94a3b8;
        }
        .ps-wrap {
            padding: 24px 28px;
            color: #0f172a;
        }
        .ps-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 12px;
            border-bottom: 2px solid #1e293b;
        }
        .ps-logo {
            width: 56px;
            height: 56px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ps-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .ps-school {
            flex: 1;
            min-width: 0;
            text-align: center;
        }
        .ps-school-name {
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
        }
        .ps-school-sub {
            font-size: 11.5px;
            color: #475569;
            margin: 3px 0 0;
        }
        .ps-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            margin: 12px 0;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 12.5px;
        }
        .ps-title-text {
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .ps-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1px solid #cbd5e1;
            margin-bottom: 12px;
        }
        .ps-info-col {
            padding: 10px 14px;
        }
        .ps-info-col:first-child {
            border-right: 1px solid #cbd5e1;
        }
        .ps-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .ps-info-table td {
            padding: 2.5px 0;
            font-size: 12px;
            vertical-align: top;
        }
        .ps-info-key {
            color: #475569;
            width: 120px;
            padding-right: 8px;
        }
        .ps-info-val {
            font-weight: 600;
            color: #0f172a;
        }
        .ps-att-strip {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            margin-bottom: 12px;
        }
        .ps-att-cell {
            padding: 7px 10px;
            text-align: center;
            border-right: 1px solid #cbd5e1;
        }
        .ps-att-cell:last-child {
            border-right: none;
        }
        .ps-att-lbl {
            font-size: 10.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
        }
        .ps-att-val {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
        }
        .ps-lines-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #334155;
        }
        .ps-lines-table th {
            background: #f1f5f9;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 8px 10px;
            border: 1px solid #94a3b8;
            border-bottom: 1.5px solid #334155;
        }
        .ps-lines-table td {
            padding: 7px 10px;
            font-size: 12.5px;
            border-left: 1px solid #cbd5e1;
            border-right: 1px solid #cbd5e1;
            border-bottom: 1px solid #e2e8f0;
        }
        .ps-lines-table tfoot td {
            background: #f8fafc;
            border-top: 1.5px solid #334155;
            border-left: 1px solid #cbd5e1;
            border-right: 1px solid #cbd5e1;
            border-bottom: 1px solid #334155;
            padding: 8px 10px;
            font-weight: 700;
        }
        .ps-net-box {
            margin-top: 12px;
            padding: 10px 14px;
            border: 1.5px solid #334155;
            background: #f8fafc;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .ps-words-row {
            margin-top: 8px;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            background: #ffffff;
        }
        .ps-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-top: 26px;
            padding-top: 12px;
            border-top: 1px dashed #94a3b8;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        @media print {
            .print-sheet {
                border: none !important;
                border-radius: 0 !important;
            }
            .ps-wrap {
                padding: 14px 16px;
            }
        }
    </style>
@endsection

@section('toolbar')
    <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
        <span>{{ __('payroll.print.print_pdf') }}</span>
    </button>
    <div class="print-toolbar-end">
        <a href="{{ $backUrl }}" class="print-btn print-btn-outline">
            <span>{{ $isSelfService ? __('payroll.print.back_to_my_payslips') : __('payroll.print.back_to_run') }}</span>
        </a>
        <button type="button" onclick="closePrintView(@js($backUrl))" class="print-btn print-btn-light">
            {{ __('payroll.print.close') }}
        </button>
    </div>
@endsection

@section('sheet')
    <div class="ps-wrap">
        <div class="ps-header">
            @if($sch?->logo)
                <div class="ps-logo">
                    <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.ps-logo').style.display='none'">
                </div>
            @endif
            <div class="ps-school">
                <h1 class="ps-school-name">{{ $sch?->school_name ?: config('app.name') }}</h1>
                @if($sch?->school_name_hi)
                    <p class="ps-school-sub" style="font-weight:600;">{{ $sch->school_name_hi }}</p>
                @endif
                @if($sch?->full_address || $sch?->phone || $sch?->email)
                    <p class="ps-school-sub">
                        {{ $sch?->full_address }}
                        @if($sch?->phone) · Ph: {{ $sch->phone }} @endif
                        @if($sch?->email) · {{ $sch->email }} @endif
                    </p>
                @endif
            </div>
            @if($sch?->logo)
                <div class="ps-logo" aria-hidden="true"></div>
            @endif
        </div>

        <div class="ps-title-bar">
            <span class="ps-title-text">{{ __('payroll.print.document_title') }}</span>
            <span class="tabular-nums">
                <strong>{{ __('payroll.print.pay_period') }}:</strong> {{ $run->period_label }}
                &nbsp;|&nbsp;
                <strong>{{ __('payroll.print.payslip_no') }}:</strong>
                <span class="font-mono fw-bold">{{ $item->payslip_number }}</span>
            </span>
        </div>

        <div class="ps-info-grid">
            <div class="ps-info-col">
                <table class="ps-info-table">
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.table.staff') }}</td>
                        <td class="ps-info-val">{{ $employeeName }}</td>
                    </tr>
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.employee_code') }}</td>
                        <td class="ps-info-val font-mono">{{ $employeeCode }}</td>
                    </tr>
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.designation') }}</td>
                        <td class="ps-info-val">{{ $designation }}</td>
                    </tr>
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.department') }}</td>
                        <td class="ps-info-val">{{ $department }}</td>
                    </tr>
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.joining_date') }}</td>
                        <td class="ps-info-val">{{ $joiningDate ? \Carbon\Carbon::parse($joiningDate)->format('d M Y') : '—' }}</td>
                    </tr>
                    @if($panNumber)
                        <tr>
                            <td class="ps-info-key">{{ __('payroll.print.pan') }}</td>
                            <td class="ps-info-val font-mono">{{ $panNumber }}</td>
                        </tr>
                    @endif
                </table>
            </div>
            <div class="ps-info-col">
                <table class="ps-info-table">
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.bank_name') }}</td>
                        <td class="ps-info-val">{{ $bankName ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.account_no') }}</td>
                        <td class="ps-info-val font-mono">{{ $accountNo ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.print.ifsc') }}</td>
                        <td class="ps-info-val font-mono">{{ $ifscCode ?: '—' }}</td>
                    </tr>
                    @if($uanNumber)
                        <tr>
                            <td class="ps-info-key">{{ __('payroll.print.uan') }}</td>
                            <td class="ps-info-val font-mono">{{ $uanNumber }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="ps-info-key">{{ __('payroll.table.payment_status') }}</td>
                        <td class="ps-info-val">
                            {{ $item->isPaid() ? __('payroll.statuses.paid') : __('payroll.statuses.unpaid') }}
                            @if($item->isPaid() && $item->payment_date)
                                ({{ $item->payment_date->format('d M Y') }})
                            @endif
                        </td>
                    </tr>
                    @if($item->isPaid() && $item->payment_mode)
                        <tr>
                            <td class="ps-info-key">{{ __('payroll.table.payment_mode') }}</td>
                            <td class="ps-info-val">
                                {{ $paymentModeLabels[$item->payment_mode] ?? $item->payment_mode }}
                                @if($item->payment_reference) · {{ $item->payment_reference }} @endif
                            </td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>

        <div class="ps-att-strip">
            <div class="ps-att-cell">
                <div class="ps-att-lbl">{{ __('payroll.print.working_days') }}</div>
                <div class="ps-att-val tabular-nums">{{ (float) $item->working_days }}</div>
            </div>
            <div class="ps-att-cell">
                <div class="ps-att-lbl">{{ __('payroll.print.present_days') }}</div>
                <div class="ps-att-val tabular-nums">{{ (float) $item->present_days }}</div>
            </div>
            <div class="ps-att-cell">
                <div class="ps-att-lbl">{{ __('payroll.print.paid_leave') }}</div>
                <div class="ps-att-val tabular-nums">{{ (float) $item->paid_leave_days }}</div>
            </div>
            <div class="ps-att-cell">
                <div class="ps-att-lbl">{{ __('payroll.print.lop_days') }}</div>
                <div class="ps-att-val text-danger tabular-nums">{{ (float) $item->lop_days }}</div>
            </div>
            <div class="ps-att-cell">
                <div class="ps-att-lbl">{{ __('payroll.print.payable_days') }}</div>
                <div class="ps-att-val text-success tabular-nums">{{ (float) $item->payable_days }}</div>
            </div>
        </div>

        <table class="ps-lines-table">
            <thead>
                <tr>
                    <th class="text-start" style="width:34%;">{{ __('payroll.print.earnings') }}</th>
                    <th class="text-end" style="width:16%;">{{ __('payroll.print.amount') }} ({{ $currencySymbol }})</th>
                    <th class="text-start" style="width:34%;">{{ __('payroll.print.deductions') }}</th>
                    <th class="text-end" style="width:16%;">{{ __('payroll.print.amount') }} ({{ $currencySymbol }})</th>
                </tr>
            </thead>
            <tbody>
                @for($i = 0; $i < $maxLineRows; $i++)
                    @php
                        $eLine = $earningLines->get($i);
                        $dLine = $deductionLines->get($i);
                    @endphp
                    <tr>
                        <td>{{ $eLine ? $eLine->localized('name', $eLine->name) : '' }}</td>
                        <td class="text-end tabular-nums">
                            {{ $eLine ? $currencySymbol.number_format((float) $eLine->amount, 2) : '' }}
                        </td>
                        <td>{{ $dLine ? $dLine->localized('name', $dLine->name) : '' }}</td>
                        <td class="text-end tabular-nums">
                            {{ $dLine ? $currencySymbol.number_format((float) $dLine->amount, 2) : '' }}
                        </td>
                    </tr>
                @endfor
            </tbody>
            <tfoot>
                <tr>
                    <td>{{ __('payroll.print.total_earnings') }}</td>
                    <td class="text-end tabular-nums">{{ $currencySymbol }}{{ number_format((float) $item->gross_earnings, 2) }}</td>
                    <td>{{ __('payroll.print.total_deductions') }}</td>
                    <td class="text-end text-danger tabular-nums">{{ $currencySymbol }}{{ number_format((float) $item->total_deductions, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="ps-net-box">
            <span class="fw-bold" style="font-size:14px;">{{ __('payroll.print.net_payable') }}</span>
            <span class="fw-bold text-success tabular-nums" style="font-size:16px;">
                {{ $currencySymbol }}{{ number_format((float) $item->net_payable, 2) }}
            </span>
        </div>

        @if($amountInWords)
            <div class="ps-words-row">
                <strong>{{ __('payroll.print.amount_in_words') }}:</strong> {{ $amountInWords }}
            </div>
        @endif

        <div class="ps-footer">
            <div>
                <p class="text-muted" style="font-size:11.5px; margin:0 0 3px;">{{ __('payroll.print.computer_generated') }}</p>
                <p class="text-muted tabular-nums" style="font-size:11px; margin:0;">Generated on {{ now()->format('d M Y, h:i A') }}</p>
            </div>
            <div class="text-center" style="min-width:150px;">
                <div style="border-top:1px solid #334155; width:140px; margin:24px auto 4px;"></div>
                <p class="text-muted" style="font-size:10.5px; text-transform:uppercase; margin:0;">{{ __('payroll.print.employee_signature') }}</p>
            </div>
            <div class="text-center" style="min-width:170px;">
                @if($sch?->principal_signature_url)
                    <img src="{{ $sch->principal_signature_url }}" alt="Signature" style="max-height:42px; max-width:140px; object-fit:contain; display:block; margin:0 auto 4px;">
                @else
                    <div style="border-top:1px solid #334155; width:150px; margin:24px auto 4px;"></div>
                @endif
                <p class="text-muted" style="font-size:10.5px; text-transform:uppercase; margin:0;">{{ __('payroll.print.authorised_signatory') }}</p>
            </div>
        </div>
    </div>
@endsection
