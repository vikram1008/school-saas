<li class="menu-item {{ request()->routeIs('tenant.inventory.*') ? 'active open' : '' }}">
  <a href="javascript:void(0);" class="menu-link menu-toggle">
    <i class="menu-icon icon-base ti tabler-packages"></i>
    <div>{{ __('inventory.menu.title') }}</div>
  </a>
  <ul class="menu-sub">
    <li class="menu-item {{ request()->routeIs('tenant.inventory.dashboard') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.dashboard') }}" class="menu-link">
        <div>{{ __('inventory.menu.dashboard') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.items.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.items.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.items') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.purchase-orders.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.purchase-orders.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.purchase_orders') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.grns.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.grns.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.grns') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.issues.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.issues.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.issues') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.transfers.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.transfers.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.transfers') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.adjustments.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.adjustments.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.adjustments') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.assets.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.assets.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.assets') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.vendors.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.vendors.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.vendors') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.stores.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.stores.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.stores') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.categories.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.categories.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.categories') }}</div>
      </a>
    </li>
    <li class="menu-item {{ request()->routeIs('tenant.inventory.reports.*') ? 'active' : '' }}">
      <a href="{{ route('tenant.inventory.reports.index') }}" class="menu-link">
        <div>{{ __('inventory.menu.reports') }}</div>
      </a>
    </li>
  </ul>
</li>
