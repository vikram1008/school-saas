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
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Receipt — ' . $feeCollection->receipt_number)

@section('print-styles')
    <style>
        .watermark-layer {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .watermark-stamp {
            transform: rotate(-24deg);
            font-size: 72px;
            font-weight: 900;
            letter-spacing: 0.18em;
            color: rgba(22, 163, 74, 0.055);
            border: 6px double rgba(22, 163, 74, 0.075);
            border-radius: 18px;
            padding: 6px 28px;
            user-select: none;
        }

        .receipt-content {
            position: relative;
            z-index: 1;
        }

        .amount-words-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 12px;
            color: #334155;
            margin-top: 14px;
        }

        .note-callout {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 12px;
            color: #78350f;
            margin-top: 12px;
        }

        .period-pill {
            display: inline-block;
            background: #f1f5f9;
            color: #334155;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 10px;
            white-space: nowrap;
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
            <button type="button" onclick="window.close()" class="print-btn print-btn-light">
                Close
            </button>
        </div>
    @else
        <div class="print-toolbar-group">
            <a href="{{ route('tenant.fees.collections.create', ['student_id' => $feeCollection->student_profile_id]) }}"
               class="print-btn print-btn-outline-brand">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Collect More</span>
            </a>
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
        </div>
        <div class="print-toolbar-end">
            <a href="{{ route('tenant.dashboard') }}" class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Dashboard</span>
            </a>
        </div>
    @endif
@endsection

@section('sheet')
    {{-- School Header --}}
    @include('tenant.partials.print-header', [
        'sch' => $sch,
        'badgeLabel' => 'FEE RECEIPT',
        'badgePillText' => '✓ PAID',
        'badgePillClass' => 'doc-pill-success',
        'badgeMain' => $feeCollection->receipt_number,
        'badgeMainMono' => true,
        'badgeSub' => 'रसीद / Official Receipt',
    ])

    {{-- Quick Summary Strip (always 3 fixed columns) --}}
    <div class="doc-summary-strip doc-cols-3">
        <div>
            <div class="doc-summary-label">Payment Date</div>
            <div class="doc-summary-val tabular-nums">
                {{ $feeCollection->collection_date->format('d M Y') }}
            </div>
        </div>
        <div>
            <div class="doc-summary-label">Payment Mode</div>
            <div class="doc-summary-val">
                <span class="doc-pill doc-pill-brand">{{ $paymentModeLabel }}</span>
            </div>
        </div>
        <div class="text-end">
            <div class="doc-summary-label">Total Paid</div>
            <div class="doc-summary-val tabular-nums text-brand" style="font-size: 18px;">
                {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
            </div>
        </div>
    </div>

    <div class="doc-body">
        {{-- Subtle PAID Stamp Watermark --}}
        <div class="watermark-layer" aria-hidden="true">
            <div class="watermark-stamp">PAID</div>
        </div>

        <div class="receipt-content">
            {{-- Receipt Meta + Student Info (always 2 fixed columns) --}}
            <div class="doc-grid-2" style="margin-bottom: 18px;">
                <div class="doc-panel">
                    <h2 class="doc-section-title">Receipt Details / रसीद विवरण</h2>
                    <table class="doc-meta-table">
                        <tr>
                            <td class="doc-meta-key">Receipt No</td>
                            <td class="doc-meta-val font-mono tabular-nums">
                                {{ $feeCollection->receipt_number }}
                            </td>
                        </tr>
                        <tr>
                            <td class="doc-meta-key">Date</td>
                            <td class="doc-meta-val tabular-nums">
                                {{ $feeCollection->collection_date->format('d M Y') }}
                            </td>
                        </tr>
                        @if($feeCollection->payment_reference)
                            <tr>
                                <td class="doc-meta-key">Reference No</td>
                                <td class="doc-meta-val font-mono tabular-nums">
                                    {{ $feeCollection->payment_reference }}
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td class="doc-meta-key">Collected By</td>
                            <td class="doc-meta-val">
                                {{ $feeCollection->collectedBy?->name ?? 'Staff' }}
                            </td>
                        </tr>
                        @if($sch?->board_affiliation)
                            <tr>
                                <td class="doc-meta-key">Board</td>
                                <td class="doc-meta-val">{{ $sch->board_affiliation }}</td>
                            </tr>
                        @endif
                        @if($sch?->udise_code)
                            <tr>
                                <td class="doc-meta-key">UDISE Code</td>
                                <td class="doc-meta-val font-mono tabular-nums">{{ $sch->udise_code }}</td>
                            </tr>
                        @endif
                    </table>
                </div>

                <div class="doc-panel doc-panel-muted">
                    <h2 class="doc-section-title">Student Details / छात्र विवरण</h2>
                    <div style="margin-bottom: 8px;">
                        <div class="fw-bold text-dark" style="font-size: 14px; line-height: 1.3;">
                            {{ $feeCollection->student->full_name }}
                        </div>
                        @if($feeCollection->student->first_name_hi)
                            <div class="text-muted" style="font-size: 12px;">
                                {{ $feeCollection->student->full_name_hi }}
                            </div>
                        @endif
                    </div>
                    <hr style="border: 0; border-top: 1px solid #cbd5e1; margin: 8px 0;">
                    <table class="doc-meta-table">
                        <tr>
                            <td class="doc-meta-key">Class</td>
                            <td class="doc-meta-val fw-semibold">
                                {{ $feeCollection->student->class_section }}
                            </td>
                        </tr>
                        <tr>
                            <td class="doc-meta-key">Admission No</td>
                            <td class="doc-meta-val">
                                <span class="doc-code-pill tabular-nums">
                                    {{ $feeCollection->student->admission_number }}
                                </span>
                            </td>
                        </tr>
                        @if($feeCollection->student->familyDetail?->father_name)
                            <tr>
                                <td class="doc-meta-key">Father's Name</td>
                                <td class="doc-meta-val">
                                    {{ $feeCollection->student->familyDetail->father_name }}
                                </td>
                            </tr>
                        @endif
                        @if($feeCollection->student->familyDetail?->father_mobile)
                            <tr>
                                <td class="doc-meta-key">Mobile</td>
                                <td class="doc-meta-val tabular-nums">
                                    {{ $feeCollection->student->familyDetail->father_mobile }}
                                </td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>

            {{-- Fee Details Table --}}
            <h2 class="doc-section-title" style="margin-bottom: 8px;">Fee Breakdown / शुल्क विवरण</h2>
            <div class="doc-table-wrap">
                <table class="doc-table">
                    <thead>
                        <tr>
                            <th class="text-start" style="width: 44px;">#</th>
                            <th class="text-start">Fee Head / शुल्क मद</th>
                            <th class="text-start" style="width: 145px;">Period / अवधि</th>
                            <th class="text-end" style="width: 145px;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($feeCollection->items as $i => $item)
                            <tr>
                                <td class="text-muted tabular-nums">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        {{ $item->demand?->feeHead?->name ?? 'Fee Payment' }}
                                    </div>
                                    @if($item->demand?->feeHead?->name_hi)
                                        <div class="text-muted" style="font-size: 11px;">
                                            {{ $item->demand->feeHead->name_hi }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($item->demand?->period_label)
                                        <span class="period-pill">{{ $item->demand->period_label }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold tabular-nums text-dark">
                                    {{ $currencySymbol }}{{ number_format($item->amount_paid, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-muted tabular-nums">1</td>
                                <td>
                                    <div class="fw-semibold text-dark">Fee Collection</div>
                                </td>
                                <td><span class="text-muted">—</span></td>
                                <td class="text-end fw-semibold tabular-nums text-dark">
                                    {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end text-dark">
                                Total Amount Paid / कुल जमा राशि
                            </td>
                            <td class="text-end tabular-nums text-brand" style="font-size: 15px;">
                                {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($amountInWords)
                <div class="amount-words-bar">
                    <span class="text-muted fw-semibold">Amount in Words:</span>
                    <span class="fw-semibold text-dark" style="margin-left: 4px;">{{ $amountInWords }}</span>
                </div>
            @endif

            @if($feeCollection->notes)
                <div class="note-callout">
                    <strong>Remarks:</strong> {{ $feeCollection->notes }}
                </div>
            @endif

            <div class="doc-perforation"></div>

            {{-- Footer: Note + Authorised Signatory --}}
            <div class="doc-footer-block">
                <div style="flex: 1; min-width: 0;">
                    @if($sch?->receipt_footer_note)
                        <p class="text-muted" style="font-size: 12px; margin: 0 0 3px;">{{ $sch->receipt_footer_note }}</p>
                        @if($sch?->receipt_footer_note_hi)
                            <p class="text-muted" style="font-size: 12px; margin: 0 0 4px;">{{ $sch->receipt_footer_note_hi }}</p>
                        @endif
                    @else
                        <p class="text-muted" style="font-size: 12px; margin: 0 0 4px;">
                            This is a computer-generated receipt and does not require a physical signature.
                        </p>
                    @endif
                    <p class="text-muted tabular-nums" style="font-size: 11px; margin: 0;">
                        Generated on {{ now()->format('d M Y, h:i A') }}
                    </p>
                </div>

                <div class="text-center" style="flex-shrink: 0; min-width: 170px;">
                    @if($sch?->principal_signature_url)
                        <img src="{{ $sch->principal_signature_url }}"
                             alt="Authorised Signature"
                             style="max-height: 50px; max-width: 150px; object-fit: contain; display: block; margin: 0 auto 6px;">
                    @else
                        <div style="border-top: 1px solid #94a3b8; width: 165px; margin: 28px auto 6px;"></div>
                    @endif
                    @if($sch?->principal_name)
                        <p class="fw-semibold text-dark" style="font-size: 12px; margin: 0;">{{ $sch->principal_name }}</p>
                        @if($sch?->principal_name_hi)
                            <p class="text-muted" style="font-size: 11px; margin: 0;">
                                {{ $sch->principal_name_hi }}
                            </p>
                        @endif
                    @endif
                    <p class="text-muted" style="font-size: 10.5px; letter-spacing: 0.04em; text-transform: uppercase; margin: 2px 0 0;">
                        Authorised Signatory
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Affiliation / Contact Strip --}}
    @include('tenant.partials.print-footer-strip', ['sch' => $sch])
@endsection
