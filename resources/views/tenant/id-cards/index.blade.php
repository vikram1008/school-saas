@extends('layouts.tenant')

@section('title', __('id_cards.hero.title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    .id-cards-dt.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before {
        content: "−";
        background-color: var(--bs-secondary);
    }

    .id-cards-dt > tbody > tr.child > td.child {
        padding: 0.75rem 1rem;
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    .id-cards-dt > tbody > tr.child .id-cards-dtr-table td {
        padding: 0.45rem 0.25rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--bs-border-color);
    }

    .id-cards-dt > tbody > tr.child .id-cards-dtr-table tr:last-child td {
        border-bottom: 0;
    }

    .id-cards-dt > tbody > tr.child .id-cards-dtr-label {
        width: 38%;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--bs-secondary-color);
        white-space: nowrap;
        padding-inline-end: 0.75rem !important;
    }

    .id-filter-btn {
        white-space: nowrap;
    }

    @media (max-width: 575.98px) {
        .card-datatable .dt-search {
            width: 100%;
        }

        .card-datatable .dt-search label {
            display: flex;
            align-items: center;
            width: 100%;
            gap: 0.5rem;
        }

        .card-datatable .dt-search .form-control {
            flex: 1 1 auto;
            min-width: 0;
            margin-inline-start: 0 !important;
        }
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 55%, #06b6d4 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.08); top: -60px; right: -45px; pointer-events: none;"></span>
        <span style="position: absolute; width: 150px; height: 150px; border-radius: 50%; background: rgba(255,255,255,.06); bottom: -40px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-id" style="font-size:.85rem;"></i>
                        {{ __('id_cards.hero.badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('id_cards.hero.title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        {{ __('id_cards.hero.subtitle') }}
                        <span class="ms-1 badge bg-white text-primary fw-semibold">
                            {{ ($cardSettings['orientation'] ?? 'portrait') === 'landscape' ? __('id_cards.hero.landscape') : __('id_cards.hero.portrait') }}
                            · {{ !empty($cardSettings['show_back_side']) ? __('id_cards.hero.front_back') : __('id_cards.hero.front_only') }}
                        </span>
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    @if(auth('tenant')->user()?->isSchoolAdmin())
                        <a href="{{ route('tenant.id-cards.settings') }}"
                           class="btn btn-sm fw-bold"
                           style="background: #fff; color: #1e3a8a; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.12);">
                            <i class="ti tabler-adjustments-horizontal me-1"></i> {{ __('id_cards.hero.template_settings') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'students' ? 'active' : '' }}"
               href="{{ route('tenant.id-cards.index', array_merge(request()->except('tab'), ['tab' => 'students'])) }}">
                <i class="ti tabler-school me-1"></i> {{ __('id_cards.tabs.students') }}
                <span class="badge rounded-pill bg-white {{ $activeTab === 'students' ? 'text-primary' : 'text-dark border' }} ms-1">
                    {{ $students->count() }}
                </span>
            </a>
        </li>
        @if($canGenerateStaffCards)
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'staff' ? 'active' : '' }}"
                   href="{{ route('tenant.id-cards.index', array_merge(request()->except('tab'), ['tab' => 'staff'])) }}">
                    <i class="ti tabler-id-badge-2 me-1"></i> {{ __('id_cards.tabs.staff') }}
                    <span class="badge rounded-pill bg-white {{ $activeTab === 'staff' ? 'text-primary' : 'text-dark border' }} ms-1">
                        {{ $staffList->count() }}
                    </span>
                </a>
            </li>
        @endif
    </ul>

    @if($activeTab === 'students')
        {{-- ════════════ STUDENT ID CARDS ════════════ --}}
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('tenant.id-cards.index') }}" class="row g-3 align-items-end">
                    <input type="hidden" name="tab" value="students">
                    <div class="col-xl-3 col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.class') }}</label>
                        <select name="class_id" id="filterClassId" class="form-select form-select-sm">
                            <option value="">{{ __('id_cards.filters.all_classes') }}</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" {{ (int) ($filters['class_id'] ?? 0) === $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.section') }}</label>
                        <select name="section_id" id="filterSectionId" class="form-select form-select-sm">
                            <option value="">{{ __('id_cards.filters.all_sections') }}</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}" {{ (int) ($filters['section_id'] ?? 0) === $section->id ? 'selected' : '' }}>
                                    {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.status') }}</label>
                        <select name="student_status" class="form-select form-select-sm">
                            <option value="active" {{ ($filters['student_status'] ?? 'active') === 'active' ? 'selected' : '' }}>{{ __('id_cards.filters.active') }}</option>
                            <option value="all" {{ ($filters['student_status'] ?? '') === 'all' ? 'selected' : '' }}>{{ __('id_cards.filters.all_statuses') }}</option>
                            <option value="inactive" {{ ($filters['student_status'] ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('id_cards.filters.inactive') }}</option>
                        </select>
                    </div>
                    <div class="col-xl-3 col-md-7 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.search') }}</label>
                        <input type="text" name="student_search" class="form-control form-control-sm"
                               value="{{ $filters['student_search'] ?? '' }}"
                               placeholder="{{ __('id_cards.filters.student_search_placeholder') }}">
                    </div>
                    <div class="col-xl-2 col-md-5 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary flex-grow-1 id-filter-btn">
                            <i class="ti tabler-filter me-1"></i> {{ __('id_cards.filters.filter') }}
                        </button>
                        <a href="{{ route('tenant.id-cards.index', ['tab' => 'students']) }}" class="btn btn-sm btn-outline-secondary flex-shrink-0" title="{{ __('id_cards.filters.reset') }}">
                            <i class="ti tabler-refresh"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Bulk Print Controls --}}
        <div class="card mb-4 border-primary-subtle">
            <div class="card-body py-3">
                @php
                    $defaultOrientationLabel = ($cardSettings['orientation'] ?? 'portrait') === 'landscape' ? __('id_cards.hero.landscape') : __('id_cards.hero.portrait');
                    $defaultSidesLabel = !empty($cardSettings['show_back_side']) ? __('id_cards.hero.front_back') : __('id_cards.hero.front_only');
                @endphp
                <form id="studentBulkForm" method="GET" action="{{ route('tenant.id-cards.students.bulk') }}" target="_blank" class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <input type="hidden" name="class_id" value="{{ $filters['class_id'] }}">
                    <input type="hidden" name="section_id" value="{{ $filters['section_id'] }}">
                    <input type="hidden" name="status" value="{{ $filters['student_status'] }}">
                    <input type="hidden" name="search" value="{{ $filters['student_search'] }}">
                    <div id="selectedStudentsInputs" class="d-none"></div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <select name="orientation" class="form-select form-select-sm" style="width: auto;">
                            <option value="">{{ __('id_cards.bulk.orientation_default', ['mode' => $defaultOrientationLabel]) }}</option>
                            <option value="portrait">{{ __('id_cards.bulk.orientation_portrait') }}</option>
                            <option value="landscape">{{ __('id_cards.bulk.orientation_landscape') }}</option>
                        </select>
                        <select name="show_back_side" class="form-select form-select-sm" style="width: auto;">
                            <option value="">{{ __('id_cards.bulk.sides_default', ['sides' => $defaultSidesLabel]) }}</option>
                            <option value="1">{{ __('id_cards.bulk.sides_both') }}</option>
                            <option value="0">{{ __('id_cards.bulk.sides_front') }}</option>
                        </select>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                        <button type="submit" id="printSelectedStudentsBtn" class="btn btn-sm btn-outline-primary text-nowrap" disabled>
                            <i class="ti tabler-checks me-1"></i> {{ __('id_cards.bulk.print_selected') }} (<span id="selectedStudentsCount">0</span>)
                        </button>
                        <button type="submit" id="printAllStudentsBtn" class="btn btn-sm btn-primary text-nowrap" {{ $students->isEmpty() ? 'disabled' : '' }}>
                            <i class="ti tabler-printer me-1"></i> {{ __('id_cards.bulk.bulk_print_filtered', ['count' => min($students->count(), 250)]) }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Students DataTable --}}
        <div class="card">
            @if($students->isEmpty())
                <div class="card-body text-center py-5 text-muted">
                    <i class="ti tabler-id-off fs-2 d-block mb-2"></i>
                    {{ __('id_cards.table.no_students') }}
                </div>
            @else
                <div class="card-datatable pt-0">
                    <table id="idCardStudentsTable" class="datatables-basic table table-hover align-middle mb-0 id-cards-dt">
                        <thead class="table-light">
                            <tr>
                                <th></th>
                                <th style="width: 36px;">
                                    <input class="form-check-input" type="checkbox" id="selectAllStudents" aria-label="Select all students">
                                </th>
                                <th>{{ __('id_cards.table.student') }}</th>
                                <th>{{ __('id_cards.table.adm_sr_no') }}</th>
                                <th>{{ __('id_cards.table.class_section') }}</th>
                                <th>{{ __('id_cards.table.blood_dob') }}</th>
                                <th>{{ __('id_cards.table.emergency_contact') }}</th>
                                <th class="text-end">{{ __('id_cards.table.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                @php
                                    $initials = mb_strtoupper(mb_substr((string) $student->localized('first_name'), 0, 1).mb_substr((string) $student->localized('last_name'), 0, 1)) ?: 'S';
                                    $emergency = $student->familyDetail?->father_mobile
                                        ?: ($student->familyDetail?->guardian_mobile ?: ($student->familyDetail?->mother_mobile ?: $student->phone));
                                @endphp
                                <tr>
                                    <td></td>
                                    <td>
                                        <input class="form-check-input student-card-checkbox" type="checkbox" value="{{ $student->id }}" aria-label="Select {{ $student->localized_full_name }}">
                                    </td>
                                    <td data-order="{{ strtolower($student->localized_full_name) }}">
                                        <div class="d-flex align-items-center gap-2">
                                            @if($student->photo)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($student->photo) }}"
                                                     alt="{{ $student->localized_full_name }}"
                                                     class="rounded-circle object-fit-cover flex-shrink-0"
                                                     style="width: 34px; height: 34px;">
                                            @else
                                                <span class="avatar-initial rounded-circle bg-label-primary fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                      style="width: 34px; height: 34px; font-size: 0.78rem;">
                                                    {{ $initials }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-dark">{{ $student->localized_full_name }}</div>
                                                @if($student->familyDetail?->localized('father_name'))
                                                    <small class="text-muted d-block">{{ __('id_cards.table.son_of_prefix', ['name' => $student->familyDetail->localized('father_name')]) }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-mono fw-semibold text-primary text-nowrap">{{ $student->admission_number }}</span>
                                        @if($student->sr_number)
                                            <div class="small text-muted font-mono text-nowrap">{{ __('id_cards.table.sr_prefix', ['sr' => $student->sr_number]) }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-label-info text-nowrap">{{ $student->class_section }}</span>
                                    </td>
                                    <td class="text-nowrap">
                                        @if($student->blood_group)
                                            <span class="badge bg-label-danger me-1">{{ $student->blood_group }}</span>
                                        @endif
                                        <span class="small text-muted">{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</span>
                                    </td>
                                    <td class="small text-nowrap">{{ $emergency ?: '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('tenant.id-cards.students.print', $student) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary text-nowrap">
                                            <i class="ti tabler-id me-1"></i> {{ __('id_cards.table.print_id') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @elseif($canGenerateStaffCards)
        {{-- ════════════ STAFF ID CARDS ════════════ --}}
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('tenant.id-cards.index') }}" class="row g-3 align-items-end">
                    <input type="hidden" name="tab" value="staff">
                    <div class="col-xl-3 col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.department') }}</label>
                        <select name="department" class="form-select form-select-sm">
                            <option value="">{{ __('id_cards.filters.all_departments') }}</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}" {{ ($filters['department'] ?? '') === $dept ? 'selected' : '' }}>
                                    {{ $dept }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.staff_type') }}</label>
                        <select name="staff_type" class="form-select form-select-sm">
                            <option value="">{{ __('id_cards.filters.all_types') }}</option>
                            <option value="teaching" {{ ($filters['staff_type'] ?? '') === 'teaching' ? 'selected' : '' }}>{{ __('id_cards.filters.teaching') }}</option>
                            <option value="non_teaching" {{ ($filters['staff_type'] ?? '') === 'non_teaching' ? 'selected' : '' }}>{{ __('id_cards.filters.non_teaching') }}</option>
                            <option value="administrative" {{ ($filters['staff_type'] ?? '') === 'administrative' ? 'selected' : '' }}>{{ __('id_cards.filters.administrative') }}</option>
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.status') }}</label>
                        <select name="staff_status" class="form-select form-select-sm">
                            <option value="active" {{ ($filters['staff_status'] ?? 'active') === 'active' ? 'selected' : '' }}>{{ __('id_cards.filters.active') }}</option>
                            <option value="all" {{ ($filters['staff_status'] ?? '') === 'all' ? 'selected' : '' }}>{{ __('id_cards.filters.all_statuses') }}</option>
                            <option value="on_leave" {{ ($filters['staff_status'] ?? '') === 'on_leave' ? 'selected' : '' }}>{{ __('id_cards.filters.on_leave') }}</option>
                            <option value="inactive" {{ ($filters['staff_status'] ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('id_cards.filters.inactive') }}</option>
                        </select>
                    </div>
                    <div class="col-xl-3 col-md-7 col-sm-6">
                        <label class="form-label small fw-semibold">{{ __('id_cards.filters.search') }}</label>
                        <input type="text" name="staff_search" class="form-control form-control-sm"
                               value="{{ $filters['staff_search'] ?? '' }}"
                               placeholder="{{ __('id_cards.filters.staff_search_placeholder') }}">
                    </div>
                    <div class="col-xl-2 col-md-5 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary flex-grow-1 id-filter-btn">
                            <i class="ti tabler-filter me-1"></i> {{ __('id_cards.filters.filter') }}
                        </button>
                        <a href="{{ route('tenant.id-cards.index', ['tab' => 'staff']) }}" class="btn btn-sm btn-outline-secondary flex-shrink-0" title="{{ __('id_cards.filters.reset') }}">
                            <i class="ti tabler-refresh"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Bulk Print Controls (Staff) --}}
        <div class="card mb-4 border-primary-subtle">
            <div class="card-body py-3">
                @php
                    $defaultOrientationLabel = ($cardSettings['orientation'] ?? 'portrait') === 'landscape' ? __('id_cards.hero.landscape') : __('id_cards.hero.portrait');
                    $defaultSidesLabel = !empty($cardSettings['show_back_side']) ? __('id_cards.hero.front_back') : __('id_cards.hero.front_only');
                @endphp
                <form id="staffBulkForm" method="GET" action="{{ route('tenant.id-cards.staff.bulk') }}" target="_blank" class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <input type="hidden" name="department" value="{{ $filters['department'] }}">
                    <input type="hidden" name="staff_type" value="{{ $filters['staff_type'] }}">
                    <input type="hidden" name="status" value="{{ $filters['staff_status'] }}">
                    <input type="hidden" name="search" value="{{ $filters['staff_search'] }}">
                    <div id="selectedStaffInputs" class="d-none"></div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <select name="orientation" class="form-select form-select-sm" style="width: auto;">
                            <option value="">{{ __('id_cards.bulk.orientation_default', ['mode' => $defaultOrientationLabel]) }}</option>
                            <option value="portrait">{{ __('id_cards.bulk.orientation_portrait') }}</option>
                            <option value="landscape">{{ __('id_cards.bulk.orientation_landscape') }}</option>
                        </select>
                        <select name="show_back_side" class="form-select form-select-sm" style="width: auto;">
                            <option value="">{{ __('id_cards.bulk.sides_default', ['sides' => $defaultSidesLabel]) }}</option>
                            <option value="1">{{ __('id_cards.bulk.sides_both') }}</option>
                            <option value="0">{{ __('id_cards.bulk.sides_front') }}</option>
                        </select>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                        <button type="submit" id="printSelectedStaffBtn" class="btn btn-sm btn-outline-primary text-nowrap" disabled>
                            <i class="ti tabler-checks me-1"></i> {{ __('id_cards.bulk.print_selected') }} (<span id="selectedStaffCount">0</span>)
                        </button>
                        <button type="submit" id="printAllStaffBtn" class="btn btn-sm btn-primary text-nowrap" {{ $staffList->isEmpty() ? 'disabled' : '' }}>
                            <i class="ti tabler-printer me-1"></i> {{ __('id_cards.bulk.bulk_print_filtered', ['count' => min($staffList->count(), 250)]) }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Staff DataTable --}}
        <div class="card">
            @if($staffList->isEmpty())
                <div class="card-body text-center py-5 text-muted">
                    <i class="ti tabler-id-off fs-2 d-block mb-2"></i>
                    {{ __('id_cards.table.no_staff') }}
                </div>
            @else
                <div class="card-datatable pt-0">
                    <table id="idCardStaffTable" class="datatables-basic table table-hover align-middle mb-0 id-cards-dt">
                        <thead class="table-light">
                            <tr>
                                <th></th>
                                <th style="width: 36px;">
                                    <input class="form-check-input" type="checkbox" id="selectAllStaff" aria-label="Select all staff">
                                </th>
                                <th>{{ __('id_cards.table.staff_member') }}</th>
                                <th>{{ __('id_cards.table.employee_id') }}</th>
                                <th>{{ __('id_cards.table.designation_dept') }}</th>
                                <th>{{ __('id_cards.table.blood_dob') }}</th>
                                <th>{{ __('id_cards.table.emergency_contact') }}</th>
                                <th class="text-end">{{ __('id_cards.table.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($staffList as $staff)
                                <tr>
                                    <td></td>
                                    <td>
                                        <input class="form-check-input staff-card-checkbox" type="checkbox" value="{{ $staff->id }}" aria-label="Select {{ $staff->full_name }}">
                                    </td>
                                    <td data-order="{{ strtolower($staff->full_name) }}">
                                        <div class="d-flex align-items-center gap-2">
                                            @if($staff->photo)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($staff->photo) }}"
                                                     alt="{{ $staff->full_name }}"
                                                     class="rounded-circle object-fit-cover flex-shrink-0"
                                                     style="width: 34px; height: 34px;">
                                            @else
                                                <span class="avatar-initial rounded-circle bg-label-info fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                      style="width: 34px; height: 34px; font-size: 0.78rem;">
                                                    {{ $staff->initials }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-dark">{{ $staff->full_name }}</div>
                                                <small class="text-muted text-capitalize d-block">{{ str_replace('_', ' ', (string) $staff->staff_type) }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-mono fw-semibold text-primary text-nowrap">{{ $staff->employee_code }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ $staff->designation ?: '—' }}</div>
                                        @if($staff->department)
                                            <small class="text-muted">{{ $staff->department }}</small>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if($staff->blood_group)
                                            <span class="badge bg-label-danger me-1">{{ $staff->blood_group }}</span>
                                        @endif
                                        <span class="small text-muted">{{ $staff->date_of_birth?->format('d M Y') ?? '—' }}</span>
                                    </td>
                                    <td class="small text-nowrap">{{ $staff->emergency_contact_phone ?: ($staff->phone ?: '—') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('tenant.id-cards.staff.print', $staff) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary text-nowrap">
                                            <i class="ti tabler-id me-1"></i> {{ __('id_cards.table.print_id') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const classSelect = document.getElementById('filterClassId');
    const sectionSelect = document.getElementById('filterSectionId');

    if (classSelect && sectionSelect) {
        const sectionsUrlTemplate = @json(route('tenant.classes.get-sections', ['class' => '__CLASS_ID__']));
        const allSectionsLabel = @json(__('id_cards.filters.all_sections'));
        classSelect.addEventListener('change', function () {
            const classId = this.value;
            sectionSelect.innerHTML = '<option value="">' + allSectionsLabel + '</option>';
            if (!classId) {
                return;
            }
            fetch(sectionsUrlTemplate.replace('__CLASS_ID__', classId))
                .then((res) => res.json())
                .then((sections) => {
                    sections.forEach((sec) => {
                        const opt = document.createElement('option');
                        opt.value = sec.id;
                        opt.textContent = sec.name;
                        sectionSelect.appendChild(opt);
                    });
                })
                .catch(() => {});
        });
    }

    const escapeHtml = (value) => {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    function initIdCardDataTable(tableId, titleText, countVal, searchPlaceholder) {
        const tableEl = document.getElementById(tableId);
        if (!tableEl || typeof window.DataTable === 'undefined') {
            return null;
        }

        const tableTitle = document.createElement('h5');
        tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
        tableTitle.innerHTML = titleText + ' <span class="badge bg-label-primary ms-1">' + countVal + '</span>';

        return new window.DataTable(tableEl, {
            order: [[2, 'asc']],
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            columnDefs: [
                {
                    targets: 0,
                    className: 'control',
                    orderable: false,
                    searchable: false,
                    responsivePriority: 1
                },
                {
                    targets: 1,
                    orderable: false,
                    searchable: false,
                    responsivePriority: 1
                },
                { targets: 2, responsivePriority: 1 },
                { targets: 3, responsivePriority: 3 },
                { targets: 4, responsivePriority: 4 },
                { targets: 5, responsivePriority: 5 },
                { targets: 6, responsivePriority: 6 },
                {
                    targets: 7,
                    orderable: false,
                    searchable: false,
                    responsivePriority: 2
                }
            ],
            layout: {
                top2Start: {
                    rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                    features: [tableTitle]
                },
                topStart: {
                    rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                    features: [
                        {
                            pageLength: {
                                menu: [10, 25, 50, 100],
                                text: @json(__('id_cards.table.show_entries'))
                            }
                        }
                    ]
                },
                topEnd: {
                    search: {
                        placeholder: searchPlaceholder
                    }
                },
                bottomStart: {
                    rowClass: 'row mx-3 justify-content-between',
                    features: ['info']
                },
                bottomEnd: 'paging'
            },
            language: {
                paginate: {
                    next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                    previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                    first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                    last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
                }
            },
            responsive: {
                details: {
                    type: 'column',
                    target: 0,
                    renderer: function (api, rowIdx, columns) {
                        const hiddenCols = columns.filter(function (col) {
                            return col.hidden && col.title !== '';
                        });

                        if (!hiddenCols.length) {
                            return false;
                        }

                        const rowsHtml = hiddenCols
                            .map(function (col) {
                                return `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                                    <td class="id-cards-dtr-label">${escapeHtml(col.title)}:</td>
                                    <td>${col.data}</td>
                                </tr>`;
                            })
                            .join('');

                        const div = document.createElement('div');
                        div.classList.add('table-responsive');
                        const table = document.createElement('table');
                        table.classList.add('table', 'datatables-basic', 'id-cards-dtr-table', 'mb-0');
                        const tbody = document.createElement('tbody');
                        tbody.innerHTML = rowsHtml;
                        table.appendChild(tbody);
                        div.appendChild(table);

                        return div;
                    }
                }
            },
            initComplete: function () {
                const container = tableEl.closest('.dt-container');
                if (!container) {
                    return;
                }
                const elementsToModify = [
                    { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-4' },
                    { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
                    { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
                    { selector: '.dt-layout-end', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-end .dt-search', classToAdd: 'mt-0 mt-md-6 mb-4 mb-md-6' },
                    { selector: '.dt-layout-start', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
                ];
                elementsToModify.forEach(({ selector, classToRemove, classToAdd }) => {
                    container.querySelectorAll(selector).forEach((element) => {
                        if (classToRemove) {
                            classToRemove.split(' ').forEach((c) => element.classList.remove(c));
                        }
                        if (classToAdd) {
                            classToAdd.split(' ').forEach((c) => element.classList.add(c));
                        }
                    });
                });
            }
        });
    }

    const studentsDt = initIdCardDataTable(
        'idCardStudentsTable',
        @json(__('id_cards.table.students_title')),
        {{ $students->count() }},
        @json(__('id_cards.table.search_students_dt'))
    );

    const staffDt = initIdCardDataTable(
        'idCardStaffTable',
        @json(__('id_cards.table.staff_title')),
        {{ $staffList->count() }},
        @json(__('id_cards.table.search_staff_dt'))
    );

    function wireSelection(tableId, dtInstance, selectAllId, checkboxClass, countId, selectedBtnId, allBtnId, inputsContainerId, fieldName) {
        const tableEl = document.getElementById(tableId);
        const selectAll = document.getElementById(selectAllId);
        const countEl = document.getElementById(countId);
        const selectedBtn = document.getElementById(selectedBtnId);
        const allBtn = document.getElementById(allBtnId);
        const inputsContainer = document.getElementById(inputsContainerId);

        if (!tableEl || !selectedBtn || !inputsContainer) {
            return;
        }

        function getAllCheckboxes() {
            if (dtInstance) {
                return Array.from(dtInstance.rows().nodes())
                    .map((row) => row.querySelector('.' + checkboxClass))
                    .filter(Boolean);
            }
            return Array.from(tableEl.querySelectorAll('.' + checkboxClass));
        }

        function updateState() {
            const allBoxes = getAllCheckboxes();
            const checked = allBoxes.filter((cb) => cb.checked).map((cb) => cb.value);
            if (countEl) {
                countEl.textContent = String(checked.length);
            }
            selectedBtn.disabled = checked.length === 0;
            if (selectAll) {
                selectAll.checked = checked.length > 0 && checked.length === allBoxes.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < allBoxes.length;
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                getAllCheckboxes().forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
                updateState();
            });
        }

        tableEl.addEventListener('change', function (e) {
            if (e.target && e.target.classList.contains(checkboxClass)) {
                updateState();
            }
        });

        selectedBtn.addEventListener('click', function () {
            inputsContainer.innerHTML = '';
            getAllCheckboxes().filter((cb) => cb.checked).forEach((cb) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = fieldName;
                input.value = cb.value;
                inputsContainer.appendChild(input);
            });
        });

        if (allBtn) {
            allBtn.addEventListener('click', function () {
                inputsContainer.innerHTML = '';
            });
        }

        updateState();
    }

    wireSelection(
        'idCardStudentsTable',
        studentsDt,
        'selectAllStudents',
        'student-card-checkbox',
        'selectedStudentsCount',
        'printSelectedStudentsBtn',
        'printAllStudentsBtn',
        'selectedStudentsInputs',
        'student_ids[]'
    );

    wireSelection(
        'idCardStaffTable',
        staffDt,
        'selectAllStaff',
        'staff-card-checkbox',
        'selectedStaffCount',
        'printSelectedStaffBtn',
        'printAllStaffBtn',
        'selectedStaffInputs',
        'staff_ids[]'
    );
});
</script>
@endsection
