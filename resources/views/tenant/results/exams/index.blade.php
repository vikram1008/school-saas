@extends('layouts.tenant')

@section('title', 'Exams')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #8b5cf6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-calendar-event" style="font-size:.85rem;"></i>
                        Examination System
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Exams / परीक्षाएं</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Manage exams, weightages, and publish results for {{ $activeYear?->name ?? 'current year' }}.</p>
                </div>
                @php
                    $examUser = auth('tenant')->user();
                @endphp
                <div class="d-flex gap-2 flex-wrap">
                    @if($examUser?->hasPermission('can_enter_marks'))
                    <a href="{{ route('tenant.results.marks.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-clipboard-check me-1"></i> Enter Marks
                    </a>
                    @endif
                    @if($examUser?->hasPermission('can_manage_exams'))
                    <button type="button" class="btn fw-semibold px-3"
                            style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);"
                            data-bs-toggle="modal" data-bs-target="#addExamModal">
                        <i class="icon-base ti tabler-plus me-1"></i> Add Exam
                    </button>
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

    {{-- Exam Cards --}}
    @if($exams->count() > 0)
        <div class="row g-4">
            @foreach($exams as $exam)
                @php
                    $typeColors = \App\Models\Exam::typeColors();
                    $color = $typeColors[$exam->exam_type] ?? 'secondary';
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge bg-label-{{ $color }} mb-1">
                                    {{ \App\Models\Exam::typeLabels()[$exam->exam_type] ?? '' }}
                                </span>
                                <h5 class="fw-bold mb-0">{{ $exam->name }}</h5>
                                @if($exam->name_hi)
                                    <p class="text-muted small mb-0">{{ $exam->name_hi }}</p>
                                @endif
                            </div>
                            <span class="badge bg-label-{{ $exam->is_published ? 'success' : 'secondary' }}">
                                {{ $exam->is_published ? 'Published' : 'Draft' }}
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row g-2 text-center mb-3">
                                <div class="col-6">
                                    <p class="text-muted small mb-1">Start Date</p>
                                    <p class="fw-semibold mb-0 small">
                                        {{ $exam->start_date?->format('d M Y') ?? '—' }}
                                    </p>
                                </div>
                                <div class="col-6">
                                    <p class="text-muted small mb-1">End Date</p>
                                    <p class="fw-semibold mb-0 small">
                                        {{ $exam->end_date?->format('d M Y') ?? '—' }}
                                    </p>
                                </div>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <a href="{{ route('tenant.results.exams.subjects', $exam) }}"
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="icon-base ti tabler-book me-1"></i>
                                    Subjects ({{ $exam->subjects_count }})
                                </a>
                                @if($examUser?->hasPermission('can_enter_marks'))
                                <a href="{{ route('tenant.results.marks.index', ['exam_id' => $exam->id]) }}"
                                   class="btn btn-outline-success btn-sm">
                                    <i class="icon-base ti tabler-pencil me-1"></i>
                                    Enter Marks
                                </a>
                                @endif
                                @if($examUser?->hasPermission('can_view_report_cards'))
                                <a href="{{ route('tenant.results.report-cards.index', ['exam_id' => $exam->id]) }}"
                                   class="btn btn-outline-info btn-sm">
                                    <i class="icon-base ti tabler-certificate me-1"></i>
                                    Report Cards
                                </a>
                                @endif
                                @if($examUser?->hasAnyPermission('can_view_exams', 'can_manage_exams', 'can_enter_marks', 'can_view_report_cards'))
                                <a href="{{ route('tenant.results.exams.export-marks', $exam) }}"
                                   class="btn btn-outline-secondary btn-sm">
                                    <i class="icon-base ti tabler-file-spreadsheet me-1"></i>
                                    Export Marks
                                </a>
                                @endif
                            </div>
                        </div>
                        @if($examUser?->hasPermission('can_manage_exams'))
                        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <form action="{{ route('tenant.results.exams.toggle-publish', $exam) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-xs btn-outline-{{ $exam->is_published ? 'warning' : 'success' }}">
                                    <i class="icon-base ti tabler-{{ $exam->is_published ? 'eye-off' : 'eye' }} me-1"></i>
                                    {{ $exam->is_published ? 'Unpublish' : 'Publish' }}
                                </button>
                            </form>
                            <div class="d-flex gap-1">
                                <button type="button"
                                        class="btn btn-xs btn-outline-secondary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editExamModal{{ $exam->id }}">
                                    <i class="icon-base ti tabler-edit me-1"></i> Edit
                                </button>
                                <form action="{{ route('tenant.results.exams.destroy', $exam) }}"
                                      method="POST"
                                      onsubmit="return confirm('Delete {{ $exam->name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger">
                                        <i class="icon-base ti tabler-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Edit Modal --}}
                <div class="modal fade" id="editExamModal{{ $exam->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('tenant.results.exams.update', $exam) }}"
                                  method="POST">
                                @csrf @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Exam</h5>
                                    <button type="button" class="btn-close"
                                            data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    @include('tenant.results.exams._form', ['exam' => $exam])
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary"
                                            data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="clipboard-list"
                    color="primary"
                    title="No exams created yet."
                >
                    @if($examUser?->hasPermission('can_manage_exams'))
                    <x-slot:action>
                        <x-button
                            variant="primary"
                            icon="plus"
                            class="rounded-pill"
                            data-bs-toggle="modal"
                            data-bs-target="#addExamModal"
                        >
                            Create First Exam
                        </x-button>
                    </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        </div>
    @endif
</div>

{{-- Add Exam Modal --}}
<div class="modal fade" id="addExamModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.results.exams.store') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                <div class="modal-header">
                    <h5 class="modal-title">Add Exam / परीक्षा जोड़ें</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('tenant.results.exams._form')
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-base ti tabler-plus me-1"></i> Create
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection


@push('scripts')
<script>
// Clear add modal on close + re-init hindi autofill on open
const addModal = document.getElementById('addExamModal');
addModal?.addEventListener('show.bs.modal', function() {
    this.querySelectorAll('input[type=text], input[type=date]').forEach(i => {
        if (!i.name.includes('_method')) i.value = '';
    });
    this.querySelector('[name=exam_type]').value = 'unit_test';
    this.querySelector('[name=is_published]').checked = false;
    if (window.initHindiAutofill) window.initHindiAutofill();
});

// Init exam date pickers inside modals
document.querySelectorAll('.modal').forEach(function(modal) {
    modal.addEventListener('shown.bs.modal', function() {
        var startInputs = this.querySelectorAll('.exam-start-date');
        var endInputs   = this.querySelectorAll('.exam-end-date');

        startInputs.forEach(function(el) {
            if (el._flatpickr) return;
            var endEl = el.closest('form').querySelector('.exam-end-date');
            var fp = flatpickr(el, {
                dateFormat:  'Y-m-d',
                altInput:    true,
                altFormat:   'd M Y',
                allowInput:  false,
                defaultDate: el.value || null,
                appendTo: modal, // Ensures calendar appears within modal
                onChange: function(selectedDates) {
                    if (endEl && endEl._flatpickr) {
                        endEl._flatpickr.set('minDate', selectedDates[0]);
                    }
                },
            });
        });

        endInputs.forEach(function(el) {
            if (el._flatpickr) return;
            flatpickr(el, {
                dateFormat:  'Y-m-d',
                altInput:    true,
                altFormat:   'd M Y',
                allowInput:  false,
                defaultDate: el.value || null,
                appendTo: modal, // Ensures calendar appears within modal
            });
        });
    });
});
</script>
@endpush