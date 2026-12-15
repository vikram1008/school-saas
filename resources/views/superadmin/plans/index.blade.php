@extends('layouts.superadmin.superadmin')

@section('title', 'ERP Plans')

@section('content')
{{-- Hero Banner --}}
<x-hero-banner
  badge="Module Bundles & Pricing"
  badgeIcon="packages"
  title="ERP Subscription Plans"
  subtitle="Predefined module bundles with flexible per-school custom rates and add-ons."
  gradient="dark"
>
  <x-slot:stats>
    <div class="app-hero-stat-box">
      <div style="color:rgba(255,255,255,.7); font-size:.72rem; margin-bottom:.15rem;">Plans</div>
      <div style="color:#fff; font-weight:800; font-size:1.5rem; line-height:1.1;">{{ $plans->count() }}</div>
      <div style="color:rgba(255,255,255,.7); font-size:.7rem;">Total</div>
    </div>
    <div class="app-hero-stat-box" style="border-color:rgba(40,199,111,.35); background:rgba(40,199,111,.16);">
      <div style="color:rgba(255,255,255,.7); font-size:.72rem; margin-bottom:.15rem;">Active</div>
      <div style="color:#28c76f; font-weight:800; font-size:1.5rem; line-height:1.1;">{{ $plans->where('is_active', true)->count() }}</div>
      <div style="color:rgba(255,255,255,.7); font-size:.7rem;">Available</div>
    </div>
  </x-slot:stats>
  <x-slot:actions>
    <x-button href="{{ route('superadmin.plans.create') }}" variant="primary" icon="plus" class="fw-semibold px-4 shadow-sm text-nowrap">
      New ERP Plan
    </x-button>
  </x-slot:actions>
</x-hero-banner>

{{-- Alerts --}}
@if(session('success'))
  <x-alert color="success" class="mb-4">{{ session('success') }}</x-alert>
@endif
@if(session('error'))
  <x-alert color="danger" class="mb-4">{{ session('error') }}</x-alert>
@endif

{{-- Core Platform Info Strip --}}
<div class="card app-card mb-4 border-start border-3 border-primary">
  <div class="card-body py-3 px-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-3">
      <span class="avatar-initial rounded bg-label-primary" style="width:40px;height:40px;display:inline-flex;align-items:center;justify-content:center;border-radius:.65rem!important;flex-shrink:0;">
        <i class="ti tabler-shield-lock text-primary fs-5"></i>
      </span>
      <div class="small">
        <span class="fw-semibold text-heading">Core Platform Always Included:</span>
        <span class="text-muted">{{ collect($coreModules)->pluck('label')->implode(', ') }}.</span>
        <span class="text-muted">Plan pricing acts as a standard reference — individual schools can negotiate custom rates and extra add-on modules.</span>
      </div>
    </div>
    <span class="badge bg-label-primary rounded-pill flex-shrink-0 px-3 py-2">
      {{ $totalModulesCount }} Configurable Modules
    </span>
  </div>
</div>

{{-- Plans Grid --}}
@if($plans->isEmpty())
  <div class="card app-card">
    <div class="card-body p-0">
      <x-empty-state
        icon="packages"
        color="primary"
        title="No ERP plans created yet."
        description="Create your first ERP plan to group modules into reusable tiers for schools."
      >
        <x-slot:action>
          <x-button href="{{ route('superadmin.plans.create') }}" variant="primary" icon="plus" class="rounded-pill px-4">
            Create First Plan
          </x-button>
        </x-slot:action>
      </x-empty-state>
    </div>
  </div>
