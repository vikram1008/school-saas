@php
    $navLinks = [
        [
            'route' => 'tenant.inventory.dashboard',
            'active' => request()->routeIs('tenant.inventory.dashboard'),
            'icon' => 'chart-area-line',
            'label' => __('inventory.menu.dashboard'),
        ],
        [
            'route' => 'tenant.inventory.items.index',
            'active' => request()->routeIs('tenant.inventory.items.*'),
            'icon' => 'box',
            'label' => __('inventory.menu.items'),
        ],
        [
            'route' => 'tenant.inventory.purchase-orders.index',
            'active' => request()->routeIs('tenant.inventory.purchase-orders.*'),
            'icon' => 'file-invoice',
            'label' => __('inventory.menu.purchase_orders'),
        ],
        [
            'route' => 'tenant.inventory.grns.index',
            'active' => request()->routeIs('tenant.inventory.grns.*'),
            'icon' => 'truck-delivery',
            'label' => __('inventory.menu.grns'),
        ],
        [
            'route' => 'tenant.inventory.issues.index',
            'active' => request()->routeIs('tenant.inventory.issues.*'),
            'icon' => 'arrows-exchange',
            'label' => __('inventory.menu.issues'),
        ],
        [
            'route' => 'tenant.inventory.transfers.index',
            'active' => request()->routeIs('tenant.inventory.transfers.*'),
            'icon' => 'transfer',
            'label' => __('inventory.menu.transfers'),
        ],
        [
            'route' => 'tenant.inventory.adjustments.index',
            'active' => request()->routeIs('tenant.inventory.adjustments.*'),
            'icon' => 'adjustments',
            'label' => __('inventory.menu.adjustments'),
        ],
        [
            'route' => 'tenant.inventory.assets.index',
            'active' => request()->routeIs('tenant.inventory.assets.*'),
            'icon' => 'device-desktop',
            'label' => __('inventory.menu.assets'),
        ],
        [
            'route' => 'tenant.inventory.vendors.index',
            'active' => request()->routeIs('tenant.inventory.vendors.*'),
            'icon' => 'building-store',
            'label' => __('inventory.menu.vendors'),
        ],
        [
            'route' => 'tenant.inventory.stores.index',
            'active' => request()->routeIs('tenant.inventory.stores.*'),
            'icon' => 'building-warehouse',
            'label' => __('inventory.menu.stores'),
        ],
        [
            'route' => 'tenant.inventory.categories.index',
            'active' => request()->routeIs('tenant.inventory.categories.*'),
            'icon' => 'tags',
            'label' => __('inventory.menu.categories'),
        ],
        [
            'route' => 'tenant.inventory.reports.index',
            'active' => request()->routeIs('tenant.inventory.reports.*'),
            'icon' => 'report-analytics',
            'label' => __('inventory.menu.reports'),
        ],
    ];
@endphp

<div class="d-flex flex-wrap gap-2 mb-4 pb-1">
    @foreach($navLinks as $link)
        <a href="{{ route($link['route']) }}"
           class="btn btn-sm rounded-pill d-inline-flex align-items-center gap-1 {{ $link['active'] ? 'btn-primary shadow-sm' : 'btn-label-secondary' }}">
            <i class="ti tabler-{{ $link['icon'] }}" style="font-size: 0.95rem;"></i>
            <span>{{ $link['label'] }}</span>
        </a>
    @endforeach
</div>
