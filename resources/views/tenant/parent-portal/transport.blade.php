@extends('layouts.tenant')

@section('title', __('transport.menu.my_transport') . ' — ' . $student->localized_full_name)

@section('content')
<div class="parent-portal-transport">
    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="{{ __('student.parent_portal.back_dashboard') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->localized_full_name }}</h4>
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">{{ $student->class_section }}</span>
                    @if($activeYear)
                        <span class="badge bg-label-secondary rounded-pill px-2 py-1">{{ $activeYear->name }}</span>
                    @endif
                </div>
                <p class="text-muted small mb-0">
                    School Bus Route, Crew &amp; Stop Schedule / स्कूल बस एवं परिवहन विवरण
                </p>
            </div>
        </div>
    </div>

    {{-- Sibling Switcher --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> {{ __('student.timetable.select_child') }}
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.transport', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @include('tenant.transport._portal_transport_details', ['allocation' => $allocation])
</div>
@endsection
