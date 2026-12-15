@extends('layouts.tenant')

@section('title', 'Students')

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    #studentsTable.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before {
        content: "−";
        background-color: var(--bs-secondary);
    }

    #studentsTable > tbody > tr.child > td.child {
        padding: 0.75rem 1rem;
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    #studentsTable > tbody > tr.child .students-dtr-table td {
        padding: 0.45rem 0.25rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--bs-border-color);
    }

    #studentsTable > tbody > tr.child .students-dtr-table tr:last-child td {
        border-bottom: 0;
    }

    #studentsTable > tbody > tr.child .students-dtr-label {
        width: 36%;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--bs-secondary-color);
        white-space: nowrap;
        padding-inline-end: 0.75rem !important;
    }

    #studentsTable > tbody > tr.child .students-dtr-value .d-flex.justify-content-center {
        justify-content: flex-start !important;
        flex-wrap: wrap;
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
    <div class="card mb-4" style="background: linear-gradient(135deg, #f857a6 0%, #ff5858 55%, #ffac5a 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 260px; height: 260px; border-radius: 50%; background: rgba(255,255,255,.1); top: -65px; right: -55px; pointer-events: none;"></span>
        <span style="position: absolute; width: 150px; height: 150px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -40px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-users" style="font-size:.85rem;"></i>
                        People
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Students / छात्र</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">
                        @if($activeYear)
                            Active Year: <strong>{{ $activeYear->name }}</strong> &mdash; manage all enrolled students.
                        @else
                            <span style="color:rgba(255,230,0,.95); font-weight:600;">No active academic year configured.</span>
                        @endif
                    </p>
                </div>

                <div class="d-flex gap-2 flex-wrap flex-shrink-0">

                    {{-- Export Dropdown --}}
                    <div class="dropdown">
                        <button class="btn btn-sm fw-semibold dropdown-toggle"
                                style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;"
                                type="button" id="exportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="ti tabler-download me-1"></i> Export
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="exportDropdown">
                            <li><h6 class="dropdown-header text-muted small">Export current filters</h6></li>
                            <li>
                                <a class="dropdown-item" href="#" onclick="exportStudents('xlsx'); return false;">
                                    <i class="icon-base ti tabler-file-spreadsheet me-2 text-success"></i> Excel (.xlsx)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="#" onclick="exportStudents('csv'); return false;">
                                    <i class="icon-base ti tabler-file-text me-2 text-info"></i> CSV (.csv)
                                </a>
                            </li>
                        </ul>
                    </div>

                    {{-- Import Button --}}
                    @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
                    <button type="button"
                            class="btn btn-sm fw-semibold"
                            style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;"
                            data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="ti tabler-upload me-1"></i> Import
                    </button>
                    @endif

                    {{-- Promote Students --}}
                    @if(auth('tenant')->user()?->hasPermission('can_promote_students') && Helper::hasModule('student_promotion'))
                    <a href="{{ route('tenant.students.promotion') }}"
                       class="btn btn-sm fw-semibold"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-ramp-right me-1"></i> Promote
                    </a>
                    @endif

                    {{-- ID Cards --}}
                    @if(Helper::hasModule('id_cards') && auth('tenant')->user()?->hasPermission('can_generate_id_cards'))
                    <a href="{{ route('tenant.id-cards.index', ['tab' => 'students']) }}"
                       class="btn btn-sm fw-semibold"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-id me-1"></i> {{ __('id_cards.menu.title') }}
                    </a>
                    @endif

                    {{-- Add Student --}}
                    @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
                    <a href="{{ route('tenant.students.create') }}"
                       class="btn btn-sm fw-bold"
                       style="background: #fff; color: #ff5858; border-radius: .75rem; border: none;">
                        <i class="ti tabler-plus me-1"></i> Add Student
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Import Result Panel --}}
    @if(session('import_imported') !== null || session('import_skipped') !== null || session('import_errors') !== null)
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-header bg-label-primary border-0 d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-table-import"></i>
                <strong>Import Results / आयात परिणाम</strong>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="d-flex align-items-center gap-2 p-3 rounded bg-label-success">
                            <i class="icon-base ti tabler-circle-check icon-24px text-success"></i>
                            <div>
                                <div class="fw-bold text-success">{{ count(session('import_imported', [])) }}</div>
                                <div class="small text-muted">Imported successfully</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center gap-2 p-3 rounded bg-label-warning">
                            <i class="icon-base ti tabler-alert-triangle icon-24px text-warning"></i>
                            <div>
                                <div class="fw-bold text-warning">{{ count(session('import_skipped', [])) }}</div>
                                <div class="small text-muted">Skipped (duplicates)</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center gap-2 p-3 rounded bg-label-danger">
                            <i class="icon-base ti tabler-circle-x icon-24px text-danger"></i>
                            <div>
                                <div class="fw-bold text-danger">{{ count(session('import_errors', [])) }}</div>
                                <div class="small text-muted">Errors</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(session('import_skipped'))
                    <div class="alert alert-warning py-2 mb-2">
                        <strong>Skipped rows:</strong>
                        <ul class="mb-0 mt-1 small">
                            @foreach(session('import_skipped') as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(session('import_errors'))
                    <div class="alert alert-danger py-2 mb-0">
                        <strong>Errors:</strong>
                        <ul class="mb-0 mt-1 small">
                            @foreach(session('import_errors') as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.students.index') }}" id="filtersForm" data-no-loading="true">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="form-label small fw-semibold" for="filterSearch">Search / खोजें</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="icon-base ti tabler-search"></i>
                            </span>
                            <input type="text"
                                   id="filterSearch"
                                   name="search"
                                   class="form-control"
                                   placeholder="Name, Admission No, SR No..."
                                   value="{{ is_string(request('search')) ? request('search') : '' }}">
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                        <label class="form-label small fw-semibold" for="classFilter">Class / कक्षा</label>
                        <select name="class_id" class="form-select" id="classFilter"
                                onchange="loadSectionsFilter(this.value)">
                            <option value="">All Classes</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}"
                                    {{ request('class_id') == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                        <label class="form-label small fw-semibold" for="sectionFilter">Section / अनुभाग</label>
                        <select name="section_id" class="form-select" id="sectionFilter">
                            <option value="">All Sections</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                        <label class="form-label small fw-semibold" for="statusFilter">Status / स्थिति</label>
                        <select name="status" id="statusFilter" class="form-select">
                            <option value="">All</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                Active / सक्रिय
                            </option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                Inactive / निष्क्रिय
                            </option>
                            <option value="graduated" {{ request('status') == 'graduated' ? 'selected' : '' }}>
                                Graduated / उत्तीर्ण
                            </option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-8 col-lg-2">
                        <div class="d-flex align-items-center gap-2">
                            <button type="submit"
                                    id="applyStudentsFilterBtn"
                                    class="btn btn-primary flex-grow-1 text-nowrap"
                                    title="Apply Filters">
                                <i class="icon-base ti tabler-filter me-1" data-filter-icon></i>
                                <span>Filter</span>
                            </button>
                            <a href="{{ route('tenant.students.index') }}"
                               id="resetStudentsFiltersBtn"
                               class="btn btn-outline-secondary px-3 flex-grow-1 flex-lg-grow-0 flex-shrink-0 text-nowrap"
                               title="Clear Filters"
                               aria-label="Clear Filters">
                                <i class="icon-base ti tabler-x" data-reset-icon></i>
                                <span class="d-lg-none ms-1">Clear</span>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Students Table --}}
    <div class="card">
        <div class="card-datatable pt-0">
            <table id="studentsTable" class="datatables-basic table table-hover">
                <thead>
                    <tr>
                        <th></th>
                        <th>SR No.</th>
                        <th>Student / छात्र</th>
                        <th>Class / कक्षा</th>
                        <th>Father / पिता</th>
                        <th>Mobile</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td></td>
                            <td>
                                <span class="text-muted small">
                                    {{ $student->sr_number ?? $student->admission_number }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($student->photo)
                                        <img src="{{ Storage::url($student->photo) }}"
                                             class="rounded-circle flex-shrink-0"
                                             width="36" height="36"
                                             style="object-fit:cover;"
                                             alt="{{ $student->full_name }}">
                                    @else
                                        <div class="avatar avatar-sm flex-shrink-0">
                                            <span class="avatar-initial rounded-circle bg-label-primary">
                                                {{ mb_strtoupper(mb_substr($student->first_name, 0, 1)) }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('tenant.students.show', $student) }}"
                                           class="fw-semibold text-body d-block text-break">
                                            {{ $student->full_name }}
                                        </a>
                                        @if($student->first_name_hi)
                                            <span class="text-muted small d-block">
                                                {{ $student->first_name_hi }} {{ $student->last_name_hi }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-info text-nowrap">
                                    {{ $student->class_section }}
                                </span>
                            </td>
                            <td>
                                <span class="small">
                                    {{ $student->familyDetail?->father_name ?? '—' }}
                                </span>
                                @if($student->familyDetail?->father_name_hi)
                                    <div class="text-muted small">
                                        {{ $student->familyDetail->father_name_hi }}
                                    </div>
                                @endif
                            </td>
                            <td class="small text-nowrap">
                                @php $rawMobile = $student->phone ?? $student->familyDetail?->father_mobile; @endphp
                                {{ $rawMobile ? (($canViewContactInfo ?? true) ? $rawMobile : \App\Helpers\Helpers::maskPhone($rawMobile)) : '—' }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $student->status === 'active' ? 'success' : ($student->status === 'graduated' ? 'info' : 'secondary') }}">
                                    {{ ucfirst($student->status) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('tenant.students.show', $student) }}"
                                       class="btn btn-sm btn-icon btn-outline-primary"
                                       title="View Profile">
                                        <i class="icon-base ti tabler-eye"></i>
                                    </a>
                                    @if(\App\Helpers\Helpers::hasModule('fees') && auth('tenant')->user()?->hasPermission('can_collect_fees'))
                                        <a href="{{ route('tenant.fees.collections.create', ['student_id' => $student->id]) }}"
                                           class="btn btn-sm btn-icon btn-outline-success"
                                           title="Collect Fee">
                                            <i class="icon-base ti tabler-cash"></i>
                                        </a>
                                    @endif
                                    @if(\App\Helpers\Helpers::hasModule('fees') && (auth('tenant')->user()?->hasPermission('can_view_fee_reports') || auth('tenant')->user()?->hasPermission('can_collect_fees')))
                                        <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}"
                                           class="btn btn-sm btn-icon btn-outline-info"
                                           title="Fee Ledger">
                                            <i class="icon-base ti tabler-receipt-2"></i>
                                        </a>
                                    @endif
                                    @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
                                    <a href="{{ route('tenant.students.edit', $student) }}"
                                       class="btn btn-sm btn-icon btn-outline-warning"
                                       title="Edit">
                                        <i class="icon-base ti tabler-edit"></i>
                                    </a>
                                    <form action="{{ route('tenant.students.destroy', $student) }}"
                                          method="POST"
                                          data-no-loading="true"
                                          class="js-deactivate-student-form"
                                          data-student-name="{{ $student->full_name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-icon btn-outline-danger"
                                                title="Deactivate">
                                            <i class="icon-base ti tabler-user-off"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<template id="studentsEmptyStateTpl">
    <x-empty-state
        icon="user-off"
        color="secondary"
        title="No students found. / कोई छात्र नहीं मिला।"
    >
        @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
        <x-slot:action>
            <x-button href="{{ route('tenant.students.create') }}" variant="primary" size="sm" icon="plus" class="rounded-pill">
                Add First Student
            </x-button>
        </x-slot:action>
        @endif
    </x-empty-state>
</template>

@if(auth('tenant')->user()?->hasPermission('can_manage_students'))
{{-- ─── Import Modal ──────────────────────────────────────────────────── --}}
<div class="modal fade" id="importModal" tabindex="-1"
     aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header border-bottom">
                <h5 class="modal-title" id="importModalLabel">
                    <i class="icon-base ti tabler-table-import me-2 text-primary"></i>
                    Import Students / छात्र आयात करें
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="{{ route('tenant.students.import') }}"
                  enctype="multipart/form-data" id="importForm">
                @csrf

                <div class="modal-body">

                    {{-- Info Banner --}}
                    <div class="alert alert-info d-flex gap-2 mb-4">
                        <i class="icon-base ti tabler-info-circle icon-18px mt-1 flex-shrink-0"></i>
                        <div>
                            <strong>Before importing:</strong>
                            <ul class="mb-0 mt-1 small">
                                <li>Download the sample template to see the correct column format.</li>
                                <li>Supported formats: <strong>Excel (.xlsx, .xls)</strong> and <strong>CSV (.csv)</strong>.</li>
                                <li>Students with an existing <strong>Admission Number</strong> will be skipped.</li>
                                <li>Class and Section names must exactly match those in the system.</li>
                                <li>Date format: <code>DD/MM/YYYY</code> (e.g. 15/08/2010).</li>
                            </ul>
                        </div>
                    </div>

                    {{-- Download Template --}}
                    <div class="mb-4">
                        <a href="{{ route('tenant.students.import.template') }}"
                           class="btn btn-outline-success w-100" target="_blank">
                            <i class="icon-base ti tabler-file-download me-2"></i>
                            Download Sample Template (Excel)
                        </a>
                    </div>

                    {{-- Drop Zone --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Upload File / फ़ाइल अपलोड करें</label>
                        <div id="dropZone"
                             class="border border-2 rounded p-5 text-center"
                             style="border-color: #7367f0 !important; border-style: dashed !important; cursor: pointer; transition: background .2s;"
                             onclick="document.getElementById('importFile').click()"
                             ondragover="event.preventDefault(); this.style.background='#f0eeff';"
                             ondragleave="this.style.background='';"
                             ondrop="handleDrop(event)">
                            <i class="icon-base ti tabler-cloud-upload"
                               style="font-size:2.5rem; color:#7367f0;"></i>
                            <p class="mt-2 mb-1 fw-semibold text-primary">
                                Drag &amp; drop file here, or click to browse
                            </p>
                            <p class="text-muted small mb-0">
                                Accepted: .xlsx, .xls, .csv &mdash; Max 5 MB
                            </p>
                        </div>
                        <input type="file" id="importFile" name="file"
                               accept=".xlsx,.xls,.csv"
                               class="d-none"
                               onchange="showFileName(this)">
                        @error('file')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Selected File Display --}}
                    <div id="filePreview" class="d-none mb-3">
                        <div class="d-flex align-items-center gap-2 p-3 rounded bg-label-success">
                            <i class="icon-base ti tabler-file-check icon-24px text-success"></i>
                            <div class="flex-grow-1">
                                <div class="fw-semibold" id="fileNameDisplay"></div>
                                <div class="text-muted small" id="fileSizeDisplay"></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger"
                                    onclick="clearFile()">
                                <i class="icon-base ti tabler-x"></i>
                            </button>
                        </div>
                    </div>

                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="importBtn" disabled>
                        <i class="icon-base ti tabler-upload me-1"></i>
                        Start Import
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
@endif

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@push('scripts')
<script>
    const sectionsUrlTemplate = '{{ route('tenant.classes.get-sections', '__CLASS__', false) }}';

    // ─── Section loader ────────────────────────────────────────────────────
    async function loadSectionsFilter(classId, selectedSectionId = null) {
        const select = document.getElementById('sectionFilter');
        select.innerHTML = '<option value="">All Sections</option>';
        if (!classId) return;
        const res = await fetch(sectionsUrlTemplate.replace('__CLASS__', encodeURIComponent(classId)));
        const sections = await res.json();
        sections.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.name;
            if (selectedSectionId && String(s.id) === String(selectedSectionId)) {
                opt.selected = true;
            }
            select.appendChild(opt);
        });
    }

    const classFilter = document.getElementById('classFilter');
    if (classFilter && classFilter.value) {
        loadSectionsFilter(classFilter.value, '{{ request('section_id') }}');
    }

    // ─── Export respecting current filters ────────────────────────────────
    function exportStudents(format) {
        const form = document.getElementById('filtersForm');
        const params = new URLSearchParams(new FormData(form));
        if (!params.get('search') && window.studentsDataTable) {
            const dtSearch = window.studentsDataTable.search();
            if (dtSearch && dtSearch.trim() !== '') {
                params.set('search', dtSearch.trim());
            }
        }
        params.set('format', format);
        window.location.href = '{{ route('tenant.students.export') }}?' + params.toString();
    }

    @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
    // ─── Import drag-and-drop ──────────────────────────────────────────────
    function handleDrop(e) {
        e.preventDefault();
        document.getElementById('dropZone').style.background = '';
        const file = e.dataTransfer.files[0];
        if (file) {
            const input = document.getElementById('importFile');
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            showFileName(input);
        }
    }

    function showFileName(input) {
        const file = input.files[0];
        if (!file) return;
        const allowed = ['xlsx', 'xls', 'csv'];
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowed.includes(ext)) {
            alert('Invalid file type. Please upload .xlsx, .xls, or .csv');
            clearFile();
            return;
        }
        document.getElementById('fileNameDisplay').textContent = file.name;
        document.getElementById('fileSizeDisplay').textContent = (file.size / 1024).toFixed(1) + ' KB';
        document.getElementById('filePreview').classList.remove('d-none');
        document.getElementById('dropZone').classList.add('d-none');
        document.getElementById('importBtn').removeAttribute('disabled');
    }

    function clearFile() {
        document.getElementById('importFile').value = '';
        document.getElementById('filePreview').classList.add('d-none');
        document.getElementById('dropZone').classList.remove('d-none');
        document.getElementById('importBtn').setAttribute('disabled', '');
    }

    document.getElementById('importForm')?.addEventListener('submit', function () {
        const btn = document.getElementById('importBtn');
        btn.setAttribute('disabled', '');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Importing...';
    });
    @endif

    // ─── Students DataTable with small-screen expand button ───────────────
    document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('studentsTable');
        if (!tableEl || typeof window.DataTable === 'undefined') {
            return;
        }

        const filterForm = document.getElementById('filtersForm');
        const filterSearchEl = document.getElementById('filterSearch');
        const classFilterEl = document.getElementById('classFilter');
        const sectionFilterEl = document.getElementById('sectionFilter');
        const statusFilterEl = document.getElementById('statusFilter');
        const resetBtn = document.getElementById('resetStudentsFiltersBtn');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const emptyStateHtml = document.getElementById('studentsEmptyStateTpl')?.innerHTML
            || 'No students found.';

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

        const tableTitle = document.createElement('h5');
        tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
        tableTitle.innerHTML = 'All Students <span class="badge bg-label-primary ms-1" id="studentsCountBadge">{{ $students->total() }}</span>';

        const dt = new window.DataTable(tableEl, {
            processing: true,
            serverSide: true,
            ajax: {
                url: @json(route('tenant.students.index', [], false)),
                data: function (d) {
                    d.filter_search = filterSearchEl?.value || '';
                    d.class_id = classFilterEl?.value || '';
                    d.section_id = sectionFilterEl?.value || '';
                    d.status = statusFilterEl?.value || '';
                },
                dataSrc: function (json) {
                    const rows = Array.isArray(json.data) ? json.data : [];
                    const countBadgeEl = document.getElementById('studentsCountBadge');
                    if (countBadgeEl && typeof json.recordsFiltered === 'number') {
                        countBadgeEl.textContent = json.recordsFiltered;
                    }
                    return rows;
                }
            },
            order: [[2, 'asc']],
            pageLength: 20,
            columns: [
                { data: null, defaultContent: '' },
                { data: 'sr_or_admission' },
                { data: 'full_name' },
                { data: 'class_section' },
                { data: 'father_name' },
                { data: 'mobile' },
                { data: 'status' },
                { data: null, defaultContent: '' }
            ],
            columnDefs: [
                {
                    targets: 0,
                    className: 'control',
                    orderable: false,
                    searchable: false,
                    responsivePriority: 1,
                    render: function () {
                        return '';
                    }
                },
                {
                    targets: 1,
                    responsivePriority: 4,
                    render: function (data, type, row) {
                        return `<span class="text-muted small text-nowrap">${escapeHtml(row.sr_or_admission || '—')}</span>`;
                    }
                },
                {
                    targets: 2,
                    responsivePriority: 1,
                    render: function (data, type, row) {
                        const avatar = row.photo_url
                            ? `<img src="${escapeHtml(row.photo_url)}" class="rounded-circle flex-shrink-0" width="36" height="36" style="object-fit:cover;" alt="${escapeHtml(row.full_name)}">`
                            : `<div class="avatar avatar-sm flex-shrink-0"><span class="avatar-initial rounded-circle bg-label-primary">${escapeHtml(row.initial || '')}</span></div>`;

                        const hindi = row.hindi_name
                            ? `<span class="text-muted small d-block">${escapeHtml(row.hindi_name)}</span>`
                            : '';

                        return `
                            <div class="d-flex align-items-center gap-2">
                                ${avatar}
                                <div class="min-w-0">
                                    <a href="${escapeHtml(row.show_url)}" class="fw-semibold text-body d-block text-break">
                                        ${escapeHtml(row.full_name)}
                                    </a>
                                    ${hindi}
                                </div>
                            </div>
                        `;
                    }
                },
                {
                    targets: 3,
                    responsivePriority: 2,
                    render: function (data, type, row) {
                        return `<span class="badge bg-label-info text-nowrap">${escapeHtml(row.class_section || '—')}</span>`;
                    }
                },
                {
                    targets: 4,
                    responsivePriority: 5,
                    render: function (data, type, row) {
                        const father = row.father_name ? escapeHtml(row.father_name) : '—';
                        const fatherHi = row.father_name_hi
                            ? `<div class="text-muted small">${escapeHtml(row.father_name_hi)}</div>`
                            : '';
                        return `<span class="small">${father}</span>${fatherHi}`;
                    }
                },
                {
                    targets: 5,
                    orderable: @json((bool) ($canViewContactInfo ?? true)),
                    searchable: @json((bool) ($canViewContactInfo ?? true)),
                    responsivePriority: 6,
                    render: function (data, type, row) {
                        return `<span class="small text-nowrap">${escapeHtml(row.mobile || '—')}</span>`;
                    }
                },
                {
                    targets: 6,
                    className: 'text-center',
                    responsivePriority: 3,
                    render: function (data, type, row) {
                        const badgeColor = row.status === 'active'
                            ? 'success'
                            : (row.status === 'graduated' ? 'info' : 'secondary');
                        return `<span class="badge bg-label-${badgeColor}">${escapeHtml(row.status_label || '')}</span>`;
                    }
                },
                {
                    targets: 7,
                    className: 'text-center',
                    orderable: false,
                    searchable: false,
                    responsivePriority: 7,
                    render: function (data, type, row) {
                        let buttons = `
                            <a href="${escapeHtml(row.show_url)}"
                               class="btn btn-sm btn-icon btn-outline-primary"
                               title="View Profile">
                                <i class="icon-base ti tabler-eye"></i>
                            </a>
                        `;

                        if (row.collect_fee_url) {
                            buttons += `
                                <a href="${escapeHtml(row.collect_fee_url)}"
                                   class="btn btn-sm btn-icon btn-outline-success"
                                   title="Collect Fee">
                                    <i class="icon-base ti tabler-cash"></i>
                                </a>
                            `;
                        }

                        if (row.fee_ledger_url) {
                            buttons += `
                                <a href="${escapeHtml(row.fee_ledger_url)}"
                                   class="btn btn-sm btn-icon btn-outline-info"
                                   title="Fee Ledger">
                                    <i class="icon-base ti tabler-receipt-2"></i>
                                </a>
                            `;
                        }

                        if (row.edit_url) {
                            buttons += `
                                <a href="${escapeHtml(row.edit_url)}"
                                   class="btn btn-sm btn-icon btn-outline-warning"
                                   title="Edit">
                                    <i class="icon-base ti tabler-edit"></i>
                                </a>
                            `;
                        }

                        if (row.destroy_url) {
                            buttons += `
                                <form action="${escapeHtml(row.destroy_url)}"
                                      method="POST"
                                      data-no-loading="true"
                                      class="js-deactivate-student-form"
                                      data-student-name="${escapeHtml(row.full_name)}">
                                    <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit"
                                            class="btn btn-sm btn-icon btn-outline-danger"
                                            title="Deactivate">
                                        <i class="icon-base ti tabler-user-off"></i>
                                    </button>
                                </form>
                            `;
                        }

                        return `<div class="d-flex justify-content-center gap-1">${buttons}</div>`;
                    }
                }
            ],
            layout: {
                top2Start: {
                    rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3 py-3',
                    features: [tableTitle]
                },
                top2End: null,
                topStart: {
                    rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                    features: [
                        {
                            pageLength: {
                                menu: [10, 20, 50, 100],
                                text: 'Show _MENU_ entries'
                            }
                        }
                    ]
                },
                topEnd: {
                    search: {
                        placeholder: 'Quick search...'
                    }
                },
                bottomStart: {
                    rowClass: 'row mx-3 justify-content-between',
                    features: ['info']
                },
                bottomEnd: 'paging'
            },
            language: {
                emptyTable: emptyStateHtml,
                zeroRecords: emptyStateHtml,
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
                                    <td class="students-dtr-label">${escapeHtml(col.title)}</td>
                                    <td class="students-dtr-value">${col.data}</td>
                                </tr>`;
                            })
                            .join('');

                        const wrapper = document.createElement('div');
                        const table = document.createElement('table');
                        table.className = 'table table-sm table-borderless students-dtr-table mb-0';
                        const tbody = document.createElement('tbody');
                        tbody.innerHTML = rowsHtml;
                        table.appendChild(tbody);
                        wrapper.appendChild(table);
                        return wrapper;
                    }
                }
            },
            initComplete: function () {
                const container = tableEl.closest('.dt-container');
                if (!container) {
                    return;
                }
                const elementsToModify = [
                    { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-sm-3' },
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
                            classToRemove.split(' ').forEach((className) => element.classList.remove(className));
                        }
                        if (classToAdd) {
                            classToAdd.split(' ').forEach((className) => element.classList.add(className));
                        }
                    });
                });
            }
        });

        window.studentsDataTable = dt;

        const applyFilterBtn = document.getElementById('applyStudentsFilterBtn');
        const filterIconEl = applyFilterBtn?.querySelector('[data-filter-icon]');
        const resetIconEl = resetBtn?.querySelector('[data-reset-icon]');

        const setFilterLoading = (isLoading, mode = 'filter') => {
            if (applyFilterBtn) {
                applyFilterBtn.disabled = isLoading;
            }
            if (resetBtn) {
                resetBtn.classList.toggle('disabled', isLoading);
                resetBtn.setAttribute('aria-disabled', isLoading ? 'true' : 'false');
            }
            if (filterIconEl) {
                if (isLoading && mode === 'filter') {
                    filterIconEl.className = 'spinner-border spinner-border-sm me-1';
                } else {
                    filterIconEl.className = 'icon-base ti tabler-filter me-1';
                }
            }
            if (resetIconEl) {
                if (isLoading && mode === 'reset') {
                    resetIconEl.className = 'spinner-border spinner-border-sm';
                } else {
                    resetIconEl.className = 'icon-base ti tabler-x';
                }
            }
        };

        filterForm?.addEventListener('submit', function (e) {
            e.preventDefault();
            const url = new URL(filterForm.action, window.location.origin);
            const formData = new FormData(filterForm);
            for (const [key, val] of formData.entries()) {
                const trimmed = String(val).trim();
                if (trimmed !== '') {
                    url.searchParams.set(key, trimmed);
                }
            }
            window.history.replaceState(null, '', url.toString());
            setFilterLoading(true, 'filter');
            dt.ajax.reload(function () {
                setFilterLoading(false);
            });
        });

        resetBtn?.addEventListener('click', function (e) {
            e.preventDefault();
            if (resetBtn.classList.contains('disabled')) {
                return;
            }
            if (filterSearchEl) {
                filterSearchEl.value = '';
            }
            if (classFilterEl) {
                classFilterEl.value = '';
            }
            if (sectionFilterEl) {
                sectionFilterEl.innerHTML = '<option value="">All Sections</option>';
            }
            if (statusFilterEl) {
                statusFilterEl.value = '';
            }
            dt.search('');
            const baseUrl = new URL(resetBtn.getAttribute('href'), window.location.origin);
            window.history.replaceState(null, '', baseUrl.toString());
            setFilterLoading(true, 'reset');
            dt.ajax.reload(function () {
                setFilterLoading(false);
            });
        });

        dt.on('xhr.dt error.dt', function () {
            setFilterLoading(false);
        });

        document.addEventListener('submit', function (e) {
            const form = e.target.closest('form.js-deactivate-student-form');
            if (!form) {
                return;
            }
            const name = form.getAttribute('data-student-name') || 'this student';
            if (!window.confirm('Deactivate ' + name + '?')) {
                e.preventDefault();
                return;
            }
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }
        });
    });
</script>
@endpush

@endsection