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

  <form action="{{ route('superadmin.schools.modules.update', $school) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="card mb-4" style="border-radius:1rem; border:none;">
      <div class="card-header py-3 border-bottom d-flex align-items-center justify-content-between" style="background:transparent;">
        <div>
          <h5 class="mb-0 fw-bold">School Module Permissions</h5>
          <p class="text-muted small mb-0">Toggle modules on or off for <strong>{{ $school->school_name }}</strong>. Changes take effect immediately.</p>
        </div>
      </div>
      <div class="card-body pt-4">
        @include('superadmin.schools.partials.module-toggles', [
            'groupedModules' => $groupedModules,
            'coreModules' => $coreModules,
            'resolvedModules' => $resolvedModules,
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
