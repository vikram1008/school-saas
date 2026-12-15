@php
  use App\Support\LocaleManager;

  $customizerHidden = 'customizer-hide';
  $configData = Helper::appClasses();
  $loginSettings = $schoolSettings ?? tenant();
  $displaySchoolName = LocaleManager::localizedValue($loginSettings, 'school_name', __('auth.school_fallback'));
@endphp

@extends('layouts/blankLayout')

@section('title', __('auth.staff_login_page_title', ['school' => $displaySchoolName]))

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/@form-validation/form-validation.scss'])
@endsection

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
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

          <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
            <h4 class="mb-0">{{ __('auth.staff_heading') }}</h4>
            <span class="badge bg-label-primary">{{ __('auth.staff_badge') }}</span>
          </div>
          <p class="mb-4 text-muted small">
            {{ __('auth.staff_subtitle') }}
          </p>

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

          <form id="formAuthentication" class="mb-4"
                action="{{ route('tenant.staff.login.submit') }}" method="POST">
            @csrf
            <input type="hidden" name="portal" id="loginPortalInput" value="{{ \App\Models\TenantUser::PORTAL_STAFF }}" />

            {{-- Email / Employee Code / Mobile --}}
            <div class="mb-5 form-control-validation">
              <label for="login" id="loginFieldLabel" class="form-label">{{ __('auth.staff_login_label') }}</label>
              <input type="text"
                     class="form-control @error('email') is-invalid @enderror @error('login') is-invalid @enderror"
                     id="login"
                     name="login"
                     placeholder="{{ __('auth.staff_login_placeholder') }}"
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
