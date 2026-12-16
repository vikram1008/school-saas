@extends('layouts.tenant')

@section('title', __('payroll.hero.components_title'))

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
    use App\Models\SalaryComponent;
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #a78bfa 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-tags" style="font-size:.85rem;"></i>
                        {{ __('payroll.hero.components_badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('payroll.hero.components_title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">{{ __('payroll.hero.components_subtitle') }}</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.payroll.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-left me-1"></i> {{ __('payroll.menu.runs') }}
                    </a>
                    @if($canManage)
                        <button type="button" class="btn fw-semibold px-3"
                                style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;"
                                data-bs-toggle="modal" data-bs-target="#addComponentModal">
                            <i class="ti tabler-plus me-1"></i> {{ __('payroll.actions.add_component') }}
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

    {{-- Pay Heads DataTable --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                {{ __('payroll.menu.components') }}
                <span class="badge bg-label-primary rounded-pill ms-1">{{ $components->count() }}</span>
            </h5>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-label-success rounded-pill px-3 py-2">{{ __('payroll.stats.earnings_heads') }}: {{ $earningsCount }}</span>
                <span class="badge bg-label-danger rounded-pill px-3 py-2">{{ __('payroll.stats.deductions_heads') }}: {{ $deductionsCount }}</span>
            </div>
        </div>
        <div class="card-datatable pt-0">
            <table id="componentsTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('payroll.table.code') }}</th>
                        <th>{{ __('payroll.table.component') }}</th>
                        <th>{{ __('payroll.table.type') }}</th>
                        <th>{{ __('payroll.table.calculation') }}</th>
                        <th class="text-end">{{ __('payroll.table.default_value') }}</th>
                        <th class="text-center">{{ __('payroll.table.flags') }}</th>
                        <th class="text-center">{{ __('payroll.table.status') }}</th>
                        @if($canManage)
                            <th class="text-end">{{ __('payroll.table.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($components as $component)
                        <tr>
                            <td></td>
                            <td>
                                <span class="badge bg-label-secondary rounded-pill font-monospace">{{ $component->code }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-heading">{{ $component->localized('name', $component->name) }}</div>
                                @if($component->name_hi && $component->localized('name', $component->name) !== $component->name_hi)
                                    <small class="text-muted">{{ $component->name_hi }}</small>
                                @elseif($component->localized('name', $component->name) !== $component->name)
                                    <small class="text-muted">{{ $component->name }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $component->type === SalaryComponent::TYPE_EARNING ? 'success' : 'danger' }} rounded-pill">
                                    {{ SalaryComponent::typeLabels()[$component->type] ?? $component->type }}
                                </span>
                            </td>
                            <td>{{ SalaryComponent::calculationTypeLabels()[$component->calculation_type] ?? $component->calculation_type }}</td>
                            <td class="text-end fw-semibold tabular-nums">
                                @if($component->calculation_type === SalaryComponent::CALC_FIXED)
                                    {{ Helpers::formatCurrency($component->default_value, 2) }}
                                @else
                                    {{ number_format((float) $component->default_value, 2) }}%
                                @endif
                            </td>
                            <td class="text-center">
                                @if($component->is_statutory)
                                    <span class="badge bg-label-info rounded-pill">{{ __('payroll.forms.statutory') }}</span>
                                @endif
                                @if($component->is_taxable)
                                    <span class="badge bg-label-warning rounded-pill">{{ __('payroll.forms.taxable') }}</span>
                                @endif
                                @if(! $component->is_statutory && ! $component->is_taxable)
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $component->is_active ? 'success' : 'secondary' }} rounded-pill">
                                    {{ $component->is_active ? __('payroll.statuses.active') : __('payroll.statuses.inactive') }}
                                </span>
                            </td>
                            @if($canManage)
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-icon btn-label-warning rounded-pill"
                                                data-bs-toggle="modal" data-bs-target="#editComponentModal{{ $component->id }}"
                                                title="{{ __('payroll.actions.edit') }}">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('tenant.payroll.components.destroy', $component) }}"
                                              onsubmit="return confirm(@json(__('payroll.messages.confirm_delete_component')));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger rounded-pill" title="{{ __('payroll.actions.delete') }}">
                                                <i class="ti tabler-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Staff Leave Type Paid vs LOP Rules --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-header bg-transparent border-bottom py-3">
            <h5 class="mb-1 fw-bold">{{ __('payroll.forms.leave_type_rules_title') }}</h5>
            <p class="text-muted small mb-0">{{ __('payroll.forms.leave_type_rules_sub') }}</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('payroll.forms.leave_type') }}</th>
                        <th class="text-center">{{ __('payroll.forms.max_days_year') }}</th>
                        <th class="text-center">{{ __('payroll.forms.payroll_treatment') }}</th>
                        @if($canManage)
                            <th class="text-end">{{ __('payroll.table.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffLeaveTypes as $leaveType)
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ \App\Support\LocaleManager::localizedValue($leaveType, 'name', $leaveType->name) }}</span>
                                @if($leaveType->name_hi)
                                    <small class="text-muted ms-1">({{ $leaveType->name_hi }})</small>
                                @endif
                            </td>
                            <td class="text-center">{{ $leaveType->max_days_per_year }}</td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $leaveType->is_paid ? 'success' : 'danger' }} rounded-pill">
                                    {{ $leaveType->is_paid ? __('payroll.statuses.paid_leave') : __('payroll.statuses.lop_leave') }}
                                </span>
                            </td>
                            @if($canManage)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('tenant.payroll.leave-types.toggle-paid', $leaveType) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_paid" value="{{ $leaveType->is_paid ? '0' : '1' }}">
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $leaveType->is_paid ? 'danger' : 'success' }} rounded-pill">
                                            {{ $leaveType->is_paid ? __('payroll.forms.toggle_to_lop') : __('payroll.forms.toggle_to_paid') }}
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canManage)
    @foreach($components as $component)
        <div class="modal fade" id="editComponentModal{{ $component->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('tenant.payroll.components.update', $component) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('payroll.actions.edit') }} — {{ $component->code }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">{{ __('payroll.forms.component_name') }} *</label>
                                    <input type="text" name="name" class="form-control" value="{{ $component->name }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">{{ __('payroll.forms.component_name_hi') }}</label>
                                    <input type="text" name="name_hi" class="form-control" value="{{ $component->name_hi }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">{{ __('payroll.table.type') }}</label>
                                    <select name="type" class="form-select">
                                        @foreach(SalaryComponent::typeLabels() as $val => $lbl)
                                            <option value="{{ $val }}" {{ $component->type === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">{{ __('payroll.table.calculation') }}</label>
                                    <select name="calculation_type" class="form-select">
                                        @foreach(SalaryComponent::calculationTypeLabels() as $val => $lbl)
                                            <option value="{{ $val }}" {{ $component->calculation_type === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">{{ __('payroll.forms.default_value') }}</label>
                                    <input type="number" step="0.01" min="0" name="default_value" class="form-control" value="{{ $component->default_value }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">{{ __('payroll.table.status') }}</label>
                                    <select name="is_active" class="form-select">
                                        <option value="1" {{ $component->is_active ? 'selected' : '' }}>{{ __('payroll.statuses.active') }}</option>
                                        <option value="0" {{ ! $component->is_active ? 'selected' : '' }}>{{ __('payroll.statuses.inactive') }}</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <div class="form-check form-switch">
                                        <input type="checkbox" class="form-check-input" name="is_taxable" value="1" {{ $component->is_taxable ? 'checked' : '' }}>
                                        <label class="form-check-label">{{ __('payroll.forms.taxable') }}</label>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-check form-switch">
                                        <input type="checkbox" class="form-check-input" name="is_statutory" value="1" {{ $component->is_statutory ? 'checked' : '' }}>
                                        <label class="form-check-label">{{ __('payroll.forms.statutory') }}</label>
                                    </div>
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
    @endforeach

    <div class="modal fade" id="addComponentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tenant.payroll.components.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('payroll.actions.add_component') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.component_name') }} *</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Monthly Salary" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.component_name_hi') }}</label>
                                <input type="text" name="name_hi" class="form-control" placeholder="मासिक वेतन">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.code') }} *</label>
                                <input type="text" name="code" class="form-control font-monospace" placeholder="MONTHLY_SALARY" required style="text-transform:uppercase;">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold">{{ __('payroll.table.type') }} *</label>
                                <select name="type" class="form-select" required>
                                    @foreach(SalaryComponent::typeLabels() as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-semibold">{{ __('payroll.table.calculation') }} *</label>
                                <select name="calculation_type" class="form-select" required>
                                    @foreach(SalaryComponent::calculationTypeLabels() as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-12">
                                <label class="form-label fw-semibold">{{ __('payroll.forms.default_value') }} *</label>
                                <input type="number" step="0.01" min="0" name="default_value" class="form-control" value="0" required>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" name="is_taxable" value="1" checked>
                                    <label class="form-check-label">{{ __('payroll.forms.taxable') }}</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" name="is_statutory" value="1">
                                    <label class="form-check-label">{{ __('payroll.forms.statutory') }}</label>
                                </div>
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
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tableEl = document.getElementById('componentsTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const canManage = @json($canManage);
    const columnDefs = [
        { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
        { targets: 1, responsivePriority: 5 },
        { targets: 2, responsivePriority: 1 },
        { targets: 3, responsivePriority: 2 },
        { targets: 4, responsivePriority: 4 },
        { targets: 5, responsivePriority: 2 },
        { targets: 6, responsivePriority: 6 },
        { targets: 7, responsivePriority: 4 },
    ];
    if (canManage) {
        columnDefs.push({ targets: 8, orderable: false, searchable: false, responsivePriority: 2 });
    }

    new window.DataTable(tableEl, {
        ordering: false,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        columnDefs,
        layout: {
            topStart: {
                rowClass: 'row mx-0 px-3 my-2 justify-content-between',
                features: [{ pageLength: { menu: [10, 25, 50, 100], text: 'Show _MENU_ entries' } }]
            },
            topEnd: { search: { placeholder: 'Search pay heads...' } },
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
