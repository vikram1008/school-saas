@extends('layouts.tenant')

@section('title', __('payroll.hero.structure_edit_title', ['name' => $staff->full_name]))

@section('vendor-style')
    @vite(['resources/assets/vendor/libs/flatpickr/flatpickr.scss'])
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/flatpickr/flatpickr.js'])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    use App\Models\SalaryComponent;

    $existingItems = $currentStructure
        ? $currentStructure->items->keyBy('salary_component_id')
        : collect();
    $defaultEffectiveFrom = old(
        'effective_from',
        $currentStructure?->effective_from?->toDateString() ?? now()->startOfMonth()->toDateString()
    );
    $hasBasicComponent = $components->contains(fn ($c) => $c->isBasic());
    $firstFixedEarning = $components->first(
        fn ($c) => $c->type === SalaryComponent::TYPE_EARNING && $c->calculation_type === SalaryComponent::CALC_FIXED
    );
    $hasSubmittedOld = is_array(old('items'));
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 55%, #6366f1 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-file-invoice" style="font-size:.85rem;"></i>
                        {{ __('payroll.hero.structures_badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('payroll.hero.structure_edit_title', ['name' => $staff->full_name]) }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">{{ __('payroll.hero.structure_edit_subtitle', ['code' => $staff->employee_code]) }}</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('tenant.payroll.structures.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-left me-1"></i> {{ __('payroll.actions.back') }}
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

    <form method="POST" action="{{ route('tenant.payroll.structures.store') }}">
        @csrf
        <input type="hidden" name="staff_profile_id" value="{{ $staff->id }}">

        <div class="row g-4">
            {{-- Left: Components Matrix --}}
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
                    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0 fw-bold">{{ __('payroll.menu.components') }}</h5>
                        <div class="d-flex align-items-center gap-2">
                            <label for="effectiveFromPicker" class="form-label mb-0 small fw-semibold text-nowrap">{{ __('payroll.forms.effective_from') }} *</label>
                            <input type="text" name="effective_from" id="effectiveFromPicker"
                                   class="form-control form-control-sm js-date-picker"
                                   value="{{ $defaultEffectiveFrom }}" required style="width: 150px;"
                                   {{ ! $canManage ? 'disabled' : '' }}>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 44px;"></th>
                                    <th>{{ __('payroll.table.component') }}</th>
                                    <th>{{ __('payroll.table.type') }}</th>
                                    <th>{{ __('payroll.table.calculation') }}</th>
                                    <th style="width: 150px;">{{ __('payroll.forms.default_value') }}</th>
                                    <th class="text-end">{{ __('payroll.table.gross') }} / Mo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($components as $idx => $component)
                                    @php
                                        $existing = $existingItems->get($component->id);
                                        $isBasic = $component->isBasic();
                                        $shouldPrefillStaffSalary = $hasBasicComponent
                                            ? $isBasic
                                            : ($firstFixedEarning && $firstFixedEarning->id === $component->id);

                                        $defaultEnabled = $existing !== null
                                            || ($currentStructure === null && ($components->count() === 1 || ($hasBasicComponent ? ($isBasic || (float) $component->default_value > 0) : ($component->type === SalaryComponent::TYPE_EARNING || (float) $component->default_value > 0))));

                                        $isEnabled = $hasSubmittedOld
                                            ? filter_var(old("items.{$idx}.enabled", false), FILTER_VALIDATE_BOOL)
                                            : $defaultEnabled;

                                        $calcType = old("items.{$idx}.calculation_type", $existing?->calculation_type ?? $component->calculation_type);
                                        $rateOrAmount = old(
                                            "items.{$idx}.rate_or_amount",
                                            $existing?->rate_or_amount ?? ($shouldPrefillStaffSalary && $staff->salary ? $staff->salary : $component->default_value)
                                        );
                                    @endphp
                                    <tr class="js-structure-row {{ ! $isEnabled ? 'opacity-50' : '' }}" data-code="{{ $component->code }}" data-type="{{ $component->type }}">
                                        <td>
                                            <input type="hidden" name="items[{{ $idx }}][salary_component_id]" value="{{ $component->id }}">
                                            <input type="hidden" name="items[{{ $idx }}][enabled]" value="0">
                                            <input type="checkbox"
                                                   class="form-check-input js-comp-enabled"
                                                   name="items[{{ $idx }}][enabled]"
                                                   value="1"
                                                   {{ $isEnabled ? 'checked' : '' }}
                                                   {{ ! $canManage ? 'disabled' : '' }}>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $component->localized('name', $component->name) }}</div>
                                            <small class="text-muted font-monospace">{{ $component->code }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-label-{{ $component->type === SalaryComponent::TYPE_EARNING ? 'success' : 'danger' }} rounded-pill">
                                                {{ SalaryComponent::typeLabels()[$component->type] ?? $component->type }}
                                            </span>
                                        </td>
                                        <td>
                                            <select name="items[{{ $idx }}][calculation_type]"
                                                    class="form-select form-select-sm js-comp-calc"
                                                    {{ ! $canManage ? 'disabled' : '' }}>
                                                @foreach(SalaryComponent::calculationTypeLabels() as $val => $lbl)
                                                    <option value="{{ $val }}" {{ $calcType === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0"
                                                   name="items[{{ $idx }}][rate_or_amount]"
                                                   class="form-control form-control-sm text-end js-comp-value"
                                                   value="{{ $rateOrAmount }}"
                                                   {{ ! $canManage ? 'readonly' : '' }}>
                                        </td>
                                        <td class="text-end fw-semibold tabular-nums js-comp-preview">₹0.00</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Bank & Notes --}}
                <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
                    <div class="card-header bg-transparent py-3">
                        <h6 class="mb-0 fw-bold">{{ __('payroll.print.payment_details') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">{{ __('payroll.forms.bank_name') }}</label>
                                <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $staff->bank_name) }}" {{ ! $canManage ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">{{ __('payroll.forms.bank_account_number') }}</label>
                                <input type="text" name="bank_account_number" class="form-control font-monospace" value="{{ old('bank_account_number', $staff->bank_account_number) }}" {{ ! $canManage ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">{{ __('payroll.forms.ifsc_code') }}</label>
                                <input type="text" name="ifsc_code" class="form-control font-monospace" value="{{ old('ifsc_code', $staff->ifsc_code) }}" style="text-transform:uppercase;" {{ ! $canManage ? 'readonly' : '' }}>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">{{ __('payroll.forms.uan_number') }}</label>
                                <input type="text" name="uan_number" class="form-control font-monospace" value="{{ old('uan_number', $staff->uan_number) }}" {{ ! $canManage ? 'readonly' : '' }}>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">{{ __('payroll.forms.notes') }}</label>
                                <textarea name="notes" class="form-control" rows="2" {{ ! $canManage ? 'readonly' : '' }}>{{ old('notes', $currentStructure?->notes) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Live Calculation Summary + History --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
                    <div class="card-header bg-transparent py-3">
                        <h6 class="mb-0 fw-bold">{{ __('payroll.forms.live_summary') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between py-2 border-bottom {{ ! $hasBasicComponent ? 'd-none' : '' }}" id="summaryBasicRow">
                            <span class="text-muted">{{ __('payroll.forms.basic_salary') }}</span>
                            <span class="fw-semibold tabular-nums" id="summaryBasic">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">{{ __('payroll.forms.gross_earnings') }}</span>
                            <span class="fw-bold text-primary tabular-nums" id="summaryGross">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">{{ __('payroll.forms.total_deductions') }}</span>
                            <span class="fw-bold text-danger tabular-nums" id="summaryDeductions">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between py-3">
                            <span class="fw-bold">{{ __('payroll.forms.net_salary') }}</span>
                            <span class="fw-bolder text-success fs-5 tabular-nums" id="summaryNet">₹0.00</span>
                        </div>
                        @if($canManage)
                            <div class="d-grid mt-2">
                                <button type="submit" class="btn btn-primary fw-semibold">
                                    <i class="ti tabler-device-floppy me-1"></i> {{ __('payroll.actions.assign_structure') }}
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Structure History --}}
                <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
                    <div class="card-header bg-transparent py-3">
                        <h6 class="mb-0 fw-bold">{{ __('payroll.forms.structure_history') }}</h6>
                    </div>
                    <div class="card-body">
                        @forelse($structureHistory as $hist)
                            <div class="p-3 rounded-3 border mb-2 {{ $hist->is_active ? 'border-primary' : '' }}"
                                 @if($hist->is_active) style="background: rgba(var(--bs-primary-rgb), 0.06);" @endif>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold small text-heading">
                                        {{ Helpers::formatDate($hist->effective_from) }}
                                        @if($hist->effective_to)
                                            → {{ Helpers::formatDate($hist->effective_to) }}
                                        @endif
                                    </span>
                                    <span class="badge bg-label-{{ $hist->is_active ? 'success' : 'secondary' }} rounded-pill">
                                        {{ $hist->is_active ? __('payroll.statuses.active') : __('payroll.statuses.inactive') }}
                                    </span>
                                </div>
                                <div class="small text-muted">
                                    Gross: {{ Helpers::formatCurrency($hist->gross_salary, 2) }} · Net: <strong class="text-success">{{ Helpers::formatCurrency($hist->net_salary, 2) }}</strong>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No structures assigned yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.getElementById('effectiveFromPicker');
    if (picker && window.flatpickr) {
        flatpickr(picker, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            defaultDate: @json($defaultEffectiveFrom),
            allowInput: false,
        });
    }

    const rows = Array.from(document.querySelectorAll('.js-structure-row'));
    const currency = @json(Helpers::currencySymbol());
    const basicRow = document.getElementById('summaryBasicRow');

    function fmt(val) {
        return currency + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalculate() {
        let basic = 0;
        let hasBasicEnabled = false;
        rows.forEach((row) => {
            const enabled = row.querySelector('.js-comp-enabled')?.checked;
            row.classList.toggle('opacity-50', !enabled);
            const code = row.dataset.code;
            const calc = row.querySelector('.js-comp-calc')?.value || 'fixed';
            const val = parseFloat(row.querySelector('.js-comp-value')?.value || '0') || 0;
            if (enabled && code === 'BASIC') {
                hasBasicEnabled = true;
                if (calc === 'fixed') {
                    basic = val;
                }
            }
        });

        let grossBeforePct = 0;
        const computed = new Map();

        rows.forEach((row) => {
            const enabled = row.querySelector('.js-comp-enabled')?.checked;
            const type = row.dataset.type;
            const calc = row.querySelector('.js-comp-calc')?.value || 'fixed';
            const val = parseFloat(row.querySelector('.js-comp-value')?.value || '0') || 0;

            if (!enabled || type !== 'earning' || calc === 'percentage_of_gross') {
                return;
            }

            const amt = calc === 'percentage_of_basic' ? (basic * val / 100) : val;
            computed.set(row, amt);
            grossBeforePct += amt;
        });

        let gross = grossBeforePct;
        rows.forEach((row) => {
            const enabled = row.querySelector('.js-comp-enabled')?.checked;
            const type = row.dataset.type;
            const calc = row.querySelector('.js-comp-calc')?.value || 'fixed';
            const val = parseFloat(row.querySelector('.js-comp-value')?.value || '0') || 0;

            if (!enabled || type !== 'earning' || calc !== 'percentage_of_gross') {
                return;
            }

            const amt = grossBeforePct * val / 100;
            computed.set(row, amt);
            gross += amt;
        });

        let deductions = 0;
        rows.forEach((row) => {
            const enabled = row.querySelector('.js-comp-enabled')?.checked;
            const type = row.dataset.type;
            const calc = row.querySelector('.js-comp-calc')?.value || 'fixed';
            const val = parseFloat(row.querySelector('.js-comp-value')?.value || '0') || 0;

            if (!enabled || type !== 'deduction') {
                return;
            }

            let amt = val;
            if (calc === 'percentage_of_basic') {
                amt = basic * val / 100;
            } else if (calc === 'percentage_of_gross') {
                amt = gross * val / 100;
            }
            computed.set(row, amt);
            deductions += amt;
        });

        rows.forEach((row) => {
            const cell = row.querySelector('.js-comp-preview');
            if (cell) {
                cell.textContent = fmt(computed.get(row) || 0);
            }
        });

        if (basicRow) {
            basicRow.classList.toggle('d-none', !hasBasicEnabled);
        }

        const net = Math.max(0, gross - deductions);
        document.getElementById('summaryBasic').textContent = fmt(basic);
        document.getElementById('summaryGross').textContent = fmt(gross);
        document.getElementById('summaryDeductions').textContent = fmt(deductions);
        document.getElementById('summaryNet').textContent = fmt(net);
    }

    rows.forEach((row) => {
        row.querySelector('.js-comp-enabled')?.addEventListener('change', recalculate);
        row.querySelector('.js-comp-calc')?.addEventListener('change', recalculate);
        row.querySelector('.js-comp-value')?.addEventListener('input', recalculate);
    });

    recalculate();
});
</script>
@endsection
