@extends('layouts.tenant')

@section('title', __('student.promotion.page_title'))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #ea580c 0%, #f97316 55%, #fb923c 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-arrow-up-right" style="font-size:.85rem;"></i>
                        {{ __('student.promotion.session_transition') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('student.promotion.title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">{{ __('student.promotion.description') }}</p>
                </div>
                <a href="{{ route('tenant.students.index') }}"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-arrow-left me-1"></i> {{ __('student.promotion.student_list') }}
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4" role="alert">
            <i class="ti tabler-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Step 1: Filter Source Students --}}
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <h5 class="card-title mb-0">{{ __('student.promotion.step_source') }}</h5>
        </div>
        <div class="card-body pt-3">
            <form method="GET" action="{{ route('tenant.students.promotion') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-medium">{{ __('student.promotion.source_year') }} <span class="text-danger">*</span></label>
                    <select name="from_year_id" class="form-select form-select-sm" required>
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}" {{ $fromYearId == $year->id ? 'selected' : '' }}>
                                {{ $year->name }} {{ $year->is_active ? __('student.promotion.active') : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ __('student.promotion.source_class') }} <span class="text-danger">*</span></label>
                    <select name="from_class_id" id="from_class_id" class="form-select form-select-sm" required>
                        <option value="">{{ __('student.promotion.select_class') }}</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" {{ $fromClassId == $cls->id ? 'selected' : '' }}>
                                {{ $cls->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ __('student.promotion.source_section') }}</label>
                    <select name="from_section_id" id="from_section_id" class="form-select form-select-sm">
                        <option value="">{{ __('student.promotion.all_sections') }}</option>
                        @if($fromClassId)
                            @php $selectedClass = $classes->firstWhere('id', $fromClassId); @endphp
                            @if($selectedClass)
                                @foreach($selectedClass->sections as $sec)
                                    <option value="{{ $sec->id }}" {{ $fromSectionId == $sec->id ? 'selected' : '' }}>
                                        {{ $sec->name }}
                                    </option>
                                @endforeach
                            @endif
                        @endif
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="ti tabler-search me-1"></i> {{ __('student.promotion.find_students') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Step 2: Promotion Target & Student Selection --}}
    @if($fromYearId && $fromClassId)
        @if($students->isEmpty())
            <div class="card">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="user-search"
                        color="secondary"
                        :title="__('student.promotion.empty_title')"
                        :description="__('student.promotion.empty_description')"
                    />
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('tenant.students.promotion.promote') }}" id="promotionForm">
                @csrf
                <input type="hidden" name="from_year_id" value="{{ $fromYearId }}">

                <div class="card mb-4 border-primary">
                    <div class="card-header bg-label-primary">
                        <h5 class="card-title mb-0 text-primary">{{ __('student.promotion.step_target') }}</h5>
                    </div>
                    <div class="card-body pt-3">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">{{ __('student.promotion.target_year') }} <span class="text-danger">*</span></label>
                                <select name="to_year_id" class="form-select form-select-sm" required>
                                    <option value="">{{ __('student.promotion.select_session') }}</option>
                                    @foreach($academicYears as $year)
                                        @if($year->id != $fromYearId)
                                            <option value="{{ $year->id }}">
                                                {{ $year->name }} {{ $year->is_active ? __('student.promotion.active') : '' }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">{{ __('student.promotion.target_class') }}</label>
                                <select name="target_class_id" id="global_target_class" class="form-select form-select-sm">
                                    <option value="">{{ __('student.promotion.keep_same_class') }}</option>
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">{{ __('student.promotion.target_section') }}</label>
                                <select name="target_section_id" id="global_target_section" class="form-select form-select-sm">
                                    <option value="">{{ __('student.promotion.keep_unassigned') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Student List Table --}}
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">{{ __('student.promotion.step_students', ['count' => $students->count()]) }}</h5>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSelectAll">{{ __('student.promotion.select_all') }}</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnDeselectAll">{{ __('student.promotion.deselect_all') }}</button>
                        </div>
                    </div>
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" class="form-check-input" id="checkAll">
                                    </th>
                                    <th>{{ __('student.promotion.admission_no') }}</th>
                                    <th>{{ __('student.promotion.student_name') }}</th>
                                    <th>{{ __('student.promotion.current_section') }}</th>
                                    <th>{{ __('student.promotion.promotion_action') }}</th>
                                    <th>{{ __('student.promotion.target_override') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $index => $stu)
                                    <tr>
                                        <td>
                                            <input type="hidden" name="students[{{ $index }}][id]" value="{{ $stu->id }}">
                                            <input type="checkbox"
                                                   class="form-check-input student-checkbox"
                                                   name="students[{{ $index }}][selected]"
                                                   value="1"
                                                   checked>
                                        </td>
                                        <td class="fw-medium">{{ $stu->admission_number }}</td>
                                        <td>
                                            <strong class="d-block">{{ $stu->localized_full_name }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-label-info">{{ $stu->section?->name ?? __('student.promotion.none') }}</span>
                                        </td>
                                        <td>
                                            <select name="students[{{ $index }}][action]" class="form-select form-select-sm action-select">
                                                <option value="promote" selected>{{ __('student.promotion.promote_next') }}</option>
                                                <option value="repeat">{{ __('student.promotion.repeat_class') }}</option>
                                                <option value="graduate">{{ __('student.promotion.graduate') }}</option>
                                                <option value="leave">{{ __('student.promotion.transfer_tc') }}</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="students[{{ $index }}][target_class_id]" class="form-select form-select-sm row-target-class">
                                                <option value="">{{ __('student.promotion.use_default_class') }}</option>
                                                @foreach($classes as $cls)
                                                    <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span class="text-muted small" id="selectedCountText">{{ __('student.promotion.all_selected') }}</span>
                        <button type="submit" class="btn btn-primary" onclick="return confirm(@js(__('student.promotion.confirm_promotion')))">
                            <i class="ti tabler-arrow-ramp-right me-1"></i> {{ __('student.promotion.execute') }}
                        </button>
                    </div>
                </div>
            </form>
        @endif
    @endif

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkAll = document.getElementById('checkAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    const selectAllBtn = document.getElementById('btnSelectAll');
    const deselectAllBtn = document.getElementById('btnDeselectAll');
    const selectedCountText = document.getElementById('selectedCountText');

    function updateCount() {
        const count = Array.from(checkboxes).filter(cb => cb.checked).length;
        if (selectedCountText) {
            selectedCountText.innerText = @js(__('student.promotion.selected_count', ['count' => ':count', 'total' => ':total']))
                .replace(':count', count)
                .replace(':total', checkboxes.length);
        }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = checkAll.checked);
            updateCount();
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            checkboxes.forEach(cb => cb.checked = true);
            if (checkAll) checkAll.checked = true;
            updateCount();
        });
    }

    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', function() {
            checkboxes.forEach(cb => cb.checked = false);
            if (checkAll) checkAll.checked = false;
            updateCount();
        });
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateCount));
    updateCount();

    // Fetch sections when global target class changes
    const sectionsUrlTemplate = '{{ route('tenant.classes.get-sections', '__CLASS__', false) }}';
    const globalTargetClass = document.getElementById('global_target_class');
    const globalTargetSection = document.getElementById('global_target_section');

    if (globalTargetClass && globalTargetSection) {
        globalTargetClass.addEventListener('change', async function() {
            const classId = this.value;
            globalTargetSection.innerHTML = `<option value="">${@js(__('student.promotion.keep_unassigned'))}</option>`;
            if (!classId) return;

            try {
                const res = await fetch(sectionsUrlTemplate.replace('__CLASS__', encodeURIComponent(classId)));
                if (res.ok) {
                    const sections = await res.json();
                    sections.forEach(sec => {
                        const opt = document.createElement('option');
                        opt.value = sec.id;
                        opt.textContent = sec.name;
                        globalTargetSection.appendChild(opt);
                    });
                }
            } catch(e) {
                console.error(e);
            }
        });
    }
});
</script>
@endpush
@endsection
