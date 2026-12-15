@extends('layouts.tenant')

@section('title', __('calendar.hero.title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/fullcalendar/fullcalendar.scss',
        'resources/assets/vendor/scss/pages/app-calendar.scss',
    ])
@endsection

@section('page-style')
    @include('tenant.calendar.partials.calendar-styles')
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/fullcalendar/fullcalendar.js'])
@endsection

@section('page-script')
    @include('tenant.calendar.partials.calendar-scripts')
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #8b5cf6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.1); top: -60px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-calendar-event" style="font-size:.85rem;"></i>
                        {{ $canManage ? __('calendar.hero.badge_manage') : __('calendar.hero.badge_view') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('calendar.hero.title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        {{ $canManage ? __('calendar.hero.subtitle_manage') : __('calendar.hero.subtitle_view') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @include('tenant.calendar.partials.calendar-workspace')
</div>
@endsection
