@extends('layouts.tenant')
@section('title', 'Edit Permissions — ' . $staffUser->name)
@section('content')

{{-- Hero Banner --}}
<div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #a78bfa 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
    <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
    <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
    <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem;">
                        <i class="ti tabler-shield-check" style="font-size:.85rem;"></i>
                        Access Control
                    </span>
                    <span style="display:inline-flex; align-items:center; background:rgba(255,255,255,.2); color:#fff; font-size:.72rem; font-weight:600; padding:.25rem .75rem; border-radius:50rem;">
                        {{ ucfirst($staffUser->role) }}
                    </span>
                </div>
                <h4 class="mb-1" style="color:#fff; font-weight:700;">Edit Permissions — {{ $staffUser->name }}</h4>
                <p class="mb-0" style="color:rgba(255,255,255,.85);">Customize granular module-level access permissions for this staff member.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <form method="POST" action="{{ route('tenant.staff.permissions.defaults', $staffUser->id) }}">
                    @csrf @method('PUT')
                    <button type="submit" class="btn fw-semibold px-3"
                            style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;"
                            onclick="return confirm('Reset to role defaults?')">
                        <i class="ti tabler-refresh me-1"></i> Reset Defaults
                    </button>
                </form>
                <a href="{{ route('tenant.staff.permissions.index') }}" class="btn fw-semibold px-3"
                   style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                    <i class="ti tabler-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
  <div class="alert alert-success alert-dismissible fade show mb-4"><i class="ti tabler-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

<form method="POST" action="{{ route('tenant.staff.permissions.update', $staffUser->id) }}">
  @csrf @method('PUT')
  <div class="row g-4">
    @foreach($grouped as $groupName => $items)
      <div class="col-lg-6">
        <div class="card" style="border-radius:1rem;border:none;">
          <div class="card-header py-3">
            <h6 class="mb-0 fw-bold text-uppercase small text-muted">{{ $groupName }}</h6>
          </div>
          <div class="card-body d-flex flex-column gap-3">
            @foreach($items as $item)
              @php $isModuleEnabled = $item['module_enabled'] ?? true; @endphp
              <div class="d-flex align-items-center justify-content-between p-3 rounded-3 {{ $isModuleEnabled ? '' : 'bg-body-tertiary opacity-75' }}" style="border:1px solid var(--bs-border-color);">
                <div class="d-flex align-items-center gap-3">
                  <span class="avatar-initial rounded {{ $isModuleEnabled ? 'bg-label-primary' : 'bg-label-secondary' }}" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                    <i class="ti {{ $item['icon'] }} {{ $isModuleEnabled ? 'text-primary' : 'text-secondary' }}"></i>
                  </span>
                  <div>
                    <div class="fw-semibold d-flex align-items-center gap-2 flex-wrap" style="font-size:.875rem;">
                      <span>{{ $item['label'] }}</span>
                      @if(! $isModuleEnabled)
                        <span class="badge bg-label-warning" style="font-size:.65rem;">
                          <i class="ti tabler-lock me-1"></i>Disabled by Super Admin
                        </span>
                      @endif
                    </div>
                    <div class="text-muted" style="font-size:.75rem;">{{ $item['description'] }}</div>
                  </div>
                </div>
                <div class="form-check form-switch ms-3 mb-0">
                  <input class="form-check-input" type="checkbox" role="switch"
                    name="{{ $item['key'] }}"
                    id="perm_{{ $item['key'] }}"
                    style="width:2.5rem;height:1.25rem;{{ $isModuleEnabled ? 'cursor:pointer;' : 'cursor:not-allowed;' }}"
                    {{ ($isModuleEnabled && $permissions->{$item['key']}) ? 'checked' : '' }}
                    {{ $isModuleEnabled ? '' : 'disabled' }}>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ route('tenant.staff.permissions.index') }}" class="btn btn-outline-secondary rounded-pill">Cancel</a>
    <button type="submit" class="btn btn-primary rounded-pill px-4">
      <i class="ti tabler-device-floppy me-1"></i>Save Permissions
    </button>
  </div>
</form>
@endsection
