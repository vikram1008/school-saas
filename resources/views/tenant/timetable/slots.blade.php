@extends('layouts.tenant')

@section('title', 'Period Slots')

@section('page-style')
<style>
    /* Period Slots Workspace — Scoped Styles (.tt-*) */
    .tt-card {
        border-radius: 1rem;
        border: 1px solid var(--bs-border-color);
        background-color: var(--bs-card-bg);
        box-shadow: 0 2px 10px rgba(67, 89, 113, 0.05);
    }

    [data-bs-theme="dark"] .tt-card {
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22);
    }

    /* Summary KPI Pills */
    .tt-stat-pill {
        border-radius: 0.9rem;
        border: 1px solid var(--bs-border-color);
        background: var(--bs-card-bg);
        padding: 0.85rem 1rem;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .tt-stat-pill:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(67, 89, 113, 0.08);
    }

    .tt-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 0.7rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    /* Class & Section Quick Selector */
    .tt-class-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.42rem 0.85rem;
        border-radius: 50rem;
        border: 1px solid var(--bs-border-color);
        background: var(--bs-body-bg);
        color: var(--bs-body-color);
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .tt-class-chip:hover {
        border-color: var(--bs-primary);
        color: var(--bs-primary);
        background: rgba(105, 108, 255, 0.06);
    }

    .tt-class-chip.active {
        background: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #fff;
        box-shadow: 0 3px 10px rgba(105, 108, 255, 0.25);
    }

    .tt-section-pill {
        border-radius: 0.55rem;
        padding: 0.35rem 0.75rem;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--bs-border-color);
        color: var(--bs-body-color);
        background: var(--bs-body-bg);
        transition: all 0.15s ease;
    }

    .tt-section-pill:hover {
        border-color: var(--bs-primary);
        color: var(--bs-primary);
    }

    .tt-section-pill.active {
        background: rgba(105, 108, 255, 0.12);
        border-color: var(--bs-primary);
        color: var(--bs-primary);
    }

    /* Sticky Builder Column on Desktop */
    @media (min-width: 992px) {
        .tt-builder-sticky {
            position: sticky;
            top: 5.25rem;
        }
    }

    /* Add / Edit Period Slot Studio Card */
    .tt-builder-card {
        border-radius: 1rem;
        border: 1px solid var(--bs-border-color);
        background-color: var(--bs-card-bg);
        box-shadow: 0 6px 22px rgba(67, 89, 113, 0.08);
        overflow: hidden;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    [data-bs-theme="dark"] .tt-builder-card {
        box-shadow: 0 8px 26px rgba(0, 0, 0, 0.3);
    }

    .tt-builder-card.is-editing {
        border-color: rgba(255, 159, 67, 0.65);
        box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.14), 0 8px 24px rgba(67, 89, 113, 0.1);
    }

    .tt-builder-header {
        padding: 1.1rem 1.3rem;
        border-bottom: 1px solid var(--bs-border-color);
        background: linear-gradient(135deg, rgba(105, 108, 255, 0.06) 0%, rgba(139, 92, 246, 0.04) 100%);
    }

    .tt-builder-card.is-editing .tt-builder-header {
        background: linear-gradient(135deg, rgba(255, 159, 67, 0.12) 0%, rgba(255, 159, 67, 0.04) 100%);
    }

    .tt-builder-title-icon {
        width: 36px;
        height: 36px;
        border-radius: 0.65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .tt-micro-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--bs-secondary-color);
        margin-bottom: 0.45rem;
        display: block;
    }

    /* Slot Type Segmented Cards */
    .tt-type-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.6rem;
    }

    .tt-type-btn {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.65rem 0.75rem;
        border-radius: 0.75rem;
        border: 1.5px solid var(--bs-border-color);
        background: var(--bs-body-bg);
        text-align: left;
        cursor: pointer;
        transition: all 0.16s ease;
        width: 100%;
    }

    .tt-type-btn:hover {
        border-color: rgba(105, 108, 255, 0.45);
        transform: translateY(-1px);
    }

    .tt-type-btn[data-slot-type="period"].is-active {
        border-color: var(--bs-primary);
        background: rgba(105, 108, 255, 0.09);
        box-shadow: 0 0 0 2px rgba(105, 108, 255, 0.12);
    }

    .tt-type-btn[data-slot-type="break"].is-active {
        border-color: #ff9f43;
        background: rgba(255, 159, 67, 0.1);
        box-shadow: 0 0 0 2px rgba(255, 159, 67, 0.14);
    }

    .tt-type-icon {
        width: 32px;
        height: 32px;
        border-radius: 0.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    /* Period Number Stepper */
    .tt-stepper {
        display: flex;
        align-items: stretch;
        border: 1px solid var(--bs-border-color);
        border-radius: 0.55rem;
        overflow: hidden;
        background: var(--bs-body-bg);
    }

    .tt-stepper:focus-within {
        border-color: var(--bs-primary);
        box-shadow: 0 0 0 0.2rem rgba(105, 108, 255, 0.18);
    }

    .tt-stepper-btn {
        width: 34px;
        border: none;
        background: rgba(67, 89, 113, 0.04);
        color: var(--bs-heading-color);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    [data-bs-theme="dark"] .tt-stepper-btn {
        background: rgba(255, 255, 255, 0.05);
    }

    .tt-stepper-btn:hover {
        background: rgba(105, 108, 255, 0.14);
        color: var(--bs-primary);
    }

    .tt-stepper input {
        border: none !important;
        box-shadow: none !important;
        text-align: center;
        font-weight: 700;
        padding-left: 0.25rem;
        padding-right: 0.25rem;
        background: transparent !important;
        -moz-appearance: textfield;
    }

    .tt-stepper input::-webkit-outer-spin-button,
    .tt-stepper input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    /* Quick Name Chips */
    .tt-chip-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
    }

    .tt-chip {
        border: 1px solid var(--bs-border-color);
        background: var(--bs-body-bg);
        color: var(--bs-body-color);
        border-radius: 50rem;
        padding: 0.2rem 0.6rem;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.14s ease;
        line-height: 1.3;
    }

    .tt-chip:hover {
        border-color: var(--bs-primary);
        color: var(--bs-primary);
        background: rgba(105, 108, 255, 0.06);
    }

    .tt-chip.is-active {
        background: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #fff;
        box-shadow: 0 2px 8px rgba(105, 108, 255, 0.25);
    }

    /* Timing Studio Sub-panel */
    .tt-timing-panel {
        border-radius: 0.85rem;
        border: 1px solid var(--bs-border-color);
        background: rgba(67, 89, 113, 0.03);
        padding: 0.85rem 0.95rem;
    }

    [data-bs-theme="dark"] .tt-timing-panel {
        background: rgba(255, 255, 255, 0.03);
    }

    .tt-time-wrap {
        position: relative;
    }

    .tt-time-wrap .tt-time-icon {
        position: absolute;
        left: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--bs-primary);
        pointer-events: none;
        z-index: 4;
        font-size: 0.95rem;
    }

    .tt-time-wrap .form-control {
        padding-left: 2.1rem;
        font-weight: 600;
        font-size: 0.875rem;
        cursor: pointer;
        background-color: var(--bs-body-bg);
    }

    /* Day Scope Pills */
    .tt-day-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
    }

    .tt-day-btn {
        border: 1px solid var(--bs-border-color);
        background: var(--bs-body-bg);
        color: var(--bs-body-color);
        border-radius: 0.5rem;
        padding: 0.3rem 0.62rem;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .tt-day-btn:hover {
        border-color: var(--bs-primary);
        color: var(--bs-primary);
    }

    .tt-day-btn.is-active {
        background: var(--bs-primary);
        border-color: var(--bs-primary);
        color: #fff;
        box-shadow: 0 2px 6px rgba(105, 108, 255, 0.22);
    }

    /* Live Preview Strip */
    .tt-preview-strip {
        border-radius: 0.8rem;
        border: 1px dashed rgba(105, 108, 255, 0.4);
        background: rgba(105, 108, 255, 0.04);
        padding: 0.65rem 0.85rem;
        transition: all 0.16s ease;
    }

    .tt-preview-strip.is-break {
        border-color: rgba(255, 159, 67, 0.5);
        background: rgba(255, 159, 67, 0.06);
    }

    /* Schedule List / Timeline Rows */
    .tt-slot-list {
        display: flex;
        flex-direction: column;
    }

    .tt-slot-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.9rem 1.25rem;
        border-bottom: 1px solid var(--bs-border-color);
        transition: background-color 0.15s ease;
        position: relative;
    }

    .tt-slot-row:last-child {
        border-bottom: none;
    }

    .tt-slot-row:hover {
        background: rgba(67, 89, 113, 0.025);
    }

    [data-bs-theme="dark"] .tt-slot-row:hover {
        background: rgba(255, 255, 255, 0.025);
    }

    .tt-slot-row.is-break {
        background: rgba(255, 159, 67, 0.045);
    }

    .tt-slot-row.is-break:hover {
        background: rgba(255, 159, 67, 0.08);
    }

    .tt-slot-row.is-editing-row {
        background: rgba(255, 159, 67, 0.12);
        box-shadow: inset 3px 0 0 #ff9f43;
    }

    .tt-slot-row.has-overlap {
        box-shadow: inset 3px 0 0 #ff3e1d;
    }

    .tt-period-badge {
        width: 40px;
        height: 40px;
        border-radius: 0.7rem;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        flex-shrink: 0;
        line-height: 1;
    }

    .tt-gap-divider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.3rem 1.25rem;
        font-size: 0.72rem;
        color: var(--bs-secondary-color);
        background: rgba(67, 89, 113, 0.02);
        border-bottom: 1px dashed var(--bs-border-color);
    }

    /* Quick Templates */
    .tt-template-item {
        border: 1px solid var(--bs-border-color);
        border-radius: 0.85rem;
        padding: 0.8rem 0.95rem;
        background: var(--bs-body-bg);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .tt-template-item:hover {
        border-color: rgba(105, 108, 255, 0.4);
        box-shadow: 0 4px 14px rgba(67, 89, 113, 0.06);
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4338ca 0%, #4f46e5 55%, #6366f1 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.08); top: -60px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-clock" style="font-size:.85rem;"></i>
                        Bell Schedule
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Period Slots / कालांश</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">
                        Define period timings, break intervals, and day overrides
                        @if($activeYear)
                            for <strong>{{ $activeYear->name }}</strong>.
                        @else
                            for your school classes.
                        @endif
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($classId && $slots->count() > 0 && $diagnostics['span_start'])
                        <div class="d-none d-xl-block px-3 py-2 rounded-3 text-center me-1" style="background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.25); backdrop-filter: blur(8px);">
                            <span class="d-block" style="font-size: 0.68rem; color: rgba(255,255,255,0.78);">School Span</span>
                            <span class="fw-bold text-white small">{{ $diagnostics['span_start'] }} – {{ $diagnostics['span_end'] }}</span>
                        </div>
                    @endif
                    <a href="{{ route('tenant.timetable.teacher') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                        <i class="icon-base ti tabler-chalkboard me-1"></i> Teacher View
                    </a>
                    <a href="{{ route('tenant.timetable.index', array_filter(['class_id' => $classId, 'section_id' => $sectionId])) }}"
                       class="btn fw-semibold px-3"
                       style="background: #fff; color: #4338ca; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="icon-base ti tabler-calendar-time me-1"></i> Build Timetable
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Flash & Validation Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="icon-base ti tabler-alert-circle mt-1"></i>
                <div>
                    <strong class="d-block">Please fix the following issue:</strong>
                    <ul class="mb-0 ps-3 small mt-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(!$activeYear)
        <div class="card tt-card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-off"
                    color="warning"
                    title="No Active Academic Year"
                    description="Activate an academic year first before configuring class period slots."
                >
                    @if(auth('tenant')->user()?->isSchoolAdmin())
                        <x-slot:action>
                            <x-button href="{{ route('tenant.academic-years.index') }}" variant="primary" icon="calendar" class="rounded-pill">
                                Manage Academic Years
                            </x-button>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        </div>
    @elseif($classes->isEmpty())
        <div class="card tt-card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="door-off"
                    color="info"
                    title="No Classes Found"
                    description="Create classes for {{ $activeYear->name }} before setting up period slots."
                >
                    @if(auth('tenant')->user()?->isSchoolAdmin())
                        <x-slot:action>
                            <x-button href="{{ route('tenant.classes.index') }}" variant="primary" icon="plus" class="rounded-pill">
                                Setup Classes
                            </x-button>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        </div>
    @else

        {{-- Class & Section Filter Bar --}}
        <div class="card tt-card mb-4">
            <div class="card-body py-3 px-4">
                <form method="GET" action="{{ route('tenant.timetable.slots') }}" id="slotFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5 col-lg-4">
                            <label for="filterClassSelect" class="form-label fw-semibold small mb-1">
                                Class <span class="text-muted fw-normal">({{ $activeYear->name }})</span>
                            </label>
                            <select name="class_id" id="filterClassSelect" class="form-select">
                                <option value="">— Select Class —</option>
                                @foreach($classes as $class)
                                    @php $clsCount = (int) ($slotCountsByClass[$class->id] ?? 0); @endphp
                                    <option value="{{ $class->id }}" {{ (int) $classId === (int) $class->id ? 'selected' : '' }}>
                                        {{ $class->name }} ({{ $clsCount }} {{ \Illuminate\Support\Str::plural('slot', $clsCount) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if($sections->count() > 0)
                            <div class="col-md-4 col-lg-3">
                                <label for="filterSectionSelect" class="form-label fw-semibold small mb-1">Section Scope</label>
                                <select name="section_id" id="filterSectionSelect" class="form-select"
                                        onchange="document.getElementById('slotFilterForm').submit()">
                                    <option value="">All Sections (Common)</option>
                                    @foreach($sections as $section)
                                        <option value="{{ $section->id }}" {{ (int) $sectionId === (int) $section->id ? 'selected' : '' }}>
                                            Section {{ $section->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if($classId)
                            <div class="col-md-3 col-lg-5 d-flex justify-content-md-end align-items-center gap-2 flex-wrap">
                                @if($copySources->isNotEmpty())
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm rounded-pill px-3"
                                            data-bs-toggle="modal"
                                            data-bs-target="#copySlotsModal">
                                        <i class="icon-base ti tabler-copy me-1"></i> Copy from Class
                                    </button>
                                @endif
                                <a href="#slotBuilderCard"
                                   class="btn btn-primary btn-sm rounded-pill px-3 d-lg-none"
                                   onclick="document.getElementById('slotPeriodName')?.focus()">
                                    <i class="icon-base ti tabler-plus me-1"></i> Add Slot
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Quick Class Switcher Pills --}}
                    @if($classes->count() <= 14)
                        <div class="d-flex align-items-center flex-wrap gap-2 mt-3 pt-3 border-top">
                            <span class="text-muted small fw-semibold me-1">Quick Switch:</span>
                            @foreach($classes as $class)
                                @php $clsCount = (int) ($slotCountsByClass[$class->id] ?? 0); @endphp
                                <a href="{{ route('tenant.timetable.slots', ['class_id' => $class->id]) }}"
                                   class="tt-class-chip {{ (int) $classId === (int) $class->id ? 'active' : '' }}">
                                    <span>{{ $class->name }}</span>
                                    @if($clsCount > 0)
                                        <span class="badge rounded-pill {{ (int) $classId === (int) $class->id ? 'bg-white text-primary' : 'bg-label-success' }}" style="font-size: 0.68rem;">
                                            {{ $clsCount }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </form>
            </div>
        </div>

        @if($classId && $selectedClass)

            {{-- Schedule Summary Strip --}}
            @if($slots->count() > 0)
                @php
                    $overlapCount = count($diagnostics['overlap_ids']);
                    $spanHours = intdiv($diagnostics['span_minutes'], 60);
                    $spanMins = $diagnostics['span_minutes'] % 60;
                    $spanText = $diagnostics['span_minutes'] > 0
                        ? ($spanHours > 0 ? "{$spanHours}h " : '').($spanMins > 0 ? "{$spanMins}m" : '')
                        : '—';
                @endphp
                <div class="row g-3 mb-4">
                    <div class="col-6 col-xl-3">
                        <div class="tt-stat-pill">
                            <span class="tt-stat-icon bg-label-primary text-primary">
                                <i class="ti tabler-book"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold fs-5 lh-1 text-heading">{{ $diagnostics['teaching_count'] }}</div>
                                <div class="text-muted small text-truncate mt-1">
                                    Teaching Periods · {{ $diagnostics['teaching_minutes'] }}m
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tt-stat-pill">
                            <span class="tt-stat-icon bg-label-warning text-warning">
                                <i class="ti tabler-coffee"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold fs-5 lh-1 text-heading">{{ $diagnostics['break_count'] }}</div>
                                <div class="text-muted small text-truncate mt-1">
                                    Breaks &amp; Assembly · {{ $diagnostics['break_minutes'] }}m
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tt-stat-pill">
                            <span class="tt-stat-icon bg-label-info text-info">
                                <i class="ti tabler-clock-hour-9"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold fs-6 lh-1 text-heading text-truncate">
                                    {{ $diagnostics['span_start'] }} – {{ $diagnostics['span_end'] }}
                                </div>
                                <div class="text-muted small text-truncate mt-1">
                                    Total Span · {{ trim($spanText) }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tt-stat-pill">
                            <span class="tt-stat-icon bg-label-{{ $overlapCount > 0 ? 'danger' : 'success' }} text-{{ $overlapCount > 0 ? 'danger' : 'success' }}">
                                <i class="ti tabler-{{ $overlapCount > 0 ? 'alert-triangle' : 'shield-check' }}"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold fs-6 lh-1 text-{{ $overlapCount > 0 ? 'danger' : 'success' }}">
                                    {{ $overlapCount > 0 ? "{$overlapCount} Overlap Warning" : 'Schedule Healthy' }}
                                </div>
                                <div class="text-muted small text-truncate mt-1">
                                    {{ $overlapCount > 0 ? 'Check highlighted slots' : 'No time conflicts detected' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="row g-4 align-items-start">

                {{-- LEFT COLUMN: Defined Bell Schedule --}}
                <div class="col-lg-7">
                    <div class="card tt-card overflow-hidden">
                        <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 py-3 px-4 border-bottom">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="ti tabler-list-details text-primary me-1"></i>
                                        Bell Schedule
                                    </h5>
                                    <span class="badge bg-label-primary rounded-pill">{{ $slots->count() }} {{ \Illuminate\Support\Str::plural('slot', $slots->count()) }}</span>
                                    <span class="badge bg-label-dark rounded-pill">
                                        {{ $selectedClass->name }}
                                        @if($selectedSection)
                                            · Sec {{ $selectedSection->name }}
                                        @endif
                                    </span>
                                </div>
                                @if($diagnostics['has_day_overrides'])
                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-2" id="scheduleDayFilterBar">
                                        <button type="button" class="tt-chip is-active" data-schedule-day="all">All</button>
                                        <button type="button" class="tt-chip" data-schedule-day="common">All Days Only</button>
                                        @foreach(\App\Models\TimetableSlot::dayShort() as $dNum => $dShort)
                                            @if($slots->contains(fn($s) => (int) $s->day_of_week === (int) $dNum))
                                                <button type="button" class="tt-chip" data-schedule-day="{{ $dNum }}">{{ $dShort }}</button>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if($slots->count() > 0)
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <form action="{{ route('tenant.timetable.slots.clear') }}"
                                          method="POST"
                                          id="clearAllSlotsForm"
                                          class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="academic_year_id" value="{{ $activeYear->id }}">
                                        <input type="hidden" name="class_id" value="{{ $classId }}">
                                        <input type="hidden" name="section_id" value="{{ $sectionId }}">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                                onclick="confirmClearAllSlots({{ $slots->count() }})">
                                            <i class="icon-base ti tabler-trash-x me-1"></i> Clear All
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if($slots->count() > 0)
                            @php
                                $sortedSlots = $slots->sortBy([
                                    ['period_number', 'asc'],
                                    ['day_of_week', 'asc'],
                                ])->values();
                                $dayLabels = \App\Models\TimetableSlot::dayLabels();
                                $overlapLookup = array_flip($diagnostics['overlap_ids']);
                            @endphp

                            <div class="tt-slot-list" id="definedSlotsList">
                                @foreach($sortedSlots as $slot)
                                    @php
                                        $duration = $slot->durationMinutes();
                                        $hasOverlap = isset($overlapLookup[$slot->id]);
                                        $gapMins = $diagnostics['gap_before'][$slot->id] ?? null;
                                    @endphp

                                    @if($gapMins)
                                        <div class="tt-gap-divider" data-gap-row>
                                            <i class="ti tabler-arrows-vertical"></i>
                                            <span>{{ $gapMins }} min unscheduled gap before Period #{{ $slot->period_number }}</span>
                                        </div>
                                    @endif

                                    <div class="tt-slot-row {{ $slot->is_break ? 'is-break' : '' }} {{ $hasOverlap ? 'has-overlap' : '' }}"
                                         data-slot-id="{{ $slot->id }}"
                                         data-slot-day="{{ $slot->day_of_week ?? 'common' }}">
                                        <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                            <span class="tt-period-badge {{ $slot->is_break ? 'bg-label-warning text-warning' : 'bg-label-primary text-primary' }}">
                                                @if($slot->is_break)
                                                    <i class="ti tabler-coffee fs-5"></i>
                                                @else
                                                    <span style="font-size: 0.65rem; opacity: 0.75;">P</span>
                                                    <span class="fs-6">{{ $slot->period_number }}</span>
                                                @endif
                                            </span>

                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex align-items-center flex-wrap gap-2">
                                                    <span class="fw-bold text-heading">{{ $slot->period_name }}</span>
                                                    <span class="badge bg-label-secondary" style="font-size: 0.68rem;">#{{ $slot->period_number }}</span>
                                                    @if($slot->is_break)
                                                        <span class="badge bg-label-warning" style="font-size: 0.68rem;">Break</span>
                                                    @else
                                                        <span class="badge bg-label-primary" style="font-size: 0.68rem;">Period</span>
                                                    @endif
                                                    @if(!$sectionId && $slot->section)
                                                        <span class="badge bg-label-info" style="font-size: 0.68rem;">
                                                            Sec {{ $slot->section->name }}
                                                        </span>
                                                    @endif
                                                    @if($hasOverlap)
                                                        <span class="badge bg-label-danger" style="font-size: 0.68rem;">
                                                            <i class="ti tabler-alert-triangle me-1" style="font-size: 0.7rem;"></i>Overlap
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="d-flex align-items-center flex-wrap gap-2 mt-1 small text-muted">
                                                    <span class="d-inline-flex align-items-center gap-1 fw-semibold text-body">
                                                        <i class="ti tabler-clock text-primary" style="font-size: 0.9rem;"></i>
                                                        {{ $slot->formattedRange() }}
                                                    </span>
                                                    @if($duration > 0)
                                                        <span class="badge bg-label-secondary rounded-pill" style="font-size: 0.7rem;">
                                                            {{ $duration }} min
                                                        </span>
                                                    @endif
                                                    <span class="badge bg-label-{{ $slot->day_of_week ? 'info' : 'secondary' }} rounded-pill" style="font-size: 0.7rem;">
                                                        <i class="ti tabler-calendar-event me-1" style="font-size: 0.72rem;"></i>
                                                        {{ $slot->day_of_week ? ($dayLabels[$slot->day_of_week] ?? 'Day '.$slot->day_of_week) : 'All Days' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-outline-primary rounded-3 tt-edit-slot-btn"
                                                    title="Edit slot"
                                                    data-slot-id="{{ $slot->id }}"
                                                    data-update-url="{{ route('tenant.timetable.slots.update', $slot) }}"
                                                    onclick="editSlotById({{ $slot->id }}, this.dataset.updateUrl)">
                                                <i class="icon-base ti tabler-edit"></i>
                                            </button>

                                            <form action="{{ route('tenant.timetable.slots.destroy', $slot) }}"
                                                  method="POST"
                                                  class="m-0 tt-delete-slot-form">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="class_id" value="{{ $classId }}">
                                                <input type="hidden" name="section_id" value="{{ $sectionId }}">
                                                <button type="button"
                                                        class="btn btn-sm btn-icon btn-outline-danger rounded-3"
                                                        title="Delete slot"
                                                        onclick="confirmDeleteSlot(this, @js($slot->period_name))">
                                                    <i class="icon-base ti tabler-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="card-body p-0">
                                <x-empty-state
                                    icon="clock-plus"
                                    color="primary"
                                    title="No period slots defined for {{ $selectedClass->name }} yet"
                                    description="Use the Add Period Slot studio on the right, apply a bell template, or copy slots from another class."
                                >
                                    <x-slot:action>
                                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                                            <button type="button"
                                                    class="btn btn-primary btn-sm rounded-pill px-3"
                                                    onclick="confirmApplyTemplate('standard')">
                                                <i class="ti tabler-sparkles me-1"></i> Apply 8-Period Template
                                            </button>
                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm rounded-pill px-3"
                                                    onclick="confirmApplyTemplate('primary')">
                                                <i class="ti tabler-template me-1"></i> Apply 6-Period Template
                                            </button>
                                        </div>
                                    </x-slot:action>
                                </x-empty-state>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- RIGHT COLUMN: Add / Edit Period Slot Studio + Quick Templates --}}
                @php
                    $editingSlotId = old('_editing_slot_id', '');
                    $editingSlotModel = $editingSlotId ? $slots->firstWhere('id', (int) $editingSlotId) : null;
                    $isEditingOnLoad = (bool) $editingSlotModel;
                    $formAction = $isEditingOnLoad
                        ? route('tenant.timetable.slots.update', $editingSlotModel)
                        : route('tenant.timetable.slots.store');
                    $initialIsBreak = old('is_break', '0') === '1' || old('is_break') === true;
                    $initialDay = (string) old('day_of_week', '');
                    $initialPeriodNumber = (int) old('period_number', $smartDefaults['period_number']);
                    $initialPeriodName = old('period_name', $smartDefaults['period_name']);
                    $initialStartTime = old('start_time', $smartDefaults['start_time']);
                    $initialEndTime = old('end_time', $smartDefaults['end_time']);
                @endphp

                <div class="col-lg-5">
                    <div class="tt-builder-sticky">

                        {{-- ADD / EDIT PERIOD SLOT STUDIO --}}
                        <div class="tt-builder-card mb-4 {{ $isEditingOnLoad ? 'is-editing' : '' }}" id="slotBuilderCard">
                            <div class="tt-builder-header">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="tt-builder-title-icon {{ $isEditingOnLoad ? 'bg-label-warning text-warning' : 'bg-label-primary text-primary' }}" id="builderHeaderIcon">
                                            <i class="ti tabler-{{ $isEditingOnLoad ? 'edit' : 'clock-plus' }}"></i>
                                        </span>
                                        <div>
                                            <h5 class="mb-0 fw-bold" id="builderTitle">
                                                {{ $isEditingOnLoad ? 'Edit Period Slot' : 'Add Period Slot' }}
                                            </h5>
                                            <small class="text-muted d-block">
                                                {{ $selectedClass->name }}
                                                {{ $selectedSection ? '· Section '.$selectedSection->name : '· All Sections' }}
                                            </small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge rounded-pill {{ $isEditingOnLoad ? 'bg-label-warning' : 'bg-label-primary' }}" id="builderModeBadge">
                                            {{ $isEditingOnLoad ? 'Editing #'.$editingSlotModel->period_number : 'Next: #'.$smartDefaults['period_number'] }}
                                        </span>
                                        <button type="button"
                                                id="cancelEditSlotBtn"
                                                class="btn btn-xs btn-outline-secondary rounded-pill {{ $isEditingOnLoad ? '' : 'd-none' }}"
                                                onclick="exitEditMode()">
                                            Cancel
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="card-body p-4">
                                <form action="{{ $formAction }}"
                                      method="POST"
                                      id="addSlotForm"
                                      data-store-url="{{ route('tenant.timetable.slots.store') }}">
                                    @csrf
                                    <input type="hidden" name="_method" id="slotFormMethod" value="{{ $isEditingOnLoad ? 'PUT' : 'POST' }}">
                                    <input type="hidden" name="_editing_slot_id" id="editingSlotIdInput" value="{{ $isEditingOnLoad ? $editingSlotModel->id : '' }}">
                                    <input type="hidden" name="academic_year_id" value="{{ $activeYear->id }}">
                                    <input type="hidden" name="class_id" value="{{ $classId }}">
                                    <input type="hidden" name="section_id" value="{{ $sectionId }}">
                                    <input type="hidden" name="redirect_section_id" value="{{ $sectionId }}">
                                    <input type="hidden" name="is_break" id="slotIsBreakInput" value="{{ $initialIsBreak ? '1' : '0' }}">
                                    <input type="hidden" name="day_of_week" id="slotDayOfWeek" value="{{ $initialDay }}">

                                    {{-- Step 1: Slot Type --}}
                                    <div class="mb-3">
                                        <span class="tt-micro-label">Slot Type</span>
                                        <div class="tt-type-grid">
                                            <button type="button"
                                                    class="tt-type-btn {{ !$initialIsBreak ? 'is-active' : '' }}"
                                                    data-slot-type="period"
                                                    onclick="setSlotType(false)">
                                                <span class="tt-type-icon bg-label-primary text-primary">
                                                    <i class="ti tabler-book"></i>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="d-block fw-bold small text-heading">Teaching Period</span>
                                                    <small class="d-block text-muted text-truncate" style="font-size: 0.7rem;">Regular subject class</small>
                                                </span>
                                            </button>
                                            <button type="button"
                                                    class="tt-type-btn {{ $initialIsBreak ? 'is-active' : '' }}"
                                                    data-slot-type="break"
                                                    onclick="setSlotType(true)">
                                                <span class="tt-type-icon bg-label-warning text-warning">
                                                    <i class="ti tabler-coffee"></i>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="d-block fw-bold small text-heading">Break / Assembly</span>
                                                    <small class="d-block text-muted text-truncate" style="font-size: 0.7rem;">Lunch, recess, prayer</small>
                                                </span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Step 2: Period Number & Name --}}
                                    <div class="row g-3 mb-3">
                                        <div class="col-5">
                                            <label for="slotPeriodNumber" class="tt-micro-label">
                                                Period # <span class="text-danger">*</span>
                                            </label>
                                            <div class="tt-stepper">
                                                <button type="button"
                                                        class="tt-stepper-btn"
                                                        aria-label="Decrease period number"
                                                        onclick="stepPeriodNumber(-1)">
                                                    <i class="ti tabler-minus" style="font-size: 0.9rem;"></i>
                                                </button>
                                                <input type="number"
                                                       name="period_number"
                                                       id="slotPeriodNumber"
                                                       class="form-control @error('period_number') is-invalid @enderror"
                                                       value="{{ $initialPeriodNumber }}"
                                                       min="1"
                                                       max="15"
                                                       required>
                                                <button type="button"
                                                        class="tt-stepper-btn"
                                                        aria-label="Increase period number"
                                                        onclick="stepPeriodNumber(1)">
                                                    <i class="ti tabler-plus" style="font-size: 0.9rem;"></i>
                                                </button>
                                            </div>
                                            @error('period_number')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-7">
                                            <label for="slotPeriodName" class="tt-micro-label">
                                                Period Name <span class="text-danger">*</span>
                                            </label>
                                            <input type="text"
                                                   name="period_name"
                                                   id="slotPeriodName"
                                                   class="form-control @error('period_name') is-invalid @enderror"
                                                   value="{{ $initialPeriodName }}"
                                                   placeholder="e.g. Period 1, Lunch Break"
                                                   maxlength="50"
                                                   required>
                                            @error('period_name')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Quick Name Chips --}}
                                    <div class="mb-3">
                                        <div class="tt-chip-row" id="quickNameChips"></div>
                                    </div>

                                    {{-- Existing Slot Overwrite Notice (Add Mode) --}}
                                    <div id="slotCollisionAlert" class="alert alert-warning py-2 px-3 small d-none mb-3">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div>
                                                <i class="ti tabler-info-circle me-1"></i>
                                                <span id="slotCollisionText"></span>
                                            </div>
                                            <button type="button"
                                                    id="slotCollisionLoadBtn"
                                                    class="btn btn-xs btn-warning flex-shrink-0">
                                                Edit It
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Step 3: Timing & Duration Studio --}}
                                    <div class="tt-timing-panel mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="tt-micro-label mb-0">Timing &amp; Duration</span>
                                            <span class="badge bg-label-primary rounded-pill" id="slotDurationBadge">45 min</span>
                                        </div>

                                        <div class="row g-2 mb-2">
                                            <div class="col-6">
                                                <label for="slotStartTime" class="form-label small fw-semibold mb-1">
                                                    Start Time <span class="text-danger">*</span>
                                                </label>
                                                <div class="tt-time-wrap">
                                                    <i class="ti tabler-clock-play tt-time-icon"></i>
                                                    <input type="text"
                                                           name="start_time"
                                                           id="slotStartTime"
                                                           class="form-control flatpickr-input @error('start_time') is-invalid @enderror"
                                                           value="{{ $initialStartTime }}"
                                                           placeholder="09:00 AM"
                                                           autocomplete="off"
                                                           required
                                                           readonly>
                                                </div>
                                                @error('start_time')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-6">
                                                <label for="slotEndTime" class="form-label small fw-semibold mb-1">
                                                    End Time <span class="text-danger">*</span>
                                                </label>
                                                <div class="tt-time-wrap">
                                                    <i class="ti tabler-clock-stop tt-time-icon"></i>
                                                    <input type="text"
                                                           name="end_time"
                                                           id="slotEndTime"
                                                           class="form-control flatpickr-input @error('end_time') is-invalid @enderror"
                                                           value="{{ $initialEndTime }}"
                                                           placeholder="09:45 AM"
                                                           autocomplete="off"
                                                           required
                                                           readonly>
                                                </div>
                                                @error('end_time')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        {{-- Quick Duration Chips --}}
                                        <div class="d-flex align-items-center flex-wrap gap-1 pt-1">
                                            <span class="text-muted me-1" style="font-size: 0.72rem; font-weight: 600;">Duration:</span>
                                            @foreach([15, 20, 30, 40, 45, 50, 60] as $mins)
                                                <button type="button"
                                                        class="tt-chip tt-duration-chip"
                                                        data-duration="{{ $mins }}"
                                                        onclick="applyDurationPreset({{ $mins }})">
                                                    {{ $mins }}m
                                                </button>
                                            @endforeach
                                        </div>

                                        {{-- Live Time Validation / Overlap Warning --}}
                                        <div id="slotOverlapAlert" class="alert alert-danger py-2 px-3 small d-none mt-2 mb-0">
                                            <i class="ti tabler-alert-triangle me-1"></i>
                                            <span id="slotOverlapText"></span>
                                        </div>
                                    </div>

                                    {{-- Step 4: Day Scope Selector --}}
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="tt-micro-label mb-0">Applies To</span>
                                            <small class="text-muted" style="font-size: 0.72rem;" id="dayScopeHint">
                                                Same timing Mon–Sat
                                            </small>
                                        </div>
                                        <div class="tt-day-grid" id="dayScopePills">
                                            <button type="button"
                                                    class="tt-day-btn {{ $initialDay === '' ? 'is-active' : '' }}"
                                                    data-day-val=""
                                                    onclick="selectDayScope('')">
                                                All Days
                                            </button>
                                            @foreach(\App\Models\TimetableSlot::dayShort() as $dNum => $dShort)
                                                <button type="button"
                                                        class="tt-day-btn {{ $initialDay === (string) $dNum ? 'is-active' : '' }}"
                                                        data-day-val="{{ $dNum }}"
                                                        onclick="selectDayScope('{{ $dNum }}')">
                                                    {{ $dShort }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Live Preview Strip --}}
                                    <div class="tt-preview-strip mb-3 {{ $initialIsBreak ? 'is-break' : '' }}" id="slotPreviewStrip">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <span class="badge bg-label-primary" id="previewPeriodBadge">#{{ $initialPeriodNumber }}</span>
                                                <span class="fw-bold small text-heading text-truncate" id="previewPeriodName">{{ $initialPeriodName }}</span>
                                            </div>
                                            <span class="badge bg-label-primary flex-shrink-0" id="previewTypeBadge">
                                                {{ $initialIsBreak ? 'Break' : 'Period' }}
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1 text-muted" style="font-size: 0.75rem;">
                                            <span id="previewTimeRange">
                                                {{ \App\Models\TimetableSlot::formatDisplayTime($initialStartTime) }} – {{ \App\Models\TimetableSlot::formatDisplayTime($initialEndTime) }}
                                            </span>
                                            <span id="previewDayScope">
                                                {{ $initialDay ? (\App\Models\TimetableSlot::dayLabels()[(int) $initialDay] ?? 'All Days') : 'All Days' }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Submit Buttons --}}
                                    <div class="d-flex gap-2">
                                        <button type="submit"
                                                id="slotSubmitBtn"
                                                class="btn btn-primary flex-grow-1 fw-semibold py-2">
                                            <i class="icon-base ti tabler-{{ $isEditingOnLoad ? 'device-floppy' : 'plus' }} me-1" id="slotSubmitIcon"></i>
                                            <span id="slotSubmitLabel">{{ $isEditingOnLoad ? 'Update Period Slot' : 'Add Period Slot' }}</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- QUICK BELL TEMPLATES --}}
                        <div class="card tt-card">
                            <div class="card-header py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 fw-bold">
                                        <i class="ti tabler-sparkles text-primary me-1"></i>
                                        Quick Bell Templates
                                    </h6>
                                    <small class="text-muted">One-click full day schedule presets</small>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <div class="d-flex flex-column gap-2">
                                    @foreach($templates as $tplKey => $tpl)
                                        <div class="tt-template-item">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div class="min-w-0">
                                                    <div class="fw-bold small text-heading">{{ $tpl['label'] }}</div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $tpl['subtitle'] }}</div>
                                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                                        <span class="badge bg-label-primary" style="font-size: 0.68rem;">{{ $tpl['badge'] }}</span>
                                                        <span class="badge bg-label-secondary" style="font-size: 0.68rem;">{{ $tpl['span'] }}</span>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-secondary rounded-pill px-2"
                                                            onclick="openTemplatePreview('{{ $tplKey }}')"
                                                            title="Preview periods">
                                                        <i class="ti tabler-eye"></i>
                                                    </button>
                                                    <button type="button"
                                                            class="btn btn-xs btn-primary rounded-pill px-3"
                                                            onclick="confirmApplyTemplate('{{ $tplKey }}')">
                                                        Apply
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Hidden Template Submit Form --}}
                                <form action="{{ route('tenant.timetable.slots.apply-template') }}"
                                      method="POST"
                                      id="applyTemplateForm"
                                      class="d-none">
                                    @csrf
                                    <input type="hidden" name="academic_year_id" value="{{ $activeYear->id }}">
                                    <input type="hidden" name="class_id" value="{{ $classId }}">
                                    <input type="hidden" name="section_id" value="{{ $sectionId }}">
                                    <input type="hidden" name="template" id="applyTemplateKeyInput" value="">
                                    <input type="hidden" name="replace_existing" id="applyTemplateReplaceInput" value="0">
                                </form>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        @else
            <div class="card tt-card">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="clock"
                        color="info"
                        title="Select a Class to Configure Period Slots"
                        description="Choose a class above or pick one below to view and build its bell schedule."
                    >
                        <x-slot:action>
                            <div class="d-flex justify-content-center flex-wrap gap-2">
                                @foreach($classes->take(8) as $class)
                                    @php $clsCount = (int) ($slotCountsByClass[$class->id] ?? 0); @endphp
                                    <a href="{{ route('tenant.timetable.slots', ['class_id' => $class->id]) }}"
                                       class="tt-class-chip">
                                        <span>{{ $class->name }}</span>
                                        @if($clsCount > 0)
                                            <span class="badge bg-label-success rounded-pill" style="font-size: 0.68rem;">{{ $clsCount }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            </div>
        @endif

    @endif

</div>

{{-- Template Preview Modal --}}
@if($classId && $activeYear)
<div class="modal fade" id="templatePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="templatePreviewTitle">Template Preview</h5>
                    <small class="text-muted" id="templatePreviewSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Period Name</th>
                                <th>Time</th>
                                <th class="text-center">Duration</th>
                                <th class="text-center pe-4">Type</th>
                            </tr>
                        </thead>
                        <tbody id="templatePreviewBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="text-muted small">Applies to {{ $selectedClass?->name }}{{ $selectedSection ? ' · Section '.$selectedSection->name : '' }}</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="templatePreviewApplyBtn">
                        <i class="ti tabler-check me-1"></i> Apply Template
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Copy Slots Modal --}}
@if($copySources->isNotEmpty())
<div class="modal fade" id="copySlotsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('tenant.timetable.slots.copy') }}" method="POST" id="copySlotsForm">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear->id }}">
                <input type="hidden" name="target_class_id" value="{{ $classId }}">
                <input type="hidden" name="target_section_id" value="{{ $sectionId }}">
                <input type="hidden" name="source_class_id" id="copySourceClassId" value="{{ $copySources->first()['class_id'] }}">
                <input type="hidden" name="source_section_id" id="copySourceSectionId" value="{{ $copySources->first()['section_id'] }}">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ti tabler-copy me-1 text-primary"></i>
                        Copy Period Slots
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="copySourceScopeSelect" class="form-label fw-semibold">Copy Schedule From</label>
                        <select id="copySourceScopeSelect" class="form-select" required>
                            @foreach($copySources as $src)
                                <option value="{{ $src['class_id'] }}:{{ $src['section_id'] ?? '' }}">
                                    {{ $src['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            Target: <strong>{{ $selectedClass?->name }}{{ $selectedSection ? ' · Section '.$selectedSection->name : ' · All Sections' }}</strong>
                        </div>
                    </div>

                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="copyReplaceSwitch" name="replace_existing" value="1" checked>
                        <label class="form-check-label fw-semibold" for="copyReplaceSwitch">
                            Replace existing slots in target class
                        </label>
                    </div>
                    <small class="text-muted d-block mt-1">
                        Uncheck to merge and keep any extra periods already configured here.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-copy me-1"></i> Copy Slots
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endif

@push('scripts')
@if($classId && $activeYear)
@php
    $slotsPayload = $slots->map(fn ($s) => [
        'id' => $s->id,
        'period_number' => (int) $s->period_number,
        'period_name' => $s->period_name,
        'start_time' => substr((string) $s->start_time, 0, 5),
        'end_time' => substr((string) $s->end_time, 0, 5),
        'day_of_week' => $s->day_of_week ? (int) $s->day_of_week : null,
        'is_break' => (bool) $s->is_break,
        'section_id' => $s->section_id ? (int) $s->section_id : null,
    ])->values();
@endphp
<script>
(function () {
    const EXISTING_SLOTS = @json($slotsPayload);
    const DAY_LABELS = @json(\App\Models\TimetableSlot::dayLabels());
    const DAY_SHORT = @json(\App\Models\TimetableSlot::dayShort());
    const TEMPLATES = @json($templates);
    const SMART_DEFAULTS = @json($smartDefaults);
    const CURRENT_SECTION_ID = @json($sectionId ? (int) $sectionId : null);
    const HAS_EXISTING_SLOTS = EXISTING_SLOTS.length > 0;

    let startFp = null;
    let endFp = null;
    let activeDurationMins = Number(SMART_DEFAULTS.duration) || 45;
    let nameManuallyEdited = {{ $errors->any() || $isEditingOnLoad ? 'true' : 'false' }};
    let isEditingMode = {{ $isEditingOnLoad ? 'true' : 'false' }};
    let editingSlotId = {{ $isEditingOnLoad ? (int) $editingSlotModel->id : 'null' }};
    let previewModalTemplateKey = null;

    function toMinutes(timeStr) {
        if (!timeStr || !/^\d{1,2}:\d{2}/.test(timeStr)) return null;
        const [h, m] = timeStr.slice(0, 5).split(':').map(Number);
        if (Number.isNaN(h) || Number.isNaN(m)) return null;
        return (h * 60) + m;
    }

    function fromMinutes(totalMins) {
        const clamped = Math.max(0, Math.min(23 * 60 + 55, totalMins));
        const h = String(Math.floor(clamped / 60)).padStart(2, '0');
        const m = String(clamped % 60).padStart(2, '0');
        return `${h}:${m}`;
    }

    function formatDisplayTime(timeStr) {
        const mins = toMinutes(timeStr);
        if (mins === null) return '—';
        const h24 = Math.floor(mins / 60);
        const m = String(mins % 60).padStart(2, '0');
        const suffix = h24 >= 12 ? 'PM' : 'AM';
        const h12 = h24 % 12 || 12;
        return `${String(h12).padStart(2, '0')}:${m} ${suffix}`;
    }

    function formatDuration(mins) {
        if (mins <= 0) return 'Invalid range';
        if (mins < 60) return `${mins} min`;
        const h = Math.floor(mins / 60);
        const m = mins % 60;
        return m > 0 ? `${h}h ${m}m` : `${h} hr`;
    }

    function isBreakSelected() {
        return document.getElementById('slotIsBreakInput')?.value === '1';
    }

    function getSelectedDay() {
        const val = document.getElementById('slotDayOfWeek')?.value || '';
        return val === '' ? null : Number(val);
    }

    function getStartTime() {
        return document.getElementById('slotStartTime')?.value || '';
    }

    function getEndTime() {
        return document.getElementById('slotEndTime')?.value || '';
    }

    function setTimeInputs(startStr, endStr) {
        if (startFp && startStr) {
            startFp.setDate(startStr, false);
        } else if (document.getElementById('slotStartTime')) {
            document.getElementById('slotStartTime').value = startStr;
        }

        if (endFp && endStr) {
            endFp.setDate(endStr, false);
        } else if (document.getElementById('slotEndTime')) {
            document.getElementById('slotEndTime').value = endStr;
        }
    }

    function renderQuickNameChips() {
        const container = document.getElementById('quickNameChips');
        if (!container) return;

        const num = Number(document.getElementById('slotPeriodNumber')?.value || 1);
        const isBreak = isBreakSelected();
        const suggestions = isBreak
            ? ['Short Break', 'Lunch Break', 'Morning Assembly', 'Recess']
            : [`Period ${num}`, 'Zero Period', 'Lab Session', 'Activity Period'];

        container.innerHTML = '';
        const currentName = (document.getElementById('slotPeriodName')?.value || '').trim();

        suggestions.forEach(label => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'tt-chip' + (currentName === label ? ' is-active' : '');
            btn.textContent = label;
            btn.addEventListener('click', () => {
                const nameInput = document.getElementById('slotPeriodName');
                if (nameInput) {
                    nameInput.value = label;
                    nameManuallyEdited = label !== `Period ${num}`;
                }
                if (isBreak && !isEditingMode) {
                    if (label === 'Lunch Break') {
                        applyDurationPreset(30);
                    } else if (label === 'Short Break' || label === 'Morning Assembly' || label === 'Recess') {
                        applyDurationPreset(15);
                    }
                }
                renderQuickNameChips();
                refreshLiveState();
            });
            container.appendChild(btn);
        });
    }

    function refreshDurationAndOverlap() {
        const startMins = toMinutes(getStartTime());
        const endMins = toMinutes(getEndTime());
        const badge = document.getElementById('slotDurationBadge');
        const overlapAlert = document.getElementById('slotOverlapAlert');
        const overlapText = document.getElementById('slotOverlapText');
        const submitBtn = document.getElementById('slotSubmitBtn');

        let diff = (startMins !== null && endMins !== null) ? (endMins - startMins) : 0;

        document.querySelectorAll('.tt-duration-chip').forEach(chip => {
            const chipMins = Number(chip.dataset.duration);
            chip.classList.toggle('is-active', diff > 0 && chipMins === diff);
        });

        if (badge) {
            if (startMins !== null && endMins !== null && diff <= 0) {
                badge.className = 'badge bg-label-danger rounded-pill';
                badge.textContent = 'End must be after start';
            } else if (diff > 0) {
                badge.className = 'badge bg-label-primary rounded-pill';
                badge.textContent = formatDuration(diff);
            } else {
                badge.className = 'badge bg-label-secondary rounded-pill';
                badge.textContent = 'Select times';
            }
        }

        // Real-time validation & overlap feedback
        let warningMsg = '';
        let hardInvalid = false;

        if (startMins !== null && endMins !== null && diff <= 0) {
            warningMsg = 'End time must be later than start time.';
            hardInvalid = true;
        } else if (startMins !== null && endMins !== null) {
            const day = getSelectedDay();
            const pNum = Number(document.getElementById('slotPeriodNumber')?.value || 0);

            const conflict = EXISTING_SLOTS.find(slot => {
                if (editingSlotId && slot.id === editingSlotId) return false;
                if ((slot.section_id ?? null) !== CURRENT_SECTION_ID) return false;

                const dayMatches = slot.day_of_week === null || day === null || slot.day_of_week === day;
                if (!dayMatches) return false;

                // Same period number on different day scope is a day override, not an overlap.
                if (slot.period_number === pNum && slot.day_of_week !== day) return false;

                // If same period number AND same day scope, collision banner handles it (updating existing slot).
                if (slot.period_number === pNum && slot.day_of_week === day) return false;

                const sStart = toMinutes(slot.start_time);
                const sEnd = toMinutes(slot.end_time);
                if (sStart === null || sEnd === null) return false;

                return startMins < sEnd && sStart < endMins;
            });

            if (conflict) {
                const scope = conflict.day_of_week ? (DAY_SHORT[conflict.day_of_week] || '') : 'All Days';
                warningMsg = `Time overlaps with #${conflict.period_number} ${conflict.period_name} (${formatDisplayTime(conflict.start_time)} – ${formatDisplayTime(conflict.end_time)} · ${scope}).`;
            }
        }

        if (overlapAlert && overlapText) {
            if (warningMsg) {
                overlapText.textContent = warningMsg;
                overlapAlert.classList.remove('d-none');
                overlapAlert.classList.toggle('alert-danger', hardInvalid);
                overlapAlert.classList.toggle('alert-warning', !hardInvalid);
            } else {
                overlapAlert.classList.add('d-none');
            }
        }

        if (submitBtn) {
            submitBtn.disabled = hardInvalid;
        }
    }

    function refreshCollisionNotice() {
        const alertBox = document.getElementById('slotCollisionAlert');
        const alertText = document.getElementById('slotCollisionText');
        const loadBtn = document.getElementById('slotCollisionLoadBtn');
        if (!alertBox || !alertText || !loadBtn) return;

        if (isEditingMode) {
            alertBox.classList.add('d-none');
            return;
        }

        const pNum = Number(document.getElementById('slotPeriodNumber')?.value || 0);
        const day = getSelectedDay();

        const existing = EXISTING_SLOTS.find(slot =>
            slot.period_number === pNum
            && slot.day_of_week === day
            && (slot.section_id ?? null) === CURRENT_SECTION_ID
        );

        if (existing) {
            const scopeLabel = existing.day_of_week ? (DAY_LABELS[existing.day_of_week] || 'Day') : 'All Days';
            alertText.textContent = `Period #${existing.period_number} (${scopeLabel}) already exists (${formatDisplayTime(existing.start_time)} – ${formatDisplayTime(existing.end_time)}). Saving will update it.`;
            loadBtn.onclick = () => {
                const editBtn = document.querySelector(`.tt-edit-slot-btn[data-slot-id="${existing.id}"]`);
                if (editBtn) {
                    editSlotById(existing.id, editBtn.dataset.updateUrl);
                }
            };
            alertBox.classList.remove('d-none');
        } else {
            alertBox.classList.add('d-none');
        }
    }

    function refreshPreviewStrip() {
        const strip = document.getElementById('slotPreviewStrip');
        const badge = document.getElementById('previewPeriodBadge');
        const nameEl = document.getElementById('previewPeriodName');
        const typeEl = document.getElementById('previewTypeBadge');
        const timeEl = document.getElementById('previewTimeRange');
        const dayEl = document.getElementById('previewDayScope');

        const isBreak = isBreakSelected();
        const pNum = document.getElementById('slotPeriodNumber')?.value || '1';
        const pName = (document.getElementById('slotPeriodName')?.value || '').trim() || `Period ${pNum}`;
        const start = getStartTime();
        const end = getEndTime();
        const mins = (toMinutes(start) !== null && toMinutes(end) !== null) ? toMinutes(end) - toMinutes(start) : 0;
        const day = getSelectedDay();

        if (strip) strip.classList.toggle('is-break', isBreak);
        if (badge) {
            badge.textContent = `#${pNum}`;
            badge.className = `badge bg-label-${isBreak ? 'warning' : 'primary'}`;
        }
        if (nameEl) nameEl.textContent = pName;
        if (typeEl) {
            typeEl.textContent = isBreak ? 'Break' : 'Period';
            typeEl.className = `badge flex-shrink-0 bg-label-${isBreak ? 'warning' : 'primary'}`;
        }
        if (timeEl) {
            const range = `${formatDisplayTime(start)} – ${formatDisplayTime(end)}`;
            timeEl.textContent = mins > 0 ? `${range} · ${formatDuration(mins)}` : range;
        }
        if (dayEl) {
            dayEl.textContent = day ? (DAY_LABELS[day] || 'Specific Day') : 'All Days';
        }
    }

    function refreshLiveState() {
        refreshDurationAndOverlap();
        refreshCollisionNotice();
        refreshPreviewStrip();
    }

    window.setSlotType = function (isBreak) {
        const input = document.getElementById('slotIsBreakInput');
        if (input) input.value = isBreak ? '1' : '0';

        document.querySelectorAll('.tt-type-btn').forEach(btn => {
            const btnIsBreak = btn.dataset.slotType === 'break';
            btn.classList.toggle('is-active', btnIsBreak === isBreak);
        });

        const num = Number(document.getElementById('slotPeriodNumber')?.value || 1);
        const nameInput = document.getElementById('slotPeriodName');

        if (!isEditingMode && nameInput) {
            const val = nameInput.value.trim();
            const isDefaultPeriod = val === '' || /^Period \d+$/.test(val);
            const isBreakPreset = ['Break', 'Short Break', 'Lunch Break', 'Morning Assembly', 'Recess'].includes(val);

            if (isBreak && isDefaultPeriod) {
                const startMins = toMinutes(getStartTime()) ?? 0;
                nameInput.value = (startMins >= 12 * 60 && startMins <= 14 * 60) ? 'Lunch Break' : 'Short Break';
                nameManuallyEdited = false;
                if (activeDurationMins === 45) {
                    applyDurationPreset(nameInput.value === 'Lunch Break' ? 30 : 15);
                }
            } else if (!isBreak && (isBreakPreset || val === '')) {
                nameInput.value = `Period ${num}`;
                nameManuallyEdited = false;
                if ([15, 20].includes(activeDurationMins)) {
                    applyDurationPreset(Number(SMART_DEFAULTS.duration) || 45);
                }
            }
        }

        renderQuickNameChips();
        refreshLiveState();
    };

    window.stepPeriodNumber = function (delta) {
        const input = document.getElementById('slotPeriodNumber');
        if (!input) return;

        const current = Number(input.value) || 1;
        const next = Math.max(1, Math.min(15, current + delta));
        input.value = next;

        const nameInput = document.getElementById('slotPeriodName');
        if (nameInput && !isEditingMode && !nameManuallyEdited && !isBreakSelected()) {
            nameInput.value = `Period ${next}`;
        }

        renderQuickNameChips();
        refreshLiveState();
    };

    window.applyDurationPreset = function (minutes) {
        activeDurationMins = minutes;
        const startMins = toMinutes(getStartTime());
        if (startMins !== null) {
            const nextEnd = fromMinutes(startMins + minutes);
            setTimeInputs(getStartTime(), nextEnd);
        }
        refreshLiveState();
    };

    window.selectDayScope = function (dayVal) {
        const hidden = document.getElementById('slotDayOfWeek');
        if (hidden) hidden.value = String(dayVal);

        document.querySelectorAll('.tt-day-btn').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.dayVal === String(dayVal));
        });

        const hint = document.getElementById('dayScopeHint');
        if (hint) {
            hint.textContent = dayVal
                ? `Only applies on ${DAY_LABELS[Number(dayVal)]}`
                : 'Same timing Mon–Sat';
        }

        refreshLiveState();
    };

    window.editSlotById = function (slotId, updateUrl) {
        const slot = EXISTING_SLOTS.find(s => s.id === Number(slotId));
        if (!slot || !updateUrl) return;

        isEditingMode = true;
        editingSlotId = slot.id;

        const form = document.getElementById('addSlotForm');
        const methodInput = document.getElementById('slotFormMethod');
        const editIdInput = document.getElementById('editingSlotIdInput');
        const card = document.getElementById('slotBuilderCard');

        if (form) form.action = updateUrl;
        if (methodInput) methodInput.value = 'PUT';
        if (editIdInput) editIdInput.value = String(slot.id);
        if (card) card.classList.add('is-editing');

        document.querySelectorAll('.tt-slot-row').forEach(row => {
            row.classList.toggle('is-editing-row', Number(row.dataset.slotId) === slot.id);
        });

        document.getElementById('builderTitle').textContent = 'Edit Period Slot';
        document.getElementById('builderModeBadge').textContent = `Editing #${slot.period_number}`;
        document.getElementById('builderModeBadge').className = 'badge rounded-pill bg-label-warning';
        document.getElementById('builderHeaderIcon').className = 'tt-builder-title-icon bg-label-warning text-warning';
        document.getElementById('builderHeaderIcon').innerHTML = '<i class="ti tabler-edit"></i>';
        document.getElementById('cancelEditSlotBtn').classList.remove('d-none');
        document.getElementById('slotSubmitLabel').textContent = 'Update Period Slot';
        document.getElementById('slotSubmitIcon').className = 'icon-base ti tabler-device-floppy me-1';

        document.getElementById('slotPeriodNumber').value = slot.period_number;
        document.getElementById('slotPeriodName').value = slot.period_name;
        nameManuallyEdited = true;

        setSlotType(Boolean(slot.is_break));
        setTimeInputs(slot.start_time, slot.end_time);

        const dur = (toMinutes(slot.end_time) ?? 0) - (toMinutes(slot.start_time) ?? 0);
        activeDurationMins = dur > 0 ? dur : null;

        selectDayScope(slot.day_of_week ? String(slot.day_of_week) : '');
        renderQuickNameChips();
        refreshLiveState();

        if (window.innerWidth < 992 && card) {
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        document.getElementById('slotPeriodName')?.focus();
    };

    window.exitEditMode = function () {
        isEditingMode = false;
        editingSlotId = null;

        const form = document.getElementById('addSlotForm');
        const methodInput = document.getElementById('slotFormMethod');
        const editIdInput = document.getElementById('editingSlotIdInput');
        const card = document.getElementById('slotBuilderCard');

        if (form && form.dataset.storeUrl) form.action = form.dataset.storeUrl;
        if (methodInput) methodInput.value = 'POST';
        if (editIdInput) editIdInput.value = '';
        if (card) card.classList.remove('is-editing');

        document.querySelectorAll('.tt-slot-row').forEach(row => row.classList.remove('is-editing-row'));

        document.getElementById('builderTitle').textContent = 'Add Period Slot';
        document.getElementById('builderModeBadge').textContent = `Next: #${SMART_DEFAULTS.period_number}`;
        document.getElementById('builderModeBadge').className = 'badge rounded-pill bg-label-primary';
        document.getElementById('builderHeaderIcon').className = 'tt-builder-title-icon bg-label-primary text-primary';
        document.getElementById('builderHeaderIcon').innerHTML = '<i class="ti tabler-clock-plus"></i>';
        document.getElementById('cancelEditSlotBtn').classList.add('d-none');
        document.getElementById('slotSubmitLabel').textContent = 'Add Period Slot';
        document.getElementById('slotSubmitIcon').className = 'icon-base ti tabler-plus me-1';

        nameManuallyEdited = false;
        activeDurationMins = Number(SMART_DEFAULTS.duration) || 45;
        document.getElementById('slotPeriodNumber').value = SMART_DEFAULTS.period_number;
        document.getElementById('slotPeriodName').value = SMART_DEFAULTS.period_name;
        setSlotType(false);
        setTimeInputs(SMART_DEFAULTS.start_time, SMART_DEFAULTS.end_time);
        selectDayScope('');
        renderQuickNameChips();
        refreshLiveState();
    };

    window.openTemplatePreview = function (key) {
        const tpl = TEMPLATES[key];
        if (!tpl) return;

        previewModalTemplateKey = key;
        document.getElementById('templatePreviewTitle').textContent = tpl.label;
        document.getElementById('templatePreviewSubtitle').textContent = `${tpl.subtitle} · ${tpl.badge}`;

        const tbody = document.getElementById('templatePreviewBody');
        tbody.innerHTML = '';

        tpl.slots.forEach(item => {
            const tr = document.createElement('tr');
            if (item.is_break) tr.className = 'table-warning';

            const dur = (toMinutes(item.end) ?? 0) - (toMinutes(item.start) ?? 0);

            const tdNum = document.createElement('td');
            tdNum.className = 'ps-4 fw-bold';
            tdNum.textContent = `#${item.number}`;

            const tdName = document.createElement('td');
            tdName.className = 'fw-semibold';
            tdName.textContent = item.name;

            const tdTime = document.createElement('td');
            tdTime.className = 'small';
            tdTime.textContent = `${formatDisplayTime(item.start)} – ${formatDisplayTime(item.end)}`;

            const tdDur = document.createElement('td');
            tdDur.className = 'text-center';
            const durBadge = document.createElement('span');
            durBadge.className = 'badge bg-label-secondary rounded-pill';
            durBadge.textContent = `${dur} min`;
            tdDur.appendChild(durBadge);

            const tdType = document.createElement('td');
            tdType.className = 'text-center pe-4';
            const typeBadge = document.createElement('span');
            typeBadge.className = `badge bg-label-${item.is_break ? 'warning' : 'primary'}`;
            typeBadge.textContent = item.is_break ? 'Break' : 'Period';
            tdType.appendChild(typeBadge);

            tr.append(tdNum, tdName, tdTime, tdDur, tdType);
            tbody.appendChild(tr);
        });

        const applyBtn = document.getElementById('templatePreviewApplyBtn');
        if (applyBtn) {
            applyBtn.onclick = () => {
                const modalEl = document.getElementById('templatePreviewModal');
                bootstrap.Modal.getInstance(modalEl)?.hide();
                confirmApplyTemplate(previewModalTemplateKey);
            };
        }

        new bootstrap.Modal(document.getElementById('templatePreviewModal')).show();
    };

    window.confirmApplyTemplate = function (key) {
        const tpl = TEMPLATES[key];
        const form = document.getElementById('applyTemplateForm');
        if (!tpl || !form) return;

        const submitTemplate = (replaceExisting) => {
            document.getElementById('applyTemplateKeyInput').value = key;
            document.getElementById('applyTemplateReplaceInput').value = replaceExisting ? '1' : '0';
            form.submit();
        };

        if (typeof Swal === 'undefined') {
            if (confirm(`Apply "${tpl.label}" (${tpl.slots.length} slots)?`)) {
                submitTemplate(HAS_EXISTING_SLOTS);
            }
            return;
        }

        if (!HAS_EXISTING_SLOTS) {
            Swal.fire({
                icon: 'question',
                title: `Apply ${tpl.label}?`,
                text: `This will add ${tpl.slots.length} period slots (${tpl.badge}).`,
                showCancelButton: true,
                confirmButtonText: 'Yes, Apply Template',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-primary me-2',
                    cancelButton: 'btn btn-outline-secondary',
                },
                buttonsStyling: false,
            }).then(result => {
                if (result.isConfirmed) submitTemplate(false);
            });
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: `Apply ${tpl.label}?`,
            text: `This class already has ${EXISTING_SLOTS.length} defined slot(s). Would you like to replace them or merge matching periods?`,
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: 'Replace Existing',
            denyButtonText: 'Merge & Update',
            cancelButtonText: 'Cancel',
            customClass: {
                confirmButton: 'btn btn-danger me-2',
                denyButton: 'btn btn-primary me-2',
                cancelButton: 'btn btn-outline-secondary',
            },
            buttonsStyling: false,
        }).then(result => {
            if (result.isConfirmed) {
                submitTemplate(true);
            } else if (result.isDenied) {
                submitTemplate(false);
            }
        });
    };

    window.confirmDeleteSlot = function (btn, slotName) {
        const form = btn.closest('form');
        if (!form) return;

        if (typeof Swal === 'undefined') {
            if (confirm(`Delete "${slotName}"?`)) form.submit();
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Delete Period Slot?',
            text: `Remove "${slotName}" from the bell schedule?`,
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel',
            customClass: {
                confirmButton: 'btn btn-danger me-2',
                cancelButton: 'btn btn-outline-secondary',
            },
            buttonsStyling: false,
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    };

    window.confirmClearAllSlots = function (count) {
        const form = document.getElementById('clearAllSlotsForm');
        if (!form) return;

        if (typeof Swal === 'undefined') {
            if (confirm(`Delete all ${count} slots for this schedule?`)) form.submit();
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: `Clear all ${count} slots?`,
            text: 'This will remove all period slots currently shown in this schedule.',
            showCancelButton: true,
            confirmButtonText: 'Yes, Clear All',
            cancelButtonText: 'Cancel',
            customClass: {
                confirmButton: 'btn btn-danger me-2',
                cancelButton: 'btn btn-outline-secondary',
            },
            buttonsStyling: false,
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Class filter change: clear section_id so stale section from previous class is never carried over
        const classSelect = document.getElementById('filterClassSelect');
        if (classSelect) {
            classSelect.addEventListener('change', function () {
                const sectionSelect = document.getElementById('filterSectionSelect');
                if (sectionSelect) sectionSelect.value = '';
                document.getElementById('slotFilterForm')?.submit();
            });
        }

        // Copy modal source scope sync
        const copyScopeSelect = document.getElementById('copySourceScopeSelect');
        if (copyScopeSelect) {
            copyScopeSelect.addEventListener('change', function () {
                const [cId, sId] = this.value.split(':');
                document.getElementById('copySourceClassId').value = cId || '';
                document.getElementById('copySourceSectionId').value = sId || '';
            });
        }

        // Schedule day filter pills
        document.querySelectorAll('[data-schedule-day]').forEach(btn => {
            btn.addEventListener('click', function () {
                const target = this.dataset.scheduleDay;
                document.querySelectorAll('[data-schedule-day]').forEach(b => b.classList.remove('is-active'));
                this.classList.add('is-active');

                document.querySelectorAll('#definedSlotsList .tt-slot-row').forEach(row => {
                    const rowDay = row.dataset.slotDay;
                    const visible = target === 'all' || rowDay === target;
                    row.classList.toggle('d-none', !visible);
                });

                document.querySelectorAll('#definedSlotsList [data-gap-row]').forEach(gap => {
                    gap.classList.toggle('d-none', target !== 'all');
                });
            });
        });

        // Flatpickr Time Pickers
        startFp = flatpickr('#slotStartTime', {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            altInput: true,
            altFormat: 'h:i K',
            allowInput: false,
            time_24hr: false,
            minuteIncrement: 5,
            defaultDate: document.getElementById('slotStartTime')?.value || SMART_DEFAULTS.start_time,
            onChange: function (selectedDates, dateStr) {
                if (activeDurationMins && dateStr) {
                    const sMins = toMinutes(dateStr);
                    if (sMins !== null) {
                        setTimeInputs(dateStr, fromMinutes(sMins + activeDurationMins));
                    }
                }
                refreshLiveState();
            },
        });

        endFp = flatpickr('#slotEndTime', {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            altInput: true,
            altFormat: 'h:i K',
            allowInput: false,
            time_24hr: false,
            minuteIncrement: 5,
            defaultDate: document.getElementById('slotEndTime')?.value || SMART_DEFAULTS.end_time,
            onChange: function () {
                const sMins = toMinutes(getStartTime());
                const eMins = toMinutes(getEndTime());
                if (sMins !== null && eMins !== null && eMins > sMins) {
                    activeDurationMins = eMins - sMins;
                } else {
                    activeDurationMins = null;
                }
                refreshLiveState();
            },
        });

        // Period number & name listeners
        const periodNumEl = document.getElementById('slotPeriodNumber');
        const periodNameEl = document.getElementById('slotPeriodName');

        periodNumEl?.addEventListener('input', function () {
            const val = Number(this.value);
            if (!isEditingMode && !nameManuallyEdited && !isBreakSelected() && val >= 1 && val <= 15) {
                periodNameEl.value = `Period ${val}`;
            }
            renderQuickNameChips();
            refreshLiveState();
        });

        periodNameEl?.addEventListener('input', function () {
            const num = Number(periodNumEl?.value || 1);
            nameManuallyEdited = this.value.trim() !== `Period ${num}`;
            renderQuickNameChips();
            refreshPreviewStrip();
        });

        // Submit loading state
        document.getElementById('addSlotForm')?.addEventListener('submit', function (e) {
            const sMins = toMinutes(getStartTime());
            const eMins = toMinutes(getEndTime());
            if (sMins === null || eMins === null || eMins <= sMins) {
                e.preventDefault();
                refreshLiveState();
                return;
            }

            const btn = document.getElementById('slotSubmitBtn');
            const lbl = document.getElementById('slotSubmitLabel');
            if (btn && lbl) {
                btn.disabled = true;
                lbl.textContent = isEditingMode ? 'Updating...' : 'Saving...';
            }
        });

        if (isEditingMode && editingSlotId) {
            document.querySelectorAll('.tt-slot-row').forEach(row => {
                row.classList.toggle('is-editing-row', Number(row.dataset.slotId) === editingSlotId);
            });
            const dur = (toMinutes(getEndTime()) ?? 0) - (toMinutes(getStartTime()) ?? 0);
            activeDurationMins = dur > 0 ? dur : null;
        }

        renderQuickNameChips();
        selectDayScope(document.getElementById('slotDayOfWeek')?.value || '');
    });
})();
</script>
@else
<script>
document.addEventListener('DOMContentLoaded', function () {
    const classSelect = document.getElementById('filterClassSelect');
    if (classSelect) {
        classSelect.addEventListener('change', function () {
            document.getElementById('slotFilterForm')?.submit();
        });
    }
});
</script>
@endif
@endpush

@endsection
