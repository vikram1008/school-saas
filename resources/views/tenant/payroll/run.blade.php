@extends('layouts.tenant')

@section('title', __('payroll.hero.run_title', ['period' => $run->period_label]))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss',
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/flatpickr/flatpickr.js',
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    use App\Models\PayrollItem;
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, {{ $run->isLocked() ? '#059669 0%, #0d9488 55%, #14b8a6 100%' : '#d97706 0%, #f59e0b 55%, #fbbf24 100%' }}); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem;">
                            <i class="ti tabler-file-spreadsheet" style="font-size:.85rem;"></i>
                            {{ __('payroll.hero.run_badge') }}
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:.3rem; background:rgba(255,255,255,.25); color:#fff; font-size:.72rem; font-weight:700; padding:.25rem .75rem; border-radius:50rem;">
                            <i class="ti tabler-{{ $run->isLocked() ? 'lock' : 'pencil' }}"></i>
                            {{ $run->isLocked() ? __('payroll.statuses.locked') : __('payroll.statuses.draft') }}
                        </span>
                    </div>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('payroll.hero.run_title', ['period' => $run->period_label]) }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.92);">
                        {{ __('payroll.table.working_days') }}: <strong>{{ $run->working_days }}</strong> ·
                        {{ __('payroll.table.staff_count') }}: <strong>{{ $run->total_staff_count }}</strong>
                    </p>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.payroll.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-left me-1"></i> {{ __('payroll.actions.back') }}
                    </a>
                    @if($canManage && $run->isDraft())
                        <form method="POST" action="{{ route('tenant.payroll.runs.generate') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="year" value="{{ $run->year }}">
                            <input type="hidden" name="month" value="{{ $run->month }}">
                            <button type="submit" class="btn fw-semibold px-3"
                                    style="background: rgba(255,255,255,.25); border: 1px solid rgba(255,255,255,.4); color: #fff; border-radius: .75rem;">
                                <i class="ti tabler-refresh me-1"></i> {{ __('payroll.actions.regenerate_draft') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('tenant.payroll.runs.lock', $run) }}"
                              class="d-inline"
                              onsubmit="return confirm(@json(__('payroll.messages.confirm_lock')));">
                            @csrf
                            <button type="submit" class="btn fw-semibold px-3"
                                    style="background: #fff; color: #b45309; border-radius: .75rem; border: none;">
                                <i class="ti tabler-lock me-1"></i> {{ __('payroll.actions.lock_payroll') }}
                            </button>
                        </form>
                    @elseif($canManage && $run->isLocked() && $unpaidCount > 0)
                        <button type="button" class="btn fw-semibold px-3"
                                style="background: #fff; color: #059669; border-radius: .75rem; border: none;"
                                data-bs-toggle="modal" data-bs-target="#bulkPayModal">
                            <i class="ti tabler-cash me-1"></i> {{ __('payroll.actions.bulk_mark_paid') }} ({{ $unpaidCount }})
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="ti tabler-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="ti tabler-alert-circle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="alert alert-{{ $run->isLocked() ? 'success' : 'warning' }} d-flex align-items-center mb-4">
        <i class="ti tabler-{{ $run->isLocked() ? 'lock-check' : 'info-circle' }} me-2 fs-5"></i>
        <div>{{ $run->isLocked() ? __('payroll.messages.locked_hint') : __('payroll.messages.draft_only_hint') }}</div>
    </div>

    {{-- Totals Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_gross') }}</div>
                    <h4 class="fw-bolder mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($run->total_gross, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_deductions') }}</div>
                    <h4 class="fw-bolder text-danger mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($run->total_deductions, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_net') }}</div>
                    <h4 class="fw-bolder text-success mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($run->total_net, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body">
                    <div class="text-muted small">{{ __('payroll.stats.total_paid') }}</div>
                    <h4 class="fw-bolder text-primary mb-0 mt-1 tabular-nums">{{ Helpers::formatCurrency($run->total_paid, 2) }}</h4>
                    <small class="text-muted">
                        {{ __('payroll.stats.paid_count', ['count' => $paidCount]) }} · {{ __('payroll.stats.unpaid_count', ['count' => $unpaidCount]) }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- Payroll Sheet DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-datatable pt-0">
            <table id="payrollSheetTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('payroll.table.staff') }}</th>
                        <th>{{ __('payroll.table.attendance_leave') }}</th>
                        <th class="text-center">{{ __('payroll.table.lop_days') }}</th>
                        <th class="text-end">{{ __('payroll.table.gross') }}</th>
                        <th class="text-end">{{ __('payroll.table.deductions') }}</th>
                        <th class="text-end">{{ __('payroll.table.net_payable') }}</th>
                        <th class="text-center">{{ __('payroll.table.payment_status') }}</th>
                        <th class="text-end">{{ __('payroll.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($run->items as $item)
                        @php
                            $snap = $item->staff_snapshot ?? [];
                            $staffName = $snap['full_name'] ?? $item->staffProfile?->full_name ?? 'Staff';
                            $empCode = $snap['employee_code'] ?? $item->staffProfile?->employee_code ?? '';
                            $designation = $snap['designation'] ?? $item->staffProfile?->designation;
                        @endphp
                        <tr>
                            <td></td>
                            <td>
                                <div class="fw-semibold text-heading">{{ $staffName }}</div>
                                <small class="text-muted font-monospace">{{ $item->payslip_number }}</small>
                                @if($empCode)
                                    <small class="text-muted"> · {{ $empCode }}</small>
                                @endif
                                @if($designation)
                                    <div class="small text-muted">{{ $designation }}</div>
                                @endif
                            </td>
                            <td class="small">
                                <div>
                                    <span class="badge bg-label-success rounded-pill">P: {{ (float) $item->present_days }}</span>
                                    <span class="badge bg-label-info rounded-pill">HD: {{ (float) $item->half_days }}</span>
                                    <span class="badge bg-label-primary rounded-pill">PL: {{ (float) $item->paid_leave_days }}</span>
                                </div>
                                <div class="mt-1">
                                    <span class="badge bg-label-danger rounded-pill">A: {{ (float) $item->absent_days }}</span>
                                    <span class="badge bg-label-warning rounded-pill">UL: {{ (float) $item->unpaid_leave_days }}</span>
                                </div>
                            </td>
                            <td class="text-center tabular-nums">
                                <span class="fw-semibold {{ (float) $item->lop_days > 0 ? 'text-danger' : 'text-muted' }}">
                                    {{ (float) $item->lop_days }} / {{ (float) $item->working_days }}
                                </span>
                                <div class="small text-muted">
                                    {{ __('payroll.table.payable_days') }}: {{ (float) $item->payable_days }}
                                </div>
                            </td>
                            <td class="text-end tabular-nums">
                                <div>{{ Helpers::formatCurrency($item->gross_earnings, 2) }}</div>
                                @if((float) $item->bonus_adjustment > 0)
                                    <small class="text-success">+{{ Helpers::formatCurrency($item->bonus_adjustment, 2) }}</small>
                                @endif
                            </td>
                            <td class="text-end text-danger tabular-nums">
                                <div>{{ Helpers::formatCurrency($item->total_deductions, 2) }}</div>
                                @if((float) $item->lop_deduction > 0)
                                    <small class="text-muted d-block">LOP: {{ Helpers::formatCurrency($item->lop_deduction, 2) }}</small>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-success tabular-nums">
                                {{ Helpers::formatCurrency($item->net_payable, 2) }}
                            </td>
                            <td class="text-center">
                                @if($item->isPaid())
                                    <span class="badge bg-label-success rounded-pill">{{ __('payroll.statuses.paid') }}</span>
                                    <div class="small text-muted mt-1">{{ $item->payment_date?->format('d M Y') }}</div>
                                @else
                                    <span class="badge bg-label-secondary rounded-pill">{{ __('payroll.statuses.unpaid') }}</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    @if($canManage && $run->isDraft())
                                        <button type="button" class="btn btn-sm btn-label-warning rounded-pill"
                                                data-bs-toggle="modal" data-bs-target="#adjustItemModal{{ $item->id }}">
                                            <i class="ti tabler-adjustments me-1"></i> {{ __('payroll.actions.adjust') }}
                                        </button>
                                    @endif
                                    @if($canManage && $run->isLocked() && ! $item->isPaid())
                                        <button type="button" class="btn btn-sm btn-label-success rounded-pill"
                                                data-bs-toggle="modal" data-bs-target="#payItemModal{{ $item->id }}">
                                            <i class="ti tabler-cash me-1"></i> {{ __('payroll.actions.mark_paid') }}
                                        </button>
                                    @endif
                                    <a href="{{ route('tenant.payroll.payslips.print', $item) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-icon btn-label-primary rounded-pill"
                                       title="{{ __('payroll.actions.print_payslip') }}">
                                        <i class="ti tabler-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach($run->items as $item)
    @php
        $snap = $item->staff_snapshot ?? [];
        $staffName = $snap['full_name'] ?? $item->staffProfile?->full_name ?? 'Staff';
    @endphp
    {{-- Draft Adjustment Modal --}}
    @if($canManage && $run->isDraft())
    <div class="modal fade" id="adjustItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tenant.payroll.runs.items.update', [$run, $item]) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('payroll.actions.adjust') }} — {{ $staffName }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.lop_days') }}</label>
                                <input type="number" step="0.5" min="0" max="{{ (float) $item->working_days }}"
                                       name="lop_days" class="form-control" value="{{ (float) $item->lop_days }}" required>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.bonus_adjustment') }}</label>
                                <input type="number" step="0.01" min="0" name="bonus_adjustment"
                                       class="form-control" value="{{ (float) $item->bonus_adjustment }}">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.deduction_adjustment') }}</label>
                                <input type="number" step="0.01" min="0" name="deduction_adjustment"
                                       class="form-control" value="{{ (float) $item->deduction_adjustment }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.adjustment_reason') }}</label>
                                <input type="text" name="adjustment_reason" class="form-control"
                                       value="{{ $item->adjustment_reason }}" maxlength="255">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('payroll.actions.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('payroll.actions.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- Single Mark Paid Modal --}}
    @if($canManage && $run->isLocked() && ! $item->isPaid())
    <div class="modal fade" id="payItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tenant.payroll.runs.items.pay', [$run, $item]) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('payroll.actions.mark_paid') }} — {{ $staffName }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border py-2 mb-3">
                            {{ __('payroll.table.net_payable') }}: <strong class="text-success">{{ Helpers::formatCurrency($item->net_payable, 2) }}</strong>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.payment_date') }} *</label>
                                <input type="text" name="payment_date" class="form-control js-date-picker" value="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.payment_mode') }} *</label>
                                <select name="payment_mode" class="form-select" required>
                                    @foreach($paymentModes as $modeVal => $modeLbl)
                                        <option value="{{ $modeVal }}">{{ $modeLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.payment_reference') }}</label>
                                <input type="text" name="payment_reference" class="form-control" maxlength="120">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.payment_notes') }}</label>
                                <input type="text" name="payment_notes" class="form-control" maxlength="255">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('payroll.actions.cancel') }}</button>
                        <button type="submit" class="btn btn-success">{{ __('payroll.actions.mark_paid') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach

@if($canManage && $run->isLocked() && $unpaidCount > 0)
<div class="modal fade" id="bulkPayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('tenant.payroll.runs.bulk-pay', $run) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('payroll.actions.bulk_mark_paid') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('payroll.forms.payment_date') }} *</label>
                            <input type="text" name="payment_date" class="form-control js-date-picker" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('payroll.forms.payment_mode') }} *</label>
                            <select name="payment_mode" class="form-select" required>
                                @foreach($paymentModes as $modeVal => $modeLbl)
                                    <option value="{{ $modeVal }}">{{ $modeLbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('payroll.forms.payment_reference') }}</label>
                            <input type="text" name="payment_reference" class="form-control" maxlength="120" placeholder="Batch UTR / Cheque / Reference">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('payroll.forms.payment_notes') }}</label>
                            <input type="text" name="payment_notes" class="form-control" maxlength="255">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('payroll.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-success">{{ __('payroll.actions.bulk_mark_paid') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.flatpickr) {
        document.querySelectorAll('.js-date-picker').forEach((el) => {
            flatpickr(el, { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd M Y', allowInput: false });
        });
    }

    const tableEl = document.getElementById('payrollSheetTable');
    if (tableEl && window.DataTable) {
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const tableTitle = document.createElement('h5');
        tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
        tableTitle.innerHTML = @json($run->period_label) + ' <span class="badge bg-label-primary rounded-pill ms-1">{{ $run->items->count() }}</span>';

        new window.DataTable(tableEl, {
            order: [[1, 'asc']],
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            columnDefs: [
                { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                { targets: 1, responsivePriority: 1 },
                { targets: 2, responsivePriority: 4 },
                { targets: 3, responsivePriority: 5 },
                { targets: 4, responsivePriority: 6 },
                { targets: 5, responsivePriority: 7 },
                { targets: 6, responsivePriority: 2 },
                { targets: 7, responsivePriority: 3 },
                { targets: 8, orderable: false, searchable: false, responsivePriority: 2 },
            ],
            layout: {
                top2Start: {
                    rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                    features: [tableTitle]
                },
                topStart: {
                    rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                    features: [{ pageLength: { menu: [10, 25, 50, 100], text: 'Show _MENU_ entries' } }]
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
    }
});
</script>
@endsection
