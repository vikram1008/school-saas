@extends('layouts.tenant')

@section('title', __('student.tc.create_title'))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #c2410c 0%, #ea580c 55%, #f97316 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-certificate" style="font-size:.85rem;"></i>
                        {{ __('student.tc.official_records') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('student.tc.create_title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">{{ __('student.tc.create_description') }}</p>
                </div>
                <a href="{{ route('tenant.students.tc.index') }}"
                   class="btn fw-semibold px-3"
                   style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-arrow-left me-1"></i> {{ __('student.tc.page_title') }}
                </a>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <h6 class="alert-heading mb-1"><i class="ti tabler-alert-circle me-1"></i> {{ __('student.tc.correct_errors') }}</h6>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Student Selector Card if not selected --}}
    @if(!$student)
    <div class="card mb-4 border-primary">
        <div class="card-header bg-label-primary">
            <h5 class="card-title mb-0 text-primary"><i class="ti tabler-user-search me-1"></i> {{ __('student.tc.step_select_student') }}</h5>
        </div>
        <div class="card-body pt-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">{{ __('student.tc.search_active_student') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input type="text" id="studentSearchInput" class="form-control"
                               placeholder="{{ __('student.tc.student_search_placeholder') }}">
                    </div>
                    <div id="studentSearchResults" class="list-group mt-2 position-absolute shadow" style="z-index: 1000; width: 60%; display: none;"></div>
                    <div class="form-text">{{ __('student.tc.search_help') }}</div>
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="card mb-4 bg-label-secondary">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar avatar-md">
                    <span class="avatar-initial rounded-circle bg-primary text-white">
                        {{ mb_strtoupper(mb_substr($student->localized_full_name, 0, 1)) }}
                    </span>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">{{ $student->localized_full_name }} ({{ __('student.tc.admission_no_value', ['number' => $student->admission_number]) }})</h6>
                    <small class="text-muted">
                        {{ __('student.common.class') }}: {{ $student->class?->name ?? 'N/A' }} {{ $student->section?->name ? ' - ' . $student->section->name : '' }} |
                        {{ __('student.tc.father_name') }}: {{ $student->familyDetail?->localized('father_name', 'N/A') ?? 'N/A' }}
                    </small>
                </div>
            </div>
            <a href="{{ route('tenant.students.tc.create') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ti tabler-refresh me-1"></i> {{ __('student.tc.change_student') }}
            </a>
        </div>
    </div>
    @if(! empty($pendingFeeBalance) && $pendingFeeBalance > 0)
        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" role="alert">
            <div>
                <i class="icon-base ti tabler-alert-triangle me-1"></i>
                {{ __('student.tc.outstanding_fee_notice', ['balance' => \App\Helpers\Helpers::formatCurrency($pendingFeeBalance)]) }}
            </div>
            @if(auth('tenant')->user()?->hasAnyPermission('can_view_fee_reports', 'can_collect_fees'))
                <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}" class="btn btn-sm btn-warning">
                    {{ __('student.tc.view_fee_ledger') }}
                </a>
            @endif
        </div>
    @endif
    @endif

    {{-- Main TC Generation Form --}}
    <form method="POST" action="{{ route('tenant.students.tc.store') }}" id="tcForm">
        @csrf
        <input type="hidden" name="student_profile_id" id="student_profile_id" value="{{ old('student_profile_id', $tcData['student_profile_id'] ?? '') }}">

        <div class="row g-4">
            {{-- Left Column: Certificate & Student Info --}}
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header border-bottom">
                        <h5 class="card-title mb-0">{{ __('student.tc.identity_details') }}</h5>
                    </div>
                    <div class="card-body pt-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.tc_number') }} <span class="text-danger">*</span></label>
                                <input type="text" name="tc_number" class="form-control" required
                                       value="{{ old('tc_number', $tcData['tc_number']) }}">
                                <div class="form-text">{{ __('student.tc.auto_number') }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.academic_session') }} <span class="text-danger">*</span></label>
                                <select name="academic_year_id" class="form-select" required>
                                    @foreach($academicYears as $year)
                                        <option value="{{ $year->id }}" {{ old('academic_year_id', $activeYear?->id) == $year->id ? 'selected' : '' }}>
                                            {{ $year->name }} {{ $year->is_active ? __('student.promotion.active') : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.admission_sr_no') }} <span class="text-danger">*</span></label>
                                <input type="text" name="admission_number" id="admission_number" class="form-control" required
                                       value="{{ old('admission_number', $tcData['admission_number'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.student_name_english') }} <span class="text-danger">*</span></label>
                                <input type="text" name="student_name" id="student_name" class="form-control" required
                                       value="{{ old('student_name', $tcData['student_name'] ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.student_name_hindi') }}</label>
                                <input type="text" name="student_name_hi" id="student_name_hi" class="form-control"
                                       value="{{ old('student_name_hi', $tcData['student_name_hi'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.father_name') }}</label>
                                <input type="text" name="father_name" id="father_name" class="form-control"
                                       value="{{ old('father_name', $tcData['father_name'] ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.mother_name') }}</label>
                                <input type="text" name="mother_name" id="mother_name" class="form-control"
                                       value="{{ old('mother_name', $tcData['mother_name'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.nationality') }}</label>
                                <input type="text" name="nationality" class="form-control"
                                       value="{{ old('nationality', $tcData['nationality']) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ __('student.tc.date_of_birth') }}</label>
                                <input type="date" name="dob" id="dob" class="form-control"
                                       value="{{ old('dob', $tcData['dob'] ?? '') }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">{{ __('student.tc.dob_words') }}</label>
                                <input type="text" name="dob_words" id="dob_words" class="form-control"
                                       placeholder="{{ __('student.placeholders.dob_words') }}"
                                       value="{{ old('dob_words', $tcData['dob_words'] ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.caste_category') }}</label>
                                <input type="text" name="caste_category" id="caste_category" class="form-control"
                                       value="{{ old('caste_category', $tcData['caste_category'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.date_first_admission') }}</label>
                                <input type="date" name="date_of_admission" id="date_of_admission" class="form-control"
                                       value="{{ old('date_of_admission', $tcData['date_of_admission'] ?? '') }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Academic & Examination Record --}}
                <div class="card mb-4">
                    <div class="card-header border-bottom">
                        <h5 class="card-title mb-0">{{ __('student.tc.academic_performance') }}</h5>
                    </div>
                    <div class="card-body pt-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.class_first_admitted') }}</label>
                                <input type="text" name="class_admitted" class="form-control"
                                       placeholder="{{ __('student.admin.select_class') }}"
                                       value="{{ old('class_admitted', $tcData['class_admitted'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.class_last_studied') }} <span class="text-danger">*</span></label>
                                <input type="text" name="class_left" id="class_left" class="form-control" required
                                       placeholder="{{ __('student.tc.class_last_studied_short') }}"
                                       value="{{ old('class_left', $tcData['class_left'] ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.exam_last_taken') }}</label>
                                <input type="text" name="exam_last_taken" class="form-control"
                                       placeholder="{{ __('student.tc.annual_exam_last_taken') }}"
                                       value="{{ old('exam_last_taken', $tcData['exam_last_taken'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.exam_result') }}</label>
                                <select name="exam_result" class="form-select">
                                    <option value="Passed" {{ old('exam_result') === 'Passed' ? 'selected' : '' }}>{{ __('student.actions.passed') }}</option>
                                    <option value="Detained" {{ old('exam_result') === 'Detained' ? 'selected' : '' }}>{{ __('student.tc.detained') }}</option>
                                    <option value="Appearing" {{ old('exam_result') === 'Appearing' ? 'selected' : '' }}>{{ __('student.tc.appearing') }}</option>
                                    <option value="N/A" {{ old('exam_result') === 'N/A' ? 'selected' : '' }}>{{ __('student.tc.not_applicable') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.detained_failed') }}</label>
                                <input type="text" name="whether_failed" class="form-control"
                                       placeholder="{{ __('student.tc.no_reason') }}"
                                       value="{{ old('whether_failed', $tcData['whether_failed'] ?? 'No') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.qualified_promotion') }}</label>
                                <input type="text" name="promoted_to_class" class="form-control"
                                       placeholder="{{ __('student.tc.qualified_higher_class') }}"
                                       value="{{ old('promoted_to_class', $tcData['promoted_to_class'] ?? '') }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ __('student.tc.subjects_studied') }}</label>
                                <textarea name="subjects_studied" id="subjects_studied" class="form-control" rows="2"
                                          placeholder="{{ __('student.tc.subjects_studied') }}">{{ old('subjects_studied', $tcData['subjects_studied']) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Attendance, Dues & Issue Meta --}}
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header border-bottom">
                        <h5 class="card-title mb-0">{{ __('student.tc.attendance_dues') }}</h5>
                    </div>
                    <div class="card-body pt-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('student.tc.dues_paid_through') }}</label>
                            <input type="text" name="fee_paid_up_to_month" class="form-control"
                                   placeholder="{{ __('student.tc.fees_paid_month') }}"
                                   value="{{ old('fee_paid_up_to_month', $tcData['fee_paid_up_to_month']) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('student.tc.concession_scholarship') }}</label>
                            <input type="text" name="concessions_details" class="form-control"
                                   placeholder="{{ __('student.promotion.none') }}"
                                   value="{{ old('concessions_details', $tcData['concessions_details'] ?? 'None') }}">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.total_working_days') }}</label>
                                <input type="number" name="working_days_total" id="working_days_total" class="form-control" min="0"
                                       value="{{ old('working_days_total', $tcData['working_days_total']) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">{{ __('student.tc.days_present') }}</label>
                                <input type="number" name="working_days_present" id="working_days_present" class="form-control" min="0"
                                       value="{{ old('working_days_present', $tcData['working_days_present']) }}">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">{{ __('student.tc.general_conduct') }} <span class="text-danger">*</span></label>
                            <select name="general_conduct" class="form-select" required>
                                <option value="Exemplary" {{ old('general_conduct', $tcData['general_conduct']) === 'Exemplary' ? 'selected' : '' }}>{{ __('student.tc.exemplary') }}</option>
                                <option value="Good" {{ old('general_conduct', $tcData['general_conduct']) === 'Good' ? 'selected' : '' }}>{{ __('student.tc.good') }}</option>
                                <option value="Satisfactory" {{ old('general_conduct', $tcData['general_conduct']) === 'Satisfactory' ? 'selected' : '' }}>{{ __('student.tc.satisfactory') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header border-bottom">
                        <h5 class="card-title mb-0">{{ __('student.tc.leaving_details') }}</h5>
                    </div>
                    <div class="card-body pt-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('student.tc.application_date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="application_date" class="form-control" required
                                   value="{{ old('application_date', $tcData['application_date']) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('student.tc.date_of_issue') }} <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" class="form-control" required
                                   value="{{ old('issue_date', $tcData['issue_date']) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('student.tc.reason_for_leaving_school') }} <span class="text-danger">*</span></label>
                            <input type="text" name="reason_for_leaving" class="form-control" required
                                   placeholder="{{ __('student.tc.reason_leaving') }}"
                                   value="{{ old('reason_for_leaving', $tcData['reason_for_leaving'] ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('student.tc.other_remarks') }}</label>
                            <textarea name="remarks" class="form-control" rows="2"
                                      placeholder="{{ __('student.tc.optional_remarks') }}">{{ old('remarks', $tcData['remarks'] ?? '') }}</textarea>
                        </div>

                        <hr class="my-3">

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="update_student_status" id="update_student_status" value="1" checked>
                            <label class="form-check-label fw-semibold" for="update_student_status">
                                {{ __('student.tc.mark_transferred') }}
                            </label>
                            <small class="text-muted d-block">{{ __('student.tc.transferred_help') }}</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="ti tabler-certificate me-1"></i> {{ __('student.tc.issue') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('studentSearchInput');
    const searchResults = document.getElementById('studentSearchResults');
    const noStudentsFoundText = @js(__('student.tc.no_students_found'));

    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();

            if (query.length < 2) {
                searchResults.style.display = 'none';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`{{ route('tenant.students.tc.search-students') }}?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        searchResults.innerHTML = '';
                        if (data.length === 0) {
                            const emptyMessage = document.createElement('div');
                            emptyMessage.className = 'list-group-item text-muted small';
                            emptyMessage.textContent = noStudentsFoundText;
                            searchResults.appendChild(emptyMessage);
                        } else {
                            data.forEach(item => {
                                const a = document.createElement('a');
                                a.href = `{{ route('tenant.students.tc.create') }}?student_id=${item.id}`;
                                a.className = 'list-group-item list-group-item-action small py-2';
                                a.innerHTML = `<i class="ti tabler-user me-1 text-primary"></i> ${item.text}`;
                                searchResults.appendChild(a);
                            });
                        }
                        searchResults.style.display = 'block';
                    });
            }, 300);
        });

        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
    }
});
</script>
@endpush
@endsection
