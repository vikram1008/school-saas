@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $summary = $report['summary'];
    $totalExpected = (float) $summary['total_expected'];
    $totalPaid = (float) $summary['total_paid'];
    $recoveryPct = $totalExpected > 0 ? round(($totalPaid / $totalExpected) * 100, 1) : 0.0;
    $overdueStudentsCount = (int) ($summary['overdue_students_count'] ?? 0);
    $canCollect = (bool) auth('tenant')->user()?->hasPermission('can_collect_fees');

    $dtFilterPayload = [
        'tab' => 'defaulters',
        'academic_year_id' => $filters['academic_year_id'],
        'from_date' => $filters['from_date'],
        'to_date' => $filters['to_date'],
        'class_id' => $filters['class_id'],
        'section_id' => $filters['section_id'],
        'fee_head_id' => $filters['fee_head_id'],
    ];
@endphp

{{-- Executive KPI Cards --}}
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4 fee-kpi-grid">
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.defaulters.students_with_dues')"
            :value="number_format($summary['defaulter_count'])"
            icon="users-minus"
            color="warning"
            :badge="__('fees.reports.defaulters.overdue_badge', ['count' => $overdueStudentsCount])"
            badgeColor="danger"
            :subtitle="__('fees.reports.defaulters.balance_gt_zero')"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.defaulters.expected_demands')"
            :value="$currency . number_format($totalExpected, 2)"
            icon="file-invoice"
            color="primary"
            :badge="__('fees.reports.defaulters.badge_billed')"
            :subtitle="__('fees.reports.defaulters.non_waived_sub')"
        />
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.defaulters.paid_against')"
            :value="$currency . number_format($totalPaid, 2)"
            icon="circle-check"
            color="success"
            :badge="__('fees.reports.defaulters.recovered_badge', ['pct' => $recoveryPct])"
            :subtitle="__('fees.reports.defaulters.collected_toward')"
        >
            <div class="progress" style="height: 6px; border-radius: 50rem;">
                <div class="progress-bar bg-success" style="width: {{ min(100, max(0, $recoveryPct)) }}%; border-radius: 50rem;"></div>
            </div>
        </x-stat-card>
    </div>
    <div class="col">
        <x-stat-card
            :title="__('fees.reports.defaulters.pending_balance')"
            :value="$currency . number_format($summary['total_balance'], 2)"
            icon="alert-triangle"
            color="danger"
            :badge="__('fees.reports.defaulters.badge_outstanding')"
            :subtitle="__('fees.reports.defaulters.overdue_sub', ['amount' => $currency . number_format($summary['total_overdue_balance'], 2)])"
        />
    </div>
</div>

