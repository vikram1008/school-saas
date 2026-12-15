@extends('layouts.superadmin.superadmin')

@section('title', 'Edit Plan · ' . $plan->name)

@section('content')
<x-hero-banner
  badge="Edit ERP Plan"
  badgeIcon="packages"
  title="{{ $plan->name }}"
  subtitle="Update module bundle, display order, badge, and standard reference pricing."
  gradient="dark"
>
  <x-slot:actions>
    <a href="{{ route('superadmin.plans.index') }}"
       class="btn fw-semibold text-nowrap"
       style="background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.28); color:#fff; border-radius:.65rem;">
      <i class="ti tabler-arrow-left me-1"></i> Back to Plans
    </a>
  </x-slot:actions>
</x-hero-banner>

@if($errors->any())
  <x-alert color="danger" title="Please fix the following errors:" class="mb-4">
    <ul class="mb-0 mt-1 ps-3 small">
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </x-alert>
@endif

<form action="{{ route('superadmin.plans.update', $plan) }}" method="POST">
  @csrf
  @method('PUT')

  @include('superadmin.plans.partials.form', [
      'plan' => $plan,
      'groupedModules' => $groupedModules,
      'coreModules' => $coreModules,
      'badgeColors' => $badgeColors,
      'selectedModules' => $selectedModules,
      'assignedSchoolsCount' => $assignedSchoolsCount,
  ])

  <div class="card app-card">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span class="text-muted small">
        <i class="ti tabler-building text-primary me-1"></i>
        Currently assigned to <strong>{{ $assignedSchoolsCount }}</strong> {{ Str::plural('school', $assignedSchoolsCount) }}.
      </span>
      <div class="d-flex gap-2">
        <a href="{{ route('superadmin.plans.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
          <i class="ti tabler-device-floppy me-1"></i> Save Plan Changes
        </button>
      </div>
    </div>
  </div>
</form>
@endsection