@else
  <div class="row g-4">
    @foreach($plans as $plan)
      @php
        $includedKeys = $plan->normalizedIncludedModules();
        $color = $plan->badge_color ?: 'primary';
      @endphp
      <div class="col-md-6 col-xl-4">
        <div class="card app-card h-100 overflow-hidden {{ $plan->is_popular ? 'border-2 border-' . $color : '' }}">
          {{-- Top Accent Strip --}}
          <div style="height:4px; background:var(--bs-{{ $color }});"></div>

          <div class="card-header app-card-header-bordered d-flex align-items-start justify-content-between gap-2">
            <div class="min-w-0">
              <div class="d-flex align-items-center gap-1 flex-wrap mb-2">
                <span class="badge bg-label-primary" style="font-size:.68rem;">Tier #{{ $plan->display_order }}</span>
                @if($plan->badge_label)
                  <span class="badge bg-label-{{ $color }} rounded-pill" style="font-size:.7rem;">{{ $plan->badge_label }}</span>
                @endif
                @if($plan->is_popular)
                  <span class="badge bg-{{ $color }} rounded-pill" style="font-size:.68rem;">
                    <i class="ti tabler-star-filled me-1"></i>Popular
                  </span>
                @endif
                @if(! $plan->is_active)
                  <span class="badge bg-label-danger rounded-pill" style="font-size:.68rem;">Inactive</span>
                @endif
              </div>
              <h5 class="mb-0 fw-bold text-truncate">{{ $plan->name }}</h5>
              <span class="text-muted small font-monospace">{{ $plan->slug }}</span>
            </div>

            <span class="badge bg-label-{{ $plan->tenants_count > 0 ? 'success' : 'secondary' }} rounded-pill flex-shrink-0">
              {{ $plan->tenants_count }} {{ Str::plural('school', $plan->tenants_count) }}
            </span>
          </div>

          <div class="card-body d-flex flex-column pt-3">
            @if($plan->description)
              <p class="text-muted small mb-3" style="line-height:1.5;">{{ $plan->description }}</p>
            @endif

            {{-- Reference Pricing Box --}}
            <div class="p-3 rounded-3 mb-3"
                 style="background:rgba(var(--bs-{{ $color }}-rgb, 105, 108, 255), 0.05); border:1px solid rgba(var(--bs-{{ $color }}-rgb, 105, 108, 255), 0.18);">
              <div class="d-flex justify-content-between align-items-baseline mb-2">
                <span class="text-muted small fw-medium">Standard Rate</span>
                <div class="text-end">
                  <span class="fw-bolder fs-4 text-{{ $color }}">₹{{ number_format($plan->per_student_rate) }}</span>
                  <span class="text-muted small">/student/mo</span>
                </div>
              </div>
              <div class="d-flex justify-content-between pt-2 small text-muted" style="border-top:1px dashed var(--app-border-subtle);">
                <span>Monthly Base: <strong class="text-heading">₹{{ number_format((float) $plan->monthly_price) }}</strong></span>
                <span>Annual: <strong class="text-heading">₹{{ number_format((float) $plan->annual_price) }}</strong></span>
              </div>
            </div>

            {{-- Included Modules --}}
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small fw-bold text-uppercase text-muted" style="font-size:.68rem; letter-spacing:.06em;">
                Included Modules
              </span>
              <span class="badge bg-label-success rounded-pill" style="font-size:.7rem;">
                {{ count($includedKeys) }} / {{ $totalModulesCount }}
              </span>
            </div>

            <div class="d-flex flex-wrap gap-1 mb-1 flex-grow-1 align-content-start">
              @forelse($includedKeys as $moduleKey)
                @php $modMeta = \App\Support\ModuleRegistry::meta($moduleKey); @endphp
                <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-2 small"
                      style="background:var(--app-surface-bg); border:1px solid var(--app-border-subtle); font-size:.73rem; color:var(--bs-heading-color);">
                  <i class="ti {{ $modMeta['icon'] ?? 'tabler-check' }} text-{{ $modMeta['color'] ?? 'primary' }}" style="font-size:.82rem;"></i>
                  <span>{{ \App\Support\ModuleRegistry::label($moduleKey) }}</span>
                </span>
              @empty
                <span class="text-muted small fst-italic">Core platform only (no add-on modules selected)</span>
              @endforelse
            </div>
          </div>

          <div class="card-footer app-card-footer-bordered d-flex justify-content-between align-items-center gap-2">
            <a href="{{ route('superadmin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
              <i class="ti tabler-edit me-1"></i> Edit Plan
            </a>
            <form action="{{ route('superadmin.plans.destroy', $plan) }}" method="POST"
                  onsubmit="return confirm('Delete ERP Plan {{ addslashes($plan->name) }}?')">
              @csrf
              @method('DELETE')
              <button type="submit"
                      class="btn btn-sm btn-outline-danger rounded-pill px-3"
                      {{ $plan->tenants_count > 0 ? 'disabled' : '' }}
                      title="{{ $plan->tenants_count > 0 ? 'Reassign schools before deleting' : 'Delete plan' }}">
                <i class="ti tabler-trash me-1"></i> Delete
              </button>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@endif
@endsection