{{-- Server-Side Defaulters DataTable Card --}}
<div class="card app-card border">
    <div class="card-datatable table-responsive pt-0">
        <table id="defaultersDataTable" class="datatables-basic table table-hover align-middle">
            <thead>
                <tr>
                    <th></th>
                    <th>{{ __('fees.reports.defaulters.col_student') }}</th>
                    <th>{{ __('fees.reports.defaulters.col_class_section') }}</th>
                    <th>{{ __('fees.reports.defaulters.col_pending_heads') }}</th>
                    <th class="text-center">{{ __('fees.reports.defaulters.col_demands') }}</th>
                    <th>{{ __('fees.reports.defaulters.col_earliest_due') }}</th>
                    <th class="text-end">{{ __('fees.reports.defaulters.col_expected') }}</th>
                    <th>{{ __('fees.reports.defaulters.col_recovery') }}</th>
                    <th class="text-end">{{ __('fees.reports.defaulters.col_balance_due') }}</th>
                    <th class="text-center">{{ __('fees.reports.defaulters.col_actions') }}</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<template id="defaultersEmptyStateTpl">
    <x-empty-state
        icon="circle-check"
        color="success"
        compact
        :title="__('fees.reports.defaulters.empty_title')"
        :description="__('fees.reports.defaulters.empty_desc')"
    />
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableEl = document.getElementById('defaultersDataTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const currency = @json($currency);
    const dtFilters = @json($dtFilterPayload);
    const canCollect = @json($canCollect);
    const tableHeading = @json(__('fees.reports.defaulters.table_title'));
    const filterAllLabel = @json(__('fees.reports.defaulters.filter_all', ['count' => $summary['defaulter_count']]));
    const filterOverdueLabel = @json(__('fees.reports.defaulters.filter_overdue', ['count' => $overdueStudentsCount]));
    const searchPlaceholder = @json(__('fees.reports.defaulters.search_placeholder'));
    const showEntriesText = @json(__('fees.reports.dt.show_entries'));
    const overdueBadgeTpl = @json(__('fees.reports.defaulters.overdue_badge', ['count' => '__CNT__']));
    const overdueSubTpl = @json(__('fees.reports.defaulters.overdue_sub', ['amount' => '__AMT__']));
    const viewLedgerTitle = @json(__('fees.reports.defaulters.view_ledger'));
    const collectFeeTitle = @json(__('fees.reports.defaulters.collect_fee'));
    const emptyStateHtml = document.getElementById('defaultersEmptyStateTpl')?.innerHTML || @json(__('fees.reports.defaulters.empty_title'));
    let overdueOnly = false;

    const escapeHtml = (value) => {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const formatMoney = (amount) => escapeHtml(currency) + Number(amount || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const headerWrap = document.createElement('div');
    headerWrap.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2 w-100';
    headerWrap.innerHTML = `
        <h5 class="card-title mb-0">
            <i class="ti tabler-alert-triangle me-2 text-danger"></i>
            ${escapeHtml(tableHeading)}
            <span class="badge bg-label-danger ms-1" id="defaultersCountBadge">{{ $summary['defaulter_count'] }}</span>
        </h5>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-primary active" data-defaulter-mode="all">${escapeHtml(filterAllLabel)}</button>
            <button type="button" class="btn btn-outline-danger" data-defaulter-mode="overdue">${escapeHtml(filterOverdueLabel)}</button>
        </div>
    `;

    const dt = new window.DataTable(tableEl, {
        processing: true,
        serverSide: true,
        ajax: {
            url: @json(route('tenant.fees.reports.index', [], false)),
            data: function (d) {
                Object.assign(d, dtFilters);
                if (overdueOnly) {
                    d.overdue_only = 1;
                }
            },
            dataSrc: function (json) {
                const badge = document.getElementById('defaultersCountBadge');
                if (badge && typeof json.recordsFiltered === 'number') {
                    badge.textContent = json.recordsFiltered;
                }
                return Array.isArray(json.data) ? json.data : [];
            }
        },
        order: [[8, 'desc']],
        pageLength: 20,
        columns: [
            { data: null, defaultContent: '' },
            { data: 'student_name' },
            { data: 'class_section' },
            { data: 'pending_heads' },
            { data: 'pending_demands_count' },
            { data: 'earliest_due_date' },
            { data: 'expected_amount' },
            { data: 'paid_amount' },
            { data: 'balance_amount' },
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
                responsivePriority: 1,
                render: (_d, _t, row) => `
                    <div>
                        <div class="fw-semibold text-heading small">${escapeHtml(row.student_name)}</div>
                        <div class="text-muted" style="font-size:0.75rem;">${escapeHtml(row.admission_number)}</div>
                    </div>`
            },
            {
                targets: 2,
                orderable: false,
                responsivePriority: 3,
                render: (_d, _t, row) => `<span class="small text-nowrap">${escapeHtml(row.class_section)}</span>`
            },
            {
                targets: 3,
                orderable: false,
                responsivePriority: 6,
                render: (_d, _t, row) => `<span class="small">${escapeHtml(row.pending_heads)}</span>`
            },
            {
                targets: 4,
                className: 'text-center',
                orderable: false,
                responsivePriority: 4,
                render: (_d, _t, row) => {
                    const overdueBadge = row.overdue_demands_count > 0
                        ? `<span class="badge bg-label-danger ms-1">${escapeHtml(overdueBadgeTpl.replace('__CNT__', String(Number(row.overdue_demands_count))))}</span>`
                        : '';
                    return `<span class="badge bg-label-warning">${Number(row.pending_demands_count)}</span>${overdueBadge}`;
                }
            },
            {
                targets: 5,
                responsivePriority: 5,
                render: (_d, _t, row) => `<span class="small text-nowrap">${escapeHtml(row.earliest_due_date)}</span>`
            },
            {
                targets: 6,
                className: 'text-end',
                responsivePriority: 4,
                render: (_d, _t, row) => `<span class="small text-nowrap">${formatMoney(row.expected_amount)}</span>`
            },
            {
                targets: 7,
                responsivePriority: 5,
                render: (_d, _t, row) => {
                    const pct = Math.min(100, Math.max(0, Number(row.recovery_pct || 0)));
                    return `
                        <div style="min-width:95px;">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-success fw-semibold">${formatMoney(row.paid_amount)}</span>
                                <span class="text-muted">${pct}%</span>
                            </div>
                            <div class="progress" style="height:5px;">
                                <div class="progress-bar bg-success" style="width:${pct}%;"></div>
                            </div>
                        </div>`;
                }
            },
            {
                targets: 8,
                className: 'text-end',
                responsivePriority: 1,
                render: (_d, _t, row) => {
                    const overdueAmt = formatMoney(row.overdue_balance);
                    const overdueSub = Number(row.overdue_balance || 0) > 0
                        ? `<div class="fw-normal text-danger" style="font-size:0.72rem;">${overdueSubTpl.replace('__AMT__', overdueAmt)}</div>`
                        : '';
                    return `<span class="fw-bold text-danger text-nowrap">${formatMoney(row.balance_amount)}</span>${overdueSub}`;
                }
            },
            {
                targets: 9,
                className: 'text-center',
                orderable: false,
                searchable: false,
                responsivePriority: 2,
                render: (_d, _t, row) => {
                    const collectBtn = canCollect
                        ? `<a href="${escapeHtml(row.collect_url)}" class="btn btn-sm btn-icon btn-outline-success" title="${escapeHtml(collectFeeTitle)}"><i class="icon-base ti tabler-cash"></i></a>`
                        : '';
                    return `
                        <div class="d-inline-flex gap-1">
                            <a href="${escapeHtml(row.ledger_url)}" class="btn btn-sm btn-icon btn-outline-primary" title="${escapeHtml(viewLedgerTitle)}">
                                <i class="icon-base ti tabler-eye"></i>
                            </a>
                            ${collectBtn}
                        </div>`;
                }
            }
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3 py-3',
                features: [headerWrap]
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

    headerWrap.querySelectorAll('[data-defaulter-mode]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const mode = this.dataset.defaulterMode;
            overdueOnly = mode === 'overdue';
            headerWrap.querySelectorAll('[data-defaulter-mode]').forEach((b) => {
                b.classList.remove('active', 'btn-primary', 'btn-danger');
                b.classList.add(b.dataset.defaulterMode === 'overdue' ? 'btn-outline-danger' : 'btn-outline-primary');
            });
            this.classList.remove('btn-outline-danger', 'btn-outline-primary');
            this.classList.add('active', overdueOnly ? 'btn-danger' : 'btn-primary');
            dt.ajax.reload();
        });
    });
});
</script>
@endpush
