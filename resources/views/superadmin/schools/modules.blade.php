@extends('layouts.superadmin.superadmin')

@section('title', 'Module Access · ' . $school->school_name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

  {{-- Hero Header --}}
  <div class="card mb-4" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
    <span style="position:absolute;width:280px;height:280px;border-radius:50%;background:rgba(105,108,255,.1);top:-90px;right:-70px;pointer-events:none;"></span>
    <div class="card-body py-4 px-4" style="position:relative;z-index:1;">
      <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
          <a href="{{ route('superadmin.schools.show', $school) }}" class="btn btn-icon" style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:#fff;border-radius:.6rem;flex-shrink:0;">
            <i class="ti tabler-arrow-left"></i>
          </a>
          <div style="width:58px;height:58px;border-radius:.75rem;background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;padding:4px;">
            <img src="{{ $school->logo_url }}" alt="{{ $school->school_name }}" style="max-width:50px;max-height:50px;object-fit:contain;">
          </div>
          <div>
            <span class="badge rounded-pill mb-1" style="background:rgba(105,108,255,.25);color:#c7d2fe;font-size:.7rem;">
              <i class="ti tabler-apps me-1"></i>Module Access Control
            </span>
            <h4 class="fw-bold mb-0" style="color:#fff;">{{ $school->school_name }}</h4>
            <p class="mb-0 small" style="color:rgba(255,255,255,.65);">
              Enable or restrict specific modules for this school ({{ $enabledCount }} of {{ $totalModules }} active)
            </p>
          </div>
        </div>

        <div class="d-flex gap-2 flex-wrap">
          <a href="{{ route('superadmin.schools.show', $school) }}" class="btn btn-outline-light fw-semibold" style="border-radius:.7rem;">
            <i class="ti tabler-eye me-1"></i> School Profile
          </a>
          <a href="{{ route('superadmin.schools.edit', $school) }}" class="btn btn-outline-info fw-semibold" style="border-radius:.7rem;">
            <i class="ti tabler-edit me-1"></i> Edit Details
          </a>
        </div>
      </div>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" style="border-radius:.85rem; border:none; border-left: 4px solid #28c76f; background:rgba(40,199,111,.1);">
      <i class="ti tabler-circle-check me-2 text-success"></i> {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger alert-dismissible mb-4" style="border-radius:.85rem; border:none; border-left: 4px solid #ff4b4b; background:rgba(255,75,75,.1);">
      <i class="ti tabler-alert-circle me-2 text-danger"></i> {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  {{-- ERP Plan Assignment Card --}}
  <div class="card mb-4" style="border-radius:1rem; border:none;">
    <div class="card-header py-3 border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2" style="background:transparent;">
      <div class="d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-primary" style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem!important;flex-shrink:0;">
          <i class="ti tabler-packages text-primary"></i>
        </span>
        <div>
          <h5 class="mb-0 fw-bold">
            ERP Plan Assignment
            @if($school->plan)
              <span class="badge bg-label-{{ $school->plan->badge_color ?: 'primary' }} rounded-pill ms-2" style="font-size:.75rem;">
                {{ $school->plan->name }}
              </span>
            @else
              <span class="badge bg-label-secondary rounded-pill ms-2" style="font-size:.75rem;">Custom / No Plan</span>
            @endif
          </h5>
          <p class="text-muted small mb-0">
            Assigning a plan enables its module group automatically. Agreed school rate: <strong>₹{{ number_format($school->per_student_rate) }}/student/mo</strong>.
            @if(count($addonModules ?? []) > 0)
              · <span class="text-warning fw-semibold">{{ count($addonModules) }} add-on {{ Str::plural('module', count($addonModules)) }} enabled</span>
            @endif
            @if(count($removedPlanModules ?? []) > 0)
              · <span class="text-danger fw-semibold">{{ count($removedPlanModules) }} plan {{ Str::plural('module', count($removedPlanModules)) }} excluded</span>
            @endif
          </p>
        </div>
      </div>

      @if($school->plan && $school->hasModuleOverrides())
        <form action="{{ route('superadmin.schools.modules.reset-plan', $school) }}" method="POST">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-3">
            <i class="ti tabler-restore me-1"></i> Reset to Plan Defaults
          </button>
        </form>
      @endif
    </div>
    <div class="card-body pt-3">
      <form action="{{ route('superadmin.schools.modules.assign-plan', $school) }}" method="POST" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-5">
          <label class="form-label fw-semibold small" for="assignPlanSelect">Select ERP Plan</label>
          <select name="plan_id" id="assignPlanSelect" class="form-select" required>
            <option value="">Choose an ERP plan...</option>
            @foreach($plans as $planOption)
              <option value="{{ $planOption->id }}" {{ (int) $school->plan_id === (int) $planOption->id ? 'selected' : '' }}>
                {{ $planOption->name }} ({{ $planOption->includedModuleCount() }} modules · Std ₹{{ $planOption->per_student_rate }}/student)
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="preserve_addons" value="1" id="preserveAddonsCheck">
            <label class="form-check-label small" for="preserveAddonsCheck">Keep currently enabled add-on modules</label>
          </div>
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="apply_plan_rate" value="1" id="applyPlanRateCheck">
            <label class="form-check-label small" for="applyPlanRateCheck">Also update school rate to plan standard</label>
          </div>
        </div>
        <div class="col-md-3 text-md-end">
          <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold w-100 w-md-auto">
            <i class="ti tabler-check me-1"></i> Apply Plan
          </button>
        </div>
      </form>
    </div>
  </div>

  <form action="{{ route('superadmin.schools.modules.update', $school) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="card mb-4" style="border-radius:1rem; border:none;">
      <div class="card-header py-3 border-bottom d-flex align-items-center justify-content-between" style="background:transparent;">
        <div>
          <h5 class="mb-0 fw-bold">School Module Permissions</h5>
          <p class="text-muted small mb-0">Toggle modules or enable add-ons from other plans for <strong>{{ $school->school_name }}</strong> without changing its assigned plan.</p>
        </div>
      </div>
      <div class="card-body pt-4">
        @include('superadmin.schools.partials.module-toggles', [
            'groupedModules' => $groupedModules,
            'coreModules' => $coreModules,
            'resolvedModules' => $resolvedModules,
            'planIncludedModules' => $school->plan?->normalizedIncludedModules(),
        ])
      </div>
      <div class="card-footer border-top d-flex justify-content-between align-items-center flex-wrap gap-2 py-3" style="background:transparent;">
        <span class="text-muted small">
          <i class="ti tabler-info-circle me-1"></i>
          Disabling a module preserves all existing records in <code>school_{{ $school->id }}</code>.
        </span>
        <div class="d-flex gap-2">
          <a href="{{ route('superadmin.schools.show', $school) }}" class="btn btn-outline-secondary rounded-pill px-4">
            Cancel
          </a>
          <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
            <i class="ti tabler-device-floppy me-1"></i> Save Module Permissions
          </button>
        </div>
      </div>
    </div>
  </form>

</div>
@endsection
