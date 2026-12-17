@extends('layouts.tenant')

@section('title', __('inventory.hero.vendors_title'))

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
        :badge="__('inventory.hero.vendors_badge')"
        badgeIcon="building-store"
        :title="__('inventory.hero.vendors_title')"
        :subtitle="__('inventory.hero.vendors_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createVendorModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_vendor') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-datatable pt-0">
            <table id="invVendorsTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('inventory.table.code') }}</th>
                        <th>{{ __('inventory.table.vendor') }}</th>
                        <th>{{ __('inventory.table.contact') }}</th>
                        <th>{{ __('inventory.table.gst_pan') }}</th>
                        <th class="text-center">PO / GRN</th>
                        <th class="text-end">{{ __('inventory.table.spend') }}</th>
                        <th class="text-center">{{ __('inventory.table.status') }}</th>
                        <th class="text-end">{{ __('inventory.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vendors as $vnd)
                        <tr>
                            <td></td>
                            <td><span class="badge bg-label-secondary font-monospace">{{ $vnd->code }}</span></td>
                            <td>
                                <div class="fw-semibold text-heading">{{ $vnd->name }}</div>
                                @if($vnd->payment_terms)<small class="text-muted">{{ $vnd->payment_terms }}</small>@endif
                            </td>
                            <td>
                                <div>{{ $vnd->contact_person ?: '—' }}</div>
                                <small class="text-muted">{{ $vnd->phone }} {{ $vnd->email ? '· ' . $vnd->email : '' }}</small>
                            </td>
                            <td>
                                <div class="small font-monospace">{{ $vnd->gst_number ?: '—' }}</div>
                                @if($vnd->pan_number)<small class="text-muted font-monospace">PAN: {{ $vnd->pan_number }}</small>@endif
                            </td>
                            <td class="text-center">{{ $vnd->purchase_orders_count }} / {{ $vnd->goods_receipts_count }}</td>
                            <td class="text-end fw-semibold tabular-nums">{{ $currency }}{{ number_format((float) ($vnd->goods_receipts_sum_total_amount ?? 0), 2) }}</td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $vnd->is_active ? 'success' : 'secondary' }} rounded-pill">
                                    {{ $vnd->is_active ? __('inventory.labels.active') : __('inventory.labels.inactive') }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($canManage)
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-icon btn-label-primary rounded-pill js-edit-vendor"
                                                data-bs-toggle="modal" data-bs-target="#editVendorModal"
                                                data-vendor='@json($vnd)'
                                                data-action="{{ route('tenant.inventory.vendors.update', $vnd) }}">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('tenant.inventory.vendors.destroy', $vnd) }}"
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
    <x-modal id="createVendorModal" :title="__('inventory.actions.add_vendor')" size="lg">
        <form method="POST" action="{{ route('tenant.inventory.vendors.store') }}" id="createVendorForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.code') }} *</label>
                    <input type="text" name="code" class="form-control" value="{{ $nextCode }}" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.contact_person') }}</label>
                    <input type="text" name="contact_person" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.phone') }}</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.email') }}</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.gst_number') }}</label>
                    <input type="text" name="gst_number" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.pan_number') }}</label>
                    <input type="text" name="pan_number" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.payment_terms') }}</label>
                    <input type="text" name="payment_terms" class="form-control" placeholder="e.g. Net 30 Days">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.address') }}</label>
                    <textarea name="address" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="createVendorForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="editVendorModal" :title="__('inventory.actions.edit')" size="lg">
        <form method="POST" action="" id="editVendorForm">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.code') }} *</label>
                    <input type="text" name="code" id="editVndCode" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} *</label>
                    <input type="text" name="name" id="editVndName" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.contact_person') }}</label>
                    <input type="text" name="contact_person" id="editVndContact" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.phone') }}</label>
                    <input type="text" name="phone" id="editVndPhone" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.email') }}</label>
                    <input type="email" name="email" id="editVndEmail" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.gst_number') }}</label>
                    <input type="text" name="gst_number" id="editVndGst" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.pan_number') }}</label>
                    <input type="text" name="pan_number" id="editVndPan" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label app-form-label">{{ __('inventory.forms.payment_terms') }}</label>
                    <input type="text" name="payment_terms" id="editVndTerms" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.address') }}</label>
                    <textarea name="address" id="editVndAddress" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editVndActive" value="1">
                        <label class="form-check-label">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="editVendorForm" class="btn btn-primary">{{ __('inventory.actions.update') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invVendorsTable', {
        title: @json(__('inventory.menu.vendors')),
        count: {{ $vendors->count() }},
        order: [[2, 'asc']],
        columnDefs: [{ targets: 8, orderable: false, searchable: false }],
    });

    document.querySelectorAll('.js-edit-vendor').forEach((btn) => {
        btn.addEventListener('click', () => {
            const v = JSON.parse(btn.dataset.vendor || '{}');
            document.getElementById('editVendorForm').action = btn.dataset.action;
            document.getElementById('editVndCode').value = v.code || '';
            document.getElementById('editVndName').value = v.name || '';
            document.getElementById('editVndContact').value = v.contact_person || '';
            document.getElementById('editVndPhone').value = v.phone || '';
            document.getElementById('editVndEmail').value = v.email || '';
            document.getElementById('editVndGst').value = v.gst_number || '';
            document.getElementById('editVndPan').value = v.pan_number || '';
            document.getElementById('editVndTerms').value = v.payment_terms || '';
            document.getElementById('editVndAddress').value = v.address || '';
            document.getElementById('editVndActive').checked = Boolean(v.is_active);
        });
    });
});
</script>
@endsection
