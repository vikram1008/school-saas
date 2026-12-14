@extends('layouts.tenant')

@section('title', 'Monthly Attendance Report')

@section('page-style')
@include('tenant.attendance.partials.workspace-styles')
@endsection

@section('content')
@php
    $currentMonthDate = \Carbon\Carbon::create($year, $month, 1);
    $prevMonthDate = $currentMonthDate->copy()->subMonth();
    $nextMonthDate = $currentMonthDate->copy()->addMonth();
    $monthQuery = array_filter([
        'class_id' => $classId,
        'section_id' => $sectionId,
        'threshold' => $threshold,
    ]);
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #2563eb 0%, #3b82f6 55%, #60a5fa 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-chart-pie" style="font-size:.85rem;"></i>
                        Analytics
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Monthly Attendance Report / मासिक उपस्थिति रिपोर्ट</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">Student-wise attendance percentages, present/absent counts, and defaulter tracking for {{ $months[$month] }} {{ $year }}.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap att-no-print">
                    @if(auth('tenant')->user()?->hasPermission('can_mark_student_attendance'))
                    <a href="{{ route('tenant.attendance.students.index', array_filter(['class_id' => $classId, 'section_id' => $sectionId])) }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-calendar-check me-1"></i> Daily Attendance
                    </a>
                    @endif
                    <a href="{{ route('tenant.attendance.reports.daily') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-report-analytics me-1"></i> Daily Summary
                    </a>
                    @if($classId && $reportData->count() > 0)
                        <button type="button"
                                onclick="attExportTableCsv('#studentMonthlyTable', 'student_attendance_{{ $year }}_{{ str_pad((string)$month, 2, '0', STR_PAD_LEFT) }}.csv')"
                                class="btn fw-semibold px-3"
                                style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="icon-base ti tabler-download me-1"></i> CSV
                        </button>
                        <a href="{{ route('tenant.attendance.reports.students.monthly.print', array_filter([
                                'month' => $month,
                                'year' => $year,
                                'class_id' => $classId,
                                'section_id' => $sectionId,
                                'threshold' => $threshold,
                            ])) }}"
                           target="_blank"
                           class="btn fw-semibold px-3"
                           style="background: #fff; color: #2563eb; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                            <i class="icon-base ti tabler-printer me-1"></i> Print Report
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-4 att-no-print" style="border-radius: 1rem;">
        <div class="card-body py-3">
            @if(! empty($classValidationError) || $errors->has('class_id'))
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-3" role="alert">
                    <i class="icon-base ti tabler-alert-circle"></i>
                    <span>{{ $classValidationError ?? $errors->first('class_id') }}</span>
                </div>
            @endif
            <form method="GET" action="{{ route('tenant.attendance.reports.students.monthly') }}" id="stuMonthlyFilterForm">
                <input type="hidden" name="submitted" value="1">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-7 col-lg-6 col-xl-5 col-xxl-4">
                        <label class="form-label fw-semibold small mb-1">Month &amp; Year</label>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('tenant.attendance.reports.students.monthly', array_merge($monthQuery, ['month' => $prevMonthDate->month, 'year' => $prevMonthDate->year])) }}"
                               class="btn btn-icon btn-outline-secondary flex-shrink-0" title="Previous Month ({{ $prevMonthDate->format('M Y') }})">
                                <i class="ti tabler-chevron-left"></i>
                            </a>
                            <div class="input-group flex-grow-1" style="min-width: 220px;">
                                <select name="month" id="stuMonthlyMonthSelect" class="form-select" style="min-width: 132px;" aria-label="Month">
                                    @foreach($months as $m => $name)
                                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                            {{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                                <select name="year" id="stuMonthlyYearSelect" class="form-select flex-grow-0" style="width: 96px; min-width: 88px;" aria-label="Year">
                                    @foreach(range(now()->year, now()->year - 2) as $y)
                                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                                            {{ $y }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <a href="{{ route('tenant.attendance.reports.students.monthly', array_merge($monthQuery, ['month' => $nextMonthDate->month, 'year' => $nextMonthDate->year])) }}"
                               class="btn btn-icon btn-outline-secondary flex-shrink-0" title="Next Month ({{ $nextMonthDate->format('M Y') }})">
                                <i class="ti tabler-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-md-5 col-lg-3 col-xl-3 col-xxl-2">
                        <label class="form-label fw-semibold small mb-1" for="stuMonthlyClassSelect">
                            Class <span class="text-danger">*</span>
                        </label>
                        <select name="class_id" id="stuMonthlyClassSelect" class="form-select" required>
                            <option value="">Select Class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ $classId == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($sections->count() > 0)
                        <div class="col-6 col-sm-6 col-md-4 col-lg-3 col-xl-2 col-xxl-2">
                            <label class="form-label fw-semibold small mb-1" for="stuMonthlySectionSelect">Section</label>
                            <select name="section_id" id="stuMonthlySectionSelect" class="form-select">
                                <option value="">All Sections</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}"
                                        {{ $sectionId == $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-6 col-sm-6 col-md-4 col-lg-3 col-xl-2 col-xxl-2">
                        <label class="form-label fw-semibold small mb-1" for="stuMonthlyThresholdInput">Defaulter Below</label>
                        <div class="input-group">
                            <input type="number" name="threshold" id="stuMonthlyThresholdInput" class="form-control"
                                   value="{{ $threshold }}" min="1" max="100">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2 col-xxl-2">
                        <button type="submit" id="stuMonthlyGenerateBtn" class="btn btn-primary w-100 fw-semibold">
                            <i class="icon-base ti tabler-filter me-1"></i> Generate
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($classId && $reportData->count() > 0)

        {{-- Summary KPI Strip --}}
        <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2">
                    <span class="att-stat-icon bg-label-primary">
                        <i class="ti tabler-users text-primary"></i>
                    </span>
                    <div>
                        <h5 class="fw-bold mb-0">{{ $reportSummary['total_students'] }}</h5>
                        <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Total Students</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2">
                    <span class="att-stat-icon bg-label-info">
                        <i class="ti tabler-calendar text-info"></i>
                    </span>
                    <div>
                        <h5 class="fw-bold mb-0 text-info">{{ $workingDays }}</h5>
                        <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Working Days</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2">
                    <span class="att-stat-icon bg-label-success">
                        <i class="ti tabler-percentage text-success"></i>
                    </span>
                    <div>
                        <h5 class="fw-bold mb-0 text-success">{{ $reportSummary['average_percentage'] }}%</h5>
                        <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Class Average</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="att-stat-pill d-flex align-items-center gap-2"
                     role="button" tabindex="0" onclick="setStuMonthlyFilter('defaulter')"
                     title="Click to filter defaulters">
                    <span class="att-stat-icon bg-label-danger">
                        <i class="ti tabler-alert-triangle text-danger"></i>
                    </span>
                    <div>
                        <h5 class="fw-bold mb-0 text-danger">{{ $reportSummary['defaulters'] }}</h5>
                        <p class="text-muted mb-0" style="font-size: 0.74rem; font-weight: 600;">Below {{ $threshold }}%</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Defaulters Alert --}}
        @if($defaulters->count() > 0)
            <div class="card border-danger mb-4" style="border-radius: 1rem;">
                <div class="card-header bg-label-danger d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="mb-0 text-danger fw-bold">
                        <i class="icon-base ti tabler-alert-triangle me-1"></i>
                        Defaulters — Below {{ $threshold }}% Attendance ({{ $defaulters->count() }} students)
                    </h6>
                    <button type="button" class="btn btn-xs btn-outline-danger att-no-print"
                            data-bs-toggle="collapse" data-bs-target="#defaultersCollapse" aria-expanded="true">
                        Toggle List
                    </button>
                </div>
                <div class="collapse show" id="defaultersCollapse">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student</th>
                                    <th class="text-center">Present</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Working Days</th>
                                    <th class="text-center">Attendance %</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($defaulters->sortBy('percentage') as $data)
                                    <tr>
                                        <td>
                                            <p class="fw-semibold mb-0 small">
                                                {{ $data['student']->full_name }}
                                            </p>
                                            <span class="text-muted" style="font-size:10px">
                                                {{ $data['student']->admission_number }}
                                            </span>
                                        </td>
                                        <td class="text-center text-success fw-bold">{{ $data['present'] }}</td>
                                        <td class="text-center text-danger fw-bold">{{ $data['absent'] }}</td>
                                        <td class="text-center">{{ $workingDays }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-danger">{{ $data['percentage'] }}%</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- Full Report --}}
        <div class="card att-mark-card">
            <div class="att-mark-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                <h5 class="mb-0 fw-bold">
                    Complete Attendance Report — {{ $months[$month] }} {{ $year }}
                </h5>
                <span class="text-muted small">
                    Showing <strong id="stuMonthlyVisibleCount">{{ $reportData->count() }}</strong> of {{ $reportData->count() }} students
                </span>
            </div>

            <div class="att-toolbar att-no-print">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="att-search-wrap">
                            <i class="ti tabler-search att-search-icon"></i>
                            <input type="text" id="stuMonthlySearch" class="form-control form-control-sm"
                                   placeholder="Search student or admission no..." autocomplete="off">
                            <button type="button" id="stuMonthlySearchClear" class="att-search-clear" title="Clear search">
                                <i class="ti tabler-x" style="font-size: 0.85rem;"></i>
                            </button>
                        </div>

                        <button type="button" class="att-filter-chip active" data-stu-monthly-filter="all">
                            All ({{ $reportSummary['total_students'] }})
                        </button>
                        <button type="button" class="att-filter-chip" data-stu-monthly-filter="defaulter">
                            Defaulters ({{ $reportSummary['defaulters'] }})
                        </button>
                        <button type="button" class="att-filter-chip" data-stu-monthly-filter="regular">
                            Regular ({{ $reportSummary['regular'] }})
                        </button>
                    </div>

                    <button type="button" id="stuMonthlySortPctBtn" class="btn btn-sm btn-outline-secondary"
                            onclick="toggleStuMonthlySort()">
                        <i class="ti tabler-arrows-sort me-1"></i> Sort by %
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover att-table" id="studentMonthlyTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th class="text-center text-success">Present</th>
                            <th class="text-center text-danger">Absent</th>
                            <th class="text-center text-warning">Late</th>
                            <th class="text-center text-info">Half Day</th>
                            <th class="text-center">Leave</th>
                            <th class="text-center">Working Days</th>
                            <th style="min-width: 150px;">Attendance %</th>
                        </tr>
                    </thead>
                    <tbody id="stuMonthlyBody">
                        @foreach($reportData as $i => $data)
                            @php
                                $student = $data['student'];
                                $pct = $data['percentage'];
                                $pctColor = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
                                $isDefaulter = $pct < $threshold && $workingDays > 0;
                                $initials = strtoupper(substr($student->first_name, 0, 1) . ($student->last_name ? substr($student->last_name, 0, 1) : ''));
                                $searchHaystack = strtolower(implode(' ', array_filter([
                                    $student->full_name,
                                    $student->first_name_hi ? $student->full_name_hi : null,
                                    $student->admission_number,
                                    $student->sr_number,
                                    $student->section?->name,
                                ])));
                            @endphp
                            <tr class="stu-monthly-row {{ $isDefaulter ? 'table-danger' : '' }}"
                                data-search="{{ $searchHaystack }}"
                                data-defaulter="{{ $isDefaulter ? '1' : '0' }}"
                                data-pct="{{ $pct }}">
                                <td class="text-muted small stu-monthly-index">{{ $i + 1 }}</td>
                                <td data-export-value="{{ $student->full_name }} ({{ $student->admission_number }})">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="att-avatar-wrap att-hide-print" style="width: 34px; height: 34px;">
                                            @if($student->photo)
                                                <img src="{{ Storage::url($student->photo) }}"
                                                     alt="{{ $student->full_name }}"
                                                     style="width: 34px; height: 34px;"
                                                     loading="lazy"
                                                     onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                                <span class="att-avatar-fallback bg-label-info d-none" style="width: 34px; height: 34px; font-size: 0.76rem;">
                                                    {{ $initials ?: '?' }}
                                                </span>
                                            @else
                                                <span class="att-avatar-fallback bg-label-info" style="width: 34px; height: 34px; font-size: 0.76rem;">
                                                    {{ $initials ?: '?' }}
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="fw-semibold mb-0 small">{{ $student->full_name }}</p>
                                            @if($student->first_name_hi)
                                                <p class="text-muted mb-0" style="font-size:11px">
                                                    {{ $student->full_name_hi }}
                                                </p>
                                            @endif
                                            <span class="text-muted" style="font-size:10px">
                                                {{ $student->admission_number }}
                                                @if(!$sectionId && $student->section)
                                                    · Sec {{ $student->section->name }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center fw-bold text-success">{{ $data['present'] }}</td>
                                <td class="text-center fw-bold text-danger">{{ $data['absent'] }}</td>
                                <td class="text-center fw-bold text-warning">{{ $data['late'] }}</td>
                                <td class="text-center fw-bold text-info">{{ $data['halfDay'] }}</td>
                                <td class="text-center">{{ $data['leave'] }}</td>
                                <td class="text-center">{{ $workingDays }}</td>
                                <td data-export-value="{{ $pct }}%">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height:6px;">
                                            <div class="progress-bar bg-{{ $pctColor }}"
                                                 style="width:{{ $pct }}%"></div>
                                        </div>
                                        <span class="badge bg-label-{{ $pctColor }}" style="min-width: 48px;">
                                            {{ $pct }}%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($classId)
        <div class="card" style="border-radius: 1rem;">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-off"
                    color="secondary"
                    title="No attendance records found for selected filters."
                />
            </div>
        </div>
    @else
        <div class="card" style="border-radius: 1rem;">
            <div class="card-body p-0">
                <x-empty-state
                    icon="chart-bar"
                    color="info"
                    title="Select Report Filters"
                    description="Select month, year and class to generate report."
                />
            </div>
        </div>
    @endif

</div>

@push('scripts')
@include('tenant.attendance.partials.report-table-scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let activeFilter = 'all';
    let searchQuery = '';
    let sortAsc = true;

    function applyStuMonthlyFilters() {
        const rows = Array.from(document.querySelectorAll('.stu-monthly-row'));
        let visible = 0;

        rows.forEach(row => {
            const matchesSearch = !searchQuery || (row.dataset.search || '').includes(searchQuery);
            let matchesChip = true;
            if (activeFilter === 'defaulter') matchesChip = row.dataset.defaulter === '1';
            else if (activeFilter === 'regular') matchesChip = row.dataset.defaulter === '0';

            const show = matchesSearch && matchesChip;
            row.classList.toggle('d-none', !show);
            if (show) {
                visible++;
                const idx = row.querySelector('.stu-monthly-index');
                if (idx) idx.textContent = visible;
            }
        });

        const countEl = document.getElementById('stuMonthlyVisibleCount');
        if (countEl) countEl.textContent = visible;
    }

    window.setStuMonthlyFilter = function(filter) {
        activeFilter = filter;
        document.querySelectorAll('[data-stu-monthly-filter]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.stuMonthlyFilter === filter);
        });
        applyStuMonthlyFilters();
    };

    window.toggleStuMonthlySort = function() {
        const tbody = document.getElementById('stuMonthlyBody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('.stu-monthly-row'));
        rows.sort((a, b) => {
            const pa = parseFloat(a.dataset.pct || '0');
            const pb = parseFloat(b.dataset.pct || '0');
            return sortAsc ? pa - pb : pb - pa;
        });
        rows.forEach(r => tbody.appendChild(r));
        sortAsc = !sortAsc;
        const btn = document.getElementById('stuMonthlySortPctBtn');
        if (btn) {
            btn.innerHTML = sortAsc
                ? '<i class="ti tabler-sort-descending me-1"></i> % High→Low'
                : '<i class="ti tabler-sort-ascending me-1"></i> % Low→High';
        }
        applyStuMonthlyFilters();
    };

    const filterForm = document.getElementById('stuMonthlyFilterForm');
    const classSelect = document.getElementById('stuMonthlyClassSelect');
    const sectionSelect = document.getElementById('stuMonthlySectionSelect');

    if (classSelect) {
        classSelect.addEventListener('change', function() {
            if (sectionSelect) {
                sectionSelect.value = '';
            }
            if (this.value) {
                filterForm?.submit();
            }
        });
    }

    const monthlySearchInput = document.getElementById('stuMonthlySearch');
    const monthlySearchClear = document.getElementById('stuMonthlySearchClear');

    monthlySearchInput?.addEventListener('input', function() {
        searchQuery = this.value.trim().toLowerCase();
        monthlySearchClear?.classList.toggle('show', searchQuery.length > 0);
        applyStuMonthlyFilters();
    });

    monthlySearchClear?.addEventListener('click', function() {
        if (monthlySearchInput) monthlySearchInput.value = '';
        searchQuery = '';
        this.classList.remove('show');
        applyStuMonthlyFilters();
        monthlySearchInput?.focus();
    });

    document.querySelectorAll('[data-stu-monthly-filter]').forEach(btn => {
        btn.addEventListener('click', () => setStuMonthlyFilter(btn.dataset.stuMonthlyFilter));
    });
});
</script>
@endpush
@endsection
