@php
  $customizerHidden = 'customizer-hide';
  $configData = Helper::appClasses();
  $activeSchool = $schoolSettings ?? $school ?? (function_exists('tenant') ? tenant() : null);
  $schoolName = $activeSchool?->school_name ?? $loginSettings?->school_name ?? 'School Portal';
  $schoolNameHi = $activeSchool?->school_name_hi ?? $loginSettings?->school_name_hi ?? '';
  $logoUrl = $activeSchool?->logo_url ?? $loginSettings?->logo_url ?? asset('assets/img/school-logo-placeholder.png');
  $schoolPhone = $activeSchool?->phone;
  $schoolPhoneAlt = $activeSchool?->phone_alt;
  $schoolEmail = $activeSchool?->email;
  $schoolAddress = $activeSchool?->full_address;
  $hasSchoolContact = filled($schoolPhone) || filled($schoolPhoneAlt) || filled($schoolEmail) || filled($schoolAddress);
  $supportEmail = \App\Models\SaasSettings::get('support_email', 'support@saas.com');
@endphp

@extends('layouts/blankLayout')

@section('title', 'Forgot Password')

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
  <style>
    .forgot-hero-badge {
      width: 68px;
      height: 68px;
      margin: 0 auto 1.25rem;
      border-radius: 1.15rem;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.16), rgba(var(--bs-primary-rgb), 0.06));
      border: 1px solid rgba(var(--bs-primary-rgb), 0.22);
      color: var(--bs-primary);
      box-shadow: 0 10px 24px -12px rgba(var(--bs-primary-rgb), 0.45);
    }

    .forgot-hero-badge i {
      font-size: 2rem;
    }

    .forgot-message-card {
      border-radius: 0.85rem;
      padding: 1.1rem 1.15rem;
      background-color: rgba(var(--bs-primary-rgb), 0.06);
      border: 1px solid rgba(var(--bs-primary-rgb), 0.16);
    }

    .school-contact-card {
      border-radius: 0.85rem;
      border: 1px solid var(--bs-border-color);
      background-color: var(--bs-tertiary-bg);
      padding: 1rem 1.1rem;
    }

    .school-contact-item {
      display: flex;
      align-items: flex-start;
      gap: 0.75rem;
    }

    .school-contact-item + .school-contact-item {
      margin-top: 0.75rem;
      padding-top: 0.75rem;
      border-top: 1px dashed var(--bs-border-color);
    }

    .school-contact-icon {
      width: 32px;
      height: 32px;
      border-radius: 0.55rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      background-color: rgba(var(--bs-primary-rgb), 0.1);
      color: var(--bs-primary);
    }

  </style>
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

          {{-- School Brand --}}
          <div class="app-brand justify-content-center mb-5">
            <div class="text-center">
              <img src="{{ $logoUrl }}"
                   alt="{{ $schoolName }}"
                   style="max-height:76px; max-width:200px; object-fit:contain;"
                   onerror="this.style.display='none'">
              <h5 class="fw-bold mt-2 mb-0">{{ $schoolName }}</h5>
              @if(filled($schoolNameHi))
                <p class="text-muted small mb-0">{{ $schoolNameHi }}</p>
              @endif
            </div>
          </div>

          {{-- Hero Icon & Primary Notice --}}
          <div class="text-center mb-4">
            <div class="forgot-hero-badge" aria-hidden="true">
              <i class="icon-base ti tabler-lock-square-rounded"></i>
            </div>
            <h4 class="fw-bold mb-2">Forgot Your Password?</h4>
            <p class="text-muted small mb-0">
              Self-service password reset is disabled for this portal.
            </p>
          </div>

          {{-- Primary Message --}}
          <div class="forgot-message-card text-center mb-4" role="status">
            <p class="fw-semibold text-heading mb-1">
              Please contact your school to reset your password.
            </p>
            <p class="text-muted small mb-0">
              Your school administrator or office staff can verify your identity and issue a new password for your account.
            </p>
          </div>

          {{-- School Contact Details --}}
          <div class="school-contact-card mb-5">
            <div class="d-flex align-items-center gap-2 mb-3">
              <i class="icon-base ti tabler-building-community text-primary"></i>
              <span class="fw-semibold small text-uppercase text-heading" style="letter-spacing: 0.04em;">
                School Helpdesk
              </span>
            </div>

            @if($hasSchoolContact)
              @if(filled($schoolPhone) || filled($schoolPhoneAlt))
                <div class="school-contact-item">
                  <span class="school-contact-icon" aria-hidden="true">
                    <i class="icon-base ti tabler-phone"></i>
                  </span>
                  <div class="small">
                    <div class="text-muted">Phone</div>
                    <div class="fw-medium">
                      @if(filled($schoolPhone))
                        <a href="tel:{{ preg_replace('/\s+/', '', $schoolPhone) }}" class="text-heading text-decoration-none">
                          {{ $schoolPhone }}
                        </a>
                      @endif
                      @if(filled($schoolPhoneAlt) && $schoolPhoneAlt !== $schoolPhone)
                        @if(filled($schoolPhone))
                          <span class="text-muted mx-1">/</span>
                        @endif
                        <a href="tel:{{ preg_replace('/\s+/', '', $schoolPhoneAlt) }}" class="text-heading text-decoration-none">
                          {{ $schoolPhoneAlt }}
                        </a>
                      @endif
                    </div>
                  </div>
                </div>
              @endif

              @if(filled($schoolEmail))
                <div class="school-contact-item">
                  <span class="school-contact-icon" aria-hidden="true">
                    <i class="icon-base ti tabler-mail"></i>
                  </span>
                  <div class="small text-break">
                    <div class="text-muted">Email</div>
                    <a href="mailto:{{ $schoolEmail }}" class="fw-medium text-heading text-decoration-none">
                      {{ $schoolEmail }}
                    </a>
                  </div>
                </div>
              @endif

              @if(filled($schoolAddress))
                <div class="school-contact-item">
                  <span class="school-contact-icon" aria-hidden="true">
                    <i class="icon-base ti tabler-map-pin"></i>
                  </span>
                  <div class="small">
                    <div class="text-muted">School Office</div>
                    <div class="fw-medium text-heading">{{ $schoolAddress }}</div>
                  </div>
                </div>
              @endif
            @else
              <div class="school-contact-item">
                <span class="school-contact-icon" aria-hidden="true">
                  <i class="icon-base ti tabler-school"></i>
                </span>
                <div class="small">
                  <div class="fw-medium text-heading">Visit or call your school office</div>
                  <div class="text-muted">
                    Reach out to the school admin desk with your registered mobile number, email, or Admission / Employee ID.
                  </div>
                </div>
              </div>
            @endif
          </div>

          {{-- Back to Login --}}
          <div class="mb-4">
            <a href="{{ route('tenant.login') }}" class="btn btn-primary d-flex align-items-center justify-content-center gap-1 w-100">
              <i class="icon-base ti tabler-chevron-left"></i>
              <span>Back to Sign In</span>
            </a>
          </div>

          <p class="text-center text-muted small mb-0">
            Having trouble? Contact
            <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
          </p>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
