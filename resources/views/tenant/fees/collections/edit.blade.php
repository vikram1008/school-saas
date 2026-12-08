@extends('layouts.tenant')

@section('title', 'Edit Fee Receipt — ' . $feeCollection->receipt_number)

@php
    $oldDemandIds = old('demand_ids');
    $activeDemandIds = is_array($oldDemandIds)
        ? array_map('intval', $oldDemandIds)
        : $existingDemandItems->keys()->map(fn ($id) => (int) $id)->all();

    $activeDemandsInReceipt = $demands->whereIn('id', $activeDemandIds)->values();
    $otherPendingDemands = $demands->reject(fn ($d) => in_array((int) $d->id, $activeDemandIds, true))->values();

    $feeHeadsPayload = $feeHeads->map(fn ($h) => [
        'id' => $h->id,
        'name' => $h->name,
        'default_amount' => $headDefaultAmounts[$h->id] ?? null,
        'default_period' => $headDefaultPeriods[$h->id] ?? '',
    ])->values();

    $initialExtraItemsPayload = old('extra_items') !== null
        ? array_values((array) old('extra_items'))
        : array_values($existingExtraItems);
@endphp

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 55%, #818cf8 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.1); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}"
                       class="btn btn-icon rounded-circle flex-shrink-0"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3); color: #fff;">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.5rem;">
                            <i class="ti tabler-shield-lock" style="font-size:.85rem;"></i>
                            School Admin Only
                        </span>
                        <h4 class="mb-1" style="color:#fff; font-weight:700;">
                            Edit Fee Receipt — <span class="font-monospace">{{ $feeCollection->receipt_number }}</span>
                        </h4>
                        <p class="mb-0" style="color:rgba(255,255,255,.85);">
                            Update receipt items, amounts, payment mode, or collection date. Linked demand balances adjust automatically.
                        </p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    <a href="{{ route('tenant.fees.receipt', $feeCollection) }}"
                       target="_blank"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-printer me-1"></i> View Receipt
                    </a>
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
                                &nbsp;·&nbsp;
                                Original Total: <strong>₹{{ number_format($feeCollection->total_amount, 2) }}</strong>
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('tenant.students.show', $student) }}" class="btn btn-sm btn-outline-primary">
                            <i class="icon-base ti tabler-user me-1"></i> Student Profile
                        </a>
                        <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="icon-base ti tabler-file-text me-1"></i> Fee Ledger
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Payment Form --}}
        <div class="col-12">
            <form action="{{ route('tenant.fees.collections.update', $feeCollection) }}" method="POST" id="editPaymentForm">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    {{-- Left Column: Single Unified Receipt Items Table --}}
                    <div class="col-lg-8 d-flex flex-column gap-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h5 class="mb-0">
                                        <i class="icon-base ti tabler-receipt me-2 text-primary"></i>
                                        Receipt Items
                                    </h5>
                                    <small class="text-muted">Edit amounts, remove items, or add new fee items to this receipt.</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addEditExtraItemRow()">
                                    <i class="icon-base ti tabler-plus me-1"></i> Add Fee Item
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table mb-0 align-middle" id="receiptItemsTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="min-width: 220px;">Fee Head / Particulars</th>
                                                <th style="min-width: 145px;">Period / Note</th>
                                                <th class="text-end" style="width: 135px;">Amount (₹)</th>
                                                <th class="text-center" style="width: 52px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="receiptItemsBody">
                                            @foreach($activeDemandsInReceipt as $demand)
                                                @php
                                                    $existingItem = $existingDemandItems->get($demand->id);
                                                    $existingPaidHere = $existingItem ? round((float) $existingItem->amount_paid, 2) : 0.0;
                                                    $maxPayable = round((float) $demand->balance + $existingPaidHere, 2);
                                                    $inputVal = old(
                                                        "amounts.{$demand->id}",
                                                        $existingItem
                                                            ? number_format($existingPaidHere, 2, '.', '')
                                                            : number_format((float) $demand->balance, 2, '.', '')
                                                    );
                                                @endphp
                                                <tr class="demand-receipt-row" data-demand-id="{{ $demand->id }}">
                                                    <td>
                                                        <input type="hidden" name="demand_ids[]" value="{{ $demand->id }}">
                                                        <p class="fw-semibold mb-0 small text-dark">
                                                            {{ $demand->feeHead?->name ?? 'Fee' }}
                                                        </p>
                                                        @if($demand->feeHead?->name_hi)
                                                            <p class="text-muted mb-0" style="font-size: 11px;">
                                                                {{ $demand->feeHead->name_hi }}
                                                            </p>
                                                        @endif
                                                        <span class="badge bg-label-info mt-1" style="font-size: 10px;">
                                                            Linked Demand · Max ₹{{ number_format($maxPayable, 2) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="small text-dark">{{ $demand->period_label }}</span>
                                                    </td>
                                                    <td>
                                                        <input type="number"
                                                               name="amounts[{{ $demand->id }}]"
                                                               class="form-control form-control-sm text-end demand-receipt-amount"
                                                               min="0.01"
                                                               max="{{ $maxPayable }}"
                                                               step="0.01"
                                                               value="{{ $inputVal }}"
                                                               oninput="updateEditTotal()">
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button"
                                                                class="btn btn-sm btn-icon btn-outline-danger"
                                                                title="Remove from receipt"
                                                                onclick="removeDemandFromReceipt(this, {{ $demand->id }})">
                                                            <i class="icon-base ti tabler-x"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="table-light">
                                            <tr>
                                                <td colspan="2" class="text-end fw-semibold">
                                                    Updated Receipt Total:
                                                </td>
                                                <td class="text-end fw-bold text-success fs-6" id="receiptTableTotal">
                                                    ₹0.00
                                                </td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                                @if($otherPendingDemands->isNotEmpty())
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="button"
                                                class="btn btn-xs btn-outline-secondary"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#otherPendingDemandsBox"
                                                aria-expanded="false">
                                            <i class="icon-base ti tabler-file-invoice me-1"></i>
                                            Include Other Pending Demands ({{ $otherPendingDemands->count() }})
                                        </button>
                                        <div class="collapse mt-3" id="otherPendingDemandsBox">
                                            <div class="border rounded p-2 bg-light">
                                                @foreach($otherPendingDemands as $pendingDemand)
                                                    <div class="d-flex justify-content-between align-items-center py-1.5 px-2 {{ !$loop->last ? 'border-bottom' : '' }}"
                                                         id="pendingOptionRow_{{ $pendingDemand->id }}">
                                                        <div>
                                                            <span class="fw-semibold small text-dark">{{ $pendingDemand->feeHead?->name ?? 'Fee' }}</span>
                                                            <span class="text-muted small ms-1">({{ $pendingDemand->period_label }})</span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="small fw-semibold text-danger">₹{{ number_format($pendingDemand->balance, 2) }}</span>
                                                            <button type="button"
                                                                    class="btn btn-xs btn-outline-primary"
                                                                    onclick="addPendingDemandToReceipt({
                                                                        id: {{ $pendingDemand->id }},
                                                                        name: {{ \Illuminate\Support\Js::from($pendingDemand->feeHead?->name ?? 'Fee') }},
                                                                        name_hi: {{ \Illuminate\Support\Js::from($pendingDemand->feeHead?->name_hi ?? '') }},
                                                                        period: {{ \Illuminate\Support\Js::from($pendingDemand->period_label) }},
                                                                        balance: {{ round((float) $pendingDemand->balance, 2) }}
                                                                    })">
                                                                + Add
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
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
                                    @php $selectedMode = old('payment_mode', $feeCollection->payment_mode); @endphp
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
                                           value="{{ old('collection_date', $feeCollection->collection_date?->format('Y-m-d')) }}"
                                           autocomplete="off" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Payment Reference
                                    </label>
                                    <input type="text" name="payment_reference"
                                           class="form-control"
                                           value="{{ old('payment_reference', $feeCollection->payment_reference) }}"
                                           placeholder="UPI ID, Cheque No, Txn ID...">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Notes</label>
                                    <textarea name="notes" class="form-control"
                                              rows="2">{{ old('notes', $feeCollection->notes) }}</textarea>
                                </div>

                                <div class="border rounded p-3 bg-light mb-3">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Previous Total:</span>
                                        <span>₹{{ number_format($feeCollection->total_amount, 2) }}</span>
                                    </div>
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">Updated Total:</span>
                                        <span class="fw-bold text-success fs-5"
                                              id="totalAmountDisplay">₹0.00</span>
                                    </div>
                                </div>

                                <button type="submit"
                                        class="btn btn-success w-100 btn-lg"
                                        id="submitBtn" disabled>
                                    <i class="icon-base ti tabler-check me-2"></i>
                                    Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
