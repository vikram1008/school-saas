@extends('layouts.tenant')

@section('title', __('inventory.hero.stores_title'))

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
@php $currency = \App\Helpers\Helpers::currencySymbol(); @endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="primary"
        :badge="__('inventory.hero.stores_badge')"
        badgeIcon="building-warehouse"
        :title="__('inventory.hero.stores_title')"
        :subtitle="__('inventory.hero.stores_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createStoreModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_store') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-datatable pt-0">
            <table id="invStoresTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('inventory.table.code') }}</th>
                        <th>{{ __('inventory.table.store') }}</th>
                        <th>{{ __('inventory.table.location') }}</th>
                        <th>{{ __('inventory.table.custodian') }}</th>
                        <th class="text-center">{{ __('inventory.table.items_count') }}</th>
                        <th class="text-end">{{ __('inventory.table.valuation') }}</th>
                        <th class="text-center">{{ __('inventory.table.status') }}</th>
                        <th class="text-end">{{ __('inventory.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stores as $store)
                        <tr>
                            <td></td>
                            <td><span class="badge bg-label-secondary font-monospace">{{ $store->code }}</span></td>
                            <td>
                                <div class="fw-semibold text-heading">
                                    {{ $store->localized('name') }}
                                    @if($store->is_default)
                                        <span class="badge bg-label-primary ms-1">{{ __('inventory.labels.default_badge') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $store->location ?: '—' }}</td>
                            <td>{{ $store->inChargeStaff?->full_name ?? '—' }}</td>
                            <td class="text-center">{{ $store->active_sku_count }}</td>
                            <td class="text-end fw-semibold tabular-nums">{{ $currency }}{{ number_format((float) ($storeValues[$store->id] ?? 0), 2) }}</td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $store->is_active ? 'success' : 'secondary' }} rounded-pill">
                                    {{ $store->is_active ? __('inventory.labels.active') : __('inventory.labels.inactive') }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($canManage)
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-icon btn-label-primary rounded-pill js-edit-store"
                                                data-bs-toggle="modal" data-bs-target="#editStoreModal"
                                                data-store='@json($store)'
                                                data-action="{{ route('tenant.inventory.stores.update', $store) }}">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('tenant.inventory.stores.destroy', $store) }}"
                                              onsubmit="return confirm('{{ __('inventory.messages.confirm_delete') }}');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger rounded-pill">
                                                <i class="ti tabler-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canManage)
    <x-modal id="createStoreModal" :title="__('inventory.actions.add_store')">
        <form method="POST" action="{{ route('tenant.inventory.stores.store') }}" id="createStoreForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label app-form-label">{{ __('inventory.forms.code') }} *</label>
                    <input type="text" name="code" class="form-control" value="{{ $nextCode }}" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label app-form-label">{{ __('inventory.forms.in_charge') }}</label>
                    <select name="in_charge_staff_id" class="form-select">
                        <option value="">—</option>
                        @foreach($staffList as $stf)
                            <option value="{{ $stf->id }}">{{ $stf->full_name }} ({{ $stf->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} *</label>
                    <input type="text" name="name" class="form-control" data-hindi-target="#createStoreNameHi" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name_hi') }}</label>
                    <input type="text" name="name_hi" id="createStoreNameHi" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.location') }}</label>
                    <input type="text" name="location" class="form-control" placeholder="e.g. Ground Floor, Block A">
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_default" value="1">
                        <label class="form-check-label">{{ __('inventory.forms.is_default') }}</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createStoreForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="editStoreModal" :title="__('inventory.actions.edit')">
        <form method="POST" action="" id="editStoreForm">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label app-form-label">{{ __('inventory.forms.code') }} *</label>
                    <input type="text" name="code" id="editStoreCode" class="form-control" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label app-form-label">{{ __('inventory.forms.in_charge') }}</label>
                    <select name="in_charge_staff_id" id="editStoreStaff" class="form-select">
                        <option value="">—</option>
                        @foreach($staffList as $stf)
                            <option value="{{ $stf->id }}">{{ $stf->full_name }} ({{ $stf->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} *</label>
                    <input type="text" name="name" id="editStoreName" class="form-control" data-hindi-target="#editStoreNameHi" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name_hi') }}</label>
                    <input type="text" name="name_hi" id="editStoreNameHi" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.location') }}</label>
                    <input type="text" name="location" id="editStoreLocation" class="form-control">
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_default" id="editStoreDefault" value="1">
                        <label class="form-check-label">{{ __('inventory.forms.is_default') }}</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editStoreActive" value="1">
                        <label class="form-check-label">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="editStoreForm" class="btn btn-primary">{{ __('inventory.actions.update') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invStoresTable', {
        title: @json(__('inventory.menu.stores')),
        count: {{ $stores->count() }},
        order: [[2, 'asc']],
        columnDefs: [{ targets: 8, orderable: false, searchable: false }],
    });

    document.querySelectorAll('.js-edit-store').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = JSON.parse(btn.dataset.store || '{}');
            document.getElementById('editStoreForm').action = btn.dataset.action;
            document.getElementById('editStoreCode').value = s.code || '';
            document.getElementById('editStoreName').value = s.name || '';
            document.getElementById('editStoreNameHi').value = s.name_hi || '';
            document.getElementById('editStoreLocation').value = s.location || '';
            document.getElementById('editStoreStaff').value = s.in_charge_staff_id || '';
            document.getElementById('editStoreDefault').checked = Boolean(s.is_default);
            document.getElementById('editStoreActive').checked = Boolean(s.is_active);
        });
    });
});
</script>
@endsection
