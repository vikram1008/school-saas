@extends('layouts.tenant')

@section('title', __('payroll.hero.structures_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    use App\Models\StaffProfile;
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 55%, #6366f1 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-file-invoice" style="font-size:.85rem;"></i>
                        {{ __('payroll.hero.structures_badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('payroll.hero.structures_title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">{{ __('payroll.hero.structures_subtitle') }}</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.payroll.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-left me-1"></i> {{ __('payroll.menu.runs') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter & Badges --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
        <div class="card-body py-3 px-4">
            <div class="row g-3 align-items-center justify-content-between">
                <div class="col-md-auto">
                    <form method="GET" action="{{ route('tenant.payroll.structures.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                        <div class="input-group" style="min-width: 240px;">
                            <span class="input-group-text">
                                <i class="icon-base ti tabler-users"></i>
                            </span>
                            <select name="staff_type" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('payroll.forms.all_staff_types') }}</option>
                                @foreach(StaffProfile::typeLabels() as $val => $lbl)
                                    <option value="{{ $val }}" {{ $staffType === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($staffType !== '')
                            <a href="{{ route('tenant.payroll.structures.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                                <i class="ti tabler-x me-1"></i> {{ __('payroll.actions.reset') }}
                            </a>
                        @endif
                    </form>
                </div>
                <div class="col-md-auto d-flex flex-wrap gap-2">
                    <span class="badge bg-label-success rounded-pill px-3 py-2">{{ __('payroll.stats.configured_staff') }}: {{ $configuredCount }}</span>
                    <span class="badge bg-label-warning rounded-pill px-3 py-2">Pending: {{ $unconfiguredCount }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Staff Structures DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($staffList->isEmpty())
            <div class="card-body">
                <x-empty-state icon="users-off" color="secondary" compact title="{{ __('payroll.messages.no_structures') }}" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="payrollStructuresTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('payroll.table.staff') }}</th>
                            <th>{{ __('payroll.table.designation') }}</th>
                            <th>{{ __('payroll.table.effective_from') }}</th>
                            <th class="text-end">{{ __('payroll.table.gross') }}</th>
                            <th class="text-end">{{ __('payroll.table.deductions') }}</th>
                            <th class="text-end">{{ __('payroll.table.net_salary') }}</th>
                            <th class="text-end">{{ __('payroll.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staffList as $staff)
                            @php $structure = $staff->activeSalaryStructure; @endphp
                            <tr>
                                <td></td>
                                <td>
                                    <div class="fw-semibold text-heading">{{ $staff->full_name }}</div>
                                    <small class="text-muted font-monospace">{{ $staff->employee_code }}</small>
                                </td>
                                <td>
                                    <div>{{ $staff->designation ?: '—' }}</div>
                                    <small class="text-muted">{{ $staff->department ?: ucfirst((string) $staff->staff_type) }}</small>
                                </td>
                                <td>
                                    @if($structure)
                                        <span class="badge bg-label-primary rounded-pill">{{ Helpers::formatDate($structure->effective_from) }}</span>
                                    @else
                                        <span class="badge bg-label-warning rounded-pill">Not Configured</span>
                                    @endif
                                </td>
                                <td class="text-end tabular-nums">{{ $structure ? Helpers::formatCurrency($structure->gross_salary, 2) : '—' }}</td>
                                <td class="text-end text-danger tabular-nums">{{ $structure ? Helpers::formatCurrency($structure->total_deductions, 2) : '—' }}</td>
                                <td class="text-end fw-bold text-success tabular-nums">{{ $structure ? Helpers::formatCurrency($structure->net_salary, 2) : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('tenant.payroll.structures.staff', $staff) }}" class="btn btn-sm btn-label-primary rounded-pill px-3">
                                        <i class="ti tabler-edit me-1"></i> {{ __('payroll.actions.manage_structure') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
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
document.addEventListener('DOMContentLoaded', () => {
    const tableEl = document.getElementById('payrollStructuresTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const tableTitle = document.createElement('h5');
    tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
    tableTitle.innerHTML = @json(__('payroll.menu.structures')) + ' <span class="badge bg-label-primary rounded-pill ms-1">{{ $staffList->count() }}</span>';

    new window.DataTable(tableEl, {
        order: [[1, 'asc']],
        pageLength: 20,
        lengthMenu: [10, 20, 50, 100],
        columnDefs: [
            { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
            { targets: 1, responsivePriority: 1 },
            { targets: 2, responsivePriority: 5 },
            { targets: 3, responsivePriority: 4 },
            { targets: 4, responsivePriority: 6 },
            { targets: 5, responsivePriority: 6 },
            { targets: 6, responsivePriority: 2 },
            { targets: 7, orderable: false, searchable: false, responsivePriority: 2 },
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                features: [tableTitle]
            },
            topStart: {
                rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                features: [{ pageLength: { menu: [10, 20, 50, 100], text: 'Show _MENU_ entries' } }]
            },
            topEnd: { search: { placeholder: 'Search staff...' } },
            bottomStart: { rowClass: 'row mx-3 justify-content-between', features: ['info'] },
            bottomEnd: 'paging'
        },
        language: {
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
                    if (!hiddenCols.length) {
                        return false;
                    }
                    const rowsHtml = hiddenCols.map((col) => `
                        <tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                            <td class="fw-semibold text-muted">${escapeHtml(col.title)}:</td>
                            <td>${col.data}</td>
                        </tr>`).join('');
                    const div = document.createElement('div');
                    div.classList.add('table-responsive');
                    div.innerHTML = `<table class="table table-sm datatables-basic mb-0"><tbody>${rowsHtml}</tbody></table>`;
                    return div;
                }
            }
        }
    });
});
</script>
@endsection
