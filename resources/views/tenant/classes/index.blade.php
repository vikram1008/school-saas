@extends('layouts.tenant')

@section('title', 'Classes & Sections')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-door" style="font-size:.85rem;"></i>
                        Class Structure
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Classes & Sections / कक्षाएं व वर्ग</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">
                        Configure standards, sections, class teachers, and student capacity for {{ $activeYear?->name ?? 'active session' }}.
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap align-items-center">
                    <a href="{{ route('tenant.academic-years.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="icon-base ti tabler-calendar me-1"></i> Academic Years
                    </a>
                    @if($activeYear)
                        <button type="button" class="btn fw-semibold px-3"
                                style="background: #fff; color: #1d4ed8; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);"
                                data-bs-toggle="modal" data-bs-target="#addClassModal">
                            <i class="icon-base ti tabler-plus me-1"></i> Add Class
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(!$activeYear)
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-off"
                    color="warning"
                    title="No Active Academic Year"
                    description="Please set an active academic year first."
                >
                    <x-slot:action>
                        <x-button href="{{ route('tenant.academic-years.index') }}" variant="primary" icon="calendar" class="rounded-pill">
                            Manage Academic Years
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        </div>
    @else

        {{-- Summary Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="card text-center">
                    <div class="card-body py-3">
                        <h3 class="fw-bold text-primary mb-1">{{ $classes->count() }}</h3>
                        <p class="text-muted small mb-0">Total Classes</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card text-center">
                    <div class="card-body py-3">
                        <h3 class="fw-bold text-success mb-1">
                            {{ $classes->sum(fn($c) => $c->sections->count()) }}
                        </h3>
                        <p class="text-muted small mb-0">Total Sections</p>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card text-center">
                    <div class="card-body py-3">
                        <h3 class="fw-bold text-info mb-1">
                            {{ $classes->sum(fn($c) => $c->student_count) }}
                        </h3>
                        <p class="text-muted small mb-0">Total Students</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Classes List --}}
        @forelse($classes as $class)
            <div class="card mb-3">
                <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3">
                    <div class="d-flex align-items-center gap-3" style="min-width: 0;">
                        <div class="avatar flex-shrink-0">
                            <span class="avatar-initial rounded bg-label-primary">
                                {{ $class->order }}
                            </span>
                        </div>
                        <div style="min-width: 0;">
                            <h5 class="mb-0 fw-bold text-break">{{ $class->name }}</h5>
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                <span class="badge bg-label-{{ $class->has_sections ? 'info' : 'secondary' }}">
                                    {{ $class->has_sections ? 'With Sections' : 'Single Tier' }}
                                </span>
                                <span class="badge bg-label-primary">
                                    {{ $class->student_count }} students
                                </span>
                                @if($class->capacity)
                                    <span class="badge bg-label-secondary">
                                        Capacity: {{ $class->capacity }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 flex-shrink-0">
                        @if($class->has_sections)
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#addSectionModal{{ $class->id }}">
                                <i class="icon-base ti tabler-plus me-1"></i>
                                Add Section
                            </button>
                        @endif
                        <button type="button"
                                class="btn btn-sm btn-icon btn-outline-warning"
                                data-bs-toggle="modal"
                                data-bs-target="#editClassModal{{ $class->id }}"
                                title="Edit">
                            <i class="icon-base ti tabler-edit"></i>
                        </button>
                        <form action="{{ route('tenant.classes.destroy', $class) }}"
                              method="POST"
                              class="m-0"
                              onsubmit="return confirm('Delete {{ $class->name }}? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="btn btn-sm btn-icon btn-outline-danger"
                                    title="Delete">
                                <i class="icon-base ti tabler-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Class Teacher (single-tier) --}}
                @if(!$class->has_sections)
                    <div class="card-body py-2 border-bottom">
                        <span class="text-muted small">
                            <i class="icon-base ti tabler-user me-1"></i>
                            Class Teacher:
                            <strong>
                                {{ $class->classTeacher?->name ?? 'Not assigned' }}
                            </strong>
                        </span>
                    </div>
                @endif

                {{-- Sections (two-tier) --}}
                @if($class->has_sections)
                    <div class="card-body">
                        @if($class->sections->count() > 0)
                            <div class="row g-3">
                                @foreach($class->sections as $section)
                                    <div class="col-sm-6 col-lg-4">
                                        <div class="border rounded p-3">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div style="min-width: 0;">
                                                    <h6 class="fw-bold mb-1 text-break">
                                                        {{ $class->name }} - {{ $section->name }}
                                                    </h6>
                                                    <p class="text-muted small mb-1 text-break">
                                                        <i class="icon-base ti tabler-user me-1"></i>
                                                        {{ $section->classTeacher?->name ?? 'No class teacher' }}
                                                    </p>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <span class="badge bg-label-primary small">
                                                            {{ $section->student_count }} students
                                                        </span>
                                                        @if($section->capacity)
                                                            <span class="badge bg-label-secondary small">
                                                                Cap: {{ $section->capacity }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <form action="{{ route('tenant.classes.sections.destroy', [$class, $section]) }}"
                                                      method="POST"
                                                      class="flex-shrink-0 m-0"
                                                      onsubmit="return confirm('Delete Section {{ $section->name }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-xs btn-icon btn-outline-danger">
                                                        <i class="icon-base ti tabler-x"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small mb-0 text-center py-2">
                                No sections yet.
                                <a href="#" data-bs-toggle="modal"
                                   data-bs-target="#addSectionModal{{ $class->id }}">
                                   Add first section
                                </a>
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Add Section Modal --}}
            @if($class->has_sections)
                <div class="modal fade" id="addSectionModal{{ $class->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('tenant.classes.sections.store', $class) }}"
                                  method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        Add Section to {{ $class->name }}
                                    </h5>
                                    <button type="button" class="btn-close"
                                            data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">
                                            Section Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               name="name"
                                               class="form-control"
                                               placeholder="e.g. A, B, C or Rose, Lily"
                                               maxlength="10">
                                        <div class="form-text">
                                            Common: A, B, C or custom names
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">
                                            Class Teacher
                                        </label>
                                        <select name="class_teacher_id" class="form-select">
                                            <option value="">Not assigned</option>
                                            @foreach($teachers as $teacher)
                                                <option value="{{ $teacher->id }}">
                                                    {{ $teacher->name }}
                                                    ({{ ucfirst($teacher->role) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">
                                            Capacity
                                        </label>
                                        <input type="number"
                                               name="capacity"
                                               class="form-control"
                                               placeholder="Max students (optional)"
                                               min="1">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="icon-base ti tabler-plus me-1"></i>
                                        Add Section
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Edit Class Modal --}}
            <div class="modal fade" id="editClassModal{{ $class->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form action="{{ route('tenant.classes.update', $class) }}"
                              method="POST">
                            @csrf
                            @method('PUT')
                            <div class="modal-header">
                                <h5 class="modal-title">Edit {{ $class->name }}</h5>
                                <button type="button" class="btn-close"
                                        data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Class Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="name"
                                           class="form-control"
                                           value="{{ $class->name }}"
                                           required>
                                </div>
                                @if(!$class->has_sections)
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">
                                            Class Teacher
                                        </label>
                                        <select name="class_teacher_id" class="form-select">
                                            <option value="">Not assigned</option>
                                            @foreach($teachers as $teacher)
                                                <option value="{{ $teacher->id }}"
                                                    {{ $class->class_teacher_id == $teacher->id ? 'selected' : '' }}>
                                                    {{ $teacher->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Capacity</label>
                                    <input type="number"
                                           name="capacity"
                                           class="form-control"
                                           value="{{ $class->capacity }}"
                                           min="1">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Description</label>
                                    <input type="text"
                                           name="description"
                                           class="form-control"
                                           value="{{ $class->description }}">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="icon-base ti tabler-device-floppy me-1"></i>
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        @empty
            <div class="card">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="layout-grid-remove"
                        color="primary"
                        title="No classes yet for {{ $activeYear->name }}."
                    >
                        <x-slot:action>
                            <x-button
                                variant="primary"
                                icon="plus"
                                class="rounded-pill"
                                data-bs-toggle="modal"
                                data-bs-target="#addClassModal"
                            >
                                Add First Class
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            </div>
        @endforelse

    @endif

</div>

{{-- Add Class Modal --}}
@if($activeYear)
<div class="modal fade" id="addClassModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.classes.store') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear->id }}">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="icon-base ti tabler-plus me-2"></i>
                        Add Class — {{ $activeYear->name }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Class Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               class="form-control"
                               placeholder="e.g. Nursery, KG, Class 1, Grade 6"
                               required>
                        <div class="form-text">
                            Use any naming convention your school follows.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Structure <span class="text-danger">*</span>
                        </label>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <div class="form-check custom-option custom-option-icon custom-option-label checked h-100 mb-0"
                                     id="structureSingleOption">
                                    <label class="form-check-label custom-option-content" for="hasSectionsNo">
                                        <span class="custom-option-body">
                                            <i class="icon-base ti tabler-layout-list"></i>
                                            <span class="custom-option-title">Single Tier</span>
                                            <small class="text-muted d-block">Class 5 (no sections)</small>
                                        </span>
                                        <input class="form-check-input" type="radio"
                                               name="has_sections" value="0"
                                               id="hasSectionsNo" checked
                                               onchange="selectStructure(false)">
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <div class="form-check custom-option custom-option-icon custom-option-label h-100 mb-0"
                                     id="structureSectionsOption">
                                    <label class="form-check-label custom-option-content" for="hasSectionsYes">
                                        <span class="custom-option-body">
                                            <i class="icon-base ti tabler-layout-columns"></i>
                                            <span class="custom-option-title">With Sections</span>
                                            <small class="text-muted d-block">Class 6-A, 6-B, 6-C</small>
                                        </span>
                                        <input class="form-check-input" type="radio"
                                               name="has_sections" value="1"
                                               id="hasSectionsYes"
                                               onchange="selectStructure(true)">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Shown only for single-tier --}}
                    <div id="singleTierFields" style="display:block;">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Class Teacher</label>
                            <select name="class_teacher_id" class="form-select">
                                <option value="">Not assigned</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">
                                        {{ $teacher->name }}
                                        ({{ ucfirst($teacher->role) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Capacity</label>
                            <input type="number"
                                   name="capacity"
                                   class="form-control"
                                   placeholder="Max students (optional)"
                                   min="1">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text"
                               name="description"
                               class="form-control"
                               placeholder="Optional note...">
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-base ti tabler-plus me-1"></i>
                        Create Class
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    function selectStructure(hasSections) {
        document.getElementById('hasSectionsYes').checked = hasSections;
        document.getElementById('hasSectionsNo').checked  = !hasSections;
        document.getElementById('structureSingleOption')?.classList.toggle('checked', !hasSections);
        document.getElementById('structureSectionsOption')?.classList.toggle('checked', hasSections);
        document.getElementById('singleTierFields').style.display = hasSections ? 'none' : 'block';
    }
</script>
@endpush

@endsection