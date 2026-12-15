@extends('layouts.superadmin.superadmin')

@section('title', 'Provision New School')

@push('head')
<style>
  .provision-step-badge {
    width: 34px;
    height: 34px;
    border-radius: 0.65rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
  }

  .logo-dropzone {
    border: 1.5px dashed rgba(67, 89, 113, 0.28);
    border-radius: 0.85rem;
    background: var(--bs-tertiary-bg);
    transition: border-color 0.2s ease, background-color 0.2s ease;
    cursor: pointer;
  }

  .logo-dropzone:hover,
  .logo-dropzone.is-dragover {
    border-color: var(--bs-primary);
    background: rgba(105, 108, 255, 0.06);
  }

  .logo-preview-frame {
    width: 84px;
    height: 84px;
    border-radius: 0.75rem;
    background: var(--bs-body-bg);
    border: 1px solid var(--bs-border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
  }

  .provision-sticky-sidebar {
    position: sticky;
    top: 1.5rem;
  }

  .checklist-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 0.75rem;
    border-radius: 0.6rem;
    background: var(--bs-tertiary-bg);
    font-size: 0.8125rem;
    transition: background-color 0.2s ease;
  }

  .checklist-item.is-ready {
    background: rgba(40, 199, 111, 0.1);
  }

  .provision-timeline {
    list-style: none;
    padding: 0;
    margin: 0;
  }

  .provision-timeline li {
    position: relative;
    padding-left: 1.75rem;
    padding-bottom: 0.75rem;
  }

  .provision-timeline li:last-child {
    padding-bottom: 0;
  }

  .provision-timeline li::before {
    content: '';
    position: absolute;
    left: 0.45rem;
    top: 1.25rem;
    bottom: 0;
    width: 1px;
    background: var(--bs-border-color);
  }

  .provision-timeline li:last-child::before {
    display: none;
  }

  .provision-timeline-dot {
    position: absolute;
    left: 0;
    top: 0.2rem;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: rgba(105, 108, 255, 0.14);
    border: 2px solid var(--bs-primary);
  }

  @media (max-width: 991.98px) {
    .provision-sticky-sidebar {
      position: static;
    }
  }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

  {{-- ── Hero Header ────────────────────────────────────────────────── --}}
  <x-hero-banner
    badge="Tenant Provisioning"
    badgeIcon="rocket"
    title="Provision New School"
    subtitle="Create an isolated school database, live subdomain, billing schedule, and administrator account in one step."
    gradient="dark"
  >
    <x-slot:actions>
      <a href="{{ route('superadmin.schools.index') }}"
         class="btn fw-semibold"
         style="background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.25); color:#fff; border-radius:.65rem;">
        <i class="ti tabler-arrow-left me-1"></i> Back to Schools
      </a>
    </x-slot:actions>
  </x-hero-banner>

  {{-- ── Server Validation Errors ───────────────────────────────────── --}}
  @if($errors->any())
    <x-alert color="danger" title="Please fix the following errors:" class="mb-4">
      <ul class="mb-0 mt-1 ps-3 small">
        @foreach($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </x-alert>
  @endif

  <form action="{{ route('superadmin.schools.store') }}" method="POST" enctype="multipart/form-data" id="provisionForm" novalidate>
    @csrf

    <div class="row g-4 align-items-start">

      {{-- ── LEFT COLUMN: FORM SECTIONS ─────────────────────────────── --}}
      <div class="col-lg-8">

        {{-- ① School Identity --}}
        <div class="card app-card mb-4">
          <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <span class="provision-step-badge bg-label-primary text-primary">
                <i class="ti tabler-building"></i>
              </span>
              <div>
                <h5 class="mb-0 fw-bold">1. School Identity</h5>
                <small class="text-muted">Official name, Hindi title, branding logo, and motto</small>
              </div>
            </div>
            <span class="badge bg-label-danger">Required</span>
          </div>
          <div class="card-body pt-4">
            <div class="row g-3">

              {{-- Logo Upload Dropzone --}}
              <div class="col-12">
                <label class="form-label fw-semibold">School Logo</label>
                <div class="logo-dropzone p-3 d-flex flex-column flex-sm-row align-items-sm-center gap-3" id="logoDropzone">
                  <div class="logo-preview-frame">
                    <img id="logoPreview"
                         src="{{ asset('assets/img/school-logo-placeholder.png') }}"
                         style="max-width:74px;max-height:74px;object-fit:contain;display:none;"
                         alt="Logo preview">
                    <i id="logoIcon" class="ti tabler-photo-plus fs-2 text-muted"></i>
                  </div>
                  <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                      <span class="fw-semibold text-body small" id="logoFileLabel">Click to upload or drag &amp; drop a logo</span>
                      <button type="button" class="btn btn-xs btn-outline-danger d-none" id="clearLogoBtn" onclick="clearLogo(event)">
                        <i class="ti tabler-x me-1"></i>Remove
                      </button>
                    </div>
                    <div class="form-text mt-0">PNG, JPG, SVG, WebP · Max 2 MB · Transparent PNG recommended</div>
                    <input type="file"
                           name="logo"
                           id="logoInput"
                           class="form-control form-control-sm mt-2 @error('logo') is-invalid @enderror"
                           accept="image/png,image/jpeg,image/svg+xml,image/webp"
                           onchange="previewLogo(this)"
                           onclick="event.stopPropagation()">
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>

              {{-- School Name --}}
              <div class="col-md-7">
                <label class="form-label fw-semibold" for="schoolNameInput">
                  School Name <span class="text-danger">*</span>
                </label>
                <input type="text"
                       name="school_name"
                       id="schoolNameInput"
                       class="form-control @error('school_name') is-invalid @enderror"
                       value="{{ old('school_name') }}"
                       placeholder="e.g. Springfield High School"
                       maxlength="255"
                       required
                       data-hindi-target="[name='school_name_hi']">
                @error('school_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              {{-- Hindi Name --}}
              <div class="col-md-5">
                <label class="form-label fw-semibold" for="schoolNameHiInput">
                  स्कूल का नाम
                  <span class="badge bg-label-warning ms-1">हिं</span>
                </label>
                <input type="text"
                       name="school_name_hi"
                       id="schoolNameHiInput"
                       class="form-control @error('school_name_hi') is-invalid @enderror"
                       value="{{ old('school_name_hi') }}"
                       placeholder="Auto-fills from English or edit">
                @error('school_name_hi')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              {{-- Tagline --}}
              <div class="col-12">
                <label class="form-label fw-semibold" for="taglineInput">Tagline / Motto</label>
                <input type="text"
                       name="tagline"
                       id="taglineInput"
                       class="form-control"
                       value="{{ old('tagline') }}"
                       placeholder="e.g. Knowledge is Power · ज्ञान ही शक्ति है">
              </div>

            </div>
          </div>
        </div>

        {{-- ② Contact Information --}}
        <div class="card app-card mb-4">
          <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <span class="provision-step-badge bg-label-success text-success">
                <i class="ti tabler-address-book"></i>
              </span>
              <div>
                <h5 class="mb-0 fw-bold">2. Contact Information</h5>
                <small class="text-muted">Official communication channels for receipts and portal headers</small>
              </div>
            </div>
            <span class="badge bg-label-danger">Email Required</span>
          </div>
          <div class="card-body pt-4">
            <div class="row g-3">

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="schoolEmailInput">Official Email <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="ti tabler-mail"></i></span>
                  <input type="email"
                         name="email"
                         id="schoolEmailInput"
                         class="form-control @error('email') is-invalid @enderror"
                         value="{{ old('email') }}"
                         placeholder="school@example.com"
                         required>
                  @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="websiteInput">Website</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="ti tabler-world"></i></span>
                  <input type="url"
                         name="website"
                         id="websiteInput"
                         class="form-control @error('website') is-invalid @enderror"
                         value="{{ old('website') }}"
                         placeholder="https://myschool.edu.in"
                         maxlength="200">
                  @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="phoneInput">Primary Phone</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="ti tabler-phone"></i></span>
                  <input type="text"
                         name="phone"
                         id="phoneInput"
                         class="form-control"
                         value="{{ old('phone') }}"
                         placeholder="+91 98765 43210">
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="phoneAltInput">Alternate Phone</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="ti tabler-phone-plus"></i></span>
                  <input type="text"
                         name="phone_alt"
                         id="phoneAltInput"
                         class="form-control"
                         value="{{ old('phone_alt') }}"
                         placeholder="Secondary number">
                </div>
              </div>

            </div>
          </div>
        </div>

        {{-- ③ Address & Academic Details --}}
        <div class="card app-card mb-4">
          <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <span class="provision-step-badge bg-label-info text-info">
                <i class="ti tabler-map-pin"></i>
              </span>
              <div>
                <h5 class="mb-0 fw-bold">3. Location &amp; Academic Details</h5>
                <small class="text-muted">Campus address and board affiliation codes used on certificates</small>
              </div>
            </div>
            <span class="badge bg-label-secondary">Optional</span>
          </div>
          <div class="card-body pt-4">
            <div class="row g-3">

              <div class="col-12">
                <label class="form-label fw-semibold" for="addressInput">Address Line 1</label>
                <input type="text"
                       name="address_line1"
                       id="addressInput"
                       class="form-control"
                       value="{{ old('address_line1') }}"
                       placeholder="Building / Street / Locality">
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold" for="cityInput">City</label>
                <input type="text"
                       name="city"
                       id="cityInput"
                       class="form-control"
                       value="{{ old('city') }}"
                       placeholder="City">
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold" for="stateInput">State</label>
                <input type="text"
                       name="state"
                       id="stateInput"
                       class="form-control"
                       value="{{ old('state') }}"
                       placeholder="State">
              </div>

              <div class="col-md-2">
                <label class="form-label fw-semibold" for="pincodeInput">PIN Code</label>
                <input type="text"
                       name="pincode"
                       id="pincodeInput"
                       class="form-control"
                       value="{{ old('pincode') }}"
                       placeholder="6-digit"
                       maxlength="6">
              </div>

              <div class="col-md-2">
                <label class="form-label fw-semibold" for="countryInput">Country</label>
                <input type="text"
                       name="country"
                       id="countryInput"
                       class="form-control"
                       value="{{ old('country', 'India') }}">
              </div>

              <div class="col-12"><hr class="my-2"></div>

              <div class="col-md-4">
                <label class="form-label fw-semibold" for="boardInput">Board / Affiliation</label>
                <input type="text"
                       name="board_affiliation"
                       id="boardInput"
                       class="form-control"
                       value="{{ old('board_affiliation') }}"
                       placeholder="CBSE, RBSE, ICSE…">
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold" for="schoolCodeInput">School Code</label>
                <input type="text"
                       name="school_code"
                       id="schoolCodeInput"
                       class="form-control"
                       value="{{ old('school_code') }}"
                       placeholder="Board-assigned code">
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold" for="udiseCodeInput">UDISE Code</label>
                <input type="text"
                       name="udise_code"
                       id="udiseCodeInput"
                       class="form-control"
                       value="{{ old('udise_code') }}"
                       placeholder="11-digit UDISE+">
              </div>

            </div>
          </div>
        </div>

        {{-- ④ Access & Billing --}}
        <div class="card app-card mb-4">
          <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <span class="provision-step-badge bg-label-danger text-danger">
                <i class="ti tabler-world-cog"></i>
              </span>
              <div>
                <h5 class="mb-0 fw-bold">4. Subdomain &amp; Billing</h5>
                <small class="text-muted">Tenant URL routing and per-student subscription plan</small>
              </div>
            </div>
            <span class="badge bg-label-danger">Super Admin Only</span>
          </div>
          <div class="card-body pt-4">
            <div class="row g-3">

              <div class="col-12">
                <label class="form-label fw-semibold" for="subdomainInput">
                  Subdomain <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <span class="input-group-text">https://</span>
                  <input type="text"
                         name="subdomain"
                         id="subdomainInput"
                         class="form-control @error('subdomain') is-invalid @enderror"
                         value="{{ old('subdomain') }}"
                         placeholder="springfield"
                         minlength="3"
                         maxlength="50"
                         pattern="[a-z0-9\-]+"
                         required
                         oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9\-]/g, '')">
                  <span class="input-group-text">.{{ config('tenancy.central_domains')[0] }}</span>
                  @error('subdomain')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1">
                  <div class="form-text mt-0">Lowercase letters, numbers, hyphens only · min 3 chars · cannot be changed later</div>
                  <div id="subdomainPreview" class="text-primary small fw-semibold"></div>
                </div>
              </div>

              <div class="col-12">
                <label class="form-label fw-semibold" for="planSelect">
                  ERP Plan <span class="badge bg-label-info ms-1">Auto-syncs Modules</span>
                </label>
                <select name="plan_id"
                        id="planSelect"
                        class="form-select @error('plan_id') is-invalid @enderror">
                  <option value="">Custom / No Plan (Configure Modules Manually)</option>
                  @foreach($plans as $plan)
                    <option value="{{ $plan->id }}"
                            data-rate="{{ $plan->per_student_rate }}"
                            data-modules='@json($plan->normalizedIncludedModules())'
                            data-name="{{ $plan->name }}"
                            {{ (string) old('plan_id') === (string) $plan->id ? 'selected' : '' }}>
                      {{ $plan->name }} ({{ $plan->includedModuleCount() }} modules · Std ₹{{ $plan->per_student_rate }}/student/mo)
                    </option>
                  @endforeach
                </select>
                @error('plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Selecting a plan enables its included modules automatically. You can still set a custom agreed rate or add extra modules below.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="rateInput">
                  Agreed Rate per Student <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <span class="input-group-text">₹</span>
                  <input type="number"
                         name="per_student_rate"
                         id="rateInput"
                         class="form-control @error('per_student_rate') is-invalid @enderror"
                         value="{{ old('per_student_rate', 20) }}"
                         min="0"
                         max="100000"
                         step="1"
                         placeholder="e.g. 20"
                         required>
                  <span class="input-group-text">/ student / mo</span>
                  @error('per_student_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="d-flex flex-wrap gap-1 mt-2 align-items-center">
                  <span class="text-muted small me-1">Quick:</span>
                  @foreach([10, 15, 20, 30, 40, 50] as $preset)
                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="setSchoolRate({{ $preset }})">₹{{ $preset }}</button>
                  @endforeach
                  <button type="button" class="btn btn-xs btn-outline-primary rounded-pill d-none" id="usePlanRateBtn" onclick="applySelectedPlanRate()">
                    Use Plan Rate
                  </button>
                </div>
                <div class="form-text">Any custom rate allowed (independent of plan standard price).</div>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="billingCycleSelect">
                  Billing Cycle <span class="text-danger">*</span>
                </label>
                <select name="billing_cycle"
                        id="billingCycleSelect"
                        class="form-select @error('billing_cycle') is-invalid @enderror"
                        required>
                  <option value="">Select Cycle</option>
                  @foreach(['monthly' => 'Monthly (1 month)', 'quarterly' => 'Quarterly (3 months)', 'half_yearly' => 'Half-Yearly (6 months)', 'yearly' => 'Yearly (12 months)'] as $v => $l)
                    <option value="{{ $v }}" {{ old('billing_cycle', $defaultBillingCycle ?? 'monthly') === $v ? 'selected' : '' }}>{{ $l }}</option>
                  @endforeach
                </select>
                @error('billing_cycle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">First billing invoice starts today</div>
              </div>

            </div>
          </div>
        </div>

        {{-- ⑤ Default School Admin --}}
        <div class="card app-card mb-4">
          <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <span class="provision-step-badge bg-label-warning text-warning">
                <i class="ti tabler-user-shield"></i>
              </span>
              <div>
                <h5 class="mb-0 fw-bold">5. Default School Admin</h5>
                <small class="text-muted">Auto-created inside the school's isolated tenant database</small>
              </div>
            </div>
            <span class="badge bg-label-danger">Required</span>
          </div>
          <div class="card-body pt-4">
            <div class="row g-3">

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="adminNameInput">Admin Full Name <span class="text-danger">*</span></label>
                <input type="text"
                       name="admin_name"
                       id="adminNameInput"
                       class="form-control @error('admin_name') is-invalid @enderror"
                       value="{{ old('admin_name') }}"
                       placeholder="e.g. Rajesh Kumar"
                       maxlength="255"
                       required>
                @error('admin_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="adminEmailInput">Admin Email <span class="text-danger">*</span></label>
                <input type="email"
                       name="admin_email"
                       id="adminEmailInput"
                       class="form-control @error('admin_email') is-invalid @enderror"
                       value="{{ old('admin_email') }}"
                       placeholder="admin@school.com"
                       required>
                @error('admin_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold" for="adminPassword">Admin Password <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input type="password"
                         name="admin_password"
                         id="adminPassword"
                         class="form-control @error('admin_password') is-invalid @enderror"
                         placeholder="Min 8 characters"
                         minlength="8"
                         required>
                  <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()" title="Show / hide password">
                    <i class="ti tabler-eye" id="passwordEyeIcon"></i>
                  </button>
                  <button class="btn btn-outline-primary" type="button" onclick="generatePassword()" title="Generate strong password">
                    <i class="ti tabler-wand"></i>
                  </button>
                  @error('admin_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="progress mt-2" style="height:4px;">
                  <div id="passwordStrengthBar" class="progress-bar" role="progressbar" style="width:0%"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                  <span id="passwordStrengthText" class="form-text mt-0">Minimum 8 characters</span>
                </div>
              </div>

              <div class="col-md-6 d-flex align-items-stretch">
                <div class="w-100 rounded-3 p-3 bg-body-tertiary border d-flex flex-column justify-content-center">
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="ti tabler-lock-check text-warning"></i>
                    <span class="fw-semibold small">Admin Onboarding Tip</span>
                  </div>
                  <p class="text-muted small mb-0">
                    Use the <i class="ti tabler-wand"></i> generator to create a strong password and share these credentials securely with the school administrator.
                  </p>
                </div>
              </div>

            </div>
          </div>
        </div>

        {{-- ⑥ Module Access Control --}}
        <div class="card app-card mb-4">
          <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <span class="provision-step-badge bg-label-success text-success">
                <i class="ti tabler-apps"></i>
              </span>
              <div>
                <h5 class="mb-0 fw-bold">6. Module Access Control</h5>
                <small class="text-muted">Choose which modules this school can access (can be updated anytime)</small>
              </div>
            </div>
            <span class="badge bg-label-primary">Super Admin Control</span>
          </div>
          <div class="card-body pt-4">
            @include('superadmin.schools.partials.module-toggles', [
                'groupedModules' => $groupedModules,
                'coreModules' => $coreModules,
                'resolvedModules' => $resolvedModules,
            ])
          </div>
        </div>

        {{-- Action Footer --}}
        <div class="card app-card">
          <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div class="small text-muted">
              <i class="ti tabler-shield-check text-success me-1"></i>
              Provisions database, migrations, subdomain, admin user &amp; first invoice.
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
              <a href="{{ route('superadmin.schools.index') }}" class="btn btn-outline-secondary px-4">
                Cancel
              </a>
              <button type="submit" class="btn btn-primary px-5 fw-semibold shadow-sm" id="submitBtn">
                <i class="ti tabler-rocket me-1"></i> Provision School
              </button>
            </div>
          </div>
        </div>

      </div>

      {{-- ── RIGHT STICKY SIDEBAR ───────────────────────────────────── --}}
      <div class="col-lg-4">
        <div class="provision-sticky-sidebar">

          {{-- Live Provisioning Card & Checklist --}}
          <div class="card app-card mb-4">
            <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
              <div class="d-flex align-items-center gap-2">
                <i class="ti tabler-eye text-primary fs-5"></i>
                <h6 class="mb-0 fw-bold">Live Preview</h6>
              </div>
              <span class="badge bg-label-primary" id="readinessCount">0 / 4 Ready</span>
            </div>
            <div class="card-body pt-3">
              <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-body-tertiary border mb-3">
                <div class="logo-preview-frame" style="width:54px;height:54px;border-radius:0.65rem;">
                  <img id="sidebarLogoPreview"
                       src="{{ asset('assets/img/school-logo-placeholder.png') }}"
                       style="max-width:46px;max-height:46px;object-fit:contain;display:none;"
                       alt="School logo preview">
                  <i id="sidebarLogoIcon" class="ti tabler-building-bank fs-4 text-muted"></i>
                </div>
                <div class="min-w-0 flex-grow-1">
                  <div class="fw-bold text-truncate" id="previewSchoolName">New School Name</div>
                  <div class="text-muted small text-truncate" id="previewSchoolNameHi">स्कूल का नाम</div>
                  <div class="text-primary small fw-semibold text-truncate mt-1" id="previewDomainBadge">
                    subdomain.{{ config('tenancy.central_domains')[0] }}
                  </div>
                </div>
              </div>

              <div class="d-flex flex-column gap-2">
                <div class="checklist-item" id="checkIdentity">
                  <span><i class="ti tabler-circle-dashed me-2 text-muted"></i>School Identity</span>
                  <span class="badge bg-label-secondary">Pending</span>
                </div>
                <div class="checklist-item" id="checkContact">
                  <span><i class="ti tabler-circle-dashed me-2 text-muted"></i>Official Email</span>
                  <span class="badge bg-label-secondary">Pending</span>
                </div>
                <div class="checklist-item" id="checkBilling">
                  <span><i class="ti tabler-circle-dashed me-2 text-muted"></i>Subdomain &amp; Plan</span>
                  <span class="badge bg-label-secondary">Pending</span>
                </div>
                <div class="checklist-item" id="checkAdmin">
                  <span><i class="ti tabler-circle-dashed me-2 text-muted"></i>Admin Credentials</span>
                  <span class="badge bg-label-secondary">Pending</span>
                </div>
              </div>
            </div>
          </div>

          {{-- Live Billing Preview --}}
          <div class="card app-card mb-4">
            <div class="card-header app-card-header-bordered d-flex align-items-center justify-content-between">
              <div class="d-flex align-items-center gap-2">
                <i class="ti tabler-calculator fs-5 text-warning"></i>
                <h6 class="mb-0 fw-bold">Billing Estimator</h6>
              </div>
              <span class="badge bg-label-warning" id="cycleMultiplierBadge">Monthly</span>
            </div>
            <div class="card-body pt-3">
              <p class="text-muted small mb-3" id="billingPreviewCaption">Select a rate &amp; cycle to estimate invoices:</p>
              <table class="table table-sm table-borderless mb-0 small">
                <tr>
                  <td class="text-muted ps-0">100 students</td>
                  <td class="text-end fw-semibold"><strong id="bill100">₹—</strong></td>
                </tr>
                <tr>
                  <td class="text-muted ps-0">300 students</td>
                  <td class="text-end fw-semibold"><strong id="bill300">₹—</strong></td>
                </tr>
                <tr>
                  <td class="text-muted ps-0">500 students</td>
                  <td class="text-end fw-semibold"><strong id="bill500">₹—</strong></td>
                </tr>
                <tr class="border-top">
                  <td class="text-muted ps-0 pt-2">1,000 students</td>
                  <td class="text-end fw-bold text-primary pt-2"><strong id="bill1000">₹—</strong></td>
                </tr>
              </table>
            </div>
          </div>

          {{-- What happens card --}}
          <div class="card app-card">
            <div class="card-header app-card-header-bordered d-flex align-items-center gap-2">
              <i class="ti tabler-rocket fs-5 text-primary"></i>
              <h6 class="mb-0 fw-bold">Provisioning Pipeline</h6>
            </div>
            <div class="card-body pt-3">
              <ul class="provision-timeline small text-muted">
                <li>
                  <span class="provision-timeline-dot"></span>
                  Creates central <strong>Tenant</strong> record
                </li>
                <li>
                  <span class="provision-timeline-dot"></span>
                  Spins up isolated <strong>MySQL database</strong>
                </li>
                <li>
                  <span class="provision-timeline-dot"></span>
                  Runs all <strong>tenant migrations</strong>
                </li>
                <li>
                  <span class="provision-timeline-dot"></span>
                  Registers live <strong>subdomain routing</strong>
                </li>
                <li>
                  <span class="provision-timeline-dot"></span>
                  Seeds <strong>admin user &amp; first invoice</strong>
                </li>
              </ul>
            </div>
          </div>

        </div>
      </div>

    </div>
  </form>
</div>

@push('scripts')
<script>
const provisionForm       = document.getElementById('provisionForm');
const nameInput           = document.getElementById('schoolNameInput');
const nameHiInput         = document.getElementById('schoolNameHiInput');
const subdomainInput      = document.getElementById('subdomainInput');
const preview             = document.getElementById('subdomainPreview');
const centralDomain       = '{{ config("tenancy.central_domains")[0] }}';
const planSelect          = document.getElementById('planSelect');
const rateInput           = document.getElementById('rateInput');
const usePlanRateBtn      = document.getElementById('usePlanRateBtn');
const billingCycleSelect  = document.getElementById('billingCycleSelect');
const logoDropzone        = document.getElementById('logoDropzone');
const logoInput           = document.getElementById('logoInput');

function setSchoolRate(amount) {
    if (!rateInput) return;
    rateInput.value = amount;
    rateInput.dataset.manuallyEdited = 'true';
    updateBillingPreview();
    validateField(rateInput);
}

function applySelectedPlanRate() {
    const opt = planSelect?.selectedOptions?.[0];
    if (!opt || !opt.value) return;
    rateInput.value = opt.dataset.rate ?? 0;
    delete rateInput.dataset.manuallyEdited;
    updateBillingPreview();
    validateField(rateInput);
}

function syncPlanSelection(isInitial = false) {
    if (!planSelect) return;
    const opt = planSelect.selectedOptions?.[0];
    const hasPlan = Boolean(opt && opt.value);

    if (usePlanRateBtn) {
        usePlanRateBtn.classList.toggle('d-none', !hasPlan);
        if (hasPlan) {
            usePlanRateBtn.textContent = `Use ${opt.dataset.name} Rate (₹${opt.dataset.rate})`;
        }
    }

    if (!hasPlan) {
        const picker = document.querySelector('[data-module-picker]');
        if (picker && typeof picker.setPlanModules === 'function') {
            picker.setPlanModules(null);
        }
        return;
    }

    if (!isInitial) {
        try {
            const mods = JSON.parse(opt.dataset.modules || '[]');
            const picker = document.querySelector('[data-module-picker]');
            if (picker && typeof picker.setPlanModules === 'function') {
                picker.setPlanModules(mods);
            }
        } catch (e) {}

        if (rateInput && !rateInput.dataset.manuallyEdited) {
            rateInput.value = opt.dataset.rate ?? rateInput.value;
            updateBillingPreview();
        }
    }
}

planSelect?.addEventListener('change', () => syncPlanSelection(false));
rateInput?.addEventListener('input', () => {
    rateInput.dataset.manuallyEdited = 'true';
});

// Logo preview & drag-and-drop
function previewLogo(input) {
    const previewImg        = document.getElementById('logoPreview');
    const icon              = document.getElementById('logoIcon');
    const sidebarImg        = document.getElementById('sidebarLogoPreview');
    const sidebarIcon       = document.getElementById('sidebarLogoIcon');
    const fileLabel         = document.getElementById('logoFileLabel');
    const clearBtn          = document.getElementById('clearLogoBtn');

    if (input.files && input.files[0]) {
        const file = input.files[0];
        fileLabel.textContent = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
        clearBtn.classList.remove('d-none');

        const reader = new FileReader();
        reader.onload = e => {
            previewImg.src = e.target.result;
            previewImg.style.display = '';
            icon.style.display = 'none';

            sidebarImg.src = e.target.result;
            sidebarImg.style.display = '';
            sidebarIcon.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
}

function clearLogo(event) {
    if (event) event.stopPropagation();
    logoInput.value = '';
    document.getElementById('logoPreview').style.display = 'none';
    document.getElementById('logoIcon').style.display = '';
    document.getElementById('sidebarLogoPreview').style.display = 'none';
    document.getElementById('sidebarLogoIcon').style.display = '';
    document.getElementById('logoFileLabel').textContent = 'Click to upload or drag & drop a logo';
    document.getElementById('clearLogoBtn').classList.add('d-none');
    validateField(logoInput);
}

logoDropzone.addEventListener('click', () => logoInput.click());
logoDropzone.addEventListener('dragover', e => {
    e.preventDefault();
    logoDropzone.classList.add('is-dragover');
});
logoDropzone.addEventListener('dragleave', () => logoDropzone.classList.remove('is-dragover'));
logoDropzone.addEventListener('drop', e => {
    e.preventDefault();
    logoDropzone.classList.remove('is-dragover');
    if (e.dataTransfer.files && e.dataTransfer.files.length) {
        logoInput.files = e.dataTransfer.files;
        previewLogo(logoInput);
        validateField(logoInput);
    }
});

// Auto-generate subdomain from school name
function slugify(str) {
    return str.toLowerCase()
              .replace(/[^a-z0-9\s\-]/g, '')
              .replace(/\s+/g, '-')
              .replace(/-+/g, '-')
              .replace(/^-|-$/g, '');
}

nameInput.addEventListener('input', function () {
    const slug = slugify(this.value);
    if (!subdomainInput.dataset.manuallyEdited) {
        subdomainInput.value = slug;
        updatePreview();
        if (subdomainInput.classList.contains('is-invalid') || subdomainInput.classList.contains('is-valid')) {
            validateField(subdomainInput);
        }
    }
    updateLiveSidebar();
});

nameHiInput.addEventListener('input', updateLiveSidebar);
new MutationObserver(updateLiveSidebar).observe(nameHiInput, { attributes: true });
setInterval(() => {
    const hiEl = document.getElementById('previewSchoolNameHi');
    const val  = nameHiInput.value.trim();
    if (hiEl && hiEl.textContent !== (val || 'स्कूल का नाम')) {
        hiEl.textContent = val || 'स्कूल का नाम';
    }
}, 400);

subdomainInput.addEventListener('input', function () {
    this.dataset.manuallyEdited = 'true';
    updatePreview();
    updateLiveSidebar();
});

function updatePreview() {
    const sub = subdomainInput.value;
    preview.textContent = sub ? '→ https://' + sub + '.' + centralDomain : '';
    document.getElementById('previewDomainBadge').textContent = (sub || 'subdomain') + '.' + centralDomain;
}

// Live billing preview (accounts for billing cycle multiplier)
const cycleMultipliers = {
    monthly:     { months: 1,  label: 'Monthly' },
    quarterly:   { months: 3,  label: 'Quarterly (3 mo)' },
    half_yearly: { months: 6,  label: 'Half-Yearly (6 mo)' },
    yearly:      { months: 12, label: 'Yearly (12 mo)' },
};

function updateBillingPreview() {
    const rawRate = rateInput.value.trim();
    const rate = rawRate === '' ? null : (parseInt(rawRate, 10) || 0);
    const cycle = cycleMultipliers[billingCycleSelect.value] || cycleMultipliers.monthly;

    document.getElementById('cycleMultiplierBadge').textContent = cycle.label;
    document.getElementById('billingPreviewCaption').textContent = rate !== null
        ? `Estimated ${cycle.label.toLowerCase()} invoice at ₹${rate}/student/mo:`
        : 'Enter a rate & cycle to estimate invoices:';

    const fmt = n => rate !== null ? '₹' + (n * rate * cycle.months).toLocaleString('en-IN') : '₹—';
    document.getElementById('bill100').textContent  = fmt(100);
    document.getElementById('bill300').textContent  = fmt(300);
    document.getElementById('bill500').textContent  = fmt(500);
    document.getElementById('bill1000').textContent = fmt(1000);
    updateLiveSidebar();
}

rateInput.addEventListener('input', updateBillingPreview);
billingCycleSelect.addEventListener('change', updateBillingPreview);

// Password toggle, generator & strength meter
function togglePassword() {
    const input = document.getElementById('adminPassword');
    const icon  = document.getElementById('passwordEyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('tabler-eye', 'tabler-eye-off');
    } else {
        input.type = 'password';
        icon.classList.replace('tabler-eye-off', 'tabler-eye');
    }
}

function generatePassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
    let pass = '';
    if (window.crypto?.getRandomValues) {
        const bytes = new Uint32Array(12);
        window.crypto.getRandomValues(bytes);
        bytes.forEach(b => { pass += chars.charAt(b % chars.length); });
    } else {
        for (let i = 0; i < 12; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
    }
    const input = document.getElementById('adminPassword');
    input.value = pass;
    input.type  = 'text';
    document.getElementById('passwordEyeIcon').classList.replace('tabler-eye', 'tabler-eye-off');
    updatePasswordStrength(pass);
    validateField(input);
}

function updatePasswordStrength(val) {
    const bar  = document.getElementById('passwordStrengthBar');
    const text = document.getElementById('passwordStrengthText');
    let score  = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/\d/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const states = [
        { width: '0%',   cls: 'bg-danger',  label: 'Minimum 8 characters' },
        { width: '25%',  cls: 'bg-danger',  label: 'Weak password' },
        { width: '50%',  cls: 'bg-warning', label: 'Fair password' },
        { width: '75%',  cls: 'bg-info',    label: 'Good password' },
        { width: '100%', cls: 'bg-success', label: 'Strong password' },
    ];
    const state = val.length === 0 ? states[0] : states[Math.max(1, score)];
    bar.style.width = state.width;
    bar.className = 'progress-bar ' + state.cls;
    text.textContent = state.label;
}

document.getElementById('adminPassword').addEventListener('input', function () {
    updatePasswordStrength(this.value);
});

// Client-side validation
const emailRegex   = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const allowedLogos = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'];

const fieldValidators = {
    logo(field) {
        const file = field.files && field.files[0];
        if (!file) return '';
        if (!allowedLogos.includes(file.type)) {
            return 'Logo must be a PNG, JPG, SVG, or WebP image.';
        }
        if (file.size > 2 * 1024 * 1024) {
            return 'Logo file size must not exceed 2 MB.';
        }
        return '';
    },
    school_name(field) {
        const val = field.value.trim();
        if (!val) return 'School name is required.';
        if (val.length > 255) return 'School name must not exceed 255 characters.';
        return '';
    },
    email(field) {
        const val = field.value.trim();
        if (!val) return 'Official email is required.';
        if (!emailRegex.test(val)) return 'Please enter a valid official email address.';
        return '';
    },
    website(field) {
        const val = field.value.trim();
        if (!val) return '';
        try {
            const parsed = new URL(val);
            if (!['http:', 'https:'].includes(parsed.protocol)) {
                return 'Website must start with http:// or https://.';
            }
        } catch {
            return 'Please enter a valid website URL (e.g. https://myschool.edu.in).';
        }
        return '';
    },
    subdomain(field) {
        const val = field.value.trim();
        if (!val) return 'Subdomain is required.';
        if (val.length < 3) return 'Subdomain must be at least 3 characters.';
        if (val.length > 50) return 'Subdomain must not exceed 50 characters.';
        if (!/^[a-z0-9-]+$/.test(val)) return 'Subdomain may only contain lowercase letters, numbers, and hyphens.';
        return '';
    },
    per_student_rate(field) {
        const val = field.value.trim();
        if (val === '') return 'Please enter a rate per student.';
        if (parseInt(val, 10) < 0) return 'Rate cannot be negative.';
        return '';
    },
    billing_cycle(field) {
        return field.value === '' ? 'Please select a billing cycle.' : '';
    },
    admin_name(field) {
        const val = field.value.trim();
        if (!val) return 'Admin full name is required.';
        if (val.length > 255) return 'Admin name must not exceed 255 characters.';
        return '';
    },
    admin_email(field) {
        const val = field.value.trim();
        if (!val) return 'Admin email is required.';
        if (!emailRegex.test(val)) return 'Please enter a valid admin email address.';
        return '';
    },
    admin_password(field) {
        const val = field.value;
        if (!val) return 'Admin password is required.';
        if (val.length < 8) return 'Admin password must be at least 8 characters.';
        return '';
    },
};

function getFeedbackContainer(field) {
    return field.closest('.input-group') || field.parentElement;
}

function setFieldValidationState(field, errorMessage) {
    const container = getFeedbackContainer(field);
    let feedback = container.querySelector('.invalid-feedback');

    if (errorMessage) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            container.appendChild(feedback);
        }
        feedback.textContent = errorMessage;
        return false;
    }

    field.classList.remove('is-invalid');
    const hasValue = field.type === 'file'
        ? (field.files && field.files.length > 0)
        : field.value.trim() !== '';
    field.classList.toggle('is-valid', hasValue);
    if (feedback) {
        feedback.textContent = '';
    }
    return true;
}

function validateField(field) {
    const validator = fieldValidators[field.name];
    if (!validator) return true;
    const valid = setFieldValidationState(field, validator(field));
    updateLiveSidebar();
    return valid;
}

function setChecklistState(elementId, isReady) {
    const el = document.getElementById(elementId);
    if (!el) return;
    el.classList.toggle('is-ready', isReady);
    const icon  = el.querySelector('i');
    const badge = el.querySelector('.badge');
    if (isReady) {
        icon.className = 'ti tabler-circle-check me-2 text-success';
        badge.className = 'badge bg-label-success';
        badge.textContent = 'Ready';
    } else {
        icon.className = 'ti tabler-circle-dashed me-2 text-muted';
        badge.className = 'badge bg-label-secondary';
        badge.textContent = 'Pending';
    }
}

function updateLiveSidebar() {
    document.getElementById('previewSchoolName').textContent = nameInput.value.trim() || 'New School Name';
    document.getElementById('previewSchoolNameHi').textContent = nameHiInput.value.trim() || 'स्कूल का नाम';

    const identityReady = fieldValidators.school_name(nameInput) === '';
    const contactReady  = fieldValidators.email(document.getElementById('schoolEmailInput')) === '';
    const billingReady  = fieldValidators.subdomain(subdomainInput) === ''
                       && fieldValidators.per_student_rate(rateInput) === ''
                       && fieldValidators.billing_cycle(billingCycleSelect) === '';
    const adminReady    = fieldValidators.admin_name(document.getElementById('adminNameInput')) === ''
                       && fieldValidators.admin_email(document.getElementById('adminEmailInput')) === ''
                       && fieldValidators.admin_password(document.getElementById('adminPassword')) === '';

    setChecklistState('checkIdentity', identityReady);
    setChecklistState('checkContact', contactReady);
    setChecklistState('checkBilling', billingReady);
    setChecklistState('checkAdmin', adminReady);

    const readyCount = [identityReady, contactReady, billingReady, adminReady].filter(Boolean).length;
    const badge = document.getElementById('readinessCount');
    badge.textContent = `${readyCount} / 4 Ready`;
    badge.className = readyCount === 4 ? 'badge bg-label-success' : 'badge bg-label-primary';
}

Object.keys(fieldValidators).forEach(name => {
    const field = provisionForm.querySelector(`[name="${name}"]`);
    if (!field) return;
    const evt = (field.tagName === 'SELECT' || field.type === 'file') ? 'change' : 'input';
    field.addEventListener(evt, () => validateField(field));
    field.addEventListener('blur', () => {
        if (field.value !== '' || field.classList.contains('is-invalid')) {
            validateField(field);
        }
    });
});

// Initialize previews on page load (handles old() values after validation redirect)
updatePreview();
syncPlanSelection(true);
updateBillingPreview();
updateLiveSidebar();

// Validate before submit & prevent double-submit only when valid
provisionForm.addEventListener('submit', function (e) {
    let firstInvalid = null;

    Object.keys(fieldValidators).forEach(name => {
        const field = provisionForm.querySelector(`[name="${name}"]`);
        if (!field) return;
        if (!validateField(field) && !firstInvalid) {
            firstInvalid = field;
        }
    });

    if (firstInvalid) {
        e.preventDefault();
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstInvalid.focus({ preventScroll: true });
        return;
    }

    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Provisioning…';
});
</script>
@endpush

@endsection
