@extends('layouts.tenant')

@section('title', __('homework.hero.student_title') . ' - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Section Header --}}
    <div class="card stu-card mb-4">
        <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-notebook text-primary fs-4"></i>
                    <span>{{ __('homework.hero.student_title') }}</span>
                </h5>
                <small class="text-muted">{{ __('homework.hero.student_subtitle') }}</small>
            </div>
            <span class="badge bg-label-primary rounded-pill px-3 py-2 fw-semibold align-self-start align-self-sm-center">
                {{ $student->class_section }}
            </span>
        </div>
    </div>

    @include('tenant.partials.homework-portal-feed', [
        'filterAction' => route('tenant.student.homework'),
        'downloadUrlBuilder' => fn ($hw, $att) => route('tenant.student.homework.download', [$hw, $att]),
    ])

</div>
@endsection
