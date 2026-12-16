@extends('layouts.tenant')

@section('title', __('payroll.hero.title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    use App\Models\PayrollRun;
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #0f766e 0%, #059669 55%, #10b981 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-wallet" style="font-size:.85rem;"></i>
                        {{ __('payroll.hero.badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('payroll.hero.title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88); max-width:680px;">{{ __('payroll.hero.subtitle') }}</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.payroll.components') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-tags me-1"></i> {{ __('payroll.menu.components') }}
                    </a>
                    <a href="{{ route('tenant.payroll.structures.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: #fff; color: #0f766e; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="ti tabler-file-invoice me-1"></i> {{ __('payroll.menu.structures') }}
                    </a>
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

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar-initial rounded bg-label-primary" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
                        <i class="ti tabler-calendar-stats text-primary"></i>
                    </span>
                    <div>
                        <h4 class="fw-bolder mb-0">{{ $runs->count() }}</h4>
                        <p class="text-muted mb-0 small">{{ __('payroll.stats.total_runs') }}</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar-initial rounded bg-label-info" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
                        <i class="ti tabler-users text-info"></i>
                    </span>
                    <div>
                        <h4 class="fw-bolder mb-0">{{ $configuredStructuresCount }} / {{ $activeStaffCount }}</h4>
                        <p class="text-muted mb-0 small">{{ __('payroll.stats.configured_staff') }}</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar-initial rounded bg-label-success" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
                        <i class="ti tabler-cash text-success"></i>
                    </span>
                    <div>
                        <h4 class="fw-bolder mb-0">{{ $latestRun ? Helpers::formatCurrency($latestRun->total_net) : '—' }}</h4>
                        <p class="text-muted mb-0 small">{{ __('payroll.stats.latest_net_payout') }}</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 1rem;">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar-initial rounded bg-label-warning" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;flex-shrink:0;">
                        <i class="ti tabler-calendar-check text-warning"></i>
                    </span>
                    <div>
                        <h4 class="fw-bolder mb-0">{{ $calendarPreview['working_days'] ?? 0 }}</h4>
                        <p class="text-muted mb-0 small">{{ __('payroll.stats.working_days', ['month' => $months[$selectedMonth] ?? '']) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Generate Monthly Payroll Run Card --}}
    @if($canManage)
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
        <div class="card-body py-3 px-4">
            <form method="POST" action="{{ route('tenant.payroll.runs.generate') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-sm-4 col-md-2">
                    <label class="form-label fw-semibold small mb-1">{{ __('payroll.forms.month') }}</label>
                    <select name="month" class="form-select">
                        @foreach($months as $mVal => $mLabel)
                            <option value="{{ $mVal }}" {{ (int) old('month', $selectedMonth) === (int) $mVal ? 'selected' : '' }}>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-md-2">
                    <label class="form-label fw-semibold small mb-1">{{ __('payroll.forms.year') }}</label>
                    <select name="year" class="form-select">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ (int) old('year', $selectedYear) === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-sm-12 col-md-5">
                    <label class="form-label fw-semibold small mb-1">{{ __('payroll.forms.notes') }}</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Optional run notes...">
                </div>
                <div class="col-sm-12 col-md-3 d-grid">
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="ti tabler-player-play me-1"></i> {{ __('payroll.actions.generate_payroll') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Payroll Runs DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($runs->isEmpty())
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0 fw-bold">
                    {{ __('payroll.menu.runs') }}
                    <span class="badge bg-label-primary rounded-pill ms-1">0</span>
                </h5>
            </div>
            <div class="card-body">
                <x-empty-state
                    icon="wallet-off"
                    color="success"
                    compact
                    title="{{ __('payroll.messages.no_runs') }}"
                    description="{{ __('payroll.messages.no_runs_desc') }}"
                />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="payrollRunsTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('payroll.table.period') }}</th>
                            <th class="text-center">{{ __('payroll.table.working_days') }}</th>
                            <th class="text-center">{{ __('payroll.table.staff_count') }}</th>
                            <th class="text-end">{{ __('payroll.table.gross') }}</th>
                            <th class="text-end">{{ __('payroll.table.deductions') }}</th>
                            <th class="text-end">{{ __('payroll.table.net_payable') }}</th>
                            <th class="text-end">{{ __('payroll.table.paid_amount') }}</th>
                            <th class="text-center">{{ __('payroll.table.status') }}</th>
                            <th class="text-end">{{ __('payroll.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($runs as $run)
                            @php
                                $progress = $run->paymentProgressStatus();
                                $progressColor = match($progress) {
                                    'paid' => 'success',
                                    'partial' => 'warning',
                                    default => 'secondary',
                                };
                            @endphp
                            <tr>
                                <td></td>
                                <td class="fw-semibold">
                                    <a href="{{ route('tenant.payroll.runs.show', $run) }}" class="text-decoration-none text-heading">
                                        {{ $run->period_label }}
                                    </a>
                                </td>
                                <td class="text-center">{{ $run->working_days }}</td>
                                <td class="text-center">{{ $run->total_staff_count }}</td>
                                <td class="text-end tabular-nums">{{ Helpers::formatCurrency($run->total_gross, 2) }}</td>
                                <td class="text-end text-danger tabular-nums">{{ Helpers::formatCurrency($run->total_deductions, 2) }}</td>
                                <td class="text-end fw-bold text-success tabular-nums">{{ Helpers::formatCurrency($run->total_net, 2) }}</td>
                                <td class="text-end tabular-nums">
                                    <div>{{ Helpers::formatCurrency($run->total_paid, 2) }}</div>
                                    <span class="badge bg-label-{{ $progressColor }} rounded-pill" style="font-size:.68rem;">
                                        {{ $run->paid_items_count }}/{{ $run->total_staff_count }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $run->isLocked() ? 'success' : 'warning' }} rounded-pill">
                                        <i class="ti tabler-{{ $run->isLocked() ? 'lock' : 'pencil' }} me-1"></i>
                                        {{ $run->isLocked() ? __('payroll.statuses.locked') : __('payroll.statuses.draft') }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('tenant.payroll.runs.show', $run) }}" class="btn btn-sm btn-label-primary rounded-pill px-3">
                                            <i class="ti tabler-eye me-1"></i> {{ __('payroll.actions.view_sheet') }}
                                        </a>
                                        @if($canManage && $run->isDraft())
                                            <form method="POST" action="{{ route('tenant.payroll.runs.destroy', $run) }}"
                                                  onsubmit="return confirm(@json(__('payroll.messages.confirm_delete_run')));">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-label-danger rounded-pill" title="{{ __('payroll.actions.delete_draft') }}">
                                                    <i class="ti tabler-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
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
    const tableEl = document.getElementById('payrollRunsTable');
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
    tableTitle.innerHTML = @json(__('payroll.menu.runs')) + ' <span class="badge bg-label-primary rounded-pill ms-1">{{ $runs->count() }}</span>';

    new window.DataTable(tableEl, {
        ordering: false,
        pageLength: 15,
        lengthMenu: [10, 15, 25, 50],
        columnDefs: [
            { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
            { targets: 1, responsivePriority: 1 },
            { targets: 2, responsivePriority: 6 },
            { targets: 3, responsivePriority: 5 },
            { targets: 4, responsivePriority: 6 },
            { targets: 5, responsivePriority: 7 },
            { targets: 6, responsivePriority: 2 },
            { targets: 7, responsivePriority: 4 },
            { targets: 8, responsivePriority: 3 },
            { targets: 9, orderable: false, searchable: false, responsivePriority: 2 },
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                features: [tableTitle]
            },
            topStart: {
                rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                features: [{ pageLength: { menu: [10, 15, 25, 50], text: 'Show _MENU_ entries' } }]
            },
            topEnd: { search: { placeholder: 'Search payroll runs...' } },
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
