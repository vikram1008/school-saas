@extends('layouts.tenant')

@section('title', 'Audit Trail & Activity Logs')

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
    ])
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #1e293b 0%, #334155 55%, #475569 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.05); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.03); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-shield-lock" style="font-size:.85rem;"></i>
                        Security & Compliance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Audit Trail & Activity Logs / ऑडिट ट्रेल</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.8);">Track, inspect, and verify all administrative modifications, deletions, and operational events across {{ tenant('school_name') }}.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.activity-logs.index') }}" id="activityFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold small" for="filterSearch">Search / खोज</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="icon-base ti tabler-search flex-shrink-0"></i>
                            </span>
                            <input type="text"
                                   id="filterSearch"
                                   name="search"
                                   value="{{ $search }}"
                                   class="form-control"
                                   placeholder="Description, IP, user, or action...">
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label fw-semibold small" for="filterAction">Action / क्रिया</label>
                        <select name="action" id="filterAction" class="form-select">
                            <option value="">All Actions</option>
                            @foreach($actions as $act)
                                <option value="{{ $act }}" @selected($selectedAction === $act)>
                                    {{ ucwords(str_replace('_', ' ', $act)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label fw-semibold small" for="filterUser">Performed By / प्रयोक्ता</label>
                        <select name="user_id" id="filterUser" class="form-select">
                            <option value="">All Users</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected($selectedUser == $u->id)>
                                    {{ $u->name }} ({{ ucwords(str_replace('_', ' ', $u->role)) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold small" for="filterFromDate">From Date</label>
                        <input type="date" id="filterFromDate" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label fw-semibold small" for="filterToDate">To Date</label>
                        <input type="date" id="filterToDate" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1 flex-md-grow-0" title="Filter">
                                <i class="icon-base ti tabler-filter flex-shrink-0 me-1"></i>
                                <span>Filter</span>
                            </button>
                            <a href="{{ route('tenant.activity-logs.index') }}"
                               id="resetFiltersBtn"
                               class="btn btn-outline-secondary flex-grow-1 flex-md-grow-0"
                               title="Reset">
                                <i class="icon-base ti tabler-refresh flex-shrink-0 me-1"></i>
                                <span>Reset</span>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Activity Table Card --}}
    <div class="card">
        <div class="card-datatable pt-0">
            <table id="activityLogsTable" class="datatables-basic table">
                <thead>
                    <tr>
                        <th></th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP / Device</th>
                        <th>Timestamp</th>
                        <th class="text-center">Details</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

</div>

<template id="activityEmptyStateTpl">
    <x-empty-state
        icon="history-off"
        color="secondary"
        title="No Activity Logs Found"
        description="System and administrative events will appear here automatically."
    />
</template>

{{-- Shared Metadata Modal --}}
<div class="modal fade" id="activityPropsModal" tabindex="-1" aria-labelledby="activityPropsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-start">
            <div class="modal-header">
                <h5 class="modal-title" id="activityPropsModalLabel">Event Metadata</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="activityPropsDeviceMeta" class="small text-muted mb-2 d-none text-break"></div>
                <pre class="bg-dark text-light p-3 rounded mb-0" style="max-height: 350px; overflow-y: auto; font-size: 12px;"><code id="activityPropsModalCode"></code></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableEl = document.getElementById('activityLogsTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const filterForm = document.getElementById('activityFilterForm');
    const filterSearchEl = document.getElementById('filterSearch');
    const filterActionEl = document.getElementById('filterAction');
    const filterUserEl = document.getElementById('filterUser');
    const filterFromDateEl = document.getElementById('filterFromDate');
    const filterToDateEl = document.getElementById('filterToDate');
    const emptyStateHtml = document.getElementById('activityEmptyStateTpl')?.innerHTML
        || 'No Activity Logs Found';

    const logRowMap = new Map();

    const escapeHtml = (value) => {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const extractExportText = (inner) => {
        if (!inner || inner.length <= 0) {
            return inner;
        }
        if (inner.indexOf('<') === -1) {
            return inner;
        }
        const doc = new DOMParser().parseFromString(inner, 'text/html');
        return (doc.body.textContent || doc.body.innerText || '').replace(/\s+/g, ' ').trim();
    };

    const exportColumns = [1, 2, 3, 4, 5];
    const exportFormat = { body: extractExportText };

    const tableTitle = document.createElement('h5');
    tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-6');
    tableTitle.innerHTML = '<i class="icon-base ti tabler-history me-2 text-primary"></i>Logged Events (<span id="activityLogsCount">{{ $logs->total() }}</span>)';

    const dt = new window.DataTable(tableEl, {
        processing: true,
        serverSide: true,
        ajax: {
            url: @json(route('tenant.activity-logs.index', [], false)),
            data: function (d) {
                d.filter_search = filterSearchEl?.value || '';
                d.action = filterActionEl?.value || '';
                d.user_id = filterUserEl?.value || '';
                d.from_date = filterFromDateEl?.value || '';
                d.to_date = filterToDateEl?.value || '';
            },
            dataSrc: function (json) {
                logRowMap.clear();
                const rows = Array.isArray(json.data) ? json.data : [];
                rows.forEach((row) => logRowMap.set(Number(row.id), row));
                const countBadgeEl = document.getElementById('activityLogsCount');
                if (countBadgeEl && typeof json.recordsFiltered === 'number') {
                    countBadgeEl.textContent = json.recordsFiltered;
                }
                return rows;
            }
        },
        order: [[5, 'desc']],
        pageLength: 10,
        columns: [
            { data: null, defaultContent: '' },
            { data: 'user_name' },
            { data: 'action' },
            { data: 'description' },
            { data: 'ip_address' },
            { data: 'created_at_formatted' },
            { data: 'properties' }
        ],
        columnDefs: [
            {
                targets: 0,
                className: 'control',
                orderable: false,
                searchable: false,
                responsivePriority: 1,
                render: function () {
                    return '';
                }
            },
            {
                targets: 1,
                responsivePriority: 2,
                render: function (data, type, row) {
                    if (!row.user_name) {
                        return '<span class="text-muted fst-italic">System / Guest</span>';
                    }
                    return `
                        <div class="fw-semibold text-heading">${escapeHtml(row.user_name)}</div>
                        <span class="badge bg-label-secondary small py-0 px-1">${escapeHtml(row.user_role || '')}</span>
                    `;
                }
            },
            {
                targets: 2,
                responsivePriority: 3,
                render: function (data, type, row) {
                    const color = escapeHtml(row.action_color || 'info');
                    const label = escapeHtml(row.action_label || row.action || '');
                    return `<span class="badge bg-label-${color} text-capitalize">${label}</span>`;
                }
            },
            {
                targets: 3,
                responsivePriority: 5,
                render: function (data, type, row) {
                    return `<div class="text-wrap text-break">${escapeHtml(row.description || '')}</div>`;
                }
            },
            {
                targets: 4,
                responsivePriority: 6,
                render: function (data, type, row) {
                    const ip = row.ip_address ? escapeHtml(row.ip_address) : '—';
                    return `<div class="small font-monospace text-muted text-nowrap">${ip}</div>`;
                }
            },
            {
                targets: 5,
                responsivePriority: 4,
                render: function (data, type, row) {
                    const formatted = row.created_at_formatted ? escapeHtml(row.created_at_formatted) : '—';
                    const human = row.created_at_human ? escapeHtml(row.created_at_human) : '';
                    return `
                        <div class="small fw-semibold text-nowrap">${formatted}</div>
                        <div class="small text-muted text-nowrap">${human}</div>
                    `;
                }
            },
            {
                targets: 6,
                className: 'text-center',
                orderable: false,
                searchable: false,
                responsivePriority: 7,
                render: function (data, type, row) {
                    const hasProps = row.properties && (
                        Array.isArray(row.properties) ? row.properties.length > 0 : Object.keys(row.properties).length > 0
                    );
                    if (!hasProps) {
                        return '<span class="text-muted">—</span>';
                    }
                    return `
                        <button type="button"
                                class="btn btn-xs btn-outline-secondary js-view-metadata"
                                data-log-id="${Number(row.id)}"
                                title="View Metadata"
                                aria-label="View Metadata">
                            <i class="icon-base ti tabler-code"></i>
                        </button>
                    `;
                }
            }
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                features: [tableTitle]
            },
            top2End: {
                features: [
                    {
                        buttons: [
                            {
                                extend: 'collection',
                                className: 'btn btn-label-primary dropdown-toggle',
                                text: '<span class="d-flex align-items-center gap-2"><i class="icon-base ti tabler-upload icon-xs me-sm-1"></i> <span class="d-none d-sm-inline-block">Export</span></span>',
                                buttons: [
                                    {
                                        extend: 'print',
                                        title: 'Activity Logs',
                                        text: '<span class="d-flex align-items-center"><i class="icon-base ti tabler-printer me-1"></i>Print</span>',
                                        className: 'dropdown-item',
                                        exportOptions: { columns: exportColumns, format: exportFormat }
                                    },
                                    {
                                        extend: 'csv',
                                        title: 'Activity Logs',
                                        text: '<span class="d-flex align-items-center"><i class="icon-base ti tabler-file-text me-1"></i>Csv</span>',
                                        className: 'dropdown-item',
                                        exportOptions: { columns: exportColumns, format: exportFormat }
                                    },
                                    {
                                        extend: 'excel',
                                        title: 'Activity Logs',
                                        text: '<span class="d-flex align-items-center"><i class="icon-base ti tabler-file-spreadsheet me-1"></i>Excel</span>',
                                        className: 'dropdown-item',
                                        exportOptions: { columns: exportColumns, format: exportFormat }
                                    },
                                    {
                                        extend: 'pdf',
                                        title: 'Activity Logs',
                                        text: '<span class="d-flex align-items-center"><i class="icon-base ti tabler-file-description me-1"></i>Pdf</span>',
                                        className: 'dropdown-item',
                                        exportOptions: { columns: exportColumns, format: exportFormat }
                                    },
                                    {
                                        extend: 'copy',
                                        title: 'Activity Logs',
                                        text: '<i class="icon-base ti tabler-copy me-1"></i>Copy',
                                        className: 'dropdown-item',
                                        exportOptions: { columns: exportColumns, format: exportFormat }
                                    }
                                ]
                            }
                        ]
                    }
                ]
            },
            topStart: {
                rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                features: [
                    {
                        pageLength: {
                            menu: [10, 25, 50, 100],
                            text: 'Show _MENU_ entries'
                        }
                    }
                ]
            },
            topEnd: {
                search: {
                    placeholder: ''
                }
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
                display: window.DataTable.Responsive.display.modal({
                    header: function (row) {
                        const data = row.data();
                        return 'Details of ' + escapeHtml(data?.user_name || 'System / Guest');
                    }
                }),
                type: 'column',
                renderer: function (api, rowIdx, columns) {
                    const data = columns
                        .map(function (col) {
                            return col.title !== ''
                                ? `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                                    <td>${escapeHtml(col.title)}:</td>
                                    <td>${col.data}</td>
                                   </tr>`
                                : '';
                        })
                        .join('');

                    if (data) {
                        const div = document.createElement('div');
                        const table = document.createElement('table');
                        div.appendChild(table);
                        table.classList.add('table', 'datatables-basic');
                        const tbody = document.createElement('tbody');
                        tbody.innerHTML = data;
                        table.appendChild(tbody);
                        return div;
                    }
                    return false;
                }
            }
        },
        initComplete: function () {
            const container = tableEl.closest('.dt-container');
            if (!container) {
                return;
            }
            const elementsToModify = [
                { selector: '.dt-buttons .btn', classToRemove: 'btn-secondary' },
                { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-4' },
                { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
                { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
                { selector: '.dt-layout-end', classToAdd: 'mt-0' },
                { selector: '.dt-layout-end .dt-search', classToAdd: 'mt-0 mt-md-6 mb-6' },
                { selector: '.dt-layout-start', classToAdd: 'mt-0' },
                { selector: '.dt-layout-end .dt-buttons', classToAdd: 'mb-0' },
                { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
            ];

            elementsToModify.forEach(({ selector, classToRemove, classToAdd }) => {
                container.querySelectorAll(selector).forEach((element) => {
                    if (classToRemove) {
                        classToRemove.split(' ').forEach((className) => element.classList.remove(className));
                    }
                    if (classToAdd) {
                        classToAdd.split(' ').forEach((className) => element.classList.add(className));
                    }
                });
            });
        }
    });

    filterForm?.addEventListener('submit', function (e) {
        e.preventDefault();
        const url = new URL(filterForm.action, window.location.origin);
        const formData = new FormData(filterForm);
        for (const [key, val] of formData.entries()) {
            const trimmed = String(val).trim();
            if (trimmed !== '') {
                url.searchParams.set(key, trimmed);
            }
        }
        window.history.replaceState(null, '', url.toString());
        dt.ajax.reload();
    });

    const modalEl = document.getElementById('activityPropsModal');
    const modalTitleEl = document.getElementById('activityPropsModalLabel');
    const modalCodeEl = document.getElementById('activityPropsModalCode');
    const modalDeviceEl = document.getElementById('activityPropsDeviceMeta');

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.js-view-metadata');
        if (!trigger || !modalEl) {
            return;
        }
        const logId = Number(trigger.getAttribute('data-log-id'));
        const row = logRowMap.get(logId);
        if (!row) {
            return;
        }

        const dtrModalEl = document.querySelector('.dtr-bs-modal.show');
        if (dtrModalEl && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getInstance(dtrModalEl)?.hide();
        }

        if (modalTitleEl) {
            modalTitleEl.textContent = `Event Metadata #${row.id}`;
        }
        if (modalDeviceEl) {
            if (row.user_agent) {
                modalDeviceEl.textContent = `Device / User Agent: ${row.user_agent}`;
                modalDeviceEl.classList.remove('d-none');
            } else {
                modalDeviceEl.textContent = '';
                modalDeviceEl.classList.add('d-none');
            }
        }
        if (modalCodeEl) {
            modalCodeEl.textContent = JSON.stringify(row.properties, null, 2);
        }

        if (window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
});
</script>
@endsection
