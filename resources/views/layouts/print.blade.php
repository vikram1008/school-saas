@php
    $sch = $schoolSettings ?? \App\Models\SchoolSettings::current();
    $brandColor = $sch?->primary_color ?: '#696cff';
    $orientation = ($orientation ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
    $sheetWidth = $orientation === 'landscape' ? '1060px' : '794px';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Print Document')</title>
    @stack('head')
    <style>
        :root {
            --brand: {{ $brandColor }};
            --brand-soft: color-mix(in srgb, {{ $brandColor }} 10%, #ffffff);
            --brand-border: color-mix(in srgb, {{ $brandColor }} 24%, #ffffff);
            --brand-dark: color-mix(in srgb, {{ $brandColor }} 78%, #0f172a);
            --sheet-width: {{ $sheetWidth }};
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
        }

        body {
            background: #f1f5f9;
            color: #0f172a;
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.45;
            padding: 18px 12px 42px;
            -webkit-font-smoothing: antialiased;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .text-start { text-align: left; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-muted { color: #64748b; }
        .text-dark { color: #0f172a; }
        .text-brand { color: var(--brand); }
        .text-success { color: #15803d; }
        .text-warning { color: #b45309; }
        .text-danger { color: #b91c1c; }
        .fw-semibold { font-weight: 600; }
        .fw-bold { font-weight: 700; }

        /* Action Toolbar (screen-only, never part of printed sheet) */
        .print-toolbar {
            width: 100%;
            max-width: var(--sheet-width);
            margin: 0 auto 14px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .print-toolbar-group {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .print-toolbar-end {
            margin-left: auto;
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            background: transparent;
            font-family: inherit;
        }

        .print-btn-brand {
            background-color: var(--brand);
            border-color: var(--brand);
            color: #ffffff;
        }

        .print-btn-brand:hover {
            background-color: color-mix(in srgb, var(--brand) 88%, #000000);
            border-color: color-mix(in srgb, var(--brand) 88%, #000000);
        }

        .print-btn-outline-brand {
            background-color: #ffffff;
            border-color: var(--brand);
            color: var(--brand);
        }

        .print-btn-outline-brand:hover {
            background-color: var(--brand-soft);
        }

        .print-btn-outline {
            background-color: #ffffff;
            border-color: #cbd5e1;
            color: #475569;
        }

        .print-btn-outline:hover {
            background-color: #f8fafc;
            color: #0f172a;
        }

        .print-btn-light {
            background-color: #f8fafc;
            border-color: #e2e8f0;
            color: #334155;
        }

        .print-btn-light:hover {
            background-color: #f1f5f9;
        }

        /* Fixed-Width Document Stage & Preview Scaler */
        .print-stage {
            width: 100%;
            max-width: var(--sheet-width);
            margin: 0 auto;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .print-scale-box {
            margin: 0 auto;
            position: relative;
        }

        .print-sheet {
            width: var(--sheet-width);
            min-width: var(--sheet-width);
            max-width: var(--sheet-width);
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
            transform-origin: top left;
        }

        /* Shared Non-Responsive Print Document Components */
        .doc-header {
            background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 100%);
            color: #ffffff;
            padding: 20px 26px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .doc-logo-box {
            width: 64px;
            height: 64px;
            flex-shrink: 0;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.95);
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        .doc-logo-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .doc-school-info {
            flex: 1;
            min-width: 0;
        }

        .doc-school-name {
            font-size: 19px;
            font-weight: 700;
            line-height: 1.25;
            color: #ffffff;
            margin: 0;
        }

        .doc-school-name-hi {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.88);
            margin: 2px 0 0;
        }

        .doc-school-tagline {
            font-size: 11.5px;
            font-style: italic;
            color: rgba(255, 255, 255, 0.85);
            margin: 2px 0 0;
        }

        .doc-school-contact {
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.88);
            margin: 4px 0 0;
            line-height: 1.35;
        }

        .doc-badge-box {
            flex-shrink: 0;
            min-width: 175px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.34);
            border-radius: 12px;
            padding: 10px 15px;
            text-align: right;
        }

        .doc-badge-top {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 4px;
        }

        .doc-badge-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.95);
        }

        .doc-badge-main {
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            line-height: 1.25;
        }

        .doc-badge-sub {
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.9);
            margin: 2px 0 0;
        }

        .doc-summary-strip {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 26px;
            display: grid;
            gap: 14px;
            align-items: center;
        }

        .doc-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .doc-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .doc-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

        .doc-summary-label {
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .doc-summary-val {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .doc-body {
            position: relative;
            padding: 22px 26px;
        }

        .doc-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .doc-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .doc-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .doc-panel {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 13px 15px;
            background: #ffffff;
            height: 100%;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .doc-panel-muted {
            background: #f8fafc;
        }

        .doc-section-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #64748b;
            margin: 0 0 8px;
        }

        .doc-meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .doc-meta-table td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 12.5px;
            line-height: 1.4;
        }

        .doc-meta-key {
            color: #64748b;
            width: 40%;
            padding-right: 8px;
        }

        .doc-meta-val {
            color: #0f172a;
            font-weight: 500;
        }

        .doc-table-wrap {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .doc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            font-size: 12.5px;
        }

        .doc-table thead th {
            background: var(--brand-soft);
            color: #1e293b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1px solid var(--brand-border);
            padding: 9px 11px;
        }

        .doc-table tbody td {
            padding: 9px 11px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .doc-table tbody tr:last-child td {
            border-bottom: 1px solid #e2e8f0;
        }

        .doc-table tfoot td {
            background: var(--brand-soft);
            border-top: 1px solid var(--brand-border);
            padding: 10px 11px;
            font-weight: 700;
        }

        .doc-table-bordered th,
        .doc-table-bordered td {
            border: 1px solid #e2e8f0;
        }

        .doc-row-danger td {
            background: #fef2f2 !important;
        }

        .doc-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }

        .doc-pill-brand { background: var(--brand-soft); color: var(--brand); border: 1px solid var(--brand-border); }
        .doc-pill-primary { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
        .doc-pill-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .doc-pill-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .doc-pill-warning { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .doc-pill-info { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .doc-pill-secondary { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

        .doc-code-pill {
            display: inline-block;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 1px 7px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11.5px;
            font-weight: 600;
            color: #0f172a;
        }

        .doc-stat-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 8px;
            text-align: center;
            background: #f8fafc;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .doc-stat-label {
            font-size: 11px;
            color: #64748b;
            font-weight: 600;
            margin: 0 0 3px;
        }

        .doc-stat-value {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .doc-perforation {
            border-top: 2px dashed #cbd5e1;
            margin: 18px 0 16px;
        }

        .doc-footer-block {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .doc-signatures-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            text-align: center;
            margin-top: 24px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .doc-sig-box {
            font-size: 11.5px;
            color: #475569;
            font-weight: 600;
        }

        .doc-sig-line {
            border-top: 1px solid #94a3b8;
            padding-top: 6px;
            margin-top: 34px;
        }

        .doc-footer-strip {
            background: var(--brand-soft);
            border-top: 1px solid var(--brand-border);
            padding: 9px 26px;
            font-size: 11.5px;
            color: #475569;
            text-align: center;
        }

        @page {
            size: A4 {{ $orientation }};
            margin: 10mm;
        }

        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .no-print {
                display: none !important;
            }

            .print-stage,
            .print-scale-box {
                width: 100% !important;
                max-width: none !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }

            .print-sheet {
                width: 100% !important;
                min-width: 0 !important;
                max-width: none !important;
                transform: none !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 10px !important;
                box-shadow: none !important;
                overflow: visible !important;
            }

            .doc-table-wrap {
                overflow: visible !important;
                break-inside: auto !important;
                page-break-inside: auto !important;
            }

            .doc-table thead {
                display: table-header-group;
            }

            .doc-table tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .print-sheet,
            .print-sheet * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
    @yield('print-styles')
</head>
<body>

@hasSection('toolbar')
    <div class="print-toolbar no-print">
        @yield('toolbar')
    </div>
@endif

<div class="print-stage">
    <div class="print-scale-box" id="printScaleBox">
        <div class="print-sheet" id="printSheet">
            @yield('sheet')
        </div>
    </div>
</div>

<script>
    (function () {
        const stage = document.querySelector('.print-stage');
        const box = document.getElementById('printScaleBox');
        const sheet = document.getElementById('printSheet');
        if (!stage || !box || !sheet) {
            return;
        }

        let isPrinting = false;

        function resetPrintScale() {
            isPrinting = true;
            sheet.style.transform = '';
            box.style.width = '';
            box.style.height = '';
            stage.style.overflowX = '';
        }

        function fitPrintSheet() {
            if (isPrinting) {
                return;
            }

            const sheetWidth = sheet.offsetWidth;
            const available = stage.clientWidth;

            if (available > 0 && available < sheetWidth) {
                const scale = available / sheetWidth;
                sheet.style.transform = 'scale(' + scale + ')';
                box.style.width = Math.floor(sheetWidth * scale) + 'px';
                box.style.height = Math.ceil(sheet.offsetHeight * scale) + 'px';
                stage.style.overflowX = 'hidden';
            } else {
                sheet.style.transform = '';
                box.style.width = sheetWidth + 'px';
                box.style.height = 'auto';
                stage.style.overflowX = '';
            }
        }

        fitPrintSheet();
        window.addEventListener('DOMContentLoaded', fitPrintSheet);
        window.addEventListener('load', fitPrintSheet);
        window.addEventListener('resize', fitPrintSheet);
        window.addEventListener('beforeprint', resetPrintScale);
        window.addEventListener('afterprint', function () {
            isPrinting = false;
            fitPrintSheet();
        });

        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(fitPrintSheet).observe(sheet);
        }

        sheet.querySelectorAll('img').forEach(function (img) {
            img.addEventListener('load', fitPrintSheet);
            img.addEventListener('error', fitPrintSheet);
        });
    })();

    function closePrintView(fallbackUrl) {
        window.close();
        setTimeout(function () {
            if (window.history.length > 1 && document.referrer) {
                window.history.back();
            } else if (fallbackUrl) {
                window.location.href = fallbackUrl;
            }
        }, 150);
    }
</script>
@stack('scripts')

</body>
</html>
