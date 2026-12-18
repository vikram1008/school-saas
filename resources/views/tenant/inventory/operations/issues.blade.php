@extends('layouts.tenant')

@section('title', __('inventory.hero.issues_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/select2/select2.js',
    ])
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $issueTypeLabels = [
        'consumed' => __('inventory.issue_types.consumed'),
        'returnable' => __('inventory.issue_types.returnable'),
    ];
    $recipientTypeLabels = [
        'staff' => __('inventory.recipient_types.staff'),
        'department' => __('inventory.recipient_types.department'),
        'class' => __('inventory.recipient_types.class'),
        'other' => __('inventory.recipient_types.other'),
    ];
@endphp

<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="warning"
        :badge="__('inventory.hero.issues_badge')"
        badgeIcon="arrows-exchange"
        :title="__('inventory.hero.issues_title')"
        :subtitle="__('inventory.hero.issues_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #b45309; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createIssueModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.issue_stock') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    {{-- Filter Bar --}}
    <x-card bordered class="mb-4">
        <form method="GET" action="{{ route('tenant.inventory.issues.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label app-form-label">{{ __('inventory.forms.issue_type') }}</label>
                <select name="issue_type" class="form-select">
                    <option value="">{{ __('inventory.filters.all_types') }}</option>
                    @foreach($issueTypeLabels as $key => $label)
                        <option value="{{ $key }}" {{ $filters['issue_type'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label app-form-label">{{ __('inventory.forms.status') }}</label>
                <select name="status" class="form-select">
                    <option value="">{{ __('inventory.filters.all_health') }}</option>
                    @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                    <option value="overdue" {{ $filters['status'] === 'overdue' ? 'selected' : '' }}>{{ __('inventory.issue_statuses.overdue') }}</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">{{ __('inventory.filters.apply') }}</button>
                <a href="{{ route('tenant.inventory.issues.index') }}" class="btn btn-outline-secondary">
                    <i class="ti tabler-refresh"></i>
                </a>
            </div>
        </form>
    </x-card>

    {{-- Issues DataTable --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        @if($issues->isEmpty())
            <div class="card-body">
                <x-empty-state icon="arrows-exchange" color="warning" compact :title="__('inventory.messages.empty_issues')" />
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="invIssuesTable" class="datatables-basic table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('inventory.table.issue_number') }}</th>
                            <th>{{ __('inventory.table.issue_date') }}</th>
                            <th>{{ __('inventory.table.store') }}</th>
                            <th>{{ __('inventory.table.recipient') }}</th>
                            <th>{{ __('inventory.table.type') }}</th>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th class="text-end">{{ __('inventory.table.pending_return') }}</th>
                            <th class="text-center">{{ __('inventory.table.status') }}</th>
                            <th class="text-end">{{ __('inventory.table.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($issues as $issue)
                            @php
                                $pendingTotal = round((float) $issue->items->sum(fn ($li): float => $li->pendingReturnQty()), 2);
                                $issueItemsPayload = $issue->items->map(fn ($li): array => [
                                    'id' => $li->id,
                                    'name' => $li->item?->localized('name') ?? '—',
                                    'unit' => $li->item?->unit ?? '',
                                    'qty' => (float) $li->quantity,
                                    'pending' => $li->pendingReturnQty(),
                                ])->values();
                            @endphp
                            <tr>
                                <td></td>
                                <td class="fw-semibold font-monospace">{{ $issue->issue_number }}</td>
                                <td>
                                    <div>{{ $issue->issue_date?->format('d M Y') }}</div>
                                    @if($issue->expected_return_date)
                                        <small class="text-{{ $issue->isOverdue() ? 'danger fw-semibold' : 'muted' }}">
                                            Due: {{ $issue->expected_return_date->format('d M Y') }}
                                        </small>
                                    @endif
                                </td>
                                <td>{{ $issue->store?->localized('name') ?? '—' }}</td>
                                <td>
                                    <div class="fw-semibold text-heading">{{ $issue->recipientDisplayName() }}</div>
                                    @if($issue->purpose)<small class="text-muted">{{ $issue->purpose }}</small>@endif
                                </td>
                                <td>
                                    <span class="badge bg-label-{{ $issue->isReturnable() ? 'warning' : 'info' }} rounded-pill">
                                        {{ $issueTypeLabels[$issue->issue_type] ?? $issue->issue_type }}
                                    </span>
                                </td>
                                <td>
                                    <div class="small">
                                        {{ $issue->items->map(fn($li) => ($li->item?->localized('name') ?? 'Item') . ' × ' . (float)$li->quantity)->implode(', ') }}
                                    </div>
                                </td>
                                <td class="text-end tabular-nums fw-semibold">
                                    {{ $issue->isReturnable() ? number_format($pendingTotal, 2) : '—' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $issue->statusBadgeColor() }} rounded-pill">
                                        {{ $issue->isOverdue() ? __('inventory.issue_statuses.overdue') : ($statusLabels[$issue->status] ?? $issue->status) }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        @if($canManage && $issue->isReturnable() && $pendingTotal > 0)
                                            <button type="button"
                                                    class="btn btn-sm btn-label-success rounded-pill px-3 js-return-issue"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#returnIssueModal"
                                                    data-number="{{ $issue->issue_number }}"
                                                    data-action="{{ route('tenant.inventory.issues.return', $issue) }}"
                                                    data-items='@json($issueItemsPayload)'>
                                                <i class="ti tabler-corner-down-left me-1"></i> {{ __('inventory.actions.record_return') }}
                                            </button>
                                        @endif
                                        <a href="{{ route('tenant.inventory.issues.print', $issue) }}" target="_blank"
                                           class="btn btn-sm btn-icon btn-label-secondary rounded-pill" title="{{ __('inventory.actions.print_slip') }}">
                                            <i class="ti tabler-printer"></i>
                                        </a>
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

@if($canManage)
    {{-- Issue Stock Modal --}}
    <x-modal id="createIssueModal" :title="__('inventory.actions.issue_stock')" size="xl">
        <form method="POST" action="{{ route('tenant.inventory.issues.store') }}" id="createIssueForm">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.store') }} *</label>
                    <select name="store_id" id="issueStoreSelect" class="form-select" required>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ $st->is_default ? 'selected' : '' }}>{{ $st->localized('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.issue_type') }} *</label>
                    <select name="issue_type" id="issueTypeSelect" class="form-select" required>
                        @foreach($issueTypeLabels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <x-date-picker name="issue_date" id="issueDateInput" :label="__('inventory.forms.issue_date')" :defaultToday="true" required />
                </div>

                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.recipient_type') }} *</label>
                    <select name="recipient_type" id="issueRecipientType" class="form-select" required>
                        @foreach($recipientTypeLabels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 recipient-group" data-recipient="staff">
                    <label class="form-label app-form-label">{{ __('inventory.forms.staff') }} *</label>
                    <select name="staff_id" id="issueStaffSelect" class="form-select">
                        <option value="">{{ __('inventory.labels.select_staff') }}</option>
                        @foreach($staffList as $stf)
                            <option value="{{ $stf->id }}">{{ $stf->full_name }} ({{ $stf->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 recipient-group d-none" data-recipient="class">
                    <label class="form-label app-form-label">{{ __('inventory.forms.class') }} *</label>
                    <select name="class_id" id="issueClassSelect" class="form-select">
                        <option value="">{{ __('inventory.labels.select_class') }}</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 recipient-group d-none" data-recipient="department">
                    <label class="form-label app-form-label">{{ __('inventory.forms.department_name') }} *</label>
                    <input type="text" name="department_name" class="form-control" placeholder="e.g. Chemistry Lab">
                </div>
                <div class="col-md-4 recipient-group d-none" data-recipient="other">
                    <label class="form-label app-form-label">{{ __('inventory.forms.recipient_name') }} *</label>
                    <input type="text" name="recipient_name" class="form-control">
                </div>

                <div class="col-md-4 d-none" id="expectedReturnCol">
                    <x-date-picker name="expected_return_date" id="issueReturnDate" :label="__('inventory.forms.expected_return_date')" />
                </div>

                <div class="col-md-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.purpose') }}</label>
                    <input type="text" name="purpose" class="form-control" placeholder="e.g. Annual science exhibition or classroom stationery">
                </div>
            </div>

            <div class="table-responsive border rounded-3 mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 55%;">{{ __('inventory.forms.item') }}</th>
                            <th style="width: 20%;">{{ __('inventory.labels.available_stock') }}</th>
                            <th style="width: 20%;">{{ __('inventory.forms.quantity') }}</th>
                            <th style="width: 5%;"></th>
                        </tr>
                    </thead>
                    <tbody id="issueLinesBody"></tbody>
                </table>
            </div>

            <div class="mb-3">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addIssueLineBtn">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_line') }}
                </button>
            </div>

            <div>
                <label class="form-label app-form-label">{{ __('inventory.forms.notes') }}</label>
                <textarea name="notes" rows="2" class="form-control"></textarea>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createIssueForm" class="btn btn-primary">{{ __('inventory.actions.issue_stock') }}</button>
        </x-slot:footer>
    </x-modal>

    {{-- Record Return Modal --}}
    <x-modal id="returnIssueModal" :title="__('inventory.actions.record_return')" size="lg">
        <form method="POST" action="" id="returnIssueForm">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.table.issue_number') }}</label>
                    <input type="text" id="returnIssueNumber" class="form-control font-monospace" readonly>
                </div>
                <div class="col-md-6">
                    <x-date-picker name="return_date" id="returnActualDate" :label="__('inventory.forms.return_date')" :defaultToday="true" required />
                </div>
            </div>

            <div class="table-responsive border rounded-3">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('inventory.table.item') }}</th>
                            <th class="text-center">{{ __('inventory.table.pending_qty') }}</th>
                            <th style="width: 110px;">{{ __('inventory.forms.returned_qty') }}</th>
                            <th style="width: 100px;">{{ __('inventory.forms.damaged_qty') }}</th>
                            <th style="width: 100px;">{{ __('inventory.forms.lost_qty') }}</th>
                        </tr>
                    </thead>
                    <tbody id="returnLinesBody"></tbody>
                </table>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="returnIssueForm" class="btn btn-success">{{ __('inventory.actions.record_return') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
@php
    $issueCatalogPayload = $items->map(fn ($i) => [
        'id' => $i->id,
        'label' => $i->sku . ' — ' . $i->localized('name') . ' (' . $i->unit . ')',
        'unit' => $i->unit,
    ])->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invIssuesTable', {
        title: @json(__('inventory.menu.issues')),
        count: {{ $issues->count() }},
        ordering: false,
        columnDefs: [{ targets: 9, orderable: false, searchable: false }],
    });

    const stockLookupUrl = @json(route('tenant.inventory.store-stock-lookup'));
    const items = @json($issueCatalogPayload);
    let storeStocks = {};
    let lineIdx = 0;

    const issueTypeSelect = document.getElementById('issueTypeSelect');
    const expectedReturnCol = document.getElementById('expectedReturnCol');
    const recipientType = document.getElementById('issueRecipientType');
    const issueStoreSelect = document.getElementById('issueStoreSelect');
    const linesBody = document.getElementById('issueLinesBody');

    function syncIssueType() {
        expectedReturnCol?.classList.toggle('d-none', issueTypeSelect?.value !== 'returnable');
    }
    function syncRecipient() {
        const val = recipientType?.value || 'staff';
        document.querySelectorAll('.recipient-group').forEach((grp) => {
            grp.classList.toggle('d-none', grp.dataset.recipient !== val);
        });
    }

    function refreshRowAvailability() {
        linesBody?.querySelectorAll('tr').forEach((tr) => {
            const sel = tr.querySelector('.issue-item');
            const badge = tr.querySelector('.issue-avail');
            const itemId = sel?.value;
            if (!badge) return;
            if (!itemId) {
                badge.textContent = '—';
                return;
            }
            const info = storeStocks[itemId];
            const qty = info ? Number(info.qty) : 0;
            badge.textContent = qty.toFixed(2);
            badge.className = 'badge rounded-pill issue-avail bg-label-' + (qty > 0 ? 'success' : 'danger');
        });
    }

    function loadStoreStocks() {
        const storeId = issueStoreSelect?.value;
        if (!storeId) return;
        fetch(stockLookupUrl + '?store_id=' + encodeURIComponent(storeId))
            .then(r => r.json())
            .then(data => {
                storeStocks = data.stocks || {};
                refreshRowAvailability();
            });
    }

    function addIssueLine() {
        if (!linesBody) return;
        const idx = lineIdx++;
        const opts = items.map(i => `<option value="${i.id}">${i.label}</option>`).join('');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="items[${idx}][item_id]" class="form-select form-select-sm issue-item" required><option value="">{{ __('inventory.labels.select_item') }}</option>${opts}</select></td>
            <td><span class="badge bg-label-secondary rounded-pill issue-avail">—</span></td>
            <td><input type="number" step="0.01" min="0.01" name="items[${idx}][quantity]" class="form-control form-control-sm" value="1" required></td>
            <td><button type="button" class="btn btn-xs btn-icon btn-label-danger issue-remove"><i class="ti tabler-x"></i></button></td>
        `;
        linesBody.appendChild(tr);
        tr.querySelector('.issue-item').addEventListener('change', refreshRowAvailability);
        tr.querySelector('.issue-remove').addEventListener('click', () => tr.remove());
        refreshRowAvailability();
    }

    issueTypeSelect?.addEventListener('change', syncIssueType);
    recipientType?.addEventListener('change', syncRecipient);
    issueStoreSelect?.addEventListener('change', loadStoreStocks);
    document.getElementById('addIssueLineBtn')?.addEventListener('click', addIssueLine);

    syncIssueType();
    syncRecipient();
    if (linesBody && linesBody.children.length === 0) addIssueLine();
    loadStoreStocks();

    document.querySelectorAll('.js-return-issue').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('returnIssueForm').action = btn.dataset.action;
            document.getElementById('returnIssueNumber').value = btn.dataset.number || '';
            const itemsList = JSON.parse(btn.dataset.items || '[]');
            const rBody = document.getElementById('returnLinesBody');
            rBody.innerHTML = itemsList.map((it) => `
                <tr>
                    <td>
                        <div class="fw-semibold small">${it.name}</div>
                        <small class="text-muted">${it.unit}</small>
                    </td>
                    <td class="text-center fw-bold">${it.pending}</td>
                    <td><input type="number" step="0.01" min="0" max="${it.pending}" name="items[${it.id}][returned_qty]" class="form-control form-control-sm" value="${it.pending}"></td>
                    <td><input type="number" step="0.01" min="0" max="${it.pending}" name="items[${it.id}][damaged_qty]" class="form-control form-control-sm" value="0"></td>
                    <td><input type="number" step="0.01" min="0" max="${it.pending}" name="items[${it.id}][lost_qty]" class="form-control form-control-sm" value="0"></td>
                </tr>
            `).join('');
        });
    });
});
</script>
@endsection
