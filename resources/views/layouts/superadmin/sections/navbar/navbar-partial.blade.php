@php
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$superAdminUser = Auth::user();
$superAdminName = $superAdminUser?->name ?? 'Super Admin';
$superAdminEmail = $superAdminUser?->email;
$superAdminInitial = mb_strtoupper(mb_substr($superAdminName, 0, 1)) ?: 'S';
$superAdminPhotoUrl = $superAdminUser?->profile_photo_url ?? null;

$atRiskCount = 0;
try {
    $atRiskCount = \App\Models\Subscription::whereIn('status', ['grace_warning', 'grace_readonly', 'suspended'])
        ->distinct('tenant_id')
        ->count('tenant_id');
} catch (\Exception) {
}
@endphp

<!--  Brand demo (display only for navbar-full and hide on below xl) -->
@if (isset($navbarFull))
<div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4 ms-0">
  <a href="{{ route('superadmin.dashboard') }}" class="app-brand-link">
    <span class="app-brand-logo demo">@include('_partials.macros', ['size' => 36])</span>
    <span class="app-brand-text demo menu-text fw-bold">SaaS Master HQ</span>
  </a>

  <!-- Display menu close icon only for horizontal-menu with navbar-full -->
  @if (isset($menuHorizontal))
  <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none">
    <i class="icon-base ti tabler-x icon-sm d-flex align-items-center justify-content-center"></i>
  </a>
  @endif
</div>
@endif

<!-- ! Not required for layout-without-menu -->
@if (!isset($navbarHideToggle))
<div
  class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ? ' d-xl-none ' : '' }}">
  <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
    <i class="icon-base ti tabler-menu-2 icon-md"></i>
  </a>
</div>
@endif

<div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
  @if ($configData['hasCustomizer'] == true)
  <!-- Style Switcher -->
  <div class="navbar-nav align-items-center">
    <li class="nav-item dropdown me-2 me-xl-0">
      <a class="nav-link dropdown-toggle hide-arrow" id="nav-theme" href="javascript:void(0);"
        data-bs-toggle="dropdown">
        <i class="icon-base ti tabler-sun icon-md theme-icon-active"></i>
        <span class="d-none ms-2" id="nav-theme-text">Toggle theme</span>
      </a>
      <ul class="dropdown-menu dropdown-menu-start" aria-labelledby="nav-theme-text">
        <li>
          <button type="button" class="dropdown-item align-items-center active" data-bs-theme-value="light"
            aria-pressed="false">
            <span><i class="icon-base ti tabler-sun icon-22px me-3" data-icon="sun"></i>Light</span>
          </button>
        </li>
        <li>
          <button type="button" class="dropdown-item align-items-center" data-bs-theme-value="dark" aria-pressed="true">
            <span><i class="icon-base ti tabler-moon-stars icon-22px me-3" data-icon="moon-stars"></i>Dark</span>
          </button>
        </li>
        <li>
          <button type="button" class="dropdown-item align-items-center" data-bs-theme-value="system"
            aria-pressed="false">
            <span><i class="icon-base ti tabler-device-desktop-analytics icon-22px me-3"
                data-icon="device-desktop-analytics"></i>System</span>
          </button>
        </li>
      </ul>
    </li>
  </div>
  <!-- / Style Switcher-->
  @endif
  <ul class="navbar-nav flex-row align-items-center ms-auto">
    <!-- User -->
    <li class="nav-item navbar-dropdown dropdown-user dropdown">
      <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
        <x-avatar
          :src="$superAdminPhotoUrl"
          :name="$superAdminName"
          :initials="$superAdminInitial"
          status="online"
        />
      </a>
      <ul class="dropdown-menu dropdown-menu-end" style="min-width: 240px;">
        <li>
          <a class="dropdown-item mt-0"
            href="{{ Auth::check() ? route('superadmin.account.password.edit') : route('superadmin.login') }}">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-2">
                <x-avatar
                  :src="$superAdminPhotoUrl"
                  :name="$superAdminName"
                  :initials="$superAdminInitial"
                  status="online"
                />
              </div>
              <div class="flex-grow-1" style="min-width: 0;">
                <h6 class="mb-0 text-truncate">{{ $superAdminName }}</h6>
                <small class="text-body-secondary d-block text-truncate">
                  {{ $superAdminEmail ?? 'Super Admin' }}
                </small>
              </div>
            </div>
          </a>
        </li>
        <li>
          <div class="dropdown-divider my-1 mx-n2"></div>
        </li>
        @if (Auth::check())
        <li>
          <a class="dropdown-item {{ request()->routeIs('superadmin.account.password.*') ? 'active' : '' }}"
            href="{{ route('superadmin.account.password.edit') }}">
            <i class="icon-base ti tabler-key me-3 icon-md"></i>
            <span class="align-middle">Change Password</span>
          </a>
        </li>
        <li>
          <a class="dropdown-item {{ request()->routeIs('superadmin.subscriptions.*') ? 'active' : '' }}"
            href="{{ route('superadmin.subscriptions.index') }}">
            <span class="d-flex align-items-center align-middle">
              <i class="flex-shrink-0 icon-base ti tabler-file-dollar me-3 icon-md"></i>
              <span class="flex-grow-1 align-middle">Billing &amp; Subscriptions</span>
              @if ($atRiskCount > 0)
                <span class="flex-shrink-0 badge bg-danger d-flex align-items-center justify-content-center">{{ $atRiskCount }}</span>
              @endif
            </span>
          </a>
        </li>
        <li>
          <a class="dropdown-item {{ request()->routeIs('superadmin.settings.*') ? 'active' : '' }}"
            href="{{ route('superadmin.settings.index') }}">
            <i class="icon-base ti tabler-settings me-3 icon-md"></i>
            <span class="align-middle">Global Settings</span>
          </a>
        </li>
        <li>
          <div class="dropdown-divider my-1 mx-n2"></div>
        </li>
        <li>
          <form method="POST" action="{{ route('superadmin.logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger">
              <i class="icon-base ti tabler-logout icon-md me-3"></i>
              <span>Logout</span>
            </button>
          </form>
        </li>
        @else
        <li>
          <div class="d-grid px-2 pt-2 pb-1">
            <a class="btn btn-sm btn-danger d-flex"
              href="{{ Route::has('superadmin.login') ? route('superadmin.login') : url('superadmin/login') }}">
              <small class="align-middle">Login</small>
              <i class="icon-base ti tabler-login ms-2 icon-14px"></i>
            </a>
          </div>
        </li>
        @endif
      </ul>
    </li>
    <!--/ User -->
  </ul>
</div>
