@extends('layouts.tenant')

@section('title', 'Enter Marks')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #d946ef 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-clipboard-check" style="font-size:.85rem;"></i>
                        Examination & Marks
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Enter Marks / अंक दर्ज करें</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Input student marks subject-wise with real-time grade calculations.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    @if(auth('tenant')->user()?->hasAnyPermission('can_view_exams', 'can_manage_exams'))
                    <a href="{{ route('tenant.results.exams.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-list-details me-1"></i> All Exams
                    </a>
                    @endif
                    @if(auth('tenant')->user()?->hasPermission('can_view_report_cards'))
                    <a href="{{ route('tenant.results.report-cards.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: #fff; color: #6366f1; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                        <i class="ti tabler-report me-1"></i> Report Cards
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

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
    @if($examId && $classId && $subjects->isEmpty())
        <div class="alert alert-warning mb-4">
            <i class="icon-base ti tabler-alert-triangle me-1"></i>
            @if(empty($examHasSubjectsForClass))
                @if($classSubjectsAvailable > 0)
                    No subjects defined for this exam + class yet.
                    @if(auth('tenant')->user()?->hasPermission('can_manage_exams'))
                        <a href="{{ route('tenant.results.exams.subjects', ['exam' => $examId, 'class_id' => $classId]) }}"
                           class="alert-link">
                            Import class subjects into this exam →
                        </a>
                    @else
                        <span>Please ask your school admin or exam coordinator to assign exam subjects for this class.</span>
                    @endif
                @else
                    No active subjects are configured for this class yet.
                @endif
            @else
                No exam subjects in the selected class or section are assigned to you for marks entry.
            @endif
        </div>
    @endif

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.results.marks.index') }}" id="marksFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small" for="marksExamSelect">Exam</label>
                        <select name="exam_id" id="marksExamSelect" class="form-select"
                                onchange="submitMarksFilter('exam')">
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
                        <label class="form-label fw-semibold small" for="marksClassSelect">Class</label>
                        <select name="class_id" id="marksClassSelect" class="form-select"
                                onchange="submitMarksFilter('class')">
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
                            <label class="form-label fw-semibold small" for="marksSectionSelect">Section</label>
                            <select name="section_id" id="marksSectionSelect" class="form-select"
                                    onchange="submitMarksFilter('section')">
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
                    @if($subjects->count() > 0)
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small" for="marksSubjectSelect">Subject</label>
                            <select name="subject_id" id="marksSubjectSelect" class="form-select"
                                    onchange="submitMarksFilter('subject')">
                                <option value="">Select Subject</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}"
                                            data-subject-section-id="{{ $subject->section_id ?? '' }}"
                                            data-allowed-sections="{{ $subjectAllowedSections[$subject->id] ?? 'all' }}"
                                        {{ (int) $subjectId === (int) $subject->id ? 'selected' : '' }}>
                                        {{ $subject->subject_name }}
                                        (Max: {{ $subject->max_marks }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if($examId || $classId || $sectionId || $subjectId)
                        <div class="col-md-auto">
                            <a href="{{ route('tenant.results.marks.index') }}" class="btn btn-outline-secondary" title="Clear Filters">
                                <i class="icon-base ti tabler-x me-1"></i> Reset
                            </a>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if($examId && $classId && $subjectId && $students->count() > 0)
        {{-- Subject Info --}}
        @if(! empty($isExamLocked))
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
            <i class="icon-base ti tabler-lock fs-5"></i>
            <div>
                <strong>Published Exam Lock:</strong> Results for <strong>{{ $selectedExam?->name }}</strong> have been published. Marks cannot be edited until the exam is unpublished.
            </div>
        </div>
        @endif

        <div class="alert alert-info mb-4 small">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="icon-base ti tabler-book me-1"></i>
                    <strong>{{ $selectedSubject?->subject_name }}</strong>
                    @if($selectedSubject?->subject_name_hi)
                        · {{ $selectedSubject->subject_name_hi }}
                    @endif
                </div>
                <div>
                    Max Marks: <strong>{{ $selectedSubject?->max_marks }}</strong>
                    &nbsp;·&nbsp;
                    Pass Marks: <strong>{{ $selectedSubject?->pass_marks }}</strong>
                </div>
            </div>
        </div>

        {{-- Marks Form --}}
        <form action="{{ route('tenant.results.marks.store') }}" method="POST" id="marksEntryForm">
            @csrf
            <input type="hidden" name="exam_id" value="{{ $examId }}">
            <input type="hidden" name="exam_subject_id" value="{{ $subjectId }}">

            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">
                        Enter Marks — {{ $students->count() }} Students
                    </h5>
                    @if(empty($isExamLocked))
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none"
                                id="undoMarkAllAbsentBtn"
                                onclick="undoBulkAbsentAction()">
                            <i class="icon-base ti tabler-arrow-back-up me-1"></i> Undo Mark All Absent
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none"
                                id="resetMarksBtn"
                                onclick="resetMarksForm()">
                            <i class="icon-base ti tabler-refresh me-1"></i> Reset Changes
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning"
                                id="markAllAbsentBtn"
                                data-mode="mark"
                                onclick="handleBulkAbsentAction()">
                            <i class="icon-base ti tabler-user-off me-1"></i> Mark All Absent
                        </button>
                    </div>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th style="width:150px">
                                    Marks / {{ $selectedSubject?->max_marks }}
                                </th>
                                <th class="text-center">Absent</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $i => $student)
                                @php $existing = $existingMarks->get($student->id); @endphp
                                <tr id="row-{{ $student->id }}"
                                    class="{{ $existing?->is_absent ? 'table-secondary' : '' }}">
                                    <td class="text-muted small">{{ $i + 1 }}</td>
                                    <td>
                                        <p class="fw-semibold mb-0 small">
                                            {{ $student->full_name }}
                                        </p>
                                        @if($student->first_name_hi)
                                            <p class="text-muted mb-0" style="font-size:11px">
                                                {{ $student->full_name_hi }}
                                            </p>
                                        @endif
                                         <span class="text-muted" style="font-size:10px">
                                             {{ $student->admission_number }}
                                             @if($student->section)
                                                 · Sec {{ $student->section->name }}
                                             @endif
                                         </span>
                                     </td>
                                     <td>
                                         <input type="number"
                                                name="marks[{{ $student->id }}][marks_obtained]"
                                                id="marks_{{ $student->id }}"
                                                class="form-control form-control-sm marks-input"
                                                value="{{ $existing?->is_absent ? '' : $existing?->marks_obtained }}"
                                                min="0"
                                                max="{{ $selectedSubject?->max_marks }}"
                                                step="0.5"
                                                {{ $existing?->is_absent || ! empty($isExamLocked) ? 'disabled' : '' }}
                                                oninput="highlightRow({{ $student->id }}, this.value); updateMarksProgress();"
                                                onchange="highlightRow({{ $student->id }}, this.value); updateMarksProgress();">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox"
                                               name="marks[{{ $student->id }}][is_absent]"
                                               id="absent_{{ $student->id }}"
                                               class="form-check-input absent-check"
                                               value="1"
                                               tabindex="-1"
                                               {{ $existing?->is_absent ? 'checked' : '' }}
                                               {{ ! empty($isExamLocked) ? 'disabled' : '' }}
                                               data-student="{{ $student->id }}"
                                               onchange="toggleAbsent(this)">
                                    </td>
                                    <td>
                                        <input type="text"
                                               name="marks[{{ $student->id }}][remarks]"
                                               id="remarks_{{ $student->id }}"
                                               class="form-control form-control-sm remarks-input"
                                               tabindex="-1"
                                               value="{{ $existing?->remarks }}"
                                               {{ ! empty($isExamLocked) ? 'disabled' : '' }}
                                               placeholder="Optional...">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="text-muted small" id="marksProgressText">
                        {{ $students->count() }} students
                    </span>
                    <button type="submit" class="btn btn-primary" id="saveMarksBtn" {{ ! empty($isExamLocked) ? 'disabled' : '' }}>
                        <i class="icon-base ti tabler-device-floppy me-1"></i>
                        {{ ! empty($isExamLocked) ? 'Marks Locked (Published)' : 'Save All Marks' }}
                    </button>
                </div>
            </div>
        </form>

    @elseif($examId && $classId && $subjectId && $students->count() === 0)
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <x-empty-state
                    icon="users-minus"
                    color="warning"
                    title="No Students Enrolled / कोई छात्र नहीं मिला"
                    description="There are currently no active students found in this class or section. You can admit new students or adjust section filters."
                >
                    @if(auth('tenant')->user()?->hasPermission('can_manage_students'))
                    <x-slot:action>
                        <x-button href="{{ route('tenant.students.create') }}" variant="primary" size="sm" icon="user-plus" class="rounded-pill">
                            Admit New Student
                        </x-button>
                    </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        </div>
    @else
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <x-empty-state
                    icon="file-analytics"
                    color="primary"
                    title="Select Criteria to Enter Marks / अंक प्रविष्टि हेतु चयन करें"
                    description="Please select an Exam, Class, and Subject from the filter bar above to start recording or updating student marks."
                />
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
const maxMarks = {{ $selectedSubject?->max_marks ?? 100 }};
const passMarks = {{ $selectedSubject?->pass_marks ?? 33 }};
let hasUnsavedMarksChanges = false;

function submitMarksFilter(changedLevel) {
    const form = document.getElementById('marksFilterForm');
    if (!form) return;

    if (hasUnsavedMarksChanges && !confirm('You have unsaved marks edits. Switch selection and discard unsaved changes?')) {
        window.location.reload();
        return;
    }

    const sectionEl = document.getElementById('marksSectionSelect');
    const subjectEl = document.getElementById('marksSubjectSelect');

    if (changedLevel === 'exam') {
        if (subjectEl) subjectEl.value = '';
    } else if (changedLevel === 'class') {
        if (sectionEl) sectionEl.value = '';
        if (subjectEl) subjectEl.value = '';
    } else if (changedLevel === 'section' && subjectEl && subjectEl.value) {
        const selectedOpt = subjectEl.options[subjectEl.selectedIndex];
        const nextSection = sectionEl ? sectionEl.value : '';
        const subjSection = selectedOpt?.dataset.subjectSectionId || '';
        const allowed = selectedOpt?.dataset.allowedSections || 'all';
        const incompatibleSection = nextSection !== '' && subjSection !== '' && subjSection !== nextSection;
        const disallowedForTeacher = nextSection !== '' && allowed !== 'all' && !allowed.split(',').includes(nextSection);

        if (incompatibleSection || disallowedForTeacher) {
            subjectEl.value = '';
        }
    }

    form.submit();
}

function applyAbsentStateToRow(checkbox) {
    const studentId = checkbox.dataset.student;
    const marksInput = document.getElementById(`marks_${studentId}`);
    const row = document.getElementById(`row-${studentId}`);

    if (checkbox.checked) {
        marksInput.disabled = true;
        marksInput.value = '';
        row.classList.add('table-secondary');
        row.classList.remove('table-danger', 'table-success', 'table-warning');
    } else {
        marksInput.disabled = false;
        row.classList.remove('table-secondary');
        highlightRow(studentId, marksInput.value);
    }
}

function toggleAbsent(checkbox) {
    applyAbsentStateToRow(checkbox);
    updateMarksProgress();
    syncMarksActionButtons();
}

function highlightRow(studentId, value) {
    const row = document.getElementById(`row-${studentId}`);
    row.classList.remove('table-danger', 'table-success', 'table-warning');
    if (value === '' || value === null) return;
    const marks = parseFloat(value);
    if (Number.isNaN(marks)) return;
    if (marks < passMarks) {
        row.classList.add('table-danger');
    } else if (marks >= maxMarks * 0.75) {
        row.classList.add('table-success');
    } else {
        row.classList.add('table-warning');
    }
}

function updateMarksProgress() {
    const progressEl = document.getElementById('marksProgressText');
    if (!progressEl) return;

    const total = document.querySelectorAll('.marks-input').length;
    let entered = 0;
    let absent = 0;

    document.querySelectorAll('.absent-check').forEach(cb => {
        if (cb.checked) {
            absent++;
        } else {
            const marksInput = document.getElementById(`marks_${cb.dataset.student}`);
            if (marksInput && marksInput.value !== '') {
                entered++;
            }
        }
    });

    const pending = Math.max(0, total - entered - absent);
    progressEl.textContent = `${total} students · ${entered} entered · ${absent} absent · ${pending} remaining`;
}

function captureMarksSnapshot() {
    const snapshot = {};
    document.querySelectorAll('.absent-check').forEach(cb => {
        const studentId = cb.dataset.student;
        const marksInput = document.getElementById(`marks_${studentId}`);
        const remarksInput = document.getElementById(`remarks_${studentId}`);
        snapshot[studentId] = {
            marks: marksInput ? marksInput.value : '',
            isAbsent: cb.checked,
            remarks: remarksInput ? remarksInput.value : '',
        };
    });
    return snapshot;
}

function applyMarksSnapshot(snapshot) {
    if (!snapshot) return;
    Object.entries(snapshot).forEach(([studentId, state]) => {
        const cb = document.getElementById(`absent_${studentId}`);
        const marksInput = document.getElementById(`marks_${studentId}`);
        const remarksInput = document.getElementById(`remarks_${studentId}`);

        if (marksInput) {
            marksInput.value = state.isAbsent ? '' : (state.marks ?? '');
        }
        if (remarksInput) {
            remarksInput.value = state.remarks ?? '';
        }
        if (cb) {
            cb.checked = Boolean(state.isAbsent);
            applyAbsentStateToRow(cb);
        }
    });
    updateMarksProgress();
}

function snapshotsEqual(a, b) {
    if (!a || !b) return false;
    const keysA = Object.keys(a);
    const keysB = Object.keys(b);
    if (keysA.length !== keysB.length) return false;
    return keysA.every(id =>
        b[id] &&
        a[id].marks === b[id].marks &&
        a[id].isAbsent === b[id].isAbsent &&
        a[id].remarks === b[id].remarks
    );
}

function areAllStudentsAbsent() {
    const checks = Array.from(document.querySelectorAll('.absent-check'));
    return checks.length > 0 && checks.every(cb => cb.checked);
}

const initialMarksSnapshot = captureMarksSnapshot();
let bulkAbsentUndoState = null;

function syncMarksActionButtons() {
    const currentSnapshot = captureMarksSnapshot();
    hasUnsavedMarksChanges = !snapshotsEqual(currentSnapshot, initialMarksSnapshot);

    const undoBtn = document.getElementById('undoMarkAllAbsentBtn');
    const resetBtn = document.getElementById('resetMarksBtn');
    const bulkBtn = document.getElementById('markAllAbsentBtn');

    if (undoBtn) {
        if (bulkAbsentUndoState) {
            undoBtn.classList.remove('d-none');
            undoBtn.innerHTML = `<i class="icon-base ti tabler-arrow-back-up me-1"></i> ${bulkAbsentUndoState.actionLabel}`;
        } else {
            undoBtn.classList.add('d-none');
        }
    }

    if (resetBtn) {
        resetBtn.classList.toggle('d-none', !hasUnsavedMarksChanges);
    }

    if (bulkBtn) {
        const allAbsent = areAllStudentsAbsent();
        if (bulkAbsentUndoState && allAbsent) {
            bulkBtn.classList.add('d-none');
        } else if (allAbsent) {
            bulkBtn.classList.remove('d-none', 'btn-outline-warning');
            bulkBtn.classList.add('btn-outline-secondary');
            bulkBtn.dataset.mode = 'unmark';
            bulkBtn.innerHTML = '<i class="icon-base ti tabler-user-check me-1"></i> Unmark All Absent';
        } else {
            bulkBtn.classList.remove('d-none', 'btn-outline-secondary');
            bulkBtn.classList.add('btn-outline-warning');
            bulkBtn.dataset.mode = 'mark';
            bulkBtn.innerHTML = '<i class="icon-base ti tabler-user-off me-1"></i> Mark All Absent';
        }
    }
}

function setAllAbsent(isAbsent, confirmMessage, undoLabel) {
    if (!confirm(confirmMessage)) return;
    bulkAbsentUndoState = {
        snapshot: captureMarksSnapshot(),
        actionLabel: undoLabel,
    };
    document.querySelectorAll('.absent-check').forEach(cb => {
        cb.checked = isAbsent;
        applyAbsentStateToRow(cb);
    });
    updateMarksProgress();
    syncMarksActionButtons();
}

function handleBulkAbsentAction() {
    const bulkBtn = document.getElementById('markAllAbsentBtn');
    if (bulkBtn?.dataset.mode === 'unmark') {
        unmarkAllAbsent();
        return;
    }
    markAllAbsent();
}

function markAllAbsent() {
    setAllAbsent(true, 'Mark all students as absent?', 'Undo Mark All Absent');
}

function unmarkAllAbsent() {
    setAllAbsent(false, 'Unmark absent for all students?', 'Undo Unmark All');
}

function undoBulkAbsentAction() {
    if (!bulkAbsentUndoState) return;
    const snapshotToRestore = bulkAbsentUndoState.snapshot;
    bulkAbsentUndoState = null;
    applyMarksSnapshot(snapshotToRestore);
    syncMarksActionButtons();
}

function resetMarksForm() {
    if (!confirm('Reset all unsaved changes to the last saved state?')) return;
    bulkAbsentUndoState = null;
    applyMarksSnapshot(initialMarksSnapshot);
    syncMarksActionButtons();
}

document.querySelectorAll('#marksEntryForm input').forEach(input => {
    input.addEventListener('input', syncMarksActionButtons);
    input.addEventListener('change', syncMarksActionButtons);
});

document.getElementById('marksEntryForm')?.addEventListener('submit', () => {
    hasUnsavedMarksChanges = false;
    const btn = document.getElementById('saveMarksBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    }
});

// Highlight existing marks and show summary on load
document.querySelectorAll('.marks-input').forEach(input => {
    if (input.value !== '') {
        const studentId = input.id.replace('marks_', '');
        highlightRow(studentId, input.value);
    }
});
updateMarksProgress();
syncMarksActionButtons();
</script>
@endpush

@endsection