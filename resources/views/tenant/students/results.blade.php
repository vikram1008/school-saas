@extends('layouts.tenant')

@section('title', 'My Exam Results')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Header --}}
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('tenant.student.dashboard') }}"
           class="btn btn-icon btn-outline-secondary me-3">
            <i class="icon-base ti tabler-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">My Exam Results / मेरे परीक्षा परिणाम</h4>
            <p class="text-muted small mb-0">
                {{ $student->full_name }}
                @if($student->first_name_hi) ({{ $student->full_name_hi }}) @endif
                — {{ $student->class?->name ?? '' }}
                @if($activeYear) · {{ $activeYear->name }} @endif
            </p>
        </div>
    </div>

    @if($exams->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="icon-base ti tabler-clipboard-x"
                   style="font-size:3.5rem; color:#ccc;"></i>
                <h5 class="fw-bold mt-3 mb-1">No Results Published Yet</h5>
                <p class="text-muted mb-0">
                    अभी तक कोई परिणाम प्रकाशित नहीं हुआ।<br>
                    Check back after your exams are evaluated by the school.
                </p>
            </div>
        </div>
    @else
        {{-- Exam tab navigation --}}
        @if($exams->count() > 1)
            <ul class="nav nav-pills mb-4 flex-wrap gap-2" id="examTabs" role="tablist">
                @foreach($exams as $i => $exam)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $i === 0 ? 'active' : '' }}"
                                id="exam-tab-{{ $exam->id }}"
                                data-bs-toggle="pill"
                                data-bs-target="#exam-panel-{{ $exam->id }}"
                                type="button" role="tab">
                            {{ $exam->name }}
                            <span class="ms-1 badge bg-label-{{ \App\Models\Exam::typeColors()[$exam->exam_type] ?? 'secondary' }} small">
                                {{ \App\Models\Exam::typeLabels()[$exam->exam_type] ?? $exam->exam_type }}
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="tab-content" id="examTabContent">
            @foreach($exams as $i => $exam)
                @php $result = $results[$exam->id] ?? null; @endphp
                <div class="tab-pane fade {{ $i === 0 ? 'show active' : '' }}"
                     id="exam-panel-{{ $exam->id }}"
                     role="tabpanel">

                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h5 class="fw-bold mb-0">
                                    {{ $exam->name }}
                                    @if($exam->name_hi)
                                        <span class="text-muted fw-normal fs-6">/ {{ $exam->name_hi }}</span>
                                    @endif
                                </h5>
                                <p class="text-muted small mb-0">
                                    @if($exam->start_date)
                                        {{ $exam->start_date->format('d M Y') }}
                                        @if($exam->end_date) — {{ $exam->end_date->format('d M Y') }} @endif
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if($result && count($result['subjects']) > 0)
                            {{-- Summary KPI row --}}
                            <div class="row g-0 border-bottom">
                                <div class="col-3 text-center py-3 border-end">
                                    <h4 class="fw-bold mb-0">
                                        {{ $result['total_marks'] }} / {{ $result['total_max'] }}
                                    </h4>
                                    <p class="text-muted small mb-0">Marks Obtained</p>
                                </div>
                                <div class="col-3 text-center py-3 border-end">
                                    <h4 class="fw-bold mb-0 {{ $result['overall_pct'] >= 33 ? 'text-success' : 'text-danger' }}">
                                        {{ $result['overall_pct'] }}%
                                    </h4>
                                    <p class="text-muted small mb-0">Percentage</p>
                                </div>
                                <div class="col-3 text-center py-3 border-end">
                                    @if($result['overall_grade'])
                                        <h4 class="fw-bold mb-0 text-primary">{{ $result['overall_grade']->grade }}</h4>
                                        <p class="text-muted small mb-0">Grade</p>
                                    @else
                                        <h4 class="fw-bold mb-0 text-muted">—</h4>
                                        <p class="text-muted small mb-0">Grade</p>
                                    @endif
                                </div>
                                <div class="col-3 text-center py-3">
                                    <h4 class="fw-bold mb-0 {{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                        {{ $result['overall_passed'] ? 'PASS' : 'FAIL' }}
                                    </h4>
                                    <p class="text-muted small mb-0">
                                        {{ $result['overall_passed'] ? 'उत्तीर्ण' : 'अनुत्तीर्ण' }}
                                    </p>
                                </div>
                            </div>

                            {{-- Pass/fail ribbon --}}
                            <div class="px-4 py-2 {{ $result['overall_passed'] ? 'bg-label-success' : 'bg-label-danger' }}">
                                <i class="icon-base ti {{ $result['overall_passed'] ? 'tabler-circle-check' : 'tabler-circle-x' }} me-1"></i>
                                <strong class="{{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                    {{ $result['overall_passed'] ? 'Congratulations! You have passed this exam.' : 'You have not passed this exam. Keep working hard!' }}
                                </strong>
                                @if($result['attendance_pct'] > 0)
                                    <span class="ms-3 text-muted small">
                                        Exam Attendance: {{ $result['attendance_pct'] }}%
                                    </span>
                                @endif
                            </div>

                            {{-- Subject-wise breakdown --}}
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Subject / विषय</th>
                                                <th class="text-center">Max</th>
                                                <th class="text-center">Pass</th>
                                                <th class="text-center">Obtained</th>
                                                <th class="text-center">%</th>
                                                <th class="text-center">Grade</th>
                                                <th class="text-center">Status</th>
                                                <th>Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($result['subjects'] as $row)
                                                <tr class="{{ $row['is_absent'] ? 'table-warning' : (!$row['passed'] ? 'table-danger bg-opacity-25' : '') }}">
                                                    <td>
                                                        <span class="fw-medium">
                                                            {{ $row['subject']->subject->name ?? '—' }}
                                                        </span>
                                                        @if(isset($row['subject']->subject->name_hi) && $row['subject']->subject->name_hi)
                                                            <br><small class="text-muted">{{ $row['subject']->subject->name_hi }}</small>
                                                        @endif
                                                    </td>
                                                    <td class="text-center text-muted">{{ $row['max'] }}</td>
                                                    <td class="text-center text-muted">{{ $row['pass_marks'] }}</td>
                                                    <td class="text-center fw-semibold">
                                                        @if($row['is_absent'])
                                                            <span class="badge bg-label-warning">AB</span>
                                                        @else
                                                            {{ $row['obtained'] }}
                                                        @endif
                                                    </td>
                                                    <td class="text-center">
                                                        @if(! $row['is_absent'])
                                                            {{ $row['percentage'] }}%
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
                                                            <span class="badge bg-warning text-dark">Absent</span>
                                                        @elseif($row['passed'])
                                                            <span class="badge bg-success">Pass</span>
                                                        @else
                                                            <span class="badge bg-danger">Fail</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-muted small">{{ $row['mark']?->remarks ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            <div class="card-body text-center py-4 text-muted small">
                                Marks not yet entered for this exam.
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
