@php
  $tenantUser = auth('tenant')->user();
  $portalModule = null;
  if ($tenantUser?->isParent()) {
      $portalModule = 'parent_portal';
  } elseif ($tenantUser?->isStudent()) {
      $portalModule = 'student_portal';
  }
  $canReturnToDashboard = $tenantUser && ($portalModule === null || \App\Helpers\Helpers::hasModule($portalModule));
@endphp

@extends($tenantUser ? 'layouts.tenant' : 'layouts.blankLayout')

@section('title', 'Module Unavailable')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y d-flex align-items-center justify-content-center" style="min-height: 70vh;">
  <div class="card border-0 shadow-sm text-center" style="max-width: 520px; width: 100%; border-radius: 1rem;">
    <div class="card-body p-5">
      <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle bg-label-warning"
           style="width: 76px; height: 76px; font-size: 2rem;">
        <i class="icon-base ti tabler-lock-access text-warning"></i>
      </div>

      <span class="badge bg-label-warning rounded-pill px-3 py-1 mb-3">
        Module Access Restricted
      </span>

      <h4 class="fw-bold mb-2">{{ $moduleName }} is Not Enabled</h4>

      <p class="text-muted mb-4">
        This module is currently disabled for <strong>{{ $school->school_name }}</strong>.
        Please contact the platform Super Administrator if you need access enabled.
      </p>

      <div class="d-flex justify-content-center gap-2 flex-wrap">
        @if($canReturnToDashboard)
          <a href="{{ route($tenantUser->getDashboardRoute()) }}" class="btn btn-primary rounded-pill px-4">
            <i class="icon-base ti tabler-arrow-left me-1"></i> Back to Dashboard
          </a>
        @elseif($tenantUser)
          <form method="POST" action="{{ route('tenant.logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-danger rounded-pill px-4">
              <i class="icon-base ti tabler-logout me-1"></i> Sign Out
            </button>
          </form>
        @else
          <a href="{{ route('tenant.login') }}" class="btn btn-primary rounded-pill px-4">
            <i class="icon-base ti tabler-login me-1"></i> Go to Login
          </a>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
