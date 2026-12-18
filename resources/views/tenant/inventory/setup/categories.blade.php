@extends('layouts.tenant')

@section('title', __('inventory.hero.categories_title'))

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
@php $typeLabels = \App\Models\InventoryCategory::itemTypeLabels(); @endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        gradient="primary"
        :badge="__('inventory.hero.categories_badge')"
        badgeIcon="tags"
        :title="__('inventory.hero.categories_title')"
        :subtitle="__('inventory.hero.categories_subtitle')"
    >
        @if($canManage)
            <x-slot:actions>
                <button type="button" class="btn fw-semibold px-3 shadow-sm"
                        style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('inventory.actions.add_category') }}
                </button>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @include('tenant.inventory.partials._alerts')
    @include('tenant.inventory.partials._subnav')

    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-datatable pt-0">
            <table id="invCategoriesTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('inventory.table.code') }}</th>
                        <th>{{ __('inventory.forms.name') }}</th>
                        <th>{{ __('inventory.table.type') }}</th>
                        <th class="text-center">{{ __('inventory.table.items_count') }}</th>
                        <th class="text-center">{{ __('inventory.table.status') }}</th>
                        <th class="text-end">{{ __('inventory.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $cat)
                        <tr>
                            <td></td>
                            <td><span class="badge bg-label-secondary font-monospace">{{ $cat->code }}</span></td>
                            <td>
                                <div class="fw-semibold text-heading">{{ $cat->localized('name') }}</div>
                                @if($cat->description)<small class="text-muted">{{ $cat->description }}</small>@endif
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $cat->item_type === 'fixed_asset' ? 'info' : 'primary' }} rounded-pill">
                                    {{ $typeLabels[$cat->item_type] ?? $cat->item_type }}
                                </span>
                            </td>
                            <td class="text-center fw-semibold">{{ $cat->items_count }}</td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $cat->is_active ? 'success' : 'secondary' }} rounded-pill">
                                    {{ $cat->is_active ? __('inventory.labels.active') : __('inventory.labels.inactive') }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($canManage)
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-icon btn-label-primary rounded-pill js-edit-cat"
                                                data-bs-toggle="modal" data-bs-target="#editCategoryModal"
                                                data-cat='@json($cat)'
                                                data-action="{{ route('tenant.inventory.categories.update', $cat) }}">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('tenant.inventory.categories.destroy', $cat) }}"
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
    <x-modal id="createCategoryModal" :title="__('inventory.actions.add_category')">
        <form method="POST" action="{{ route('tenant.inventory.categories.store') }}" id="createCatForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label app-form-label">{{ __('inventory.forms.code') }} *</label>
                    <input type="text" name="code" class="form-control" value="{{ $nextCode }}" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label app-form-label">{{ __('inventory.forms.item_type') }} *</label>
                    <select name="item_type" class="form-select" required>
                        @foreach($typeLabels as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} *</label>
                    <input type="text" name="name" class="form-control" data-hindi-target="#createCatNameHi" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name_hi') }}</label>
                    <input type="text" name="name_hi" id="createCatNameHi" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.description') }}</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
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
            <button type="submit" form="createCatForm" class="btn btn-primary">{{ __('inventory.actions.save') }}</button>
        </x-slot:footer>
    </x-modal>

    <x-modal id="editCategoryModal" :title="__('inventory.actions.edit')">
        <form method="POST" action="" id="editCatForm">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label app-form-label">{{ __('inventory.forms.code') }} *</label>
                    <input type="text" name="code" id="editCatCode" class="form-control" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label app-form-label">{{ __('inventory.forms.item_type') }} *</label>
                    <select name="item_type" id="editCatType" class="form-select" required>
                        @foreach($typeLabels as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name') }} *</label>
                    <input type="text" name="name" id="editCatName" class="form-control" data-hindi-target="#editCatNameHi" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label app-form-label">{{ __('inventory.forms.name_hi') }}</label>
                    <input type="text" name="name_hi" id="editCatNameHi" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label app-form-label">{{ __('inventory.forms.description') }}</label>
                    <textarea name="description" id="editCatDesc" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editCatActive" value="1">
                        <label class="form-check-label">{{ __('inventory.forms.is_active') }}</label>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('inventory.actions.cancel') }}</button>
            <button type="submit" form="editCatForm" class="btn btn-primary">{{ __('inventory.actions.update') }}</button>
        </x-slot:footer>
    </x-modal>
@endif
@endsection

@section('page-script')
@include('tenant.inventory.partials._datatable-init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initInventoryDataTable('#invCategoriesTable', {
        title: @json(__('inventory.menu.categories')),
        count: {{ $categories->count() }},
        order: [[2, 'asc']],
        columnDefs: [{ targets: 6, orderable: false, searchable: false }],
    });

    document.querySelectorAll('.js-edit-cat').forEach((btn) => {
        btn.addEventListener('click', () => {
            const c = JSON.parse(btn.dataset.cat || '{}');
            document.getElementById('editCatForm').action = btn.dataset.action;
            document.getElementById('editCatCode').value = c.code || '';
            document.getElementById('editCatType').value = c.item_type || 'consumable';
            document.getElementById('editCatName').value = c.name || '';
            document.getElementById('editCatNameHi').value = c.name_hi || '';
            document.getElementById('editCatDesc').value = c.description || '';
            document.getElementById('editCatActive').checked = Boolean(c.is_active);
        });
    });
});
</script>
@endsection
