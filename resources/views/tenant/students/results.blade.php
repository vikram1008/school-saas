@extends('layouts.tenant')

@section('title', 'Exam Results - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    @if($exams->isEmpty())
        <div class="card border-0 shadow-xs">
            <div class="card-body text-center py-5">
                <i class="icon-base ti tabler-clipboard-x mb-3" style="font-size: 3.5rem; opacity: 0.4;"></i>
                <h5 class="fw-bold text-dark mt-2 mb-1">No Results Published Yet</h5>
                <p class="text-muted mb-0 small">
                    अभी तक कोई परिणाम प्रकाशित नहीं हुआ।<br>
                    Official report cards and marks will appear here once published by school administrators.
                </p>
            </div>
        </div>
    @else
        {{-- Exam tab navigation --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            @if($exams->count() > 1)
                <ul class="nav nav-pills flex-wrap gap-2" id="examTabs" role="tablist">
                    @foreach($exams as $i => $exam)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $i === 0 ? 'active' : '' }} btn-sm"
                                    id="exam-tab-{{ $exam->id }}"
                                    data-bs-toggle="pill"
                                    data-bs-target="#exam-panel-{{ $exam->id }}"
                                    type="button" role="tab">
                                <span>{{ $exam->name }}</span>
                                <span class="ms-1 badge bg-label-{{ \App\Models\Exam::typeColors()[$exam->exam_type] ?? 'secondary' }} small">
                                    {{ \App\Models\Exam::typeLabels()[$exam->exam_type] ?? $exam->exam_type }}
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @else
                <div></div>
            @endif

            <div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="window.print()">
                    <i class="ti tabler-printer me-1"></i> Print Marksheet
                </button>
            </div>
        </div>

        <div class="tab-content p-0" id="examTabContent">
            @foreach($exams as $i => $exam)
                @php $result = $results[$exam->id] ?? null; @endphp
                <div class="tab-pane fade {{ $i === 0 ? 'show active' : '' }}"
                     id="exam-panel-{{ $exam->id }}"
                     role="tabpanel">

                    <div class="card border-0 shadow-xs mb-4">
                        <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">
                                    {{ $exam->name }}
                                    @if($exam->name_hi)
                                        <span class="text-muted fw-normal fs-6">/ {{ $exam->name_hi }}</span>
                                    @endif
                                </h5>
                                <p class="text-muted small mb-0">
                                    @if($exam->start_date)
                                        Period: {{ $exam->start_date->format('d M Y') }}
                                        @if($exam->end_date) — {{ $exam->end_date->format('d M Y') }} @endif
                                    @endif
                                </p>
                            </div>
                            <span class="badge bg-label-primary rounded-pill px-3 py-2">
                                Published Result
                            </span>
                        </div>

                        @if($result && count($result['subjects']) > 0)
                            {{-- Summary KPI row --}}
                            <div class="row g-0 border-bottom text-center">
                                <div class="col-6 col-md-3 py-3 border-end">
                                    <h4 class="fw-bold mb-0 text-dark">
                                        {{ $result['total_marks'] }} / {{ $result['total_max'] }}
                                    </h4>
                                    <p class="text-muted small mb-0">Marks Obtained</p>
                                </div>
                                <div class="col-6 col-md-3 py-3 border-end">
                                    <h4 class="fw-bold mb-0 {{ $result['overall_pct'] >= 33 ? 'text-success' : 'text-danger' }}">
                                        {{ $result['overall_pct'] }}%
                                    </h4>
                                    <p class="text-muted small mb-0">Percentage</p>
                                </div>
                                <div class="col-6 col-md-3 py-3 border-end">
                                    @if($result['overall_grade'])
                                        <h4 class="fw-bold mb-0 text-primary">{{ $result['overall_grade']->grade }}</h4>
                                    @else
                                        <h4 class="fw-bold mb-0 text-muted">—</h4>
                                    @endif
                                    <p class="text-muted small mb-0">Grade</p>
                                </div>
                                <div class="col-6 col-md-3 py-3">
                                    <h4 class="fw-bold mb-0 {{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                        {{ $result['overall_passed'] ? 'PASS' : 'FAIL' }}
                                    </h4>
                                    <p class="text-muted small mb-0">
                                        {{ $result['overall_passed'] ? 'उत्तीर्ण' : 'अनुत्तीर्ण' }}
                                    </p>
                                </div>
                            </div>

                            {{-- Pass/fail ribbon --}}
                            <div class="px-4 py-2.5 d-flex align-items-center justify-content-between flex-wrap gap-2 {{ $result['overall_passed'] ? 'bg-label-success' : 'bg-label-danger' }}">
                                <div class="d-flex align-items-center">
                                    <i class="icon-base ti {{ $result['overall_passed'] ? 'tabler-circle-check' : 'tabler-circle-x' }} me-2 fs-5"></i>
                                    <strong class="{{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                        {{ $result['overall_passed'] ? 'Congratulations! You have successfully passed this examination.' : 'You have not met the passing criteria for this exam. Keep working hard!' }}
                                    </strong>
                                </div>
                                @if(isset($result['attendance_pct']) && $result['attendance_pct'] > 0)
                                    <span class="small opacity-75">
                                        Exam Attendance: <strong>{{ $result['attendance_pct'] }}%</strong>
                                    </span>
                                @endif
                            </div>

                            {{-- Subject-wise breakdown table --}}
                            <div class="table-responsive text-nowrap">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr class="small text-uppercase">
                                            <th class="ps-4">Subject / विषय</th>
                                            <th class="text-center">Max Marks</th>
                                            <th class="text-center">Pass Marks</th>
                                            <th class="text-center">Obtained</th>
                                            <th class="text-center">%</th>
                                            <th class="text-center">Grade</th>
                                            <th class="text-center">Status</th>
                                            <th class="pe-4">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($result['subjects'] as $row)
                                            <tr class="{{ $row['is_absent'] ? 'table-warning' : (!$row['passed'] ? 'table-danger bg-opacity-25' : '') }}">
                                                <td class="ps-4">
                                                    <span class="fw-semibold text-dark">
                                                        {{ $row['subject']->subject->name ?? '—' }}
                                                    </span>
                                                    @if(isset($row['subject']->subject->name_hi) && $row['subject']->subject->name_hi)
                                                        <br><small class="text-muted">{{ $row['subject']->subject->name_hi }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-center text-muted">{{ $row['max'] }}</td>
                                                <td class="text-center text-muted">{{ $row['pass_marks'] }}</td>
                                                <td class="text-center fw-bold fs-6 text-dark">
                                                    @if($row['is_absent'])
                                                        <span class="badge bg-label-warning">AB</span>
                                                    @else
                                                        {{ $row['obtained'] }}
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if(! $row['is_absent'])
                                                        <span class="fw-medium">{{ $row['percentage'] }}%</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($row['grade'])
                                                        <span class="badge bg-label-primary">{{ $row['grade']->grade }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($row['is_absent'])
                                                        <span class="badge bg-warning text-dark rounded-pill">Absent</span>
                                                    @elseif($row['passed'])
                                                        <span class="badge bg-success rounded-pill">Pass</span>
                                                    @else
                                                        <span class="badge bg-danger rounded-pill">Fail</span>
                                                    @endif
                                                </td>
                                                <td class="pe-4 text-muted small">{{ $row['mark']?->remarks ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="card-body text-center py-5 text-muted small">
                                <i class="ti tabler-clock-pause mb-2" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                <p class="mb-0">Marks have not been finalized or entered for this exam yet.</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
