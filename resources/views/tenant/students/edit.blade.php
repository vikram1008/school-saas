@php
    use Illuminate\Support\Facades\Storage;
@endphp

@extends('layouts.tenant')

@section('title', __('student.admin.edit_title') . ' ' . $student->localized_full_name)

@section('vendor-style')
    @vite(['resources/assets/vendor/libs/bs-stepper/bs-stepper.scss'])
@endsection

@section('page-style')
    
@endsection

@section('vendor-script')
    @vite(['resources/assets/vendor/libs/bs-stepper/bs-stepper.js'])
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #f857a6 0%, #ff5858 55%, #ffac5a 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.students.show', $student) }}"
                       class="btn btn-icon rounded-circle flex-shrink-0"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3); color: #fff;">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <span style="display:inline-flex; align-items:center; background:rgba(255,255,255,.25); color:#fff; font-size:.72rem; font-weight:600; padding:.15rem .65rem; border-radius:50rem;">
                                {{ $student->class_section }}
                            </span>
                            <span style="display:inline-flex; align-items:center; background:rgba(255,255,255,.2); color:rgba(255,255,255,.9); font-size:.72rem; padding:.15rem .65rem; border-radius:50rem;">
                                {{ __('student.admin.admission_number') }}: {{ $student->admission_number }}
                            </span>
                        </div>
                        <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('student.admin.edit_title') }} — {{ $student->localized_full_name }}</h4>
                        <p class="mb-0" style="color:rgba(255,255,255,.85);">
                            {{ __('student.admin.edit_subtitle') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Server errors (only shown after failed server-side validation) --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            <strong>{{ __('student.admin.fix_errors') }}</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('tenant.students.update', $student) }}"
          method="POST"
          enctype="multipart/form-data"
          id="studentEditForm"
          novalidate>
        @csrf
        @method('PUT')

        <div class="bs-stepper vertical wizard-modern wizard-modern-vertical">

            {{-- Stepper Header --}}
            <div class="bs-stepper-header">
                @foreach([
                    ['step-office',   'tabler-clipboard-list', __('student.steps.office'),     __('student.steps.admission_class')],
                    ['step-personal', 'tabler-user',           __('student.steps.personal'),  __('student.steps.identity')],
                    ['step-family',   'tabler-users',          __('student.steps.family'),    __('student.steps.family_subtitle')],
                    ['step-address',  'tabler-map-pin',        __('student.steps.address'),   __('student.steps.address_subtitle')],
                    ['step-academic', 'tabler-school',         __('student.steps.academic'),  __('student.steps.academic_subtitle')],
                    ['step-bank',     'tabler-building-bank',  __('student.steps.bank'),      __('student.steps.bank_subtitle')],
                    ['step-documents','tabler-file',           __('student.steps.documents'), __('student.steps.documents_subtitle')],
                ] as $i => [$id, $icon, $title, $subtitle])
                    @if($i > 0) <div class="line"></div> @endif
                    <div class="step {{ $i === 0 ? 'active' : '' }}" data-target="#{{ $id }}">
                        <button type="button" class="step-trigger">
                            <span class="bs-stepper-circle">
                                <i class="icon-base ti {{ $icon }}"></i>
                            </span>
                            <span class="bs-stepper-label">
                                <span class="bs-stepper-title">{{ $title }}</span>
                                <span class="bs-stepper-subtitle">{{ $subtitle }}</span>
                            </span>
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="bs-stepper-content">

                {{-- STEP 1: Office Use --}}
                <div id="step-office" class="content dstepper-block active show">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.office_use') }}</h6>
                        <small class="text-muted">{{ __('student.admin.required_fields') }}</small>
                    </div>
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.admission_number') }} <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="admission_number"
                                   id="admission_number"
                                   class="form-control @error('admission_number') is-invalid @enderror"
                                   value="{{ old('admission_number', $student->admission_number) }}"
                                   required>
                            <div class="invalid-feedback">
                                @error('admission_number'){{ $message }}@else {{ __('student.validation.admission_number_required') }}@enderror
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.sr_number') }}</label>
                            <input type="text" name="sr_number" class="form-control"
                                   value="{{ old('sr_number', $student->sr_number) }}"
                                   placeholder="{{ __('student.placeholders.sr_number') }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.admission_date') }}</label>
                            <input type="text"
                                   name="admission_date"
                                   id="editAdmissionDate"
                                   class="form-control"
                                   placeholder="{{ __('student.placeholders.select_date') }}"
                                   value="{{ old('admission_date', $student->admission_date?->format('Y-m-d')) }}"
                                   autocomplete="off" readonly>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.academic_year') }}</label>
                            <input type="text" class="form-control bg-light"
                                   value="{{ $activeYear?->name ?? __('student.validation.no_active_year') }}" readonly>
                            <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.login_id') }}</label>
                            <input type="text" class="form-control bg-light font-monospace"
                                   value="{{ $student->user?->displayLoginId() ?? __('student.admin.login_not_generated') }}" readonly>
                            <div class="form-text">{{ __('student.admin.login_description') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.class') }}</label>
                            <select name="class_id" class="form-select" id="classSelect"
                                    onchange="loadSections(this.value)">
                                <option value="">— {{ __('student.admin.select_class') }} —</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}"
                                        {{ old('class_id', $student->class_id) == $class->id ? 'selected' : '' }}>
                                        {{ $class->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.section') }}</label>
                            <select name="section_id" class="form-select" id="sectionSelect">
                                <option value="">— {{ __('student.admin.select_section') }} —</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}"
                                        {{ old('section_id', $student->section_id) == $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="button" class="btn btn-primary btn-next" data-step="step-office">
                                {{ __('student.actions.next') }} <i class="icon-base ti tabler-arrow-right icon-xs ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- STEP 2: Personal --}}
                <div id="step-personal" class="content dstepper-block">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.personal_information') }}</h6>
                        <small class="text-muted">{{ __('student.admin.required_fields') }}</small>
                    </div>
                    <div class="row g-4">

                        {{-- Photo --}}
                        <div class="col-12 text-center">
                            <x-photo-crop-upload
                                name="photo"
                                :current-url="$student->photo ? Storage::url($student->photo) : null"
                                helper-text="{{ __('student.admin.photo_keep_hint') }}"
                                upload-label="{{ __('student.admin.upload_photo') }}"
                                change-label="{{ __('student.admin.change_photo') }}"
                            />
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.first_name') }} <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="first_name" id="first_name"
                                   class="form-control @error('first_name') is-invalid @enderror"
                                   value="{{ old('first_name', $student->first_name) }}"
                                   data-hindi-target="[name='first_name_hi']"
                                   required maxlength="100">
                            <div class="invalid-feedback">
                                @error('first_name'){{ $message }}@else {{ __('student.validation.first_name_required') }}@enderror
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.first_name_hi') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="first_name_hi" class="form-control"
                                   value="{{ old('first_name_hi', $student->first_name_hi) }}"
                                   placeholder="{{ __('student.placeholders.first_name_hindi') }}">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.last_name') }} <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="last_name" id="last_name"
                                   class="form-control @error('last_name') is-invalid @enderror"
                                   value="{{ old('last_name', $student->last_name) }}"
                                   data-hindi-target="[name='last_name_hi']"
                                   required maxlength="100">
                            <div class="invalid-feedback">
                                @error('last_name'){{ $message }}@else {{ __('student.validation.last_name_required') }}@enderror
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.last_name_hi') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="last_name_hi" class="form-control"
                                   value="{{ old('last_name_hi', $student->last_name_hi) }}"
                                   placeholder="{{ __('student.placeholders.last_name_hindi') }}">
                        </div>

                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.gender') }} <span class="text-danger">*</span>
                            </label>
                            <select name="gender" id="gender"
                                    class="form-select @error('gender') is-invalid @enderror"
                                    required>
                                <option value="">— {{ __('student.admin.select') }} —</option>
                                @foreach(['male' => __('student.admin.male'), 'female' => __('student.admin.female'), 'other' => __('student.admin.other')] as $val => $label)
                                    <option value="{{ $val }}"
                                        {{ old('gender', $student->gender) == $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">
                                @error('gender'){{ $message }}@else {{ __('student.validation.gender_required') }}@enderror
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.date_of_birth') }}</label>
                            <input type="text" name="date_of_birth" id="editStudentDob"
                                   class="form-control" placeholder="{{ __('student.placeholders.select_date') }}"
                                   value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}"
                                   autocomplete="off" readonly>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.blood_group') }}</label>
                            <select name="blood_group" class="form-select">
                                <option value="">— {{ __('student.admin.select') }} —</option>
                                @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)
                                    <option value="{{ $bg }}"
                                        {{ old('blood_group', $student->blood_group) == $bg ? 'selected' : '' }}>
                                        {{ $bg }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.dob_words_en') }}</label>
                            <input type="text" name="dob_in_words" class="form-control"
                                   value="{{ old('dob_in_words', $student->dob_in_words) }}"
                                   placeholder="{{ __('student.placeholders.dob_words') }}"
                                   data-hindi-target="[name='dob_in_words_hi']">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.dob_words_hi') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="dob_in_words_hi" class="form-control"
                                   value="{{ old('dob_in_words_hi', $student->dob_in_words_hi) }}"
                                   placeholder="{{ __('student.placeholders.dob_words_hindi') }}">
                        </div>

                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.aadhaar') }}</label>
                            <input type="text" name="aadhaar_number" class="form-control"
                                   value="{{ old('aadhaar_number', $student->aadhaar_number) }}"
                                   placeholder="{{ __('student.placeholders.aadhaar') }}" maxlength="12" inputmode="numeric">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.jan_aadhaar') }}</label>
                            <input type="text" name="jan_aadhaar_number" class="form-control"
                                   value="{{ old('jan_aadhaar_number', $student->jan_aadhaar_number) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.category') }}</label>
                            <select name="category" class="form-select">
                                <option value="">— {{ __('student.admin.select') }} —</option>
                                @foreach(['general'=>__('student.admin.general'),'sc'=>'SC','st'=>'ST','obc'=>'OBC','mbc'=>'MBC','ews'=>'EWS'] as $val => $label)
                                    <option value="{{ $val }}"
                                        {{ old('category', $student->category) == $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.identification_mark') }}</label>
                            <div class="row g-1">
                                <div class="col-6">
                                    <input type="text" name="identification_mark" class="form-control"
                                           value="{{ old('identification_mark', $student->identification_mark) }}"
                                           placeholder="{{ __('student.placeholders.identification_mark') }}"
                                           data-hindi-target="[name='identification_mark_hi']">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="identification_mark_hi" class="form-control"
                                           value="{{ old('identification_mark_hi', $student->identification_mark_hi) }}"
                                           placeholder="{{ __('student.placeholders.identification_mark_hindi') }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.cwsn') }}</label>
                            <input type="text" name="cwsn_type" class="form-control"
                                   value="{{ old('cwsn_type', $student->cwsn_type) }}"
                                   placeholder="{{ __('student.placeholders.disability') }}">
                        </div>

                        <div class="col-sm-3">
                            <label class="form-label fw-semibold d-block">{{ __('student.admin.minority') }}</label>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox"
                                       name="minority_status" value="1"
                                       {{ old('minority_status', $student->minority_status) ? 'checked' : '' }}>
                                <label class="form-check-label">{{ __('student.admin.yes') }}</label>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label fw-semibold d-block">{{ __('student.admin.bpl_status') }}</label>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox"
                                       name="bpl_status" value="1"
                                       {{ old('bpl_status', $student->bpl_status) ? 'checked' : '' }}>
                                <label class="form-check-label">{{ __('student.admin.yes') }}</label>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-1"><small class="fw-semibold text-muted">{{ __('student.admin.contact') }}</small></div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.mobile') }}</label>
                            <input type="text" name="phone" class="form-control"
                                   value="{{ old('phone', $student->phone) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.whatsapp') }}</label>
                            <input type="text" name="whatsapp" class="form-control"
                                   value="{{ old('whatsapp', $student->whatsapp) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.contact_email') }} <span class="text-muted small">({{ __('student.admin.optional') }})</span></label>
                            <input type="email" name="email" class="form-control"
                                   value="{{ old('email', $student->email) }}" placeholder="contact@email.com">
                        </div>

                        <div class="col-12 d-flex justify-content-between">
                            <button type="button" class="btn btn-label-secondary btn-prev">
                                <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> {{ __('student.actions.previous') }}
                            </button>
                            <button type="button" class="btn btn-primary btn-next" data-step="step-personal">
                                {{ __('student.actions.next') }} <i class="icon-base ti tabler-arrow-right icon-xs ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- STEP 3: Family --}}
                <div id="step-family" class="content dstepper-block">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.family_details') }}</h6>
                        <small class="text-muted">{{ __('student.admin.family_edit_hint') }}</small>
                    </div>
                    @php $family = $student->familyDetail; @endphp
                    <div class="row g-4">
                        <div class="col-12">
                            <p class="fw-semibold text-primary mb-2 border-bottom pb-1">
                                <i class="icon-base ti tabler-man me-1"></i> {{ __('student.admin.father_name') }}
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.father_name') }}</label>
                            <input type="text" name="father_name" class="form-control"
                                   value="{{ old('father_name', $family?->father_name) }}"
                                   placeholder="{{ __('student.placeholders.full_name') }}"
                                   data-hindi-target="[name='father_name_hi']">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.father_name') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="father_name_hi" class="form-control"
                                   value="{{ old('father_name_hi', $family?->father_name_hi) }}" placeholder="{{ __('student.placeholders.full_name') }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.occupation') }}</label>
                            <input type="text" name="father_occupation" class="form-control"
                                   value="{{ old('father_occupation', $family?->father_occupation) }}"
                                   placeholder="{{ __('student.placeholders.farmer') }}"
                                   data-hindi-target="[name='father_occupation_hi']">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.occupation') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="father_occupation_hi" class="form-control"
                                   value="{{ old('father_occupation_hi', $family?->father_occupation_hi) }}" placeholder="{{ __('student.placeholders.farmer') }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.annual_income') }}</label>
                            <input type="text" name="father_annual_income" class="form-control"
                                   value="{{ old('father_annual_income', $family?->father_annual_income) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.father_mobile') }}</label>
                            <input type="text" name="father_mobile" class="form-control"
                                   value="{{ old('father_mobile', $family?->father_mobile) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.father_aadhaar') }}</label>
                            <input type="text" name="father_aadhaar" class="form-control"
                                   value="{{ old('father_aadhaar', $family?->father_aadhaar) }}" maxlength="12">
                        </div>

                        <div class="col-12">
                            <p class="fw-semibold text-danger mb-2 border-bottom pb-1 mt-2">
                                <i class="icon-base ti tabler-woman me-1"></i> {{ __('student.admin.mother_name') }}
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.mother_name') }}</label>
                            <input type="text" name="mother_name" class="form-control"
                                   value="{{ old('mother_name', $family?->mother_name) }}"
                                   placeholder="{{ __('student.placeholders.full_name') }}"
                                   data-hindi-target="[name='mother_name_hi']">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.mother_name') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="mother_name_hi" class="form-control"
                                   value="{{ old('mother_name_hi', $family?->mother_name_hi) }}" placeholder="{{ __('student.placeholders.full_name') }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.occupation') }}</label>
                            <input type="text" name="mother_occupation" class="form-control"
                                   value="{{ old('mother_occupation', $family?->mother_occupation) }}"
                                   placeholder="{{ __('student.placeholders.homemaker') }}"
                                   data-hindi-target="[name='mother_occupation_hi']">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.occupation') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="mother_occupation_hi" class="form-control"
                                   value="{{ old('mother_occupation_hi', $family?->mother_occupation_hi) }}" placeholder="{{ __('student.placeholders.homemaker') }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.annual_income') }}</label>
                            <input type="text" name="mother_annual_income" class="form-control"
                                   value="{{ old('mother_annual_income', $family?->mother_annual_income) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.mother_mobile') }}</label>
                            <input type="text" name="mother_mobile" class="form-control"
                                   value="{{ old('mother_mobile', $family?->mother_mobile) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.mother_aadhaar') }}</label>
                            <input type="text" name="mother_aadhaar" class="form-control"
                                   value="{{ old('mother_aadhaar', $family?->mother_aadhaar) }}" maxlength="12">
                        </div>

                        <div class="col-12">
                            <p class="fw-semibold text-warning mb-2 border-bottom pb-1 mt-2">
                                <i class="icon-base ti tabler-user-heart me-1"></i>
                                {{ __('student.admin.guardian_name') }}
                                <small class="text-muted fw-normal">({{ __('student.admin.guardian_note') }})</small>
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.guardian_name') }}</label>
                            <input type="text" name="guardian_name" class="form-control"
                                   value="{{ old('guardian_name', $family?->guardian_name) }}"
                                   placeholder="{{ __('student.placeholders.full_name') }}"
                                   data-hindi-target="[name='guardian_name_hi']">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.guardian_name') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="guardian_name_hi" class="form-control"
                                   value="{{ old('guardian_name_hi', $family?->guardian_name_hi) }}" placeholder="{{ __('student.placeholders.full_name') }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.guardian_relationship') }}</label>
                            <input type="text" name="guardian_relationship" class="form-control"
                                   value="{{ old('guardian_relationship', $family?->guardian_relationship) }}"
                                   placeholder="{{ __('student.placeholders.relationship') }}"
                                   data-hindi-target="[name='guardian_relationship_hi']">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">
                                {{ __('student.admin.guardian_relationship') }} <span class="badge bg-label-warning">हि</span>
                            </label>
                            <input type="text" name="guardian_relationship_hi" class="form-control"
                                   value="{{ old('guardian_relationship_hi', $family?->guardian_relationship_hi) }}" placeholder="{{ __('student.placeholders.relationship_hindi') }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.guardian_mobile') }}</label>
                            <input type="text" name="guardian_mobile" class="form-control"
                                   value="{{ old('guardian_mobile', $family?->guardian_mobile) }}">
                        </div>

                        <div class="col-12 d-flex justify-content-between">
                            <button type="button" class="btn btn-label-secondary btn-prev">
                                <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> {{ __('student.actions.previous') }}
                            </button>
                            <button type="button" class="btn btn-primary btn-next" data-step="step-family">
                                {{ __('student.actions.next') }} <i class="icon-base ti tabler-arrow-right icon-xs ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- STEP 4: Address --}}
                <div id="step-address" class="content dstepper-block">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.address') }}</h6>
                        <small class="text-muted">{{ __('student.admin.address_hint') }}</small>
                    </div>
                    @php
                        $addr = $student->relationLoaded('address')
                            ? $student->getRelation('address')
                            : $student->address()->first();
                    @endphp
                    <div class="row g-4">
                        <div class="col-12">
                            <p class="fw-semibold text-primary mb-2 border-bottom pb-1">
                                {{ __('student.admin.permanent_address') }}
                            </p>
                        </div>
                        @foreach([
                            ['perm_house_no','perm_house_no_hi',__('student.address_fields.house_no')],
                            ['perm_street','perm_street_hi',__('student.address_fields.street')],
                            ['perm_village_city','perm_village_city_hi',__('student.address_fields.village_city')],
                            ['perm_tehsil','perm_tehsil_hi',__('student.address_fields.tehsil')],
                            ['perm_district','perm_district_hi',__('student.address_fields.district')],
                            ['perm_state','perm_state_hi',__('student.address_fields.state')],
                        ] as [$f,$fhi,$label])
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ $label }}</label>
                                <div class="row g-1">
                                    <div class="col-6">
                                        <input type="text" name="{{ $f }}"
                                               class="form-control form-control-sm"
                                               value="{{ old($f, $addr?->{$f}) }}"
                                               placeholder="{{ __('student.placeholders.enter_english') }}"
                                               data-hindi-target="[name='{{ $fhi }}']">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="{{ $fhi }}"
                                               class="form-control form-control-sm"
                                               value="{{ old($fhi, $addr?->{$fhi}) }}"
                                               placeholder="{{ __('student.placeholders.enter_hindi') }}">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <div class="col-sm-3">
                            <label class="form-label fw-semibold">{{ __('student.admin.pin_code') }}</label>
                            <input type="text" name="perm_pincode" class="form-control"
                                   value="{{ old('perm_pincode', $addr?->perm_pincode) }}"
                                   placeholder="{{ __('student.placeholders.pin_code') }}" maxlength="6" inputmode="numeric">
                        </div>

                        <div class="col-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-1">
                                <p class="fw-semibold text-primary mb-0">{{ __('student.admin.correspondence_address') }}</p>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox"
                                           name="same_as_permanent" id="sameAsPermanent" value="1"
                                           {{ old('same_as_permanent', $addr?->same_as_permanent ?? true) ? 'checked' : '' }}
                                           onchange="toggleCorrAddress(this)">
                                    <label class="form-check-label small" for="sameAsPermanent">
                                        {{ __('student.admin.same_as_permanent') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="corrAddressFields" class="col-12"
                             style="{{ old('same_as_permanent', $addr?->same_as_permanent ?? true) ? 'display:none' : '' }}">
                            <div class="row g-3">
                                @foreach([
                                    ['corr_house_no',__('student.address_fields.house_no')],
                                    ['corr_street',__('student.address_fields.street')],
                                    ['corr_village_city',__('student.address_fields.village_city')],
                                    ['corr_tehsil',__('student.address_fields.tehsil')],
                                    ['corr_district',__('student.address_fields.district')],
                                    ['corr_state',__('student.address_fields.state')],
                                    ['corr_pincode',__('student.admin.pin_code')],
                                ] as [$field,$label])
                                    <div class="col-sm-4">
                                        <label class="form-label fw-semibold small">{{ $label }}</label>
                                        <input type="text" name="{{ $field }}"
                                               class="form-control form-control-sm"
                                               value="{{ old($field, $addr?->{$field}) }}"
                                               placeholder="{{ __('student.placeholders.enter_value') }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-between">
                            <button type="button" class="btn btn-label-secondary btn-prev">
                                <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> {{ __('student.actions.previous') }}
                            </button>
                            <button type="button" class="btn btn-primary btn-next" data-step="step-address">
                                {{ __('student.actions.next') }} <i class="icon-base ti tabler-arrow-right icon-xs ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- STEP 5: Previous School --}}
                <div id="step-academic" class="content dstepper-block">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.previous_school') }}</h6>
                    </div>
                    @php $hist = $student->academicHistory; @endphp
                    <div class="row g-4">
                        <div class="col-sm-8">
                            <label class="form-label fw-semibold">{{ __('student.admin.previous_school_name') }}</label>
                            <input type="text" name="previous_school_name" class="form-control"
                                   value="{{ old('previous_school_name', $hist?->previous_school_name) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.school_type') }}</label>
                            <select name="previous_school_type" class="form-select">
                                <option value="">— {{ __('student.admin.select') }} —</option>
                                @foreach(['government'=>__('student.admin.government'),'private'=>__('student.admin.private'),'aided'=>__('student.admin.aided')] as $val=>$lbl)
                                    <option value="{{ $val }}"
                                        {{ old('previous_school_type', $hist?->previous_school_type) == $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.last_class') }}</label>
                            <input type="text" name="last_class_attended" class="form-control"
                                   value="{{ old('last_class_attended', $hist?->last_class_attended) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.result') }}</label>
                            <select name="last_result" class="form-select">
                                <option value="">— {{ __('student.admin.select') }} —</option>
                                @foreach(['pass'=>__('student.admin.pass'),'fail'=>__('student.admin.fail'),'promoted'=>__('student.admin.promoted'),'na'=>__('student.admin.not_applicable')] as $val=>$lbl)
                                    <option value="{{ $val }}"
                                        {{ old('last_result', $hist?->last_result) == $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.percentage_grade') }}</label>
                            <input type="text" name="percentage_grade" class="form-control"
                                   value="{{ old('percentage_grade', $hist?->percentage_grade) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.medium') }}</label>
                            <select name="medium_of_instruction" class="form-select">
                                <option value="">— {{ __('student.admin.select') }} —</option>
                                @foreach(['hindi'=>__('student.admin.hindi'),'english'=>__('student.admin.english'),'other'=>__('student.admin.other')] as $val=>$lbl)
                                    <option value="{{ $val }}"
                                        {{ old('medium_of_instruction', $hist?->medium_of_instruction) == $val ? 'selected' : '' }}>
                                        {{ $lbl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.tc_number') }}</label>
                            <input type="text" name="tc_number" class="form-control"
                                   value="{{ old('tc_number', $hist?->tc_number) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.tc_issue_date') }}</label>
                            <input type="text" name="tc_issue_date" id="editTcIssueDate"
                                   class="form-control" placeholder="{{ __('student.placeholders.select_date') }}"
                                   value="{{ old('tc_issue_date', $hist?->tc_issue_date?->format('Y-m-d')) }}"
                                   autocomplete="off" readonly>
                        </div>

                        <div class="col-12 d-flex justify-content-between">
                            <button type="button" class="btn btn-label-secondary btn-prev">
                                <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> {{ __('student.actions.previous') }}
                            </button>
                            <button type="button" class="btn btn-primary btn-next" data-step="step-academic">
                                {{ __('student.actions.next') }} <i class="icon-base ti tabler-arrow-right icon-xs ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- STEP 6: Bank --}}
                <div id="step-bank" class="content dstepper-block">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.bank_details') }}</h6>
                        <small class="text-muted">{{ __('student.admin.bank_notice') }}</small>
                    </div>
                    @php $bank = $student->bankDetail; @endphp
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.bank_name') }}</label>
                            <input type="text" name="bank_name" class="form-control"
                                   value="{{ old('bank_name', $bank?->bank_name) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.branch') }}</label>
                            <input type="text" name="bank_branch" class="form-control"
                                   value="{{ old('bank_branch', $bank?->bank_branch) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.account_number') }}</label>
                            <input type="text" name="account_number" class="form-control"
                                   value="{{ old('account_number', $bank?->account_number) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.ifsc_code') }}</label>
                            <input type="text" name="ifsc_code" id="ifscCode" class="form-control"
                                   value="{{ old('ifsc_code', $bank?->ifsc_code) }}"
                                   style="text-transform:uppercase">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('student.admin.account_holder') }}</label>
                            <select name="account_holder" class="form-select">
                                <option value="parent"  {{ old('account_holder', $bank?->account_holder) == 'parent'  ? 'selected' : '' }}>{{ __('student.admin.parent') }}</option>
                                <option value="student" {{ old('account_holder', $bank?->account_holder) == 'student' ? 'selected' : '' }}>{{ __('student.admin.student') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">{{ __('student.admin.account_holder_name') }}</label>
                            <input type="text" name="account_holder_name" class="form-control"
                                   value="{{ old('account_holder_name', $bank?->account_holder_name) }}">
                        </div>

                        <div class="col-12 d-flex justify-content-between">
                            <button type="button" class="btn btn-label-secondary btn-prev">
                                <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> {{ __('student.actions.previous') }}
                            </button>
                            <button type="button" class="btn btn-primary btn-next" data-step="step-bank">
                                {{ __('student.actions.next') }} <i class="icon-base ti tabler-arrow-right icon-xs ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- STEP 7: Documents --}}
                <div id="step-documents" class="content dstepper-block">
                    <div class="content-header mb-4">
                        <h6 class="mb-0">{{ __('student.admin.documents') }}</h6>
                        <small class="text-muted">{{ __('student.admin.edit_documents_hint') }}</small>
                    </div>
                    <div class="alert alert-info small mb-3">
                        <i class="icon-base ti tabler-info-circle me-1"></i>
                        {{ __('student.admin.replace_document_notice') }}
                    </div>
                    <div class="row g-3">
                        @foreach(\App\Models\StudentDocument::typeLabels() as $type => $label)
                            @php $existing = $student->documents->firstWhere('document_type', $type); @endphp
                            <div class="col-md-6">
                                <div class="border rounded p-3 {{ $existing ? 'border-success' : '' }}">
                                    <label class="form-label fw-semibold small mb-1 d-block">
                                        {{ $label }}
                                        @if($existing)
                                            <span class="badge bg-label-success ms-1">
                                                <i class="icon-base ti tabler-check"></i> {{ __('student.admin.uploaded') }}
                                            </span>
                                        @endif
                                    </label>
                                    @if($existing)
                                        <div class="mb-2 d-flex align-items-center gap-2">
                                            <span class="text-muted small">{{ $existing->original_name }}</span>
                                            <a href="{{ Storage::url($existing->file_path) }}"
                                               target="_blank" class="btn btn-xs btn-outline-primary">
                                                <i class="icon-base ti tabler-eye"></i>
                                            </a>
                                        </div>
                                    @endif
                                    <input type="file" name="documents[{{ $type }}]"
                                           class="form-control form-control-sm"
                                           accept=".pdf,.jpg,.jpeg,.png">
                                    @if($existing)
                                        <div class="form-text">{{ __('student.admin.replace_file') }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-label-secondary btn-prev">
                            <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> {{ __('student.actions.previous') }}
                        </button>
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="icon-base ti tabler-device-floppy me-2"></i>
                            {{ __('student.admin.update_student') }}
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Stepper ────────────────────────────────────────────────────────
    const stepper = new Stepper(document.querySelector('.bs-stepper'), {
        linear: false,
        animation: false
    });
    stepper.to(1);

    // ── Validation rules ───────────────────────────────────────────────
    // Only fields that are truly required per server-side validation.
    // Uses Bootstrap's is-invalid class + inline invalid-feedback div.
    // NO SweetAlert popups — inline errors are clear enough.
    const stepValidations = {
        'step-office': [
            { id: 'admission_number', msg: @json(__('student.validation.admission_number_required')) },
        ],
        'step-personal': [
            { id: 'first_name', msg: @json(__('student.validation.first_name_required')) },
            { id: 'last_name',  msg: @json(__('student.validation.last_name_required')) },
            { id: 'gender',     msg: @json(__('student.validation.gender_required')), isSelect: true },
        ],
    };

    // ── Validate a single step ─────────────────────────────────────────
    function validateStep(stepId) {
        const rules  = stepValidations[stepId] || [];
        let valid    = true;
        let firstBad = null;

        rules.forEach(rule => {
            const field = document.getElementById(rule.id);
            if (!field) return;

            const empty = field.tagName === 'SELECT'
                ? field.value === ''
                : field.value.trim() === '';

            if (empty) {
                field.classList.add('is-invalid');
                field.classList.remove('is-valid');
                // Update the invalid-feedback text
                const fb = field.parentElement.querySelector('.invalid-feedback');
                if (fb) fb.textContent = rule.msg;
                if (!firstBad) firstBad = field;
                valid = false;
            } else {
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');
            }
        });

        // Scroll first invalid field into view smoothly — no popup needed
        if (firstBad) {
            firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstBad.focus();
        }
        return valid;
    }

    // ── Live validation: clear error as user types ─────────────────────
    Object.values(stepValidations).flat().forEach(rule => {
        const field = document.getElementById(rule.id);
        if (!field) return;
        const evt = field.tagName === 'SELECT' ? 'change' : 'input';
        field.addEventListener(evt, function () {
            const empty = field.tagName === 'SELECT'
                ? this.value === '' : this.value.trim() === '';
            if (!empty) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                this.classList.remove('is-valid');
            }
        });
    });

    // ── Next buttons ───────────────────────────────────────────────────
    document.querySelectorAll('.btn-next').forEach(btn => {
        btn.addEventListener('click', function () {
            if (validateStep(this.dataset.step)) stepper.next();
        });
    });

    // ── Prev buttons ───────────────────────────────────────────────────
    document.querySelectorAll('.btn-prev').forEach(btn => {
        btn.addEventListener('click', () => stepper.previous());
    });

    // ── Submit: validate all required steps first ──────────────────────
    document.getElementById('studentEditForm').addEventListener('submit', function (e) {
        const stepOrder = ['step-office','step-personal','step-family','step-address','step-academic','step-bank','step-documents'];
        let firstFailedStep = null;
        let hasError = false;

        Object.entries(stepValidations).forEach(([stepId, rules]) => {
            rules.forEach(rule => {
                const field = document.getElementById(rule.id);
                if (!field) return;
                const empty = field.tagName === 'SELECT'
                    ? field.value === '' : field.value.trim() === '';
                if (empty) {
                    field.classList.add('is-invalid');
                    const fb = field.parentElement.querySelector('.invalid-feedback');
                    if (fb) fb.textContent = rule.msg;
                    hasError = true;
                    if (!firstFailedStep) firstFailedStep = stepId;
                }
            });
        });

        if (hasError) {
            e.preventDefault();
            // Jump to first step with error silently — inline errors explain everything
            if (firstFailedStep) {
                stepper.to(stepOrder.indexOf(firstFailedStep) + 1);
            }
            // Show a minimal toast — not a blocking modal
            Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true,
            }).fire({
                icon: 'warning',
                title: @json(__('student.validation.please_complete_required')),
            });
        }
    });

    // ── Utilities ──────────────────────────────────────────────────────

    const sectionsUrlTemplate = '{{ route('tenant.classes.get-sections', '__CLASS__', false) }}';

    window.loadSections = async function(classId) {
        const select = document.getElementById('sectionSelect');
        select.innerHTML = '<option value="">— ' + @json(__('student.admin.select_section')) + ' —</option>';
        if (!classId) return;
        const sections = await (await fetch(sectionsUrlTemplate.replace('__CLASS__', encodeURIComponent(classId)))).json();
        const currentSection = {{ $student->section_id ?? 'null' }};
        sections.forEach(s => {
            const opt = new Option(s.name, s.id);
            if (s.id === currentSection) opt.selected = true;
            select.add(opt);
        });
    };

    window.toggleCorrAddress = function(cb) {
        document.getElementById('corrAddressFields').style.display = cb.checked ? 'none' : 'block';
    };

    document.getElementById('ifscCode')?.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });

    // ── Flatpickr ──────────────────────────────────────────────────────
    flatpickr('#editAdmissionDate', {
        dateFormat:  'Y-m-d',
        altInput:    true,
        altFormat:   'd M Y',
        maxDate:     'today',
        allowInput:  false,
        defaultDate: '{{ old('admission_date', $student->admission_date?->format('Y-m-d')) }}' || null,
    });

    flatpickr('#editStudentDob', {
        dateFormat:  'Y-m-d',
        altInput:    true,
        altFormat:   'd M Y',
        maxDate:     'today',
        allowInput:  false,
        defaultDate: '{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}' || null,
    });

    flatpickr('#editTcIssueDate', {
        dateFormat:  'Y-m-d',
        altInput:    true,
        altFormat:   'd M Y',
        allowInput:  false,
        defaultDate: '{{ old('tc_issue_date', $student->academicHistory?->tc_issue_date?->format('Y-m-d')) }}' || null,
    });

    // ── On server error: jump to first failing step ────────────────────
    @if($errors->any())
        (function() {
            const stepOrder  = ['step-office','step-personal','step-family','step-address','step-academic','step-bank','step-documents'];
            const errMap     = {
                admission_number: 'step-office',
                photo:      'step-personal',
                first_name: 'step-personal',
                last_name:  'step-personal',
                gender:     'step-personal',
            };
            const errorKeys = @json(array_keys($errors->toArray()));
            for (const key of errorKeys) {
                if (errMap[key]) {
                    stepper.to(stepOrder.indexOf(errMap[key]) + 1);
                    break;
                }
            }
        })();
    @endif

});
</script>
@endpush

@endsection