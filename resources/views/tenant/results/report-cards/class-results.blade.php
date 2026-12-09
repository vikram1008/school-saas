@extends('layouts.tenant')

@section('title', 'Class Results')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 55%, #4f46e5 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-report" style="font-size:.85rem;"></i>
                        Academic Performance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Report Cards / रिपोर्ट कार्ड</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Class-wise results, marks distribution, and individual printable report cards.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    @if(auth('tenant')->user()?->hasPermission('can_enter_marks'))
                    <a href="{{ route('tenant.results.marks.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-pencil me-1"></i> Enter Marks
                    </a>
                    @endif
                    @if(auth('tenant')->user()?->hasAnyPermission('can_view_exams', 'can_manage_exams'))
                    <a href="{{ route('tenant.results.exams.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: #fff; color: #7c3aed; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="ti tabler-calendar-event me-1"></i> Exams
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.results.report-cards.index') }}" id="reportCardsFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small" for="rcExamSelect">Exam</label>
                        <select name="exam_id" id="rcExamSelect" class="form-select"
                                onchange="this.form.submit()">
                            <option value="">Select Exam</option>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}"
                                    {{ (int) $examId === (int) $exam->id ? 'selected' : '' }}>
                                    {{ $exam->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small" for="rcClassSelect">Class</label>
                        <select name="class_id" id="rcClassSelect" class="form-select"
                                onchange="document.getElementById('rcSectionSelect') && (document.getElementById('rcSectionSelect').value = ''); this.form.submit();">
                            <option value="">Select Class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ (int) $classId === (int) $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if($sections->count() > 0)
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small" for="rcSectionSelect">Section</label>
                            <select name="section_id" id="rcSectionSelect" class="form-select"
                                    onchange="this.form.submit()">
                                <option value="">All</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}"
                                        {{ (int) $sectionId === (int) $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if($examId || $classId || $sectionId)
                        <div class="col-md-auto">
                            <a href="{{ route('tenant.results.report-cards.index') }}" class="btn btn-outline-secondary">
                                <i class="icon-base ti tabler-x me-1"></i> Reset
                            </a>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if($examId && $classId && count($results) > 0)

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    {{ $exam?->name }} — Results
                    <span class="badge bg-label-primary ms-1">{{ count($results) }} students</span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rank</th>
                            <th>Student</th>
                            @foreach($subjects as $subject)
                                <th class="text-center small">
                                    {{ $subject->subject_name }}<br>
                                    <span class="text-muted" style="font-size:10px">
                                        /{{ $subject->max_marks }}
                                    </span>
                                </th>
                            @endforeach
                            <th class="text-center">Total</th>
                            <th class="text-center">%</th>
                            <th class="text-center">Grade</th>
                            <th class="text-center">Result</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $result)
                            @php
                                $student = $result['student'];
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex flex-column">
                                        @if(($result['class_rank'] ?? 0) <= 3)
                                            @php
                                                $medals = [1=>'🥇',2=>'🥈',3=>'🥉'];
                                            @endphp
                                            <span>{{ $medals[$result['class_rank']] ?? '' }}</span>
                                        @endif
                                        <span class="badge bg-label-primary small">
                                            C: {{ $result['class_rank'] ?? '—' }}
                                        </span>
                                        @if(isset($result['section_rank']) && $sectionId)
                                            <span class="badge bg-label-info small mt-1">
                                                S: {{ $result['section_rank'] }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if(auth('tenant')->user()?->hasPermission('can_view_students') || auth('tenant')->user()?->hasPermission('can_manage_students'))
                                        <a href="{{ route('tenant.students.show', ['student' => $student, 'tab' => 'results']) }}"
                                           class="fw-semibold mb-0 small text-primary text-decoration-none d-block">
                                            {{ $student->full_name }}
                                        </a>
                                    @else
                                        <p class="fw-semibold mb-0 small">{{ $student->full_name }}</p>
                                    @endif
                                    @if($student->first_name_hi)
                                        <p class="text-muted mb-0" style="font-size:11px">
                                            {{ $student->full_name_hi }}
                                        </p>
                                    @endif
                                    <span class="text-muted" style="font-size:10px">
                                        {{ $student->admission_number }}
                                    </span>
                                </td>
                                @foreach($result['subjects'] as $sr)
                                    <td class="text-center small {{ $sr['is_absent'] ? 'bg-light' : (!$sr['passed'] ? 'table-danger' : '') }}">
                                        @if($sr['is_absent'])
                                            <span class="badge bg-label-secondary">AB</span>
                                        @else
                                            <span class="{{ !$sr['passed'] ? 'text-danger fw-bold' : '' }}">
                                                {{ $sr['obtained'] }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center fw-bold text-primary">
                                    {{ $result['total_marks'] }}/{{ $result['total_max'] }}
                                </td>
                                <td class="text-center">
                                    @php
                                        $pct = $result['overall_pct'];
                                        $pctColor = $pct >= 75 ? 'success' : ($pct >= 33 ? 'warning' : 'danger');
                                    @endphp
                                    <span class="badge bg-label-{{ $pctColor }}">
                                        {{ $pct }}%
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($result['overall_grade'])
                                        <span class="badge bg-label-{{ $result['overall_grade']->color ?? 'secondary' }}">
                                            {{ $result['overall_grade']->grade }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $result['overall_passed'] ? 'success' : 'danger' }}">
                                        {{ $result['overall_passed'] ? 'Pass' : 'Fail' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('tenant.results.report-cards.print', $student) }}?exam_id={{ $examId }}"
                                       target="_blank"
                                       class="btn btn-sm btn-icon btn-outline-primary"
                                       title="Print Report Card">
                                        <i class="icon-base ti tabler-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($examId && $classId)
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="clipboard-off"
                    color="secondary"
                    title="No results found."
                    description="Make sure marks are entered for this class."
                />
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="certificate"
                    color="info"
                    title="Select Exam & Class"
                    description="Select exam and class to view results."
                />
            </div>
        </div>
    @endif

</div>
@endsection