@extends('layouts.tenant')

@section('title', 'Collect Fee')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #11998e 0%, #28c76f 55%, #7ff7c0 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.1); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.fees.collections.index') }}"
                       class="btn btn-icon rounded-circle flex-shrink-0"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3); color: #fff;">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.5rem;">
                            <i class="ti tabler-cash" style="font-size:.85rem;"></i>
                            Cashier Desk
                        </span>
                        <h4 class="mb-1" style="color:#fff; font-weight:700;">Collect Fee / शुल्क संग्रह</h4>
                        <p class="mb-0" style="color:rgba(255,255,255,.85);">Search student, select pending dues or add multiple fee heads in one payment receipt.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">

        {{-- Student Search --}}
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="icon-base ti tabler-user-search me-2 text-primary"></i>
                        Select Student
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6 position-relative">
                            <label class="form-label fw-semibold">Search Student</label>
                            <input type="text" id="studentSearchInput"
                                   class="form-control"
                                   placeholder="Type name or admission number..."
                                   value="{{ $student?->full_name }}">
                            <div id="searchDropdown"
                                 class="list-group position-absolute w-100 shadow-sm"
                                 style="z-index:100; display:none;"></div>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ request()->fullUrlWithQuery(['student_id' => '']) }}"
                               class="btn btn-outline-secondary"
                               id="clearStudentBtn"
                               style="{{ $student ? '' : 'display:none' }}">
                                <i class="icon-base ti tabler-x me-1"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($student)
        {{-- Student Info Banner --}}
        <div class="col-12">
            <div class="alert alert-primary mb-0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded-circle bg-primary text-white">
                                {{ strtoupper(substr($student->first_name, 0, 1)) }}
                            </span>
                        </div>
                        <div>
                            <h6 class="mb-0 text-primary fw-bold">{{ $student->full_name }}</h6>
                            <p class="mb-0 small">
                                {{ $student->class_section }} &nbsp;·&nbsp;
                                Admission: {{ $student->admission_number }}
                                @if($student->familyDetail?->father_name)
                                    &nbsp;·&nbsp; Father: {{ $student->familyDetail->father_name }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}"
                       class="btn btn-sm btn-outline-primary">
                        <i class="icon-base ti tabler-file-text me-1"></i> View Ledger
                    </a>
                </div>
            </div>
        </div>

        {{-- Payment Form --}}
        <div class="col-12">
            <form action="{{ route('tenant.fees.collections.store') }}" method="POST" id="paymentForm">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">

                <div class="row g-4">
                    {{-- Left Column: Pending Demands + Multiple Fee Deductions --}}
                    <div class="col-lg-8 d-flex flex-column gap-4">

                        {{-- 1. Pending Demands --}}
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="icon-base ti tabler-file-invoice me-2 text-warning"></i>
                                    Pending Demands
                                    <span class="badge bg-label-warning ms-1">{{ $demands->count() }}</span>
                                </h5>
                                @if($demands->count() > 0)
                                    <span class="small text-muted">
                                        Demands Subtotal: <strong id="demandsSubtotal" class="text-dark">₹0.00</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="card-body">
                                @if($demands->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>
                                                        <input type="checkbox" id="selectAll"
                                                               class="form-check-input"
                                                               onchange="toggleAll(this)">
                                                    </th>
                                                    <th>Fee Head</th>
                                                    <th>Period</th>
                                                    <th class="text-end">Due</th>
                                                    <th class="text-end">Paid</th>
                                                    <th class="text-end">Balance</th>
                                                    <th class="text-end">Pay Now</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($demands as $demand)
                                                    <tr class="demand-row">
                                                        <td>
                                                            <input type="checkbox"
                                                                   class="form-check-input demand-check"
                                                                   name="demand_ids[]"
                                                                   value="{{ $demand->id }}"
                                                                   data-demand-id="{{ $demand->id }}"
                                                                   data-balance="{{ $demand->balance }}"
                                                                   onchange="toggleDemandRow(this)">
                                                        </td>
                                                        <td>
                                                            <p class="fw-semibold mb-0 small">
                                                                {{ $demand->feeHead->name }}
                                                            </p>
                                                            @if($demand->feeHead->name_hi)
                                                                <p class="text-muted mb-0" style="font-size:11px">
                                                                    {{ $demand->feeHead->name_hi }}
                                                                </p>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="small">{{ $demand->period_label }}</span>
                                                            <br>
                                                            @if($demand->due_date->isPast() && !$demand->isPaid())
                                                                <span class="badge bg-label-danger" style="font-size:10px">
                                                                    Overdue
                                                                </span>
                                                            @else
                                                                <span class="text-muted" style="font-size:10px">
                                                                    Due: {{ $demand->due_date->format('d M') }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="text-end small">
                                                            ₹{{ number_format($demand->amount_due) }}
                                                        </td>
                                                        <td class="text-end small text-success">
                                                            ₹{{ number_format($demand->amount_paid) }}
                                                        </td>
                                                        <td class="text-end fw-bold text-danger">
                                                            ₹{{ number_format($demand->balance) }}
                                                        </td>
                                                        <td class="text-end">
                                                            <input type="number"
                                                                   name="amounts[{{ $demand->id }}]"
                                                                   id="demand_amount_{{ $demand->id }}"
                                                                   class="form-control form-control-sm text-end demand-amount-input ms-auto"
                                                                   style="width:105px"
                                                                   value="{{ $demand->balance }}"
                                                                   min="0.01"
                                                                   max="{{ $demand->balance }}"
                                                                   step="0.01"
                                                                   disabled
                                                                   oninput="updateTotal()">
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-muted small py-2">
                                        <i class="icon-base ti tabler-info-circle me-1 text-info"></i>
                                        No pre-generated pending demands. Use <strong>Fee Items / Deductions</strong> below to collect one or multiple fee heads directly.
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- 2. Direct Fee Items / Multiple Deductions --}}
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h5 class="mb-0">
                                        <i class="icon-base ti tabler-list-details me-2 text-primary"></i>
                                        Fee Items / Deductions
                                    </h5>
                                    <small class="text-muted">Add multiple fee heads in one payment (e.g. Admission Fee, Tuition Fee, Caution Money, Sports Fee).</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addExtraItemRow()">
                                    <i class="icon-base ti tabler-plus me-1"></i> Add Fee Item
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table mb-0 align-top" id="extraItemsTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="min-width: 220px;">Fee Head / Particulars</th>
                                                <th style="min-width: 150px;">Period / Note</th>
                                                <th class="text-end" style="width: 130px;">Amount (₹)</th>
                                                <th class="text-center" style="width: 52px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="extraItemsBody"></tbody>
                                        <tfoot class="table-light">
                                            <tr>
                                                <td colspan="2" class="text-end fw-semibold small">
                                                    Fee Items Subtotal:
                                                </td>
                                                <td class="text-end fw-bold text-primary" id="extraItemsSubtotal">
                                                    ₹0.00
                                                </td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Right Column: Payment Details --}}
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="icon-base ti tabler-credit-card me-2 text-success"></i>
                                    Payment Details
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Payment Mode <span class="text-danger">*</span>
                                    </label>
                                    <select name="payment_mode" class="form-select" required>
                                        @foreach(\App\Models\FeeCollection::paymentModeLabels() as $val => $lbl)
                                            <option value="{{ $val }}" {{ old('payment_mode') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Collection Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                            name="collection_date"
                                            id="collectionDate"
                                            class="form-control flatpickr-input"
                                            placeholder="Select date"
                                            value="{{ old('collection_date', date('Y-m-d')) }}"
                                            autocomplete="off" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Payment Reference
                                    </label>
                                    <input type="text" name="payment_reference"
                                           class="form-control"
                                           value="{{ old('payment_reference') }}"
                                           placeholder="UPI ID, Cheque No, Txn ID...">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Notes</label>
                                    <textarea name="notes" class="form-control"
                                              rows="2">{{ old('notes') }}</textarea>
                                </div>

                                <div class="border rounded p-3 bg-light mb-3">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Selected Demands:</span>
                                        <span id="summaryDemandsTotal">₹0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between small text-muted mb-2">
                                        <span>Added Fee Items:</span>
                                        <span id="summaryExtraTotal">₹0.00</span>
                                    </div>
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">Total Amount:</span>
                                        <span class="fw-bold text-success fs-5"
                                              id="totalAmountDisplay">₹0.00</span>
                                    </div>
                                </div>

                                <button type="submit"
                                        class="btn btn-success w-100 btn-lg"
                                        id="submitBtn" disabled>
                                    <i class="icon-base ti tabler-check me-2"></i>
                                    Confirm Payment
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        @endif
    </div>
</div>

@php
    $feeHeadsPayload = $feeHeads->map(fn ($h) => [
        'id' => $h->id,
        'name' => $h->name,
        'default_amount' => $headDefaultAmounts[$h->id] ?? null,
        'default_period' => $headDefaultPeriods[$h->id] ?? '',
    ])->values();
    $oldExtraItemsPayload = array_values((array) old('extra_items', []));
@endphp

@push('scripts')
<script>
const studentSearchUrl = {{ \Illuminate\Support\Js::from(route('tenant.fees.students.search')) }};
const feeHeadsData = {{ \Illuminate\Support\Js::from($feeHeadsPayload) }};
const oldExtraItems = {{ \Illuminate\Support\Js::from($oldExtraItemsPayload) }};

// Student search
let searchTimer2;
const searchInput2   = document.getElementById('studentSearchInput');
const searchDropdown = document.getElementById('searchDropdown');

if (searchInput2) {
    searchInput2.addEventListener('input', function() {
        clearTimeout(searchTimer2);
        const q = this.value.trim();
        if (q.length < 2) { searchDropdown.style.display = 'none'; return; }

        searchTimer2 = setTimeout(async () => {
            const res  = await fetch(`${studentSearchUrl}?q=${encodeURIComponent(q)}`);
            const data = await res.json();

            searchDropdown.innerHTML = '';
            data.results.forEach(s => {
                const item = document.createElement('a');
                item.href  = `?student_id=${s.id}`;
                item.className = 'list-group-item list-group-item-action small';
                item.textContent = s.text;
                searchDropdown.appendChild(item);
            });
            searchDropdown.style.display = data.results.length ? 'block' : 'none';
        }, 300);
    });
}

// Demand selection
function toggleAll(masterCheckbox) {
    document.querySelectorAll('.demand-check').forEach((cb) => {
        cb.checked = masterCheckbox.checked;
        const demandId = cb.dataset.demandId;
        const amountInput = document.getElementById(`demand_amount_${demandId}`);
        if (amountInput) {
            amountInput.disabled = !masterCheckbox.checked;
        }
    });
    updateTotal();
}

function toggleDemandRow(checkbox) {
    const demandId = checkbox.dataset.demandId;
    const amountInput = document.getElementById(`demand_amount_${demandId}`);
    if (amountInput) {
        amountInput.disabled = !checkbox.checked;
    }

    const allChecks = document.querySelectorAll('.demand-check');
    const selectAll = document.getElementById('selectAll');
    if (selectAll && allChecks.length > 0) {
        selectAll.checked = Array.from(allChecks).every(cb => cb.checked);
    }

    updateTotal();
}

// Dynamic extra fee item rows
let extraRowCounter = 0;

function addExtraItemRow(initial = null) {
    const tbody = document.getElementById('extraItemsBody');
    if (!tbody) return;

    const idx = extraRowCounter++;
    const tr = document.createElement('tr');
    tr.className = 'extra-item-row';

    const selectedHeadId = initial?.fee_head_id ? String(initial.fee_head_id) : '';
    const initialName = initial?.item_name || '';
    const initialPeriod = initial?.period_label || '';
    const initialAmount = initial?.amount || '';
    const isCustomMode = !selectedHeadId && initialName !== '';

    let optionsHtml = '<option value="">-- Select Fee Head --</option>';
    feeHeadsData.forEach(head => {
        const selected = selectedHeadId === String(head.id) ? 'selected' : '';
        optionsHtml += `<option value="${head.id}" ${selected}>${escapeHtml(head.name)}</option>`;
    });
    optionsHtml += `<option value="__custom__" ${isCustomMode ? 'selected' : ''}>Other / Custom Fee (e.g. Caution Money)</option>`;

    tr.innerHTML = `
        <td>
            <input type="hidden" name="extra_items[${idx}][fee_head_id]" class="extra-head-id-input" value="${escapeHtml(selectedHeadId)}">
            <select class="form-select form-select-sm extra-head-select">
                ${optionsHtml}
            </select>
            <input type="text"
                   name="extra_items[${idx}][item_name]"
                   class="form-control form-control-sm mt-1 extra-name-input"
                   placeholder="Enter fee name (e.g. Caution Money)"
                   value="${escapeHtml(initialName)}"
                   style="${isCustomMode ? '' : 'display:none;'}">
        </td>
        <td>
            <input type="text"
                   name="extra_items[${idx}][period_label]"
                   class="form-control form-control-sm extra-period-input"
                   placeholder="One Time / Month"
                   value="${escapeHtml(initialPeriod)}">
        </td>
        <td>
            <input type="number"
                   name="extra_items[${idx}][amount]"
                   class="form-control form-control-sm text-end extra-amount-input"
                   min="0.01"
                   step="0.01"
                   placeholder="0.00"
                   value="${escapeHtml(String(initialAmount))}">
        </td>
        <td class="text-center">
            <button type="button"
                    class="btn btn-sm btn-icon btn-outline-danger remove-extra-row"
                    title="Remove row">
                <i class="icon-base ti tabler-x"></i>
            </button>
        </td>
    `;

    const selectEl = tr.querySelector('.extra-head-select');
    const hiddenHeadId = tr.querySelector('.extra-head-id-input');
    const nameInput = tr.querySelector('.extra-name-input');
    const periodInput = tr.querySelector('.extra-period-input');
    const amountInput = tr.querySelector('.extra-amount-input');
    const removeBtn = tr.querySelector('.remove-extra-row');

    selectEl.addEventListener('change', function () {
        const val = this.value;
        if (val === '__custom__') {
            hiddenHeadId.value = '';
            nameInput.style.display = 'block';
            nameInput.focus();
        } else if (val === '') {
            hiddenHeadId.value = '';
            nameInput.style.display = 'none';
            nameInput.value = '';
        } else {
            hiddenHeadId.value = val;
            nameInput.style.display = 'none';
            nameInput.value = '';

            const head = feeHeadsData.find(h => String(h.id) === val);
            if (head) {
                if ((!periodInput.value.trim() || periodInput.dataset.autoFilled === '1') && head.default_period) {
                    periodInput.value = head.default_period;
                    periodInput.dataset.autoFilled = '1';
                }
                if (!amountInput.value || amountInput.dataset.autoFilled === '1') {
                    if (head.default_amount !== null) {
                        amountInput.value = Number(head.default_amount).toFixed(2);
                        amountInput.dataset.autoFilled = '1';
                    } else if (amountInput.dataset.autoFilled === '1') {
                        amountInput.value = '';
                        delete amountInput.dataset.autoFilled;
                    }
                }
            }
        }
        updateTotal();
    });

    periodInput.addEventListener('input', function () {
        delete this.dataset.autoFilled;
    });

    amountInput.addEventListener('input', function () {
        delete this.dataset.autoFilled;
        updateTotal();
    });
    nameInput.addEventListener('input', updateTotal);

    removeBtn.addEventListener('click', function () {
        tr.remove();
        updateTotal();
    });

    tbody.appendChild(tr);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatInr(amount) {
    return '₹' + amount.toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function updateTotal() {
    let demandsTotal = 0;
    document.querySelectorAll('.demand-check:checked').forEach((cb) => {
        const demandId = cb.dataset.demandId;
        const input = document.getElementById(`demand_amount_${demandId}`);
        if (input) {
            demandsTotal += Math.max(0, parseFloat(input.value) || 0);
        }
    });

    let extraTotal = 0;
    document.querySelectorAll('.extra-item-row').forEach((row) => {
        const amt = parseFloat(row.querySelector('.extra-amount-input')?.value) || 0;
        const headId = row.querySelector('.extra-head-id-input')?.value || '';
        const customName = (row.querySelector('.extra-name-input')?.value || '').trim();
        if (amt > 0 && (headId !== '' || customName !== '')) {
            extraTotal += amt;
        }
    });

    const grandTotal = demandsTotal + extraTotal;

    const demandsSubtotalEl = document.getElementById('demandsSubtotal');
    if (demandsSubtotalEl) demandsSubtotalEl.textContent = formatInr(demandsTotal);

    const extraSubtotalEl = document.getElementById('extraItemsSubtotal');
    if (extraSubtotalEl) extraSubtotalEl.textContent = formatInr(extraTotal);

    const summaryDemands = document.getElementById('summaryDemandsTotal');
    if (summaryDemands) summaryDemands.textContent = formatInr(demandsTotal);

    const summaryExtra = document.getElementById('summaryExtraTotal');
    if (summaryExtra) summaryExtra.textContent = formatInr(extraTotal);

    const totalDisplay = document.getElementById('totalAmountDisplay');
    if (totalDisplay) totalDisplay.textContent = formatInr(grandTotal);

    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) submitBtn.disabled = grandTotal <= 0;
}

document.addEventListener('click', function(e) {
    if (searchDropdown && !searchDropdown.contains(e.target) && e.target !== searchInput2) {
        searchDropdown.style.display = 'none';
    }
});

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('collectionDate')) {
        flatpickr('#collectionDate', {
            dateFormat:  'Y-m-d',
            altInput:    true,
            altFormat:   'd M Y',
            defaultDate: document.getElementById('collectionDate').value || 'today',
            maxDate:     'today',
            allowInput:  false,
        });
    }

    if (document.getElementById('extraItemsBody')) {
        if (Array.isArray(oldExtraItems) && oldExtraItems.length > 0) {
            oldExtraItems.forEach(item => addExtraItemRow(item));
        } else {
            addExtraItemRow();
        }
        updateTotal();
    }
});
</script>
@endpush

@endsection
