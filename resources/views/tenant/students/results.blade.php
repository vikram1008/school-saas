@extends('layouts.tenant')

@section('title', 'Exam Results - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="stu-portal stu-results-page">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    <div class="stu-results-heading">
        <div>
            <h1 class="h4 fw-bold text-heading mb-1">Exam Results</h1>
            <p class="text-muted mb-0">Review your published scores and subject-wise performance.</p>
        </div>
    </div>

    @if($exams->isEmpty())
        <div class="card stu-card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="clipboard-x"
                    color="secondary"
                    title="No Results Published Yet"
                    description="अभी तक कोई परिणाम प्रकाशित नहीं हुआ। Official report cards and marks will appear here once published by school administrators."
                />
            </div>
        </div>
    @else
        {{-- Exam Selector Pills --}}
        @if($exams->count() > 1)
            <div class="card stu-card p-2 mb-4">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="text-muted small fw-semibold px-2">Select exam</span>
                    <ul class="nav nav-pills flex-nowrap overflow-auto gap-2 pb-1 pb-md-0 stu-results-exam-tabs"
                        id="examTabs"
                        role="tablist"
                        aria-label="Published exams">
                        @foreach($exams as $i => $exam)
                            <li class="nav-item flex-shrink-0" role="presentation">
                                <button class="nav-link stu-day-tab {{ $i === 0 ? 'active' : '' }}"
                                        id="exam-tab-{{ $exam->id }}"
                                        data-bs-toggle="pill"
                                        data-bs-target="#exam-panel-{{ $exam->id }}"
                                        type="button"
                                        role="tab"
                                        aria-controls="exam-panel-{{ $exam->id }}"
                                        aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                                    <span>{{ $exam->name }}</span>
                                    <span class="stu-count-pill">
                                        {{ \App\Models\Exam::typeLabels()[$exam->exam_type] ?? $exam->exam_type }}
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="tab-content p-0" id="examTabContent">
            @foreach($exams as $i => $exam)
                @php $result = $results[$exam->id] ?? null; @endphp
                <div class="tab-pane fade {{ $i === 0 ? 'show active' : '' }}"
                     id="exam-panel-{{ $exam->id }}"
                     role="tabpanel"
                     @if($exams->count() > 1)
                     aria-labelledby="exam-tab-{{ $exam->id }}"
                     @else
                     aria-label="{{ $exam->name }}"
                     @endif
                     tabindex="0">

                    <div class="card stu-card overflow-hidden mb-4">
                        <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3 py-3 px-4">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <h5 class="fw-bold mb-0 text-heading">
                                        {{ $exam->name }}
                                    </h5>
                                    @if($exam->name_hi)
                                        <span class="text-muted small">/ {{ $exam->name_hi }}</span>
                                    @endif
                                    <span class="badge bg-label-{{ \App\Models\Exam::typeColors()[$exam->exam_type] ?? 'secondary' }} rounded-pill" style="font-size: 0.7rem;">
                                        {{ \App\Models\Exam::typeLabels()[$exam->exam_type] ?? $exam->exam_type }}
                                    </span>
                                </div>
                                <p class="text-muted small mb-0 d-flex align-items-center gap-1">
                                    <i class="icon-base ti tabler-calendar fs-6"></i>
                                    @if($exam->start_date)
                                        {{ $exam->start_date->format('d M Y') }}
                                        @if($exam->end_date && $exam->end_date->ne($exam->start_date))
                                            — {{ $exam->end_date->format('d M Y') }}
                                        @endif
                                    @else
                                        Published Result
                                    @endif
                                </p>
                            </div>

                            <a href="{{ route('tenant.student.print-report-card', ['exam_id' => $exam->id]) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                                <i class="icon-base ti tabler-printer me-1"></i> Print Report Card
                            </a>
                        </div>

                        @if($result && count($result['subjects']) > 0)
                            {{-- Scorecard Strip --}}
                            @php
                                $scorePct = $result['total_max'] > 0 ? min(100, round(($result['total_marks'] / $result['total_max']) * 100)) : 0;
                            @endphp
                            <div class="stu-results-summary-strip p-3 p-md-4 border-bottom">
                                <div class="row g-3 text-center">
                                    <div class="col-6 col-md-3">
                                        <div class="stu-result-metric">
                                            <span class="text-muted small text-uppercase fw-semibold d-block">Total Marks</span>
                                            <h3 class="fw-bold mb-0 text-heading">
                                                {{ $result['total_marks'] }} <span class="text-muted fs-6 fw-normal">/ {{ $result['total_max'] }}</span>
                                            </h3>
                                            <div class="progress mt-2 mx-auto" style="height: 5px; max-width: 130px; border-radius: 99px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $scorePct }}%;"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <div class="stu-result-metric">
                                            <span class="text-muted small text-uppercase fw-semibold d-block">Percentage</span>
                                            <h3 class="fw-bold mb-0 {{ $result['overall_pct'] >= 33 ? 'text-success' : 'text-danger' }}">
                                                {{ $result['overall_pct'] }}%
                                            </h3>
                                            <span class="badge {{ $result['overall_pct'] >= 75 ? 'bg-label-success' : ($result['overall_pct'] >= 33 ? 'bg-label-info' : 'bg-label-danger') }} rounded-pill" style="font-size: 10px;">
                                                {{ $result['overall_pct'] >= 75 ? 'Distinction' : ($result['overall_pct'] >= 33 ? 'Qualified' : 'Retake') }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <div class="stu-result-metric">
                                            <span class="text-muted small text-uppercase fw-semibold d-block">Grade</span>
                                            <h3 class="fw-bold mb-0 text-primary">
                                                {{ $result['overall_grade'] ? $result['overall_grade']->grade : '—' }}
                                            </h3>
                                            <span class="text-muted small" style="font-size: 11px;">Official Grade</span>
                                        </div>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <div class="stu-result-metric">
                                            <span class="text-muted small text-uppercase fw-semibold d-block">Result</span>
                                            <h3 class="fw-bold mb-0 {{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                                {{ $result['overall_passed'] ? 'PASS' : 'FAIL' }}
                                            </h3>
                                            <span class="text-muted small" style="font-size: 11px;">
                                                {{ $result['overall_passed'] ? 'उत्तीर्ण' : 'अनुत्तीर्ण' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Pass / Fail Banner --}}
                            <div class="px-4 py-2 d-flex align-items-center justify-content-between flex-wrap gap-2 {{ $result['overall_passed'] ? 'bg-label-success' : 'bg-label-danger' }}">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="icon-base ti {{ $result['overall_passed'] ? 'tabler-circle-check-filled' : 'tabler-circle-x-filled' }} fs-5"></i>
                                    <strong class="{{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                        {{ $result['overall_passed'] ? 'Congratulations! You have passed this examination.' : 'You have not met the passing criteria for this exam.' }}
                                    </strong>
                                </div>
                                @if(isset($result['attendance_pct']) && $result['attendance_pct'] > 0)
                                    <span class="badge bg-body text-heading border rounded-pill" style="font-size: 11px;">
                                        <i class="icon-base ti tabler-user-check me-1 text-primary"></i>
                                        Exam Attendance: <strong>{{ $result['attendance_pct'] }}%</strong>
                                    </span>
                                @endif
                            </div>

                            {{-- Subject-wise Breakdown Table --}}
                            <div class="table-responsive stu-results-table-wrap">
                                <table class="table table-hover align-middle mb-0 stu-results-table">
                                    <thead class="table-light">
                                        <tr class="small text-uppercase">
                                            <th class="ps-4">Subject / विषय</th>
                                            <th class="text-center">Max Marks</th>
                                            <th class="text-center">Pass Marks</th>
                                            <th class="text-center">Obtained</th>
                                            <th style="min-width: 140px;">Score Performance</th>
                                            <th class="text-center">Grade</th>
                                            <th class="text-center">Status</th>
                                            <th class="pe-4">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($result['subjects'] as $row)
                                            <tr class="{{ $row['is_absent'] ? 'table-warning' : (!$row['passed'] ? 'table-danger bg-opacity-25' : '') }}">
                                                <td class="ps-4">
                                                    <div class="fw-semibold text-heading">
                                                        {{ $row['subject']->subject_name }}
                                                    </div>
                                                    @if($row['subject']->subject_name_hi)
                                                        <small class="text-muted">{{ $row['subject']->subject_name_hi }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-center text-muted" data-label="Max marks">{{ $row['max'] }}</td>
                                                <td class="text-center text-muted" data-label="Pass marks">{{ $row['pass_marks'] }}</td>
                                                <td class="text-center fw-bold fs-6 text-heading" data-label="Obtained">
                                                    @if($row['is_absent'])
                                                        <span class="badge bg-label-warning rounded-pill">AB</span>
                                                    @else
                                                        {{ $row['obtained'] }}
                                                    @endif
                                                </td>
                                                <td data-label="Performance">
                                                    @if(! $row['is_absent'])
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="progress flex-grow-1" style="height: 5px; border-radius: 99px;">
                                                                <div class="progress-bar {{ $row['passed'] ? 'bg-primary' : 'bg-danger' }}"
                                                                     role="progressbar"
                                                                     style="width: {{ min(100, $row['percentage']) }}%;"></div>
                                                            </div>
                                                            <span class="small fw-semibold text-muted" style="min-width: 36px;">
                                                                {{ $row['percentage'] }}%
                                                            </span>
                                                        </div>
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-center" data-label="Grade">
                                                    @if($row['grade'])
                                                        <span class="badge bg-label-primary rounded-pill">{{ $row['grade']->grade }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-center" data-label="Status">
                                                    @if($row['is_absent'])
                                                        <span class="badge bg-warning text-dark rounded-pill">Absent</span>
                                                    @elseif($row['passed'])
                                                        <span class="badge bg-success rounded-pill">Pass</span>
                                                    @else
                                                        <span class="badge bg-danger rounded-pill">Fail</span>
                                                    @endif
                                                </td>
                                                <td class="pe-4 text-muted small" data-label="Remarks">{{ $row['mark']?->remarks ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="card-body p-0">
                                <x-empty-state
                                    icon="clock-pause"
                                    color="secondary"
                                    compact
                                    title="Marks have not been finalized or entered for this exam yet."
                                />
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
