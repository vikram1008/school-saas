@extends('layouts.tenant')

@section('title', __('payroll.hero.my_payslips_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    use App\Models\PayrollItem;
    $paymentModeLabels = PayrollItem::paymentModeLabels();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #0d9488 0%, #059669 55%, #10b981 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-receipt-rupee" style="font-size:.85rem;"></i>
                        {{ __('payroll.hero.my_payslips_badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('payroll.hero.my_payslips_title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        {{ __('payroll.hero.my_payslips_subtitle') }}
                        @if($staffProfile) · <span class="font-monospace">{{ $staffProfile->employee_code }}</span>@endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('tenant.staff.dashboard') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-layout-dashboard me-1"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if(! $staffProfile)
        <div class="alert alert-warning mb-4">
            <i class="ti tabler-alert-triangle me-2"></i>{{ __('payroll.messages.no_profile_warning') }}
        </div>
    @endif

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.payslips_count') }}</div>
                    <h4 class="fw-bolder mb-0 mt-1">{{ $summary['count'] }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_gross') }}</div>
                    <h4 class="fw-bolder text-primary mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($summary['total_gross'], 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_deductions') }}</div>
                    <h4 class="fw-bolder text-danger mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($summary['total_deductions'], 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_net') }}</div>
                    <h4 class="fw-bolder text-success mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($summary['total_net'], 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter & Payslips DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-header bg-transparent border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-bold">
                {{ __('payroll.menu.my_payslips') }}
                <span class="badge bg-label-primary rounded-pill ms-1">{{ $payslips->count() }}</span>
            </h5>
            @if($availableYears->isNotEmpty())
                <form method="GET" action="{{ route('tenant.payroll.my-payslips') }}" class="d-flex align-items-center gap-2">
                    <div class="input-group" style="min-width: 170px;">
                        <span class="input-group-text"><i class="ti tabler-calendar"></i></span>
                        <select name="year" class="form-select" onchange="this.form.submit()">
                            <option value="">{{ __('payroll.forms.all_years') }}</option>
                            @foreach($availableYears as $yr)
                                <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif
        </div>
        @if($payslips->isEmpty())
            <div class="card-body p-4">
                <x-empty-state
                    icon="receipt-off"
                    color="secondary"
                    compact
                    title="{{ __('payroll.messages.no_payslips') }}"
                    description="{{ __('payroll.messages.no_payslips_desc') }}"
                />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="myPayslipsTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('payroll.table.period') }}</th>
                            <th>{{ __('payroll.table.payslip_no') }}</th>
                            <th class="text-center">{{ __('payroll.table.payable_days') }}</th>
                            <th class="text-end">{{ __('payroll.table.gross') }}</th>
                            <th class="text-end">{{ __('payroll.table.deductions') }}</th>
                            <th class="text-end">{{ __('payroll.table.net_payable') }}</th>
                            <th class="text-center">{{ __('payroll.table.payment_status') }}</th>
                            <th class="text-end">{{ __('payroll.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payslips as $slip)
                            <tr>
                                <td></td>
                                <td class="fw-semibold">{{ $slip->run?->period_label ?? '—' }}</td>
                                <td class="font-monospace small">{{ $slip->payslip_number }}</td>
                                <td class="text-center tabular-nums">
                                    {{ (float) $slip->payable_days }} / {{ (float) $slip->working_days }}
                                    @if((float) $slip->lop_days > 0)
                                        <small class="text-danger d-block">LOP: {{ (float) $slip->lop_days }}</small>
                                    @endif
                                </td>
                                <td class="text-end tabular-nums">{{ Helpers::formatCurrency($slip->gross_earnings, 2) }}</td>
                                <td class="text-end text-danger tabular-nums">{{ Helpers::formatCurrency($slip->total_deductions, 2) }}</td>
                                <td class="text-end fw-bold text-success tabular-nums">{{ Helpers::formatCurrency($slip->net_payable, 2) }}</td>
                                <td class="text-center">
                                    @if($slip->isPaid())
                                        <span class="badge bg-label-success rounded-pill">{{ __('payroll.statuses.paid') }}</span>
                                        <div class="small text-muted mt-1">
                                            {{ $slip->payment_date?->format('d M Y') }}
                                            @if($slip->payment_mode) · {{ $paymentModeLabels[$slip->payment_mode] ?? $slip->payment_mode }} @endif
                                        </div>
                                    @else
                                        <span class="badge bg-label-warning rounded-pill">{{ __('payroll.statuses.unpaid') }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('tenant.payroll.my-payslips.print', $slip) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-primary rounded-pill px-3">
                                        <i class="ti tabler-printer me-1"></i> {{ __('payroll.actions.print_payslip') }}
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

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tableEl = document.getElementById('myPayslipsTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    new window.DataTable(tableEl, {
        ordering: false,
        pageLength: 12,
        lengthMenu: [12, 24, 50],
        columnDefs: [
            { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
            { targets: 1, responsivePriority: 1 },
            { targets: 2, responsivePriority: 6 },
            { targets: 3, responsivePriority: 5 },
            { targets: 4, responsivePriority: 6 },
            { targets: 5, responsivePriority: 7 },
            { targets: 6, responsivePriority: 2 },
            { targets: 7, responsivePriority: 3 },
            { targets: 8, orderable: false, searchable: false, responsivePriority: 2 },
        ],
        layout: {
            topStart: {
                rowClass: 'row mx-0 px-3 my-2 justify-content-between',
                features: [{ pageLength: { menu: [12, 24, 50], text: 'Show _MENU_ entries' } }]
            },
            topEnd: { search: { placeholder: 'Search payslips...' } },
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
