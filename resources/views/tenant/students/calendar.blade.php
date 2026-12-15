@extends('layouts.tenant')

@section('title', __('calendar.hero.title') . ' - ' . ($student->full_name ?? $student->first_name))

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
<div class="stu-portal">
    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Section Header --}}
    <div class="card stu-card mb-4">
        <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-calendar-event text-primary fs-4"></i>
                    <span>{{ __('calendar.hero.title') }}</span>
                </h5>
                <small class="text-muted">{{ __('calendar.hero.student_subtitle', ['class' => $student->class?->name ?? __('calendar.hero.your_class')]) }}</small>
            </div>
        </div>
    </div>

    @include('tenant.calendar.partials.calendar-workspace', [
        'canManage' => false,
    ])
</div>
@endsection
