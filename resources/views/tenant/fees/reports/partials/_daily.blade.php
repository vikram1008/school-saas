@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $summary = $report['summary'];
    $modeTotals = $report['modeTotals'];

    $grandTotal = max(0.0, (float) $summary['grand_total']);
    $cashAmount = (float) ($modeTotals['cash']['amount'] ?? 0);
    $cashCount = (int) ($modeTotals['cash']['count'] ?? 0);
    $upiAmount = (float) ($modeTotals['upi']['amount'] ?? 0);
    $upiCount = (int) ($modeTotals['upi']['count'] ?? 0);
    $bankAmount = (float) ($modeTotals['bank_transfer']['amount'] ?? 0) + (float) ($modeTotals['online']['amount'] ?? 0);
    $bankCount = (int) ($modeTotals['bank_transfer']['count'] ?? 0) + (int) ($modeTotals['online']['count'] ?? 0);
    $chequeAmount = (float) $summary['cheque_total'];
    $chequeCount = (int) ($modeTotals['cheque']['count'] ?? 0) + (int) ($modeTotals['dd']['count'] ?? 0);
    $digitalAmount = round($upiAmount + $bankAmount, 2);
    $digitalCount = $upiCount + $bankCount;

    $pct = static fn (float $part) => $grandTotal > 0 ? round(($part / $grandTotal) * 100, 1) : 0.0;
    $avgReceipt = $summary['receipt_count'] > 0 ? round($grandTotal / $summary['receipt_count'], 2) : 0.0;

    $dtFilterPayload = [
        'tab' => 'daily',
        'academic_year_id' => $filters['academic_year_id'],
        'from_date' => $filters['from_date'],
        'to_date' => $filters['to_date'],
        'class_id' => $filters['class_id'],
        'section_id' => $filters['section_id'],
        'payment_mode' => $filters['payment_mode'],
        'fee_head_id' => $filters['fee_head_id'],
    ];

    $modeLabels = [
        'cash' => __('fees.payment_modes.cash'),
        'upi' => __('fees.payment_modes.upi'),
        'bank_transfer' => __('fees.payment_modes.bank_transfer'),
        'cheque' => __('fees.payment_modes.cheque'),
        'dd' => __('fees.payment_modes.dd'),
        'online' => __('fees.payment_modes.online'),
    ];
@endphp

{{-- Executive KPI Cards --}}
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4 fee-kpi-grid">
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.daily.total_collected')"
            :value="$currency . number_format($grandTotal, 2)"
            icon="cash"
            color="success"
            :badge="trans_choice('fees.reports.daily.receipt_badge', (int) $summary['receipt_count'], ['count' => $summary['receipt_count']])"
            :subtitle="__('fees.reports.daily.avg_per_receipt', ['amount' => $currency . number_format($avgReceipt, 2)])"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.daily.cash_collections')"
            :value="$currency . number_format($cashAmount, 2)"
            icon="wallet"
            color="primary"
            :badge="__('fees.metrics.rcpts_badge', ['count' => $cashCount])"
            :subtitle="__('fees.reports.daily.pct_of_total', ['pct' => $pct($cashAmount)])"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.daily.upi_bank_online')"
            :value="$currency . number_format($digitalAmount, 2)"
            icon="qrcode"
            color="info"
            :badge="__('fees.metrics.rcpts_badge', ['count' => $digitalCount])"
            :subtitle="__('fees.reports.daily.upi_bank_sub', ['upi' => $currency . number_format($upiAmount, 0), 'bank' => $currency . number_format($bankAmount, 0)])"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.daily.cheque_dd')"
            :value="$currency . number_format($chequeAmount, 2)"
            icon="building-bank"
            color="warning"
            :badge="__('fees.metrics.rcpts_badge', ['count' => $chequeCount])"
            :subtitle="__('fees.reports.daily.pct_of_total', ['pct' => $pct($chequeAmount)])"
        />
    </div>
</div>

