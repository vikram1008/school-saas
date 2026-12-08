@php
    $feeCollection = $feeCollection ?? null;
    $existingDemandItems = $existingDemandItems ?? collect();
    $existingExtraItems = $existingExtraItems ?? [];
    $submitLabel = $submitLabel ?? 'Confirm Payment';
    $oldDemandIds = old('demand_ids');

    $feeHeadsPayload = $feeHeads->map(fn ($h) => [
        'id' => $h->id,
        'name' => $h->name,
        'default_amount' => $headDefaultAmounts[$h->id] ?? null,
        'default_period' => $headDefaultPeriods[$h->id] ?? '',
    ])->values();

    $initialExtraItemsPayload = old('extra_items') !== null
        ? array_values((array) old('extra_items'))
        : array_values($existingExtraItems);

    $addBlankStarterRow = ! $feeCollection && empty($initialExtraItemsPayload);
@endphp

<div class="row g-4">
    {{-- Left Column: Pending Demands + Multiple Fee Deductions --}}
    <div class="col-lg-8 d-flex flex-column gap-4">

        {{-- 1. Pending / Linked Demands --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="icon-base ti tabler-file-invoice me-2 text-warning"></i>
                    {{ $feeCollection ? 'Student Fee Demands' : 'Pending Demands' }}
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
                                    <th class="text-end">{{ $feeCollection ? 'Max Editable' : 'Balance' }}</th>
                                    <th class="text-end">Pay Now</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($demands as $demand)
                                    @php
                                        $existingItem = $existingDemandItems->get($demand->id);
                                        $existingPaidHere = $existingItem ? round((float) $existingItem->amount_paid, 2) : 0.0;
                                        $maxPayable = round((float) $demand->balance + $existingPaidHere, 2);
                                        $isChecked = is_array($oldDemandIds)
                                            ? in_array((string) $demand->id, array_map('strval', $oldDemandIds), true)
                                            : ($existingItem !== null);
                                        $inputVal = old(
                                            "amounts.{$demand->id}",
                                            $existingItem
                                                ? number_format($existingPaidHere, 2, '.', '')
                                                : number_format((float) $demand->balance, 2, '.', '')
                                        );
                                    @endphp
                                    <tr class="demand-row">
                                        <td>
                                            <input type="checkbox"
                                                   class="form-check-input demand-check"
                                                   name="demand_ids[]"
                                                   value="{{ $demand->id }}"
                                                   data-demand-id="{{ $demand->id }}"
                                                   data-balance="{{ $maxPayable }}"
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   onchange="toggleDemandRow(this)">
                                        </td>
                                        <td>
                                            <p class="fw-semibold mb-0 small">
                                                {{ $demand->feeHead?->name ?? 'Fee' }}
                                            </p>
                                            @if($demand->feeHead?->name_hi)
                                                <p class="text-muted mb-0" style="font-size:11px">
                                                    {{ $demand->feeHead->name_hi }}
                                                </p>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="small">{{ $demand->period_label }}</span>
                                            <br>
                                            @if($existingItem)
                                                <span class="badge bg-label-info" style="font-size:10px">
                                                    In This Receipt
                                                </span>
                                            @elseif($demand->due_date->isPast() && !$demand->isPaid())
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
                                            ₹{{ number_format($demand->amount_due, 2) }}
                                        </td>
                                        <td class="text-end small text-success">
                                            ₹{{ number_format($demand->amount_paid, 2) }}
                                        </td>
                                        <td class="text-end fw-bold {{ $maxPayable > 0 ? 'text-danger' : 'text-success' }}">
                                            ₹{{ number_format($maxPayable, 2) }}
                                        </td>
                                        <td class="text-end">
                                            <input type="number"
                                                   name="amounts[{{ $demand->id }}]"
                                                   id="demand_amount_{{ $demand->id }}"
                                                   class="form-control form-control-sm text-end demand-amount-input ms-auto"
                                                   style="width:105px"
                                                   value="{{ $inputVal }}"
                                                   min="0.01"
                                                   max="{{ $maxPayable }}"
                                                   step="0.01"
                                                   {{ $isChecked ? '' : 'disabled' }}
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
                        No pre-generated demands found. Use <strong>Fee Items / Deductions</strong> below to manage fee items directly.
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
                    <small class="text-muted">Add or adjust multiple fee heads in this payment (e.g. Admission Fee, Tuition Fee, Caution Money, Sports Fee).</small>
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
                    @php $selectedMode = old('payment_mode', $feeCollection?->payment_mode ?? 'cash'); @endphp
                    <select name="payment_mode" class="form-select" required>
                        @foreach(\App\Models\FeeCollection::paymentModeLabels() as $val => $lbl)
                            <option value="{{ $val }}" {{ $selectedMode === $val ? 'selected' : '' }}>{{ $lbl }}</option>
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
                           value="{{ old('collection_date', $feeCollection?->collection_date?->format('Y-m-d') ?? date('Y-m-d')) }}"
                           autocomplete="off" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Payment Reference
                    </label>
                    <input type="text" name="payment_reference"
                           class="form-control"
                           value="{{ old('payment_reference', $feeCollection?->payment_reference) }}"
                           placeholder="UPI ID, Cheque No, Txn ID...">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" class="form-control"
                              rows="2">{{ old('notes', $feeCollection?->notes) }}</textarea>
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
                    {{ $submitLabel }}
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const feeHeadsData = {{ \Illuminate\Support\Js::from($feeHeadsPayload) }};
const initialExtraItems = {{ \Illuminate\Support\Js::from($initialExtraItemsPayload) }};
const addBlankStarterRow = {{ $addBlankStarterRow ? 'true' : 'false' }};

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

    syncSelectAllCheckbox();
    updateTotal();
}

function syncSelectAllCheckbox() {
    const allChecks = document.querySelectorAll('.demand-check');
    const selectAll = document.getElementById('selectAll');
    if (selectAll && allChecks.length > 0) {
        selectAll.checked = Array.from(allChecks).every(cb => cb.checked);
    }
}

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
        if (Array.isArray(initialExtraItems) && initialExtraItems.length > 0) {
            initialExtraItems.forEach(item => addExtraItemRow(item));
        } else if (addBlankStarterRow) {
            addExtraItemRow();
        }
        syncSelectAllCheckbox();
        updateTotal();
    }
});
</script>
@endpush
