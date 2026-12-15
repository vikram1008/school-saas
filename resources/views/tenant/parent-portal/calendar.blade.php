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
<div class="parent-portal-calendar">
    {{-- Header & Back Button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="{{ __('calendar.actions.back_to_calendar') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('calendar.hero.title') }}</h4>
                <p class="text-muted small mb-0">
                    {{ tenant('school_name') }} · {{ __('calendar.hero.parent_subtitle') }}
                </p>
            </div>
        </div>
    </div>

    @include('tenant.calendar.partials.calendar-workspace', [
        'canManage' => false,
        'studentFilterOptions' => $parent->students,
    ])
</div>
@endsection