{{-- Payment Mode Mix Bar --}}
@if($grandTotal > 0)
<x-card :title="__('fees.reports.daily.mode_mix_title')" icon="chart-bar-popular" bordered class="mb-4">
    <x-slot:actions>
        <span class="text-muted small">{{ __('fees.reports.daily.mode_mix_sub', ['count' => number_format($summary['receipt_count'])]) }}</span>
    </x-slot:actions>

    <div class="progress mb-3" style="height: 12px; border-radius: 50rem;">
        <div class="progress-bar bg-primary" style="width: {{ $pct($cashAmount) }}%;" title="{{ __('fees.reports.daily.cash_pct', ['pct' => $pct($cashAmount)]) }}"></div>
        <div class="progress-bar bg-info" style="width: {{ $pct($upiAmount) }}%;" title="{{ __('fees.reports.daily.upi_pct', ['pct' => $pct($upiAmount)]) }}"></div>
        <div class="progress-bar bg-success" style="width: {{ $pct($bankAmount) }}%;" title="{{ __('fees.reports.daily.bank_pct', ['pct' => $pct($bankAmount)]) }}"></div>
        <div class="progress-bar bg-warning" style="width: {{ $pct($chequeAmount) }}%;" title="{{ __('fees.reports.daily.cheque_pct', ['pct' => $pct($chequeAmount)]) }}"></div>
    </div>

    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="d-flex align-items-center gap-2">
                <span class="app-badge-dot bg-primary"></span>
                <div>
                    <div class="small fw-semibold">{{ __('fees.reports.daily.cash_pct', ['pct' => $pct($cashAmount)]) }}</div>
                    <div class="text-muted small">{{ $currency }}{{ number_format($cashAmount, 2) }} · {{ __('fees.metrics.rcpts_badge', ['count' => $cashCount]) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="d-flex align-items-center gap-2">
                <span class="app-badge-dot bg-info"></span>
                <div>
                    <div class="small fw-semibold">{{ __('fees.reports.daily.upi_pct', ['pct' => $pct($upiAmount)]) }}</div>
                    <div class="text-muted small">{{ $currency }}{{ number_format($upiAmount, 2) }} · {{ __('fees.metrics.rcpts_badge', ['count' => $upiCount]) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="d-flex align-items-center gap-2">
                <span class="app-badge-dot bg-success"></span>
                <div>
                    <div class="small fw-semibold">{{ __('fees.reports.daily.bank_pct', ['pct' => $pct($bankAmount)]) }}</div>
                    <div class="text-muted small">{{ $currency }}{{ number_format($bankAmount, 2) }} · {{ __('fees.metrics.rcpts_badge', ['count' => $bankCount]) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="d-flex align-items-center gap-2">
                <span class="app-badge-dot bg-warning"></span>
                <div>
                    <div class="small fw-semibold">{{ __('fees.reports.daily.cheque_pct', ['pct' => $pct($chequeAmount)]) }}</div>
                    <div class="text-muted small">{{ $currency }}{{ number_format($chequeAmount, 2) }} · {{ __('fees.metrics.rcpts_badge', ['count' => $chequeCount]) }}</div>
                </div>
            </div>
        </div>
    </div>
</x-card>
@endif

{{-- Server-Side DataTable Card --}}
<div class="card app-card border">
    <div class="card-datatable table-responsive pt-0">
        <table id="dailyCollectionsTable" class="datatables-basic table table-hover align-middle">
            <thead>
                <tr>
                    <th></th>
                    <th>{{ __('fees.reports.daily.col_receipt') }}</th>
                    <th>{{ __('fees.reports.daily.col_date') }}</th>
                    <th>{{ __('fees.reports.daily.col_student') }}</th>
                    <th>{{ __('fees.reports.daily.col_class_section') }}</th>
                    <th>{{ __('fees.reports.daily.col_fee_heads') }}</th>
                    <th>{{ __('fees.reports.daily.col_mode') }}</th>
                    <th>{{ __('fees.reports.daily.col_collected_by') }}</th>
                    <th class="text-end">{{ __('fees.reports.daily.col_amount') }}</th>
                    <th class="text-center">{{ __('fees.reports.daily.col_action') }}</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<template id="dailyEmptyStateTpl">
    <x-empty-state
        icon="cash-off"
        color="secondary"
        compact
        :title="__('fees.reports.daily.empty_title')"
        :description="__('fees.reports.daily.empty_desc')"
    />
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableEl = document.getElementById('dailyCollectionsTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const currency = @json($currency);
    const dtFilters = @json($dtFilterPayload);
    const modeLabels = @json($modeLabels);
    const tableHeading = @json(__('fees.reports.daily.table_title'));
    const searchPlaceholder = @json(__('fees.reports.daily.search_placeholder'));
    const showEntriesText = @json(__('fees.reports.dt.show_entries'));
    const printReceiptTitle = @json(__('fees.reports.daily.print_receipt'));
    const ofTotalTemplate = @json(__('fees.reports.daily.of_total', ['amount' => '__AMT__']));
    const emptyStateHtml = document.getElementById('dailyEmptyStateTpl')?.innerHTML || @json(__('fees.reports.daily.empty_title'));

    const escapeHtml = (value) => {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const modeColors = {
        cash: 'success',
        upi: 'primary',
        bank_transfer: 'info',
        cheque: 'warning',
        dd: 'warning',
        online: 'info',
    };

    const tableTitle = document.createElement('h5');
    tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
    tableTitle.innerHTML = `<i class="ti tabler-receipt me-2 text-success"></i>${escapeHtml(tableHeading)} <span class="badge bg-label-success ms-1" id="dailyReceiptCountBadge">{{ $summary['receipt_count'] }}</span>`;

    new window.DataTable(tableEl, {
        processing: true,
        serverSide: true,
        ajax: {
            url: @json(route('tenant.fees.reports.index', [], false)),
            data: function (d) {
                Object.assign(d, dtFilters);
            },
            dataSrc: function (json) {
                const badge = document.getElementById('dailyReceiptCountBadge');
                if (badge && typeof json.recordsFiltered === 'number') {
                    badge.textContent = json.recordsFiltered;
                }
                return Array.isArray(json.data) ? json.data : [];
            }
        },
        order: [[2, 'desc']],
        pageLength: 20,
        columns: [
            { data: null, defaultContent: '' },
            { data: 'receipt_number' },
            { data: 'collection_date' },
            { data: 'student_name' },
            { data: 'class_section' },
            { data: 'head_summary' },
            { data: 'payment_mode' },
            { data: 'collected_by' },
            { data: 'total_amount' },
            { data: null, defaultContent: '' }
        ],
        columnDefs: [
            {
                targets: 0,
                className: 'control',
                orderable: false,
                searchable: false,
                responsivePriority: 1,
                render: () => ''
            },
            {
                targets: 1,
                responsivePriority: 2,
                render: (_d, _t, row) => `<span class="badge bg-label-secondary font-monospace fw-semibold text-nowrap">${escapeHtml(row.receipt_number)}</span>`
            },
            {
                targets: 2,
                responsivePriority: 4,
                render: (_d, _t, row) => `<span class="small text-nowrap">${escapeHtml(row.collection_date)}</span>`
            },
            {
                targets: 3,
                orderable: false,
                responsivePriority: 1,
                render: (_d, _t, row) => `
                    <div>
                        <div class="fw-semibold text-heading small">${escapeHtml(row.student_name)}</div>
                        <div class="text-muted" style="font-size:0.75rem;">${escapeHtml(row.admission_number)}</div>
                    </div>`
            },
            {
                targets: 4,
                orderable: false,
                responsivePriority: 5,
                render: (_d, _t, row) => `<span class="small text-nowrap">${escapeHtml(row.class_section)}</span>`
            },
            {
                targets: 5,
                orderable: false,
                responsivePriority: 6,
                render: (_d, _t, row) => `<span class="small">${escapeHtml(row.head_summary)}</span>`
            },
            {
                targets: 6,
                responsivePriority: 3,
                render: (_d, _t, row) => {
                    const color = modeColors[row.payment_mode] || 'secondary';
                    const label = modeLabels[row.payment_mode] || row.payment_mode_label;
                    return `<span class="badge rounded-pill bg-label-${color} text-nowrap">${escapeHtml(label)}</span>`;
                }
            },
            {
                targets: 7,
                orderable: false,
                responsivePriority: 7,
                render: (_d, _t, row) => {
                    const ref = row.payment_reference
                        ? `<div class="text-muted font-monospace" style="font-size:0.74rem;">Ref: ${escapeHtml(row.payment_reference)}</div>`
                        : '';
                    return `<div class="small fw-medium">${escapeHtml(row.collected_by)}</div>${ref}`;
                }
            },
            {
                targets: 8,
                className: 'text-end',
                responsivePriority: 1,
                render: (_d, _t, row) => {
                    const formatted = Number(row.filtered_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const fullAmt = escapeHtml(currency) + Number(row.receipt_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const partialNote = row.is_head_filtered
                        ? `<div class="text-muted fw-normal" style="font-size:0.72rem;">${escapeHtml(ofTotalTemplate.replace('__AMT__', fullAmt))}</div>`
                        : '';
                    return `<span class="fw-bold text-success text-nowrap">${escapeHtml(currency)}${formatted}</span>${partialNote}`;
                }
            },
            {
                targets: 9,
                className: 'text-center',
                orderable: false,
                searchable: false,
                responsivePriority: 2,
                render: (_d, _t, row) => `
                    <a href="${escapeHtml(row.receipt_url)}" target="_blank" class="btn btn-sm btn-icon btn-outline-primary" title="${escapeHtml(printReceiptTitle)}">
                        <i class="icon-base ti tabler-receipt"></i>
                    </a>`
            }
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3 py-3',
                features: [tableTitle]
            },
            top2End: null,
            topStart: {
                rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                features: [{ pageLength: { menu: [10, 20, 50, 100], text: showEntriesText } }]
            },
            topEnd: {
                search: { placeholder: searchPlaceholder }
            },
            bottomStart: {
                rowClass: 'row mx-3 justify-content-between',
                features: ['info']
            },
            bottomEnd: 'paging'
        },
        language: {
            emptyTable: emptyStateHtml,
            zeroRecords: emptyStateHtml,
            paginate: {
                next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
            }
        },
        responsive: {
            details: {
                type: 'column',
                target: 0,
                renderer: function (_api, _rowIdx, columns) {
                    const hiddenCols = columns.filter((col) => col.hidden && col.title !== '');
                    if (!hiddenCols.length) return false;
                    const rowsHtml = hiddenCols.map((col) => `
                        <tr>
                            <td class="fee-dtr-label">${escapeHtml(col.title)}</td>
                            <td>${col.data}</td>
                        </tr>`).join('');
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = `<table class="table table-sm table-borderless fee-dtr-table mb-0"><tbody>${rowsHtml}</tbody></table>`;
                    return wrapper;
                }
            }
        },
        initComplete: function () {
            const container = tableEl.closest('.dt-container');
            if (!container) return;
            container.querySelectorAll('.dt-search .form-control').forEach((el) => {
                el.classList.remove('form-control-sm');
                el.classList.add('ms-sm-3');
            });
            container.querySelectorAll('.dt-length .form-select').forEach((el) => el.classList.remove('form-select-sm'));
            container.querySelectorAll('.dt-layout-table').forEach((el) => el.classList.remove('row', 'mt-2'));
            container.querySelectorAll('.dt-layout-full').forEach((el) => el.classList.remove('col-md', 'col-12'));
        }
    });
});
</script>
@endpush
