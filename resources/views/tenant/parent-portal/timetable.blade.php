@extends('layouts.tenant')

@section('title', 'Timetable — ' . $student->full_name)

@section('content')
@php
    use App\Models\TimetableSlot;

    $days = $schedule['days'];
    $daySlugs = $schedule['day_slugs'];
    $slots = $schedule['slots'];
    $grid = $schedule['grid'];
    $rowsByDay = $schedule['rows_by_day'];
    $todayDayNumber = $schedule['today_day_number'];
    $hasTimetable = $schedule['has_timetable'];
    $defaultDayNumber = array_key_exists($todayDayNumber, $days) ? $todayDayNumber : 1;
@endphp

<div class="parent-portal-timetable">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="Back to Dashboard">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->full_name }}</h4>
                    @if($student->first_name_hi)
                        <span class="text-muted small">({{ $student->full_name_hi }})</span>
                    @endif
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                    @if($activeYear)
                        <span class="badge bg-label-secondary rounded-pill px-2 py-1">
                            {{ $activeYear->name }}
                        </span>
                    @endif
                </div>
                <p class="text-muted small mb-0">
                    Class Timetable & Weekly Schedule / कक्षा समय-सारणी
                </p>
            </div>
        </div>

        @if($hasTimetable)
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('tenant.parent-portal.print-timetable', $student->id) }}"
                   target="_blank"
                   class="btn btn-sm btn-primary rounded-pill px-3">
                    <i class="icon-base ti tabler-printer me-1"></i> Print Timetable / प्रिंट करें
                </a>
            </div>
        @endif
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> Select Child:
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.timetable', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->first_name }} ({{ $sibling->class?->name ?? 'Class' }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(! $hasTimetable)
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-time"
                    color="secondary"
                    title="No Timetable Published Yet"
                    description="अभी इस कक्षा की समय-सारणी प्रकाशित नहीं हुई है। The weekly class schedule will appear here once configured by the school."
                />
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-body border-bottom py-3 px-4">
                <ul class="nav nav-pills flex-wrap gap-2" id="parentTimetableTabs" role="tablist">
                    @foreach($days as $dayNum => $dayLabel)
                        @php
                            $slug = $daySlugs[$dayNum];
                            $dayRows = $rowsByDay[$dayNum] ?? collect();
                            $classCount = $dayRows->where('is_break', false)->filter(fn ($row) => $row['entry'] !== null)->count();
                            $isToday = ($dayNum === $todayDayNumber);
                            $isSelected = ($dayNum === $defaultDayNumber);
                        @endphp
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $isSelected ? 'active' : '' }} btn-sm rounded-pill d-flex align-items-center gap-2"
                                    id="tab-{{ $slug }}"
                                    data-bs-toggle="pill"
                                    data-bs-target="#panel-{{ $slug }}"
                                    type="button"
                                    role="tab">
                                <span>{{ $dayLabel }}</span>
                                @if($isToday)
                                    <span class="badge rounded-pill {{ $isSelected ? 'bg-white text-primary' : 'bg-label-primary' }} px-2 py-0" style="font-size: 0.68rem;">
                                        Today
                                    </span>
                                @endif
                                <span class="badge rounded-circle {{ $isSelected ? 'bg-white text-primary' : 'bg-label-secondary' }} px-1 py-0" style="font-size: 0.7rem;">
                                    {{ $classCount }}
                                </span>
                            </button>
                        </li>
                    @endforeach

                    <li class="nav-item ms-md-auto" role="presentation">
                        <button class="nav-link btn-sm rounded-pill d-flex align-items-center gap-2"
                                id="tab-weekly-grid"
                                data-bs-toggle="pill"
                                data-bs-target="#panel-weekly-grid"
                                type="button"
                                role="tab">
                            <i class="icon-base ti tabler-table"></i>
                            <span>Full Week Grid / साप्ताहिक तालिका</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <div class="tab-content p-0" id="parentTimetableTabContent">

                    {{-- Day-by-Day Panels --}}
                    @foreach($days as $dayNum => $dayLabel)
                        @php
                            $slug = $daySlugs[$dayNum];
                            $dayRows = $rowsByDay[$dayNum] ?? collect();
                            $isSelected = ($dayNum === $defaultDayNumber);
                        @endphp
                        <div class="tab-pane fade {{ $isSelected ? 'show active' : '' }}" id="panel-{{ $slug }}" role="tabpanel">
                            @if($dayRows->isEmpty())
                                <div class="border rounded-3 bg-body-tertiary">
                                    <x-empty-state
                                        icon="coffee"
                                        color="secondary"
                                        compact
                                        title="No classes scheduled on {{ $dayLabel }}."
                                    />
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr class="small text-uppercase">
                                                <th class="ps-4">Period</th>
                                                <th>Time Slot</th>
                                                <th>Subject / विषय</th>
                                                <th>Teacher / शिक्षक</th>
                                                <th class="pe-4">Room</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($dayRows as $row)
                                                @php
                                                    $slot = $row['slot'];
                                                    $entry = $row['entry'];
                                                    $timeRange = ($slot && ($slot->start_time || $slot->end_time))
                                                        ? TimetableSlot::formatDisplayTime($slot->start_time) . ' – ' . TimetableSlot::formatDisplayTime($slot->end_time)
                                                        : '—';
                                                @endphp

                                                @if($row['is_break'])
                                                    <tr class="table-active">
                                                        <td class="ps-4 fw-semibold text-muted">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="avatar avatar-xs bg-label-warning rounded-circle d-flex align-items-center justify-content-center">
                                                                    <i class="icon-base ti tabler-coffee fs-6"></i>
                                                                </span>
                                                                <span>{{ $slot?->name ?? 'Break' }}</span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-label-secondary small font-monospace">
                                                                <i class="icon-base ti tabler-clock me-1"></i>{{ $timeRange }}
                                                            </span>
                                                        </td>
                                                        <td colspan="3" class="text-muted small fw-semibold pe-4">
                                                            ——— {{ $slot?->name ?? 'Break' }} ———
                                                        </td>
                                                    </tr>
                                                @elseif($entry)
                                                    <tr>
                                                        <td class="ps-4 fw-semibold text-heading">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="avatar avatar-xs bg-label-primary rounded-circle d-flex align-items-center justify-content-center">
                                                                    <i class="icon-base ti tabler-bell fs-6"></i>
                                                                </span>
                                                                <span>{{ $slot?->name ?? ('Period ' . $row['period_number']) }}</span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-label-secondary small font-monospace">
                                                                <i class="icon-base ti tabler-clock me-1"></i>{{ $timeRange }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-label-primary px-3 py-1 rounded-pill fw-semibold">
                                                                {{ $entry->subject_name }}
                                                            </span>
                                                            @if($entry->subject_name_hi)
                                                                <div class="text-muted small mt-1">{{ $entry->subject_name_hi }}</div>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="icon-base ti tabler-user-check text-muted"></i>
                                                                <span class="text-heading">{{ $entry->teacher?->full_name ?? '—' }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="pe-4">
                                                            <span class="badge bg-label-secondary">
                                                                <i class="icon-base ti tabler-door me-1"></i>{{ $entry->room_number ?: 'Classroom' }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @else
                                                    <tr>
                                                        <td class="ps-4 fw-semibold text-muted">
                                                            {{ $slot?->name ?? ('Period ' . $row['period_number']) }}
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-label-secondary small font-monospace">{{ $timeRange }}</span>
                                                        </td>
                                                        <td colspan="3" class="text-muted small pe-4">— Unassigned —</td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    {{-- Full Week Matrix Panel --}}
                    <div class="tab-pane fade" id="panel-weekly-grid" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle text-center mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase">
                                        <th style="min-width: 110px;">Period</th>
                                        <th style="min-width: 130px;">Time</th>
                                        @foreach($days as $dayNum => $dayLabel)
                                            <th class="{{ $dayNum === $todayDayNumber ? 'table-primary' : '' }}" style="min-width: 130px;">
                                                {{ $dayLabel }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($slots as $slot)
                                        @php
                                            $slotRange = ($slot->start_time || $slot->end_time)
                                                ? TimetableSlot::formatDisplayTime($slot->start_time) . ' – ' . TimetableSlot::formatDisplayTime($slot->end_time)
                                                : '—';
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold text-heading">{{ $slot->name }}</td>
                                            <td class="small text-muted text-nowrap">{{ $slotRange }}</td>

                                            @if($slot->is_break)
                                                <td colspan="{{ count($days) }}" class="table-active text-muted fw-semibold small">
                                                    ——— {{ $slot->name }} ———
                                                </td>
                                            @else
                                                @foreach($days as $dayNum => $dayLabel)
                                                    @php $entry = $grid[$slot->period_number][$dayNum] ?? null; @endphp
                                                    <td class="{{ $dayNum === $todayDayNumber ? 'bg-body-tertiary' : '' }}">
                                                        @if($entry)
                                                            <div class="fw-semibold text-heading small">{{ $entry->subject_name }}</div>
                                                            @if($entry->subject_name_hi)
                                                                <div class="text-muted" style="font-size: 11px;">{{ $entry->subject_name_hi }}</div>
                                                            @endif
                                                            @if($entry->teacher)
                                                                <div class="text-primary small" style="font-size: 11px;">{{ $entry->teacher->full_name }}</div>
                                                            @endif
                                                            @if($entry->room_number)
                                                                <div class="text-muted" style="font-size: 10.5px;">Room: {{ $entry->room_number }}</div>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    @endif

</div>
@endsection