@include('tenant.fees.collections._extra_items_script')
<script>
const editFeeHeadsData = {{ \Illuminate\Support\Js::from($feeHeadsPayload) }};
const editInitialExtraItems = {{ \Illuminate\Support\Js::from($initialExtraItemsPayload) }};

function addEditExtraItemRow(initial = null) {
    const tbody = document.getElementById('receiptItemsBody');
    if (!tbody) return;
    tbody.appendChild(window.FeeFormHelpers.createExtraItemRow(editFeeHeadsData, initial, updateEditTotal));
}

function removeDemandFromReceipt(button, demandId) {
    const row = button.closest('tr');
    if (row) {
        row.remove();
    }
    const pendingOption = document.getElementById(`pendingOptionRow_${demandId}`);
    if (pendingOption) {
        pendingOption.classList.remove('d-none');
    }
    updateEditTotal();
}

function addPendingDemandToReceipt(demand) {
    const tbody = document.getElementById('receiptItemsBody');
    if (!tbody || tbody.querySelector(`tr[data-demand-id="${demand.id}"]`)) {
        return;
    }

    const tr = document.createElement('tr');
    tr.className = 'demand-receipt-row';
    tr.dataset.demandId = demand.id;

    const escapeHtml = window.FeeFormHelpers.escapeHtml;
    const formattedMax = Number(demand.balance).toFixed(2);
    const hiHtml = demand.name_hi
        ? `<p class="text-muted mb-0" style="font-size: 11px;">${escapeHtml(demand.name_hi)}</p>`
        : '';

    tr.innerHTML = `
        <td>
            <input type="hidden" name="demand_ids[]" value="${demand.id}">
            <p class="fw-semibold mb-0 small text-dark">${escapeHtml(demand.name)}</p>
            ${hiHtml}
            <span class="badge bg-label-info mt-1" style="font-size: 10px;">
                Linked Demand · Max ₹${Number(demand.balance).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
            </span>
        </td>
        <td>
            <span class="small text-dark">${escapeHtml(demand.period)}</span>
        </td>
        <td>
            <input type="number"
                   name="amounts[${demand.id}]"
                   class="form-control form-control-sm text-end demand-receipt-amount"
                   min="0.01"
                   max="${formattedMax}"
                   step="0.01"
                   value="${formattedMax}">
        </td>
        <td class="text-center">
            <button type="button"
                    class="btn btn-sm btn-icon btn-outline-danger"
                    title="Remove from receipt"
                    onclick="removeDemandFromReceipt(this, ${demand.id})">
                <i class="icon-base ti tabler-x"></i>
            </button>
        </td>
    `;

    tr.querySelector('.demand-receipt-amount').addEventListener('input', updateEditTotal);
    tbody.appendChild(tr);

    const pendingOption = document.getElementById(`pendingOptionRow_${demand.id}`);
    if (pendingOption) {
        pendingOption.classList.add('d-none');
    }

    updateEditTotal();
}

function updateEditTotal() {
    let total = 0;

    document.querySelectorAll('.demand-receipt-amount').forEach((input) => {
        total += Math.max(0, parseFloat(input.value) || 0);
    });

    document.querySelectorAll('.extra-item-row').forEach((row) => {
        const amt = parseFloat(row.querySelector('.extra-amount-input')?.value) || 0;
        const headId = row.querySelector('.extra-head-id-input')?.value || '';
        const customName = (row.querySelector('.extra-name-input')?.value || '').trim();
        if (amt > 0 && (headId !== '' || customName !== '')) {
            total += amt;
        }
    });

    const fmt = window.FeeFormHelpers.formatInr(total);
    const tableTotal = document.getElementById('receiptTableTotal');
    if (tableTotal) tableTotal.textContent = fmt;

    const totalDisplay = document.getElementById('totalAmountDisplay');
    if (totalDisplay) totalDisplay.textContent = fmt;

    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) submitBtn.disabled = total <= 0;
}

document.addEventListener('DOMContentLoaded', function () {
    window.FeeFormHelpers.initDatePicker('#collectionDate');

    if (Array.isArray(editInitialExtraItems) && editInitialExtraItems.length > 0) {
        editInitialExtraItems.forEach(item => addEditExtraItemRow(item));
    }

    updateEditTotal();
});
</script>
@endpush
@endsection
