@php
  use App\Support\LocaleManager;

  $customizerHidden = 'customizer-hide';
  $configData = Helper::appClasses();
  // $schoolSettings is the Tenant model, injected by AppServiceProvider — safe and no extra DB query.
  $loginSettings = $schoolSettings ?? tenant();
  $displaySchoolName = LocaleManager::localizedValue($loginSettings, 'school_name', __('auth.school_fallback'));
  $portalAvailability = $portalAvailability ?? [
      \App\Models\TenantUser::PORTAL_PARENT => ! $loginSettings || $loginSettings->hasModule('parent_portal'),
      \App\Models\TenantUser::PORTAL_STUDENT => ! $loginSettings || $loginSettings->hasModule('student_portal'),
  ];
  $requestedPortal = (string) (old('portal') ?? request()->query('portal', \App\Models\TenantUser::PORTAL_PARENT));
  $activePortal = $activePortal ?? (
      array_key_exists($requestedPortal, $portalAvailability) && $portalAvailability[$requestedPortal]
          ? $requestedPortal
          : ($portalAvailability[\App\Models\TenantUser::PORTAL_PARENT]
              ? \App\Models\TenantUser::PORTAL_PARENT
              : ($portalAvailability[\App\Models\TenantUser::PORTAL_STUDENT] ? \App\Models\TenantUser::PORTAL_STUDENT : null))
  );
  $hasExplicitPortal = request()->filled('portal') || old('portal') !== null;

  $portalMeta = [
      \App\Models\TenantUser::PORTAL_PARENT => [
          'label' => __('auth.portals.parent.label'),
          'icon' => 'tabler-heart-handshake',
          'subtitle' => __('auth.portals.parent.subtitle'),
          'loginLabel' => __('auth.portals.parent.login_label'),
          'placeholder' => __('auth.portals.parent.placeholder'),
          'enabled' => $portalAvailability[\App\Models\TenantUser::PORTAL_PARENT],
      ],
      \App\Models\TenantUser::PORTAL_STUDENT => [
          'label' => __('auth.portals.student.label'),
          'icon' => 'tabler-school',
          'subtitle' => __('auth.portals.student.subtitle'),
          'loginLabel' => __('auth.portals.student.login_label'),
          'placeholder' => __('auth.portals.student.placeholder'),
          'enabled' => $portalAvailability[\App\Models\TenantUser::PORTAL_STUDENT],
      ],
  ];
  $currentPortalMeta = $activePortal ? ($portalMeta[$activePortal] ?? $portalMeta[\App\Models\TenantUser::PORTAL_PARENT]) : null;
  $showPortalSwitcher = $portalAvailability[\App\Models\TenantUser::PORTAL_PARENT] || $portalAvailability[\App\Models\TenantUser::PORTAL_STUDENT];
@endphp

@extends('layouts/blankLayout')

