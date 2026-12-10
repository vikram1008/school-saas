@php
    use App\Models\FeeCollection;
    use App\Models\SchoolSettings;

    // Receipt is a standalone print view (no layouts.tenant wrapper)
    // so we load settings directly here. Safe inside tenant middleware.
    $sch = $schoolSettings ?? SchoolSettings::current();
    $currencySymbol = $sch?->currency_symbol ?: '₹';
    $paymentModeLabels = FeeCollection::paymentModeLabels();
    $paymentModeLabel = $paymentModeLabels[$feeCollection->payment_mode]
        ?? strtoupper(str_replace('_', ' ', (string) $feeCollection->payment_mode));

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

            return trim($tens[intdiv($num, 10)] . ' ' . $ones[$num % 10]);
        };

        $toIndianWords = static function (int $num) use ($ones, $twoDigits): string {
            if ($num === 0) {
                return 'Zero';
            }

            $parts = [];
            if ($num >= 10000000) {
                $crores = intdiv($num, 10000000);
                $parts[] = ($crores >= 100 ? $twoDigits(intdiv($crores, 100)) . ' Hundred ' : '') . $twoDigits($crores % 100) . ' Crore';
                $num %= 10000000;
            }
            if ($num >= 100000) {
                $parts[] = $twoDigits(intdiv($num, 100000)) . ' Lakh';
                $num %= 100000;
            }
            if ($num >= 1000) {
                $parts[] = $twoDigits(intdiv($num, 1000)) . ' Thousand';
                $num %= 1000;
            }
            if ($num >= 100) {
                $parts[] = $ones[intdiv($num, 100)] . ' Hundred';
                $num %= 100;
            }
            if ($num > 0) {
                $parts[] = $twoDigits($num);
            }

            return trim(preg_replace('/\s+/', ' ', implode(' ', $parts)));
        };

        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        if ($paise === 100) {
            $rupees++;
            $paise = 0;
        }

        $result = 'Rupees ' . $toIndianWords($rupees);
        if ($paise > 0) {
            $result .= ' and ' . $toIndianWords($paise) . ' Paise';
        }

        return $result . ' Only';
    };

    $amountInWords = ($sch?->currency_code === null || strtoupper((string) $sch->currency_code) === 'INR')
        ? $formatAmountInWords((float) $feeCollection->total_amount)
        : null;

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
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Receipt — ' . $feeCollection->receipt_number)

@section('print-styles')
    <style>
        .print-sheet {
            border-radius: 4px;
            border-color: #94a3b8;
        }

        .simple-receipt {
            padding: 24px 28px;
            color: #0f172a;
        }

        .sr-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 12px;
            border-bottom: 2px solid #1e293b;
        }

        .sr-logo {
            width: 58px;
            height: 58px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sr-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .sr-school-center {
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .sr-school-name {
            font-size: 19px;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0;
            line-height: 1.25;
        }

        .sr-school-name-hi {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin: 2px 0 0;
        }

        .sr-school-sub {
            font-size: 11.5px;
            color: #475569;
            margin: 3px 0 0;
            line-height: 1.35;
        }

        .sr-logo-spacer {
            width: 58px;
            flex-shrink: 0;
        }

        .sr-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            margin: 12px 0;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 12.5px;
        }

        .sr-title-text {
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #0f172a;
        }

        .sr-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1px solid #cbd5e1;
            margin-bottom: 14px;
        }

        .sr-info-col {
            padding: 10px 14px;
        }

        .sr-info-col:first-child {
            border-right: 1px solid #cbd5e1;
        }

        .sr-info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sr-info-table td {
            padding: 2.5px 0;
            font-size: 12.5px;
            vertical-align: top;
            line-height: 1.4;
        }

        .sr-info-key {
            color: #475569;
            width: 118px;
            padding-right: 8px;
        }

        .sr-info-val {
            color: #0f172a;
            font-weight: 600;
        }

        .sr-items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #334155;
        }

        .sr-items-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 8px 10px;
            border: 1px solid #94a3b8;
            border-bottom: 1.5px solid #334155;
        }

        .sr-items-table td {
            padding: 8px 10px;
            font-size: 12.5px;
            border-left: 1px solid #cbd5e1;
            border-right: 1px solid #cbd5e1;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .sr-items-table tfoot td {
            background: #f8fafc;
            border-top: 1.5px solid #334155;
            border-left: 1px solid #cbd5e1;
            border-right: 1px solid #cbd5e1;
            border-bottom: 1px solid #334155;
            padding: 9px 10px;
            font-weight: 700;
            font-size: 13.5px;
        }

        .sr-words-row {
            margin-top: 10px;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 12px;
            color: #1e293b;
        }

        .sr-remarks-row {
            margin-top: 8px;
            padding: 6px 10px;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            color: #334155;
        }

        .sr-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-top: 22px;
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

            .simple-receipt {
                padding: 14px 16px;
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
        <span>Print / Save PDF</span>
    </button>

    @if(auth('tenant')->user()?->isParent())
        <div class="print-toolbar-end">
            <a href="{{ route('tenant.parent-portal.fees', $feeCollection->student_profile_id) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Fees</span>
            </a>
            <button type="button"
                    onclick="closePrintView(@js(route('tenant.parent-portal.fees', $feeCollection->student_profile_id)))"
                    class="print-btn print-btn-light">
                Close
            </button>
        </div>
    @elseif(auth('tenant')->user()?->isStudent())
        <div class="print-toolbar-end">
            <a href="{{ route('tenant.student.fees') }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Fees</span>
            </a>
            <button type="button"
                    onclick="closePrintView(@js(route('tenant.student.fees')))"
                    class="print-btn print-btn-light">
                Close
            </button>
        </div>
    @else
        <div class="print-toolbar-group">
            @if(auth('tenant')->user()?->hasPermission('can_collect_fees'))
            <a href="{{ route('tenant.fees.collections.create', ['student_id' => $feeCollection->student_profile_id]) }}"
               class="print-btn print-btn-outline-brand">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Collect More</span>
            </a>
            @endif
            <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $feeCollection->student_profile_id]) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>View Ledger</span>
            </a>
            @if(auth('tenant')->user()?->isSchoolAdmin())
                <a href="{{ route('tenant.fees.collections.edit', $feeCollection) }}"
                   class="print-btn print-btn-outline">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    <span>Edit Fee</span>
                </a>
            @endif
        </div>
        <div class="print-toolbar-end">
            <a href="{{ route('tenant.fees.collections.index') }}" class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Fee Collections</span>
            </a>
            <button type="button"
                    onclick="closePrintView(@js(route('tenant.fees.collections.ledger', ['student_id' => $feeCollection->student_profile_id])))"
                    class="print-btn print-btn-light">
                Close
            </button>
        </div>
    @endif
