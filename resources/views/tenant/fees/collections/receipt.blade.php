@php
    use App\Models\FeeCollection;
    use App\Models\SchoolSettings;

    // Receipt is a standalone page (no layouts.tenant wrapper)
    // so we load settings directly here. Safe because this view
    // only renders inside tenant middleware — tenancy is initialized.
    $sch = SchoolSettings::current();
    $primaryColor = $sch?->primary_color ?: '#696cff';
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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt — {{ $feeCollection->receipt_number }}</title>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        :root {
            --brand: {{ $primaryColor }};
            --brand-soft: color-mix(in srgb, {{ $primaryColor }} 10%, #ffffff);
            --brand-border: color-mix(in srgb, {{ $primaryColor }} 24%, #ffffff);
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: #f1f5f9;
            color: #0f172a;
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        .receipt-wrapper {
            max-width: 780px;
            margin: 24px auto 48px;
            padding: 0 14px;
        }

        .action-toolbar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 10px 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        .btn-brand {
            background-color: var(--brand);
            border-color: var(--brand);
            color: #ffffff;
            font-weight: 600;
        }

        .btn-brand:hover,
        .btn-brand:focus {
            background-color: color-mix(in srgb, var(--brand) 88%, #000000);
            border-color: color-mix(in srgb, var(--brand) 88%, #000000);
            color: #ffffff;
        }

        .receipt-card {
            position: relative;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.07);
        }

        .school-header {
            background: linear-gradient(135deg, var(--brand) 0%, color-mix(in srgb, var(--brand) 78%, #0f172a) 100%);
            color: #ffffff;
            padding: 24px 28px;
        }

        .school-logo-box {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.94);
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        .school-logo-box img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
        }

        .receipt-badge-box {
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.32);
            border-radius: 12px;
            padding: 10px 16px;
            backdrop-filter: blur(6px);
        }

        .receipt-number {
            letter-spacing: 0.06em;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 1.05rem;
        }

        .paid-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #dcfce7;
            color: #15803d;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .summary-strip {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 28px;
        }

        .summary-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .summary-value {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
        }

        .receipt-body {
            position: relative;
            padding: 24px 28px;
        }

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
            font-size: 4.5rem;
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

        .info-panel {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            height: 100%;
            background: #ffffff;
        }

        .info-panel-student {
            background: #f8fafc;
        }

        .section-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 10px;
        }

        .meta-table td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 0.85rem;
        }

        .meta-key {
            color: #64748b;
            width: 42%;
            padding-right: 8px !important;
        }

        .meta-val {
            color: #0f172a;
            font-weight: 500;
        }

        .mode-badge {
            display: inline-block;
            background: var(--brand-soft);
            color: var(--brand);
            border: 1px solid var(--brand-border);
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 10px;
            letter-spacing: 0.03em;
        }

        .adm-pill {
            display: inline-block;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 1px 8px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.8rem;
            font-weight: 600;
            color: #0f172a;
        }

        .fee-table-wrap {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }

        .fee-table {
            margin-bottom: 0;
        }

        .fee-table thead th {
            background: var(--brand-soft);
            color: #1e293b;
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--brand-border);
            padding: 10px 12px;
        }

        .fee-table tbody td {
            padding: 10px 12px;
            vertical-align: middle;
            border-color: #f1f5f9;
        }

        .fee-table tbody tr:last-child td {
            border-bottom: 1px solid #e2e8f0;
        }

        .period-pill {
            display: inline-block;
            background: #f1f5f9;
            color: #334155;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 2px 10px;
        }

        .fee-table tfoot td {
            background: var(--brand-soft);
            border-top: 1px solid var(--brand-border);
            padding: 12px;
        }

        .amount-words-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 0.82rem;
            color: #334155;
        }

        .receipt-perforation {
            position: relative;
            border-top: 2px dashed #cbd5e1;
            margin: 22px 0 18px;
        }

        .note-callout {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 0.84rem;
            color: #78350f;
        }

        .receipt-footer-strip {
            background: var(--brand-soft);
            border-top: 1px solid var(--brand-border);
            padding: 10px 28px;
            font-size: 0.78rem;
            color: #475569;
        }

        @media (max-width: 576px) {
            .school-header,
            .summary-strip,
            .receipt-body,
            .receipt-footer-strip {
                padding-left: 16px;
                padding-right: 16px;
            }

            .receipt-badge-box {
                width: 100%;
                text-align: left !important;
            }
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            body {
                background: #ffffff !important;
            }

            .no-print {
                display: none !important;
            }

            .receipt-wrapper {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }

            .receipt-card {
                border: 1px solid #cbd5e1 !important;
                border-radius: 10px !important;
                box-shadow: none !important;
            }

            .school-header,
            .summary-strip,
            .info-panel-student,
            .mode-badge,
            .paid-pill,
            .period-pill,
            .fee-table thead th,
            .fee-table tfoot td,
            .amount-words-bar,
            .note-callout,
            .receipt-footer-strip,
            .watermark-stamp {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .info-panel,
            .fee-table-wrap,
            .receipt-footer-block {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="receipt-wrapper">

    {{-- Action Toolbar (hidden on print) --}}
    <div class="action-toolbar d-flex flex-wrap align-items-center gap-2 mb-3 no-print">
        <button type="button" onclick="window.print()" class="btn btn-brand btn-sm px-3 py-2 d-inline-flex align-items-center gap-2 rounded-3">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            <span>Print / Save PDF</span>
        </button>

        @if(auth('tenant')->user()?->isParent())
            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="{{ route('tenant.parent-portal.fees', $feeCollection->student_profile_id) }}"
                   class="btn btn-outline-secondary btn-sm px-3 py-2 d-inline-flex align-items-center gap-1 rounded-3">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span>Back to Fees</span>
                </a>
                <button type="button" onclick="window.close()" class="btn btn-light border btn-sm px-3 py-2 rounded-3 d-none d-sm-inline-flex align-items-center">
                    Close
                </button>
            </div>
        @else
            <a href="{{ route('tenant.fees.collections.create', ['student_id' => $feeCollection->student_profile_id]) }}"
               class="btn btn-outline-primary btn-sm px-3 py-2 d-inline-flex align-items-center gap-1 rounded-3">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Collect More</span>
            </a>
            <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $feeCollection->student_profile_id]) }}"
               class="btn btn-outline-secondary btn-sm px-3 py-2 d-inline-flex align-items-center gap-1 rounded-3">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>View Ledger</span>
            </a>
            <a href="{{ route('tenant.dashboard') }}"
               class="btn btn-outline-secondary btn-sm px-3 py-2 ms-auto d-inline-flex align-items-center gap-1 rounded-3">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Dashboard</span>
            </a>
        @endif
    </div>

    {{-- Official Receipt Card --}}
    <div class="receipt-card">

        {{-- School Header --}}
        <div class="school-header">
            <div class="row align-items-center g-3">

                {{-- Logo --}}
                @if($sch?->logo)
                    <div class="col-auto">
                        <div class="school-logo-box">
                            <img src="{{ $sch->logo_url }}"
                                 alt="{{ $sch->school_name }}"
                                 onerror="this.closest('.col-auto').style.display='none'">
                        </div>
                    </div>
                @endif

                {{-- School Identity --}}
                <div class="col">
                    <h4 class="fw-bold text-white mb-0 lh-sm">
                        {{ $sch?->school_name ?: config('app.name') }}
                    </h4>
                    @if($sch?->school_name_hi)
                        <p class="mb-1 opacity-75 small">{{ $sch->school_name_hi }}</p>
                    @endif
                    @if($sch?->tagline)
                        <p class="mb-1 opacity-75 fst-italic" style="font-size: 0.75rem;">
                            {{ $sch->tagline }}
                        </p>
                    @endif
                    @if($sch?->full_address || $sch?->phone || $sch?->email)
                        <p class="mb-0 opacity-75" style="font-size: 0.78rem;">
                            @if($sch?->full_address)
                                {{ $sch->full_address }}
                            @endif
                            @if($sch?->phone)
                                @if($sch?->full_address) &nbsp;·&nbsp; @endif
                                {{ $sch->phone }}
                            @endif
                            @if($sch?->email)
                                @if($sch?->full_address || $sch?->phone) &nbsp;·&nbsp; @endif
                                {{ $sch->email }}
                            @endif
                        </p>
                    @endif
                </div>

                {{-- Receipt Badge --}}
                <div class="col-12 col-sm-auto text-sm-end">
                    <div class="receipt-badge-box">
                        <div class="d-flex align-items-center justify-content-sm-end gap-2 mb-1">
                            <span class="text-white fw-bold" style="font-size: 0.68rem; letter-spacing: 0.08em; opacity: 0.9;">
                                FEE RECEIPT
                            </span>
                            <span class="paid-pill">✓ PAID</span>
                        </div>
                        <p class="mb-0 text-white fw-bold receipt-number tabular-nums">
                            {{ $feeCollection->receipt_number }}
                        </p>
                    </div>
                </div>

            </div>
        </div>

        {{-- Quick Summary Strip --}}
        <div class="summary-strip">
            <div class="row g-2 align-items-center">
                <div class="col-6 col-sm-4">
                    <div class="summary-label">Payment Date</div>
                    <div class="summary-value tabular-nums">
                        {{ $feeCollection->collection_date->format('d M Y') }}
                    </div>
                </div>
                <div class="col-6 col-sm-4">
                    <div class="summary-label">Payment Mode</div>
                    <div class="summary-value">
                        <span class="mode-badge">{{ $paymentModeLabel }}</span>
                    </div>
                </div>
                <div class="col-12 col-sm-4 text-sm-end">
                    <div class="summary-label">Total Paid</div>
                    <div class="summary-value tabular-nums fs-5" style="color: var(--brand);">
                        {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="receipt-body">

            {{-- Subtle PAID Stamp Watermark --}}
            <div class="watermark-layer" aria-hidden="true">
                <div class="watermark-stamp">PAID</div>
            </div>

            <div class="receipt-content">

                {{-- Receipt Meta + Student Info --}}
                <div class="row g-3 mb-4">

                    {{-- Left: Receipt Details --}}
                    <div class="col-sm-6">
                        <div class="info-panel">
                            <h6 class="section-title">Receipt Details / रसीद विवरण</h6>
                            <table class="table table-sm table-borderless meta-table mb-0">
                                <tr>
                                    <td class="meta-key">Receipt No</td>
                                    <td class="meta-val font-monospace tabular-nums">
                                        {{ $feeCollection->receipt_number }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="meta-key">Date</td>
                                    <td class="meta-val tabular-nums">
                                        {{ $feeCollection->collection_date->format('d M Y') }}
                                    </td>
                                </tr>
                                @if($feeCollection->payment_reference)
                                    <tr>
                                        <td class="meta-key">Reference No</td>
                                        <td class="meta-val font-monospace tabular-nums">
                                            {{ $feeCollection->payment_reference }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="meta-key">Collected By</td>
                                    <td class="meta-val">
                                        {{ $feeCollection->collectedBy?->name ?? 'Staff' }}
                                    </td>
                                </tr>
                                @if($sch?->board_affiliation)
                                    <tr>
                                        <td class="meta-key">Board</td>
                                        <td class="meta-val">{{ $sch->board_affiliation }}</td>
                                    </tr>
                                @endif
                                @if($sch?->udise_code)
                                    <tr>
                                        <td class="meta-key">UDISE Code</td>
                                        <td class="meta-val font-monospace tabular-nums">{{ $sch->udise_code }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    {{-- Right: Student Info --}}
                    <div class="col-sm-6">
                        <div class="info-panel info-panel-student">
                            <h6 class="section-title">Student Details / छात्र विवरण</h6>
                            <div class="mb-2">
                                <h6 class="fw-bold mb-0 text-dark">
                                    {{ $feeCollection->student->full_name }}
                                </h6>
                                @if($feeCollection->student->first_name_hi)
                                    <p class="text-muted small mb-0">
                                        {{ $feeCollection->student->full_name_hi }}
                                    </p>
                                @endif
                            </div>
                            <hr class="my-2" style="border-color: #cbd5e1;">
                            <table class="table table-sm table-borderless meta-table mb-0">
                                <tr>
                                    <td class="meta-key">Class</td>
                                    <td class="meta-val fw-semibold">
                                        {{ $feeCollection->student->class_section }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="meta-key">Admission No</td>
                                    <td class="meta-val">
                                        <span class="adm-pill tabular-nums">
                                            {{ $feeCollection->student->admission_number }}
                                        </span>
                                    </td>
                                </tr>
                                @if($feeCollection->student->familyDetail?->father_name)
                                    <tr>
                                        <td class="meta-key">Father's Name</td>
                                        <td class="meta-val">
                                            {{ $feeCollection->student->familyDetail->father_name }}
                                        </td>
                                    </tr>
                                @endif
                                @if($feeCollection->student->familyDetail?->father_mobile)
                                    <tr>
                                        <td class="meta-key">Mobile</td>
                                        <td class="meta-val tabular-nums">
                                            {{ $feeCollection->student->familyDetail->father_mobile }}
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                </div>

                {{-- Fee Details Table --}}
                <h6 class="section-title mb-2">Fee Breakdown / शुल्क विवरण</h6>
                <div class="fee-table-wrap mb-3">
                    <table class="table fee-table">
                        <thead>
                            <tr>
                                <th style="width: 44px;">#</th>
                                <th>Fee Head / शुल्क मद</th>
                                <th style="width: 140px;">Period / अवधि</th>
                                <th class="text-end" style="width: 140px;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($feeCollection->items as $i => $item)
                                <tr>
                                    <td class="text-muted small tabular-nums">{{ $i + 1 }}</td>
                                    <td>
                                        <p class="fw-semibold mb-0 small text-dark">
                                            {{ $item->demand?->feeHead?->name ?? 'Fee Payment' }}
                                        </p>
                                        @if($item->demand?->feeHead?->name_hi)
                                            <p class="text-muted mb-0" style="font-size: 0.72rem;">
                                                {{ $item->demand->feeHead->name_hi }}
                                            </p>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->demand?->period_label)
                                            <span class="period-pill">{{ $item->demand->period_label }}</span>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold small tabular-nums text-dark">
                                        {{ $currencySymbol }}{{ number_format($item->amount_paid, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-muted small tabular-nums">1</td>
                                    <td>
                                        <p class="fw-semibold mb-0 small text-dark">Fee Collection</p>
                                    </td>
                                    <td><span class="text-muted small">—</span></td>
                                    <td class="text-end fw-semibold small tabular-nums text-dark">
                                        {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="fw-bold text-end text-dark">
                                    Total Amount Paid / कुल जमा राशि
                                </td>
                                <td class="fw-bold text-end fs-6 tabular-nums" style="color: var(--brand);">
                                    {{ $currencySymbol }}{{ number_format($feeCollection->total_amount, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($amountInWords)
                    <div class="amount-words-bar mb-3">
                        <span class="text-muted fw-semibold me-1">Amount in Words:</span>
                        <span class="fw-semibold text-dark">{{ $amountInWords }}</span>
                    </div>
                @endif

                @if($feeCollection->notes)
                    <div class="note-callout mb-3">
                        <strong>Remarks:</strong> {{ $feeCollection->notes }}
                    </div>
                @endif

                <div class="receipt-perforation"></div>

                {{-- Footer: Note + Authorised Signatory --}}
                <div class="row align-items-end g-3 receipt-footer-block">

                    <div class="col">
                        @if($sch?->receipt_footer_note)
                            <p class="text-muted small mb-1">{{ $sch->receipt_footer_note }}</p>
                            @if($sch?->receipt_footer_note_hi)
                                <p class="text-muted small mb-1">{{ $sch->receipt_footer_note_hi }}</p>
                            @endif
                        @else
                            <p class="text-muted small mb-1">
                                This is a computer-generated receipt and does not require a physical signature.
                            </p>
                        @endif
                        <p class="text-muted mb-0 tabular-nums" style="font-size: 0.75rem;">
                            Generated on {{ now()->format('d M Y, h:i A') }}
                        </p>
                    </div>

                    <div class="col-auto text-center">
                        @if($sch?->principal_signature_url)
                            <img src="{{ $sch->principal_signature_url }}"
                                 alt="Authorised Signature"
                                 style="max-height: 52px; max-width: 150px; object-fit: contain; display: block; margin: 0 auto 6px;">
                        @else
                            <div style="border-top: 1px solid #94a3b8; width: 165px; margin: 28px auto 6px;"></div>
                        @endif
                        @if($sch?->principal_name)
                            <p class="fw-semibold small mb-0 text-dark">{{ $sch->principal_name }}</p>
                            @if($sch?->principal_name_hi)
                                <p class="text-muted mb-0" style="font-size: 0.7rem;">
                                    {{ $sch->principal_name_hi }}
                                </p>
                            @endif
                        @endif
                        <p class="text-muted mb-0" style="font-size: 0.72rem; letter-spacing: 0.04em; text-transform: uppercase;">
                            Authorised Signatory
                        </p>
                    </div>

                </div>

            </div>
        </div>

        {{-- Bottom Affiliation / Contact Strip --}}
        @if($sch?->affiliation_number || $sch?->school_code || $sch?->website)
            <div class="receipt-footer-strip text-center">
                @php
                    $footerItems = [];
                    if ($sch?->board_affiliation) {
                        $boardText = $sch->board_affiliation;
                        if ($sch->affiliation_number) {
                            $boardText .= ' · Affiliation No: ' . $sch->affiliation_number;
                        }
                        $footerItems[] = $boardText;
                    } elseif ($sch?->affiliation_number) {
                        $footerItems[] = 'Affiliation No: ' . $sch->affiliation_number;
                    }
                    if ($sch?->school_code) {
                        $footerItems[] = 'School Code: ' . $sch->school_code;
                    }
                    if ($sch?->website) {
                        $footerItems[] = $sch->website;
                    }
                @endphp
                {{ implode('  ·  ', $footerItems) }}
            </div>
        @endif

    </div>
</div>

</body>
</html>
