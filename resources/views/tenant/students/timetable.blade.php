@extends('layouts.tenant')

@section('title', 'Timetable - ' . $student->first_name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <span class="text-muted fw-light">Student Portal /</span> Class Timetable
            </h4>
            <p class="text-muted small mb-0">
                Class: {{ $student->class?->name ?? 'N/A' }} {{ $student->section?->name ? '('.$student->section->name.')' : '' }} &bull; {{ $activeYear?->name }}
            </p>
        </div>
        <a href="{{ route('tenant.student.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    @php
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    @endphp

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Weekly Class Schedule</h5>
        </div>
        <div class="card-body">
            @if($entries->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="ti tabler-calendar-time mb-2" style="font-size: 3rem;"></i>
                    <h6>No Timetable Published</h6>
                    <p class="small mb-0">The timetable for your class has not been configured yet.</p>
                </div>
            @else
                <div class="accordion" id="timetableAccordion">
                    @foreach($days as $index => $day)
                        @php $dayEntries = $entries->get($day, collect()); @endphp
                        <div class="accordion-item mb-2 border">
                            <h2 class="accordion-header" id="heading-{{ $day }}">
                                <button class="accordion-button {{ strtolower(now()->format('l')) === $day ? '' : 'collapsed' }}"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#collapse-{{ $day }}">
                                    <strong class="text-capitalize">{{ $day }}</strong>
                                    <span class="badge bg-label-primary ms-2">{{ $dayEntries->count() }} periods</span>
                                </button>
                            </h2>
                            <div id="collapse-{{ $day }}"
                                 class="accordion-collapse collapse {{ strtolower(now()->format('l')) === $day ? 'show' : '' }}"
                                 data-bs-parent="#timetableAccordion">
                                <div class="accordion-body p-0">
                                    @if($dayEntries->isEmpty())
                                        <p class="text-muted small p-3 mb-0">No classes scheduled on {{ ucfirst($day) }}.</p>
                                    @else
                                        <div class="table-responsive">
                                            <table class="table table-sm align-middle mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Period</th>
                                                        <th>Timing</th>
                                                        <th>Subject</th>
                                                        <th>Teacher</th>
                                                        <th>Room</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($dayEntries->sortBy(fn($e) => $e->slot?->start_time) as $entry)
                                                        <tr>
                                                            <td class="fw-medium">{{ $entry->slot?->name ?? 'Period' }}</td>
                                                            <td class="small text-muted">
                                                                {{ $entry->slot?->start_time ? \Carbon\Carbon::parse($entry->slot->start_time)->format('h:i A') : '—' }} -
                                                                {{ $entry->slot?->end_time ? \Carbon\Carbon::parse($entry->slot->end_time)->format('h:i A') : '—' }}
                                                            </td>
                                                            <td><span class="badge bg-label-info">{{ $entry->subject?->name ?? 'Subject' }}</span></td>
                                                            <td class="small">{{ $entry->teacher?->full_name ?? '—' }}</td>
                                                            <td class="small text-muted">{{ $entry->room_number ?? 'Classroom' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
