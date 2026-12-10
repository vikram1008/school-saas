@extends('layouts.tenant')

@section('title', 'Teacher Timetable')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #8b5cf6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-chalkboard" style="font-size:.85rem;"></i>
                        Faculty Schedule
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Teacher Timetable / शिक्षक समय-सारणी</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">View workload distribution, teaching periods, and free slots for any teacher.</p>
                </div>
                @if(auth('tenant')->user()?->hasPermission('can_manage_timetable'))
                <a href="{{ route('tenant.timetable.index') }}"
                   class="btn fw-semibold px-3"
                   style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                    <i class="icon-base ti tabler-calendar-time me-1"></i> Class Timetable
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Teacher Filter --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" id="teacherFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Select Teacher</label>
                        <select name="teacher_id" class="form-select"
                                onchange="document.getElementById('teacherFilterForm').submit()">
                            <option value="">— Select Teacher —</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}"
                                    {{ $teacherId == $teacher->id ? 'selected' : '' }}>
                                    {{ $teacher->full_name }}
                                    ({{ $teacher->designation ?? ucfirst($teacher->staff_type) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($teacherId && count($periods) > 0)

        @php
            $teacher = $teachers->firstWhere('id', $teacherId);
            $days    = \App\Models\TimetableSlot::dayLabels();
            $totalPeriods = count($allPeriods) * count($days);
            $busyCount    = count($busySlots);
            $freeCount    = $totalPeriods - $busyCount;
        @endphp

        {{-- Teacher Summary --}}
        @if(($conflictSlotsCount ?? 0) > 0)
            <div class="alert alert-warning d-flex align-items-center mb-4">
                <i class="icon-base ti tabler-alert-triangle me-2"></i>
                <div>
                    Schedule conflict detected: this teacher is assigned to multiple classes in <strong>{{ $conflictSlotsCount }}</strong> time slot(s).
                </div>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar">
                        <span class="avatar-initial rounded-circle bg-label-primary">
                            {{ strtoupper(substr($teacher?->first_name ?? 'T', 0, 1)) }}
                        </span>
                    </div>
                    <div class="flex-grow-1">
                        <h5 class="fw-bold mb-0">{{ $teacher?->full_name }}</h5>
                        <p class="text-muted small mb-0">
                            {{ $teacher?->designation ?? '' }}
                            {{ $teacher?->department ? '· '.$teacher->department : '' }}
                        </p>
                    </div>
                    <div class="d-flex gap-3">
                        <div class="text-center">
                            <h4 class="fw-bold text-primary mb-0">{{ $busyCount }}</h4>
                            <p class="text-muted small mb-0">Periods Assigned</p>
                        </div>
                        <div class="text-center">
                            <h4 class="fw-bold text-success mb-0">{{ $freeCount }}</h4>
                            <p class="text-muted small mb-0">Free Periods</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Teacher Timetable Grid --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Weekly Schedule</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width:80px">Period</th>
                            @foreach($days as $dayNum => $dayName)
                                <th class="text-center">{{ $dayName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allPeriods as $period)
                            <tr>
                                <td class="text-center align-middle fw-bold">
                                    P{{ $period }}
                                </td>
                                @foreach($days as $dayNum => $dayName)
                                    @php
                                        $cellEntries = $grid[$period][$dayNum] ?? [];
                                        $hasConflict = count($cellEntries) > 1;
                                    @endphp
                                    <td class="text-center align-middle p-1"
                                        style="min-width:110px;">
                                        @if($cellEntries !== [])
                                            <div class="d-flex flex-column gap-1">
                                                @if($hasConflict)
                                                    <span class="badge bg-label-warning mx-auto" style="font-size:10px">
                                                        Clash ({{ count($cellEntries) }})
                                                    </span>
                                                @endif
                                                @foreach($cellEntries as $entry)
                                                    <div class="rounded p-2 {{ $hasConflict ? 'bg-label-warning border border-warning' : 'bg-label-primary' }}">
                                                        <p class="fw-semibold mb-0 small {{ $hasConflict ? 'text-warning-emphasis' : 'text-primary' }}">
                                                            {{ $entry->subject_name }}
                                                        </p>
                                                        <p class="text-muted mb-0" style="font-size:10px">
                                                            {{ $entry->class?->name }}
                                                            {{ $entry->section ? '('.$entry->section->name.')' : '' }}
                                                        </p>
                                                        @if($entry->room_number)
                                                            <p class="text-muted mb-0" style="font-size:10px">
                                                                Room: {{ $entry->room_number }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="rounded p-2 bg-label-success" style="opacity:0.5">
                                                <p class="text-success mb-0" style="font-size:10px">
                                                    Free
                                                </p>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Legend --}}
            <div class="card-footer d-flex gap-3">
                <div class="d-flex align-items-center gap-1">
                    <div class="rounded bg-label-primary" style="width:16px;height:16px;"></div>
                    <span class="small">Assigned</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <div class="rounded bg-label-success" style="width:16px;height:16px; opacity:0.5;"></div>
                    <span class="small">Free</span>
                </div>
            </div>
        </div>

    @elseif($teacherId)
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-off"
                    color="secondary"
                    title="No timetable entries found for this teacher."
                />
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="chalkboard"
                    color="info"
                    title="Select a Teacher"
                    description="Select a teacher above to view their timetable and free slots."
                />
            </div>
        </div>
    @endif

</div>
@endsection