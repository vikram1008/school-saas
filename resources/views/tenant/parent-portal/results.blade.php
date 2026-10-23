@extends('layouts.tenant')

@section('title', 'Exam Results — ' . $student->full_name)

@section('content')
<div class="parent-portal-results">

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
                    Academic Exam Results & Report Cards / परीक्षा परिणाम
                </p>
            </div>
        </div>
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> Select Child:
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.results', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->first_name }} ({{ $sibling->class?->name ?? 'Class' }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if($exams->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body text-center py-5">
                <div class="avatar avatar-xl rounded-circle bg-label-secondary mx-auto mb-3" style="width: 72px; height: 72px;">
                    <i class="icon-base ti tabler-clipboard-text fs-1 text-muted"></i>
                </div>
                <h5 class="fw-bold text-heading mb-2">No Published Results Yet</h5>
                <p class="text-muted small mb-2">
                    कोई परीक्षा परिणाम अभी प्रकाशित नहीं हुआ है।
                </p>
                <p class="text-muted small max-w-md mx-auto mb-0">
                    Results and report cards will appear here as soon as exams are completed and evaluated by the teachers.
                </p>
            </div>
        </div>
    @else
        @foreach($exams as $exam)
            @php $result = $results[$exam->id] ?? null; @endphp
            <div class="card mb-4 border-0 shadow-sm rounded-4 overflow-hidden">
                {{-- Exam Card Header --}}
                <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h5 class="fw-bold mb-0 text-heading">
                                {{ $exam->name }}
                            </h5>
                            @if($exam->name_hi)
                                <span class="text-muted small">/ {{ $exam->name_hi }}</span>
                            @endif
                            <span class="badge bg-label-{{ \App\Models\Exam::typeColors()[$exam->exam_type] ?? 'secondary' }} rounded-pill" style="font-size: 10px;">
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
                                Schedule announced
                            @endif
                        </p>
                    </div>

                    <a href="{{ route('tenant.parent-portal.print-report-card', [$student->id, 'exam_id' => $exam->id]) }}"
                       target="_blank"
                       class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                        <i class="icon-base ti tabler-printer me-1"></i> Print Report Card / रिपोर्ट कार्ड
                    </a>
                </div>

                @if($result && count($result['subjects']) > 0)
                    {{-- Performance Scorecard Strip --}}
                    <div class="p-4 bg-body-tertiary border-bottom">
                        <div class="row g-3 text-center">
                            <div class="col-4 col-md-4 border-end">
                                <span class="text-muted small text-uppercase fw-semibold d-block">Total Marks</span>
                                <h3 class="fw-bold mb-0 text-heading">
                                    {{ $result['total_marks'] }} <span class="text-muted fs-6 fw-normal">/ {{ $result['total_max'] }}</span>
                                </h3>
                                @php
                                    $scorePct = $result['total_max'] > 0 ? round(($result['total_marks'] / $result['total_max']) * 100) : 0;
                                @endphp
                                <div class="progress mt-2 mx-auto" style="height: 5px; max-width: 140px;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $scorePct }}%;"></div>
                                </div>
                            </div>

                            <div class="col-4 col-md-4 border-end">
                                <span class="text-muted small text-uppercase fw-semibold d-block">Overall Percentage</span>
                                <h3 class="fw-bold mb-0 {{ $result['overall_pct'] >= 33 ? 'text-success' : 'text-danger' }}">
                                    {{ $result['overall_pct'] }}%
                                </h3>
                                <span class="badge {{ $result['overall_pct'] >= 75 ? 'bg-label-success' : ($result['overall_pct'] >= 33 ? 'bg-label-info' : 'bg-label-danger') }} rounded-pill" style="font-size: 10px;">
                                    {{ $result['overall_pct'] >= 75 ? 'Distinction' : ($result['overall_pct'] >= 33 ? 'Qualified' : 'Retake') }}
                                </span>
                            </div>

                            <div class="col-4 col-md-4">
                                <span class="text-muted small text-uppercase fw-semibold d-block">Overall Grade</span>
                                <h3 class="fw-bold mb-0 text-primary">
                                    {{ $result['overall_grade'] ? $result['overall_grade']->grade : '—' }}
                                </h3>
                                <span class="text-muted small" style="font-size: 11px;">Official Grade</span>
                            </div>
                        </div>
                    </div>

                    {{-- Pass / Fail Status Ribbon --}}
                    <div class="px-4 py-2 d-flex justify-content-between align-items-center {{ $result['overall_passed'] ? 'bg-label-success' : 'bg-label-danger' }}">
                        <strong class="{{ $result['overall_passed'] ? 'text-success' : 'text-danger' }} d-flex align-items-center gap-1">
                            <i class="icon-base ti {{ $result['overall_passed'] ? 'tabler-circle-check-filled' : 'tabler-circle-x-filled' }}"></i>
                            <span>{{ $result['overall_passed'] ? 'PASSED / उत्तीर्ण' : 'NEEDS IMPROVEMENT / अनुत्तीर्ण' }}</span>
                        </strong>

                        @if($result['attendance_pct'] > 0)
                            <span class="badge bg-white text-dark shadow-xs rounded-pill" style="font-size: 11px;">
                                <i class="icon-base ti tabler-user-check me-1 text-primary"></i> Exam Attendance: {{ $result['attendance_pct'] }}%
                            </span>
                        @endif
                    </div>

                    {{-- Subject-wise Marks Table --}}
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Subject / विषय</th>
                                        <th class="text-center">Max Marks</th>
                                        <th class="text-center">Pass Marks</th>
                                        <th class="text-center">Marks Obtained</th>
                                        <th style="min-width: 130px;">Score Performance</th>
                                        <th class="text-center">Grade</th>
                                        <th class="text-center pe-4">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($result['subjects'] as $row)
                                        <tr class="{{ $row['is_absent'] ? 'table-warning' : (!$row['passed'] ? 'table-danger bg-opacity-25' : '') }}">
                                            <td class="ps-4">
                                                <div class="fw-semibold text-heading">
                                                    {{ $row['subject']->subject->name ?? $row['subject']->subject_id }}
                                                </div>
                                                @if(isset($row['subject']->subject->name_hi) && $row['subject']->subject->name_hi)
                                                    <small class="text-muted">{{ $row['subject']->subject->name_hi }}</small>
                                                @endif
                                            </td>
                                            <td class="text-center text-muted small">{{ $row['max'] }}</td>
                                            <td class="text-center text-muted small">{{ $row['pass_marks'] }}</td>
                                            <td class="text-center fw-bold text-heading">
                                                @if($row['is_absent'])
                                                    <span class="badge bg-label-warning rounded-pill">Absent</span>
                                                @else
                                                    {{ $row['obtained'] }}
                                                @endif
                                            </td>
                                            <td>
                                                @if(! $row['is_absent'])
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress flex-grow-1" style="height: 5px;">
                                                            <div class="progress-bar {{ $row['passed'] ? 'bg-primary' : 'bg-danger' }}"
                                                                 role="progressbar"
                                                                 style="width: {{ $row['percentage'] }}%;"></div>
                                                        </div>
                                                        <span class="small fw-semibold text-muted" style="min-width: 32px;">
                                                            {{ $row['percentage'] }}%
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($row['grade'])
                                                    <span class="badge bg-label-primary rounded-pill">{{ $row['grade']->grade }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center pe-4">
                                                @if($row['is_absent'])
                                                    <span class="badge bg-warning rounded-pill">AB</span>
                                                @elseif($row['passed'])
                                                    <span class="badge bg-success rounded-pill">Pass</span>
                                                @else
                                                    <span class="badge bg-danger rounded-pill">Fail</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="card-body text-center py-5 text-muted">
                        <div class="avatar avatar-md rounded-circle bg-label-secondary mx-auto mb-2">
                            <i class="icon-base ti tabler-hourglass fs-4 text-muted"></i>
                        </div>
                        <p class="mb-0 small fw-semibold">Marks not yet published for this examination.</p>
                        <span class="text-muted" style="font-size: 11px;">Evaluation is in progress. The school will publish marks soon.</span>
                    </div>
                @endif
            </div>
        @endforeach
    @endif

</div>
@endsection