@endsection

@section('sheet')
    <div class="simple-receipt">

        {{-- Simple School Header --}}
        <div class="sr-header">
            @if($sch?->logo)
                <div class="sr-logo">
                    <img src="{{ $sch->logo_url }}"
                         alt="{{ $sch->school_name }}"
                         onerror="this.closest('.sr-logo').style.display='none'">
                </div>
            @endif

            <div class="sr-school-center">
                <h1 class="sr-school-name">
                    {{ $sch?->school_name ?: config('app.name') }}
                </h1>
                @if($sch?->school_name_hi)
                    <p class="sr-school-name-hi">{{ $sch->school_name_hi }}</p>
                @endif
                @if($sch?->full_address || $sch?->phone || $sch?->email)
                    <p class="sr-school-sub">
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
                    <p class="sr-school-sub" style="font-size: 10.5px;">
                        {{ implode('  ·  ', $affiliationParts) }}
                    </p>
                @endif
            </div>

            @if($sch?->logo)
                <div class="sr-logo-spacer" aria-hidden="true"></div>
            @endif
        </div>

        {{-- Receipt Title & Receipt Number --}}
        <div class="sr-title-bar">
            <span class="sr-title-text">FEE RECEIPT / शुल्क रसीद</span>
            <span class="tabular-nums">
                <strong>Receipt No:</strong>
                <span class="font-mono fw-bold">{{ $feeCollection->receipt_number }}</span>
            </span>
        </div>

        {{-- Student & Receipt Details --}}
        <div class="sr-info-grid">
            <div class="sr-info-col">
                <table class="sr-info-table">
                    <tr>
                        <td class="sr-info-key">Student Name</td>
                        <td class="sr-info-val">
                            {{ $feeCollection->student->full_name }}
                            @if($feeCollection->student->first_name_hi)
                                <div class="text-muted" style="font-weight: 400; font-size: 11.5px;">
                                    {{ $feeCollection->student->full_name_hi }}
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="sr-info-key">Admission No.</td>
                        <td class="sr-info-val font-mono tabular-nums">
                            {{ $feeCollection->student->admission_number }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sr-info-key">Class / Section</td>
                        <td class="sr-info-val">{{ $feeCollection->student->class_section }}</td>
                    </tr>
                    @if($feeCollection->student->familyDetail?->father_name)
                        <tr>
                            <td class="sr-info-key">Father's Name</td>
                            <td class="sr-info-val">{{ $feeCollection->student->familyDetail->father_name }}</td>
                        </tr>
                    @endif
                    @if($feeCollection->student->familyDetail?->father_mobile)
                        @php
                            $receiptViewer = auth('tenant')->user();
                            $maskReceiptMobile = $receiptViewer?->isStaff() && ! $receiptViewer->hasPermission('can_view_student_contact_info');
                        @endphp
                        <tr>
                            <td class="sr-info-key">Mobile</td>
                            <td class="sr-info-val tabular-nums">
                                {{ $maskReceiptMobile ? \App\Helpers\Helpers::maskPhone($feeCollection->student->familyDetail->father_mobile) : $feeCollection->student->familyDetail->father_mobile }}
                            </td>
                        </tr>
                    @endif
                </table>
            </div>

            <div class="sr-info-col">
                <table class="sr-info-table">
                    <tr>
                        <td class="sr-info-key">Receipt Date</td>
                        <td class="sr-info-val tabular-nums">
                            {{ $feeCollection->collection_date->format('d M Y') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sr-info-key">Payment Mode</td>
                        <td class="sr-info-val">{{ $paymentModeLabel }}</td>
                    </tr>
                    @if($feeCollection->payment_reference)
                        <tr>
                            <td class="sr-info-key">Reference No.</td>
                            <td class="sr-info-val font-mono tabular-nums">
                                {{ $feeCollection->payment_reference }}
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="sr-info-key">Collected By</td>
                        <td class="sr-info-val">{{ $feeCollection->collectedBy?->name ?? 'Staff' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Fee Particulars Table --}}
        <table class="sr-items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 52px;">S.No.</th>
                    <th class="text-start">Particulars / Fee Head</th>
                    <th class="text-start" style="width: 150px;">Period</th>
                    <th class="text-end" style="width: 135px;">Amount ({{ $currencySymbol }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse($feeCollection->items as $i => $item)
                    <tr>
                        <td class="text-center tabular-nums">{{ $i + 1 }}</td>
                        <td>
                            <span class="fw-semibold">{{ $item->display_name }}</span>
                            @if($item->display_name_hi)
                                <span class="text-muted" style="font-size: 11px;"> / {{ $item->display_name_hi }}</span>
                            @endif
                        </td>
                        <td>{{ $item->display_period ?: '—' }}</td>
                        <td class="text-end fw-semibold tabular-nums">
                            {{ $currencySymbol }}{{ number_format($item->amount_paid, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-center tabular-nums">1</td>
                        <td class="fw-semibold">Fee Collection</td>
                        <td>—</td>
                        <td class="text-end fw-semibold tabular-nums">
                            {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end">
                        Total Amount Paid / कुल जमा राशि
                    </td>
                    <td class="text-end tabular-nums">
                        {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                    </td>
                </tr>
            </tfoot>
        </table>

        @if($amountInWords)
            <div class="sr-words-row">
                <strong>Amount in Words:</strong> {{ $amountInWords }}
            </div>
        @endif

        @if($feeCollection->notes)
            <div class="sr-remarks-row">
                <strong>Remarks:</strong> {{ $feeCollection->notes }}
            </div>
        @endif

        {{-- Simple Footer & Signatory --}}
        <div class="sr-footer">
            <div style="flex: 1; min-width: 0;">
                @if($sch?->receipt_footer_note)
                    <p class="text-muted" style="font-size: 11.5px; margin: 0 0 2px;">{{ $sch->receipt_footer_note }}</p>
                    @if($sch?->receipt_footer_note_hi)
                        <p class="text-muted" style="font-size: 11.5px; margin: 0 0 3px;">{{ $sch->receipt_footer_note_hi }}</p>
                    @endif
                @else
                    <p class="text-muted" style="font-size: 11.5px; margin: 0 0 3px;">
                        This is a computer-generated receipt and does not require a physical signature.
                    </p>
                @endif
                <p class="text-muted tabular-nums" style="font-size: 11px; margin: 0;">
                    Generated on {{ now()->format('d M Y, h:i A') }}
                    @if($sch?->website) · {{ $sch->website }} @endif
                </p>
            </div>

            <div class="text-center" style="flex-shrink: 0; min-width: 170px;">
                @if($sch?->principal_signature_url)
                    <img src="{{ $sch->principal_signature_url }}"
                         alt="Authorised Signature"
                         style="max-height: 44px; max-width: 140px; object-fit: contain; display: block; margin: 0 auto 4px;">
                @else
                    <div style="border-top: 1px solid #334155; width: 160px; margin: 26px auto 4px;"></div>
                @endif
                @if($sch?->principal_name)
                    <p class="fw-semibold" style="font-size: 11.5px; margin: 0;">{{ $sch->principal_name }}</p>
                @endif
                <p class="text-muted" style="font-size: 10.5px; letter-spacing: 0.04em; text-transform: uppercase; margin: 1px 0 0;">
                    Authorised Signatory
                </p>
            </div>
        </div>

    </div>
@endsection
