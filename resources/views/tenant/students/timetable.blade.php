@extends('layouts.tenant')

@section('title', 'Timetable - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    @php
        $days = [
            'monday'    => 'Monday',
            'tuesday'   => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday'  => 'Thursday',
            'friday'    => 'Friday',
            'saturday'  => 'Saturday',
        ];
        $currentDayName = strtolower(now()->format('l'));
        $defaultActiveDay = array_key_exists($currentDayName, $days) ? $currentDayName : 'monday';
    @endphp

    <div class="card border-0 shadow-xs mb-4">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="card-title mb-0 fw-semibold">Class Timetable & Schedule</h5>
                <small class="text-muted">
                    Class: <strong class="text-dark">{{ $student->class?->name ?? 'N/A' }} {{ $student->section?->name ? '('.$student->section->name.')' : '' }}</strong>
                </small>
            </div>
            <div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="window.print()">
                    <i class="ti tabler-printer me-1"></i> Print Timetable
                </button>
            </div>
        </div>

        <div class="card-body p-4">
            @if($entries->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="ti tabler-calendar-time mb-3" style="font-size: 3.5rem; opacity: 0.5;"></i>
                    <h5 class="fw-bold text-dark mb-1">No Timetable Configured</h5>
                    <p class="small mb-0">The class schedule for your section has not been published yet.</p>
                </div>
            @else
                {{-- Day Nav Pills --}}
                <ul class="nav nav-pills mb-4 flex-wrap gap-2" id="timetableTabs" role="tablist">
                    @foreach($days as $key => $dayLabel)
                        @php
                            $dayCount = $entries->get($key, collect())->count();
                            $isToday = ($key === $currentDayName);
                            $isSelected = ($key === $defaultActiveDay);
                        @endphp
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $isSelected ? 'active' : '' }} btn-sm d-flex align-items-center gap-2"
                                    id="tab-{{ $key }}"
                                    data-bs-toggle="pill"
                                    data-bs-target="#panel-{{ $key }}"
                                    type="button"
                                    role="tab">
                                <span>{{ $dayLabel }}</span>
                                @if($isToday)
                                    <span class="badge rounded-pill bg-white text-primary px-2 py-0" style="font-size: 0.68rem;">Today</span>
                                @endif
                                <span class="badge rounded-circle {{ $isSelected ? 'bg-white text-primary' : 'bg-label-secondary' }} px-1 py-0" style="font-size: 0.7rem;">
                                    {{ $dayCount }}
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>

                {{-- Day Schedule Panels --}}
                <div class="tab-content p-0" id="timetableTabContent">
                    @foreach($days as $key => $dayLabel)
                        @php
                            $dayEntries = $entries->get($key, collect())->sortBy(fn($e) => $e->slot?->start_time);
                            $isSelected = ($key === $defaultActiveDay);
                        @endphp
                        <div class="tab-pane fade {{ $isSelected ? 'show active' : '' }}" id="panel-{{ $key }}" role="tabpanel">
                            @if($dayEntries->isEmpty())
                                <div class="text-center py-5 text-muted border rounded-3 bg-light bg-opacity-25">
                                    <i class="ti tabler-coffee mb-2" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                    <p class="mb-0 fw-medium">No classes scheduled on {{ $dayLabel }}.</p>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr class="small text-uppercase">
                                                <th class="ps-4">Period</th>
                                                <th>Time Slot</th>
                                                <th>Subject</th>
                                                <th>Teacher</th>
                                                <th class="pe-4">Classroom</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($dayEntries as $entry)
                                                <tr>
                                                    <td class="ps-4 fw-semibold text-dark">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                                                <i class="ti tabler-bell"></i>
                                                            </span>
                                                            <span>{{ $entry->slot?->name ?? 'Period' }}</span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-label-secondary small font-monospace">
                                                            <i class="ti tabler-clock me-1"></i>
                                                            {{ $entry->slot?->start_time ? \Carbon\Carbon::parse($entry->slot->start_time)->format('h:i A') : '—' }} -
                                                            {{ $entry->slot?->end_time ? \Carbon\Carbon::parse($entry->slot->end_time)->format('h:i A') : '—' }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-label-primary px-3 py-1 rounded-pill fw-medium fs-6">
                                                            {{ $entry->subject?->name ?? 'Subject' }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <i class="ti tabler-user-check text-muted"></i>
                                                            <span>{{ $entry->teacher?->full_name ?? '—' }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="pe-4">
                                                        <span class="badge bg-light text-dark border">
                                                            <i class="ti tabler-door me-1"></i>
                                                            {{ $entry->room_number ?? 'Main Room' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
