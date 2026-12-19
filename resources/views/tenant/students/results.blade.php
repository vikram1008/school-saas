@extends('layouts.tenant')

@section('title', __('student.portal.results.title') . ' - ' . $student->localized_full_name)

@section('content')
<div class="stu-portal stu-results-page">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    <div class="stu-results-heading">
        <div>
            <h1 class="h4 fw-bold text-heading mb-1">{{ __('student.portal.results.title') }}</h1>
            <p class="text-muted mb-0">{{ __('student.portal.results.subtitle') }}</p>
        </div>
    </div>

    @if($exams->isEmpty())
        <div class="card stu-card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="clipboard-x"
                    color="secondary"
                    :title="__('student.portal.results.empty_title')"
                    :description="__('student.portal.results.empty_description')"
                />
            </div>
        </div>
    @else
        {{-- Exam Selector Pills --}}
        @if($exams->count() > 1)
            <div class="card stu-card p-2 mb-4">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="text-muted small fw-semibold px-2">{{ __('student.portal.results.select_exam') }}</span>
                    <ul class="nav nav-pills flex-nowrap overflow-auto gap-2 pb-1 pb-md-0 stu-results-exam-tabs"
                        id="examTabs"
                        role="tablist"
                        aria-label="{{ __('student.portal.results.published_exams') }}">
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
                                    <span>{{ $exam->localized('name') }}</span>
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
                     aria-label="{{ $exam->localized('name') }}"
                     @endif
                     tabindex="0">

                    <div class="card stu-card overflow-hidden mb-4">
                        <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3 py-3 px-4">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <h5 class="fw-bold mb-0 text-heading">
                                        {{ $exam->localized('name') }}
                                    </h5>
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
                                <i class="icon-base ti tabler-printer me-1"></i> {{ __('student.portal.results.print_report_card') }}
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
                                            <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.portal.results.total_marks') }}</span>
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
                                            <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.portal.results.percentage') }}</span>
                                            <h3 class="fw-bold mb-0 {{ $result['overall_pct'] >= 33 ? 'text-success' : 'text-danger' }}">
                                                {{ $result['overall_pct'] }}%
                                            </h3>
                                            <span class="badge {{ $result['overall_pct'] >= 75 ? 'bg-label-success' : ($result['overall_pct'] >= 33 ? 'bg-label-info' : 'bg-label-danger') }} rounded-pill" style="font-size: 10px;">
                                                {{ $result['overall_pct'] >= 75 ? __('student.portal.results.distinction') : ($result['overall_pct'] >= 33 ? __('student.portal.results.qualified') : __('student.portal.results.retake')) }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <div class="stu-result-metric">
                                            <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.portal.results.grade') }}</span>
                                            <h3 class="fw-bold mb-0 text-primary">
                                                {{ $result['overall_grade'] ? $result['overall_grade']->grade : '—' }}
                                            </h3>
                                            <span class="text-muted small" style="font-size: 11px;">{{ __('student.portal.results.official_grade') }}</span>
                                        </div>
                                    </div>

                                    <div class="col-6 col-md-3">
                                        <div class="stu-result-metric">
                                            <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.portal.results.result') }}</span>
                                            <h3 class="fw-bold mb-0 {{ $result['overall_passed'] ? 'text-success' : 'text-danger' }}">
                                                {{ $result['overall_passed'] ? __('student.portal.results.pass') : __('student.portal.results.fail') }}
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
                                        {{ $result['overall_passed'] ? __('student.portal.results.passed_message') : __('student.portal.results.failed_message') }}
                                    </strong>
                                </div>
                                @if(isset($result['attendance_pct']) && $result['attendance_pct'] > 0)
                                    <span class="badge bg-body text-heading border rounded-pill" style="font-size: 11px;">
                                        <i class="icon-base ti tabler-user-check me-1 text-primary"></i>
                                        {{ __('student.portal.results.exam_attendance') }}: <strong>{{ $result['attendance_pct'] }}%</strong>
                                    </span>
                                @endif
                            </div>

                            {{-- Subject-wise Breakdown Table --}}
                            <div class="table-responsive stu-results-table-wrap">
                                <table class="table table-hover align-middle mb-0 stu-results-table">
                                    <thead class="table-light">
                                        <tr class="small text-uppercase">
                                            <th class="ps-4">{{ __('student.portal.results.subject') }}</th>
                                            <th class="text-center">{{ __('student.portal.results.max_marks') }}</th>
                                            <th class="text-center">{{ __('student.portal.results.pass_marks') }}</th>
                                            <th class="text-center">{{ __('student.portal.results.obtained') }}</th>
                                            <th style="min-width: 140px;">{{ __('student.portal.results.performance') }}</th>
                                            <th class="text-center">{{ __('student.portal.results.grade') }}</th>
                                            <th class="text-center">{{ __('student.portal.results.status') }}</th>
                                            <th class="pe-4">{{ __('student.portal.results.remarks') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($result['subjects'] as $row)
                                            <tr class="{{ $row['is_absent'] ? 'table-warning' : (!$row['passed'] ? 'table-danger bg-opacity-25' : '') }}">
                                                <td class="ps-4">
                                                    <div class="fw-semibold text-heading">
                                                        {{ $row['subject']->localized('subject_name') }}
                                                    </div>
                                                </td>
                                                <td class="text-center text-muted" data-label="Max marks">{{ $row['max'] }}</td>
                                                <td class="text-center text-muted" data-label="Pass marks">{{ $row['pass_marks'] }}</td>
                                                <td class="text-center fw-bold fs-6 text-heading" data-label="Obtained">
                                                    @if($row['is_absent'])
                                                        <span class="badge bg-label-warning rounded-pill">{{ __('student.portal.results.absent') }}</span>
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
                                                        <span class="badge bg-warning text-dark rounded-pill">{{ __('student.portal.results.absent') }}</span>
                                                    @elseif($row['passed'])
                                                        <span class="badge bg-success rounded-pill">{{ __('student.portal.results.pass') }}</span>
                                                    @else
                                                        <span class="badge bg-danger rounded-pill">{{ __('student.portal.results.fail') }}</span>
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
                                    :title="__('student.portal.results.marks_pending')"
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
