@php
    $navItems = [
        ['route' => 'tenant.transport.dashboard', 'active' => 'tenant.transport.dashboard', 'icon' => 'tabler-layout-dashboard', 'label' => __('transport.menu.dashboard')],
        ['route' => 'tenant.transport.vehicles', 'active' => 'tenant.transport.vehicles*', 'icon' => 'tabler-bus', 'label' => __('transport.menu.vehicles')],
        ['route' => 'tenant.transport.staff', 'active' => 'tenant.transport.staff*', 'icon' => 'tabler-steering-wheel', 'label' => __('transport.menu.staff')],
        ['route' => 'tenant.transport.routes', 'active' => 'tenant.transport.routes*', 'icon' => 'tabler-route', 'label' => __('transport.menu.routes')],
        ['route' => 'tenant.transport.allocations', 'active' => 'tenant.transport.allocations*', 'icon' => 'tabler-users-group', 'label' => __('transport.menu.allocations')],
        ['route' => 'tenant.transport.logs', 'active' => 'tenant.transport.logs*', 'icon' => 'tabler-gas-station', 'label' => __('transport.menu.logs')],
        ['route' => 'tenant.transport.reports.index', 'active' => 'tenant.transport.reports.*', 'icon' => 'tabler-chart-bar', 'label' => __('transport.menu.reports')],
    ];
@endphp

<style>
    .card-datatable .dt-container .dt-length,
    .card-datatable .dt-container .dt-search {
        margin-block: 0.45rem !important;
    }

    .card-datatable .dt-container .dt-length select.form-select {
        min-width: 4.75rem;
        margin-inline: 0.45rem;
        padding-inline-end: 2rem;
    }

    .card-datatable .dt-container table.dataTable thead th:first-child,
    .card-datatable .dt-container table.dataTable tbody td:first-child {
        padding-inline-start: 1.25rem !important;
    }

    .card-datatable .dt-container table.dataTable thead th:last-child,
    .card-datatable .dt-container table.dataTable tbody td:last-child {
        padding-inline-end: 1.25rem !important;
    }

    .card-datatable .dt-container .dt-layout-full {
        padding-inline: 0 !important;
    }

    @media (max-width: 575.98px) {
        .card-datatable .dt-search,
        .card-datatable .dt-search label {
            width: 100%;
        }

        .card-datatable .dt-search label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-datatable .dt-search .form-control {
            flex: 1 1 auto;
            min-width: 0;
            margin-inline-start: 0 !important;
        }
    }
</style>

<div class="card app-card mb-4 border">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach($navItems as $item)
                @php $isActive = request()->routeIs($item['active']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="btn btn-sm rounded-pill d-inline-flex align-items-center gap-1 {{ $isActive ? 'btn-primary shadow-sm' : 'btn-label-secondary' }}">
                    <i class="ti {{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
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