@section('title', __('auth.login_page_title', ['school' => $displaySchoolName]))

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/@form-validation/form-validation.scss'])
@endsection

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
  <style>
    .portal-switcher {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.35rem;
      padding: 0.3rem;
      border-radius: 0.75rem;
      background-color: rgba(var(--bs-primary-rgb), 0.07);
      border: 1px solid rgba(var(--bs-primary-rgb), 0.12);
    }

    .portal-switch-btn {
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.2rem;
      padding: 0.55rem 0.35rem;
      border: 1px solid transparent;
      border-radius: 0.55rem;
      background: transparent;
      color: var(--bs-secondary-color);
      font-size: 0.78rem;
      font-weight: 500;
      line-height: 1.2;
      cursor: pointer;
      transition: all 0.18s ease;
    }

    .portal-switch-btn i {
      font-size: 1.15rem;
      transition: transform 0.18s ease;
    }

    .portal-switch-btn:hover:not(:disabled):not(.is-active) {
      color: var(--bs-heading-color);
      background-color: rgba(255, 255, 255, 0.55);
    }

    .portal-switch-btn.is-active {
      background-color: var(--bs-paper-bg, #ffffff);
      color: var(--bs-primary);
      font-weight: 600;
      border-color: rgba(var(--bs-primary-rgb), 0.18);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    .portal-switch-btn.is-active i {
      transform: translateY(-1px);
    }

    .portal-switch-btn:disabled {
      opacity: 0.52;
      cursor: not-allowed;
    }

    .portal-lock-badge {
      position: absolute;
      top: 4px;
      right: 6px;
      font-size: 0.68rem !important;
      opacity: 0.75;
    }

  </style>
@endsection

@section('vendor-script')
  @vite([
    'resources/assets/vendor/libs/@form-validation/popular.js',
    'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
    'resources/assets/vendor/libs/@form-validation/auto-focus.js'
  ])
@endsection

@section('page-script')
  <script>
    window.__authValidationMessages = @json(__('auth.validation'));
  </script>
  @vite(['resources/assets/js/pages-auth.js'])
@endsection

@section('content')
<div class="container-xxl">
  <div class="authentication-wrapper authentication-basic container-p-y">
    <div class="authentication-inner py-6">
      <div class="card border-0 shadow-lg">
        <div class="card-body">

          <div class="d-flex justify-content-end mb-2">
            <x-language-switcher variant="pill" />
          </div>

          {{-- Brand --}}
          <div class="app-brand justify-content-center mb-4">
            <div class="text-center mb-2">
              <img src="{{ $loginSettings?->logo_url }}"
                  alt="{{ $displaySchoolName }}"
                  style="max-height:76px; max-width:200px; object-fit:contain;"
                  onerror="this.style.display='none'">
              <h5 class="fw-bold mt-2 mb-0">{{ $displaySchoolName }}</h5>
            </div>
          </div>

          <h4 class="mb-1">{{ __('auth.welcome_back') }} 👋</h4>
          <p class="mb-4 text-muted small" id="portalSubtitle">
            {{ $currentPortalMeta ? $currentPortalMeta['subtitle'] : __('auth.portals_unavailable') }}
          </p>

          {{-- Role / Portal Switcher --}}
          @if($showPortalSwitcher)
            <div class="mb-4">
              <div class="portal-switcher"
                   id="portalSwitcher"
                   role="tablist"
                   aria-label="{{ __('auth.select_login_portal') }}"
                   data-has-explicit-portal="{{ $hasExplicitPortal ? '1' : '0' }}">
                @foreach($portalMeta as $portalKey => $meta)
                  <button type="button"
                          role="tab"
                          id="portal-tab-{{ $portalKey }}"
                          class="portal-switch-btn {{ $activePortal === $portalKey ? 'is-active' : '' }}"
                          data-portal="{{ $portalKey }}"
                          data-label="{{ $meta['loginLabel'] }}"
                          data-placeholder="{{ $meta['placeholder'] }}"
                          data-subtitle="{{ $meta['subtitle'] }}"
                          aria-selected="{{ $activePortal === $portalKey ? 'true' : 'false' }}"
                          @if(! $meta['enabled'])
                            disabled
                            title="{{ __('auth.portal_disabled_tooltip', ['portal' => $meta['label']]) }}"
                          @endif>
                    @if(! $meta['enabled'])
                      <i class="icon-base ti tabler-lock portal-lock-badge" aria-hidden="true"></i>
                    @endif
                    <i class="icon-base ti {{ $meta['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $meta['label'] }}</span>
                  </button>
                @endforeach
              </div>
            </div>
          @endif

          {{-- Errors --}}
          @if($errors->any())
            <div class="alert alert-danger p-2 mb-4">
              <ul class="mb-0 list-unstyled">
                @foreach($errors->all() as $error)
                  <li>
                    <i class="icon-base ti tabler-exclamation-circle me-1"></i>{{ $error }}
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          {{-- Session Status --}}
          @if(session('status'))
            <div class="alert alert-success p-2 mb-4">
              {{ session('status') }}
            </div>
          @endif

          @if($currentPortalMeta)
            <form id="formAuthentication" class="mb-4"
                  action="{{ route('tenant.login.submit') }}" method="POST">
              @csrf
              <input type="hidden" name="portal" id="loginPortalInput" value="{{ $activePortal }}" />

              {{-- Email / Mobile / Admission No. --}}
              <div class="mb-5 form-control-validation">
                <label for="login" id="loginFieldLabel" class="form-label">{{ $currentPortalMeta['loginLabel'] }}</label>
                <input type="text"
                       class="form-control @error('email') is-invalid @enderror @error('login') is-invalid @enderror"
                       id="login"
                       name="login"
                       placeholder="{{ $currentPortalMeta['placeholder'] }}"
                       value="{{ old('login', old('email')) }}"
                       autofocus
                       required />
                @error('email')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @error('login')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              {{-- Password --}}
              <div class="mb-4 form-password-toggle form-control-validation">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="form-label mb-0" for="password">{{ __('auth.password_label') }}</label>
                  <a href="{{ route('tenant.password.request') }}"
                     id="forgotPasswordLink"
                     class="small text-decoration-none">
                    {{ __('auth.forgot_password_link') }}
                  </a>
                </div>
                <div class="input-group input-group-merge">
                  <input type="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        name="password"
                        placeholder="············"
                        required />
                  <span class="input-group-text cursor-pointer">
                    <i class="icon-base ti tabler-eye-off"></i>
                  </span>
                </div>
                @error('password')
                  <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
              </div>

              {{-- Remember Me --}}
              <div class="my-5">
                <div class="form-check mb-0 ms-2">
                  <input class="form-check-input" type="checkbox"
                         id="remember-me" name="remember" />
                  <label class="form-check-label" for="remember-me">
                    {{ __('auth.remember_me') }}
                  </label>
                </div>
              </div>

              {{-- Submit --}}
              <div class="mb-4">
                <button class="btn btn-primary d-grid w-100" type="submit" id="portalSubmitBtn">
                  {{ __('auth.sign_in') }}
                </button>
              </div>

            </form>
          @else
            <div class="alert alert-warning mb-4">
              {{ __('auth.portals_disabled_alert') }}
            </div>
          @endif

          <p class="text-center text-muted small mb-0">
            {{ __('auth.having_trouble') }}
            <a href="mailto:{{ \App\Models\SaasSettings::get('support_email', 'support@saas.com') }}">
              {{ \App\Models\SaasSettings::get('support_email', 'support@saas.com') }}
            </a>
          </p>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
