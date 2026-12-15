@extends('layouts.tenant')

@section('title', __('id_cards.settings.page_title'))

@section('page-style')
    @include('tenant.id-cards._card_styles')
    <style>
        .id-preview-stage {
            background: #f1f5f9;
            border: 1px dashed #cbd5e1;
            border-radius: 0.85rem;
            padding: 1.15rem;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow-x: auto;
            min-height: 290px;
        }
        .id-preview-stage .id-card-pair {
            flex-wrap: wrap;
            justify-content: center;
        }
    </style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.dashboard') }}">{{ __('id_cards.settings.breadcrumb_home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tenant.id-cards.index') }}">{{ __('id_cards.settings.breadcrumb_id_cards') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('id_cards.settings.breadcrumb_settings') }}</li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0">{{ __('id_cards.settings.title') }}</h4>
            <p class="text-muted small mb-0">{{ __('id_cards.settings.subtitle') }}</p>
        </div>
        <div class="d-flex gap-2">
            <form method="POST"
                  action="{{ route('tenant.id-cards.settings.reset') }}"
                  onsubmit="return confirm(@js(__('id_cards.settings.reset_confirm')))">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="ti tabler-restore me-1"></i> {{ __('id_cards.settings.reset_defaults') }}
                </button>
            </form>
            <a href="{{ route('tenant.id-cards.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ti tabler-arrow-left me-1"></i> {{ __('id_cards.settings.back_to_generator') }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="ti tabler-circle-check me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <strong>{{ __('id_cards.settings.fix_errors') }}</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Configuration Form --}}
        <div class="col-lg-7">
            <form method="POST" action="{{ route('tenant.id-cards.settings.update') }}" id="idCardSettingsForm">
                @csrf
                @method('PUT')

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti tabler-palette me-1 text-primary"></i> {{ __('id_cards.settings.layout_branding') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('id_cards.settings.accent_color') }}</label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="color" name="accent_color" id="accentColorPicker"
                                           class="form-control form-control-color"
                                           value="{{ old('accent_color', $cardSettings['accent_color']) }}"
                                           style="width: 48px; height: 38px; padding: 2px;">
                                    <input type="text" id="accentColorHex" class="form-control form-control-sm font-monospace"
                                           value="{{ old('accent_color', $cardSettings['accent_color']) }}" readonly style="max-width: 110px;">
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('id_cards.settings.orientation_preset') }}</label>
                                <select name="orientation" id="orientationSelect" class="form-select">
                                    <option value="portrait" {{ old('orientation', $cardSettings['orientation']) === 'portrait' ? 'selected' : '' }}>
                                        {{ __('id_cards.settings.portrait_cr80') }}
                                    </option>
                                    <option value="landscape" {{ old('orientation', $cardSettings['orientation']) === 'landscape' ? 'selected' : '' }}>
                                        {{ __('id_cards.settings.landscape_cr80') }}
                                    </option>
                                </select>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('id_cards.settings.student_card_header') }}</label>
                                <input type="text" name="card_title_student" id="cardTitleStudentInput" class="form-control"
                                       value="{{ old('card_title_student', $cardSettings['card_title_student']) }}" maxlength="60" required>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('id_cards.settings.staff_card_header') }}</label>
                                <input type="text" name="card_title_staff" id="cardTitleStaffInput" class="form-control"
                                       value="{{ old('card_title_staff', $cardSettings['card_title_staff']) }}" maxlength="60" required>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">{{ __('id_cards.settings.valid_thru_label') }}</label>
                                <input type="text" name="valid_thru" id="validThruInput" class="form-control"
                                       value="{{ old('valid_thru', $cardSettings['valid_thru']) }}"
                                       placeholder="{{ __('id_cards.settings.valid_thru_placeholder') }}">
                            </div>

                            <div class="col-sm-6 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="showBackSideToggle"
                                           name="show_back_side" value="1"
                                           {{ old('show_back_side', $cardSettings['show_back_side']) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="showBackSideToggle">
                                        {{ __('id_cards.settings.include_back_side') }}
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ __('id_cards.settings.back_instructions') }}</label>
                                <textarea name="back_instructions" id="backInstructionsInput" rows="3" class="form-control" maxlength="600">{{ old('back_instructions', $cardSettings['back_instructions']) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti tabler-list-check me-1 text-primary"></i> {{ __('id_cards.settings.visible_fields') }}</h5>
                    </div>
                    <div class="card-body">
                        @php
                            $fieldToggles = [
                                'show_logo' => __('id_cards.settings.fields.show_logo'),
                                'show_school_address' => __('id_cards.settings.fields.show_school_address'),
                                'show_affiliation' => __('id_cards.settings.fields.show_affiliation'),
                                'show_academic_year' => __('id_cards.settings.fields.show_academic_year'),
                                'show_photo' => __('id_cards.settings.fields.show_photo'),
                                'show_id_number' => __('id_cards.settings.fields.show_id_number'),
                                'show_sr_number' => __('id_cards.settings.fields.show_sr_number'),
                                'show_class_or_designation' => __('id_cards.settings.fields.show_class_or_designation'),
                                'show_blood_group' => __('id_cards.settings.fields.show_blood_group'),
                                'show_dob' => __('id_cards.settings.fields.show_dob'),
                                'show_parent_name' => __('id_cards.settings.fields.show_parent_name'),
                                'show_emergency_contact' => __('id_cards.settings.fields.show_emergency_contact'),
                                'show_address' => __('id_cards.settings.fields.show_address'),
                                'show_principal_signature' => __('id_cards.settings.fields.show_principal_signature'),
                                'show_barcode' => __('id_cards.settings.fields.show_barcode'),
                                'show_bilingual_name' => __('id_cards.settings.fields.show_bilingual_name'),
                            ];
                        @endphp
                        <div class="row g-3">
                            @foreach($fieldToggles as $key => $label)
                                <div class="col-sm-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input id-field-toggle" type="checkbox" role="switch"
                                               id="toggle_{{ $key }}" name="{{ $key }}" value="1"
                                               data-target-field="{{ $key }}"
                                               {{ old($key, $cardSettings[$key] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="toggle_{{ $key }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti tabler-device-floppy me-1"></i> {{ __('id_cards.settings.save_settings') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Live Preview --}}
        <div class="col-lg-5">
            <div class="card sticky-top" style="top: 84px;">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0"><i class="ti tabler-eye me-1 text-primary"></i> {{ __('id_cards.settings.preview_title') }}</h5>
                        <span class="badge bg-label-info" id="previewOrientationBadge">
                            {{ $cardSettings['orientation'] === 'landscape' ? __('id_cards.hero.landscape') : __('id_cards.hero.portrait') }}
                        </span>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Preview sample type">
                        <button type="button" class="btn btn-primary" id="previewSampleStudentBtn">{{ __('id_cards.settings.preview_student') }}</button>
                        <button type="button" class="btn btn-outline-primary" id="previewSampleStaffBtn">{{ __('id_cards.settings.preview_staff') }}</button>
                    </div>
                </div>
                <div class="card-body">
                    @php
                        $previewStudentCard = [
                            'kind' => 'student',
                            'card_title' => $cardSettings['card_title_student'],
                            'name' => 'Aarav Sharma',
                            'name_hi' => 'आरव शर्मा',
                            'photo_url' => null,
                            'initials' => 'AS',
                            'id_label' => __('id_cards.print.adm_no'),
                            'id_value' => 'ADM-2026-001',
                            'secondary_id_label' => __('id_cards.print.sr_no'),
                            'secondary_id_value' => 'SR-1042',
                            'role_label' => __('id_cards.table.class_section'),
                            'role_value' => 'Class 10 - A',
                            'department_label' => null,
                            'department_value' => null,
                            'academic_year' => $activeYear?->name ?? '2026-27',
                            'blood_group' => 'B+',
                            'dob' => '14 Aug 2011',
                            'parent_name' => 'Rajesh Sharma',
                            'emergency_contact' => '9876543210',
                            'address' => '42 Civil Lines, Jaipur, Rajasthan - 302006',
                            'barcode_value' => 'ADM-2026-001',
                            'barcode_svg' => $sampleBarcodeSvg,
                        ];

                        $previewStaffCard = [
                            'kind' => 'staff',
                            'card_title' => $cardSettings['card_title_staff'],
                            'name' => 'Kavita Nair',
                            'name_hi' => 'कविता नायर',
                            'photo_url' => null,
                            'initials' => 'KN',
                            'id_label' => __('id_cards.print.emp_id'),
                            'id_value' => 'EMP-2026-014',
                            'secondary_id_label' => __('id_cards.print.category'),
                            'secondary_id_value' => 'Teaching',
                            'role_label' => __('id_cards.print.designation'),
                            'role_value' => 'Senior Biology Teacher',
                            'department_label' => __('id_cards.print.dept'),
                            'department_value' => 'Science',
                            'academic_year' => $activeYear?->name ?? '2026-27',
                            'blood_group' => 'A+',
                            'dob' => '10 May 1988',
                            'parent_name' => null,
                            'emergency_contact' => '9810011223',
                            'address' => 'B-22 Vaishali Nagar, Jaipur, Rajasthan - 302021',
                            'barcode_value' => 'EMP-2026-014',
                            'barcode_svg' => $sampleStaffBarcodeSvg ?? $sampleBarcodeSvg,
                        ];
                    @endphp
                    <div class="id-preview-stage" id="idCardPreviewStage">
                        <div data-preview-variant="student-portrait" class="{{ $cardSettings['orientation'] === 'portrait' ? '' : 'd-none' }}">
                            @include('tenant.id-cards._card_pair', [
                                'card' => $previewStudentCard,
                                'cardSettings' => $cardSettings,
                                'orientation' => 'portrait',
                                'showBackSide' => $cardSettings['show_back_side'],
                                'previewMode' => true,
                                'sch' => $tenant,
                                'activeYear' => $activeYear,
                            ])
                        </div>
                        <div data-preview-variant="student-landscape" class="{{ $cardSettings['orientation'] === 'landscape' ? '' : 'd-none' }}">
                            @include('tenant.id-cards._card_pair', [
                                'card' => $previewStudentCard,
                                'cardSettings' => $cardSettings,
                                'orientation' => 'landscape',
                                'showBackSide' => $cardSettings['show_back_side'],
                                'previewMode' => true,
                                'sch' => $tenant,
                                'activeYear' => $activeYear,
                            ])
                        </div>
                        <div data-preview-variant="staff-portrait" class="d-none">
                            @include('tenant.id-cards._card_pair', [
                                'card' => $previewStaffCard,
                                'cardSettings' => $cardSettings,
                                'orientation' => 'portrait',
                                'showBackSide' => $cardSettings['show_back_side'],
                                'previewMode' => true,
                                'sch' => $tenant,
                                'activeYear' => $activeYear,
                            ])
                        </div>
                        <div data-preview-variant="staff-landscape" class="d-none">
                            @include('tenant.id-cards._card_pair', [
                                'card' => $previewStaffCard,
                                'cardSettings' => $cardSettings,
                                'orientation' => 'landscape',
                                'showBackSide' => $cardSettings['show_back_side'],
                                'previewMode' => true,
                                'sch' => $tenant,
                                'activeYear' => $activeYear,
                            ])
                        </div>
                    </div>
                    <p class="text-muted small mt-3 mb-0">
                        {{ __('id_cards.settings.preview_note') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const stage = document.getElementById('idCardPreviewStage');
    const picker = document.getElementById('accentColorPicker');
    const hexInput = document.getElementById('accentColorHex');
    const orientationSelect = document.getElementById('orientationSelect');
    const orientationBadge = document.getElementById('previewOrientationBadge');
    const showBackSideToggle = document.getElementById('showBackSideToggle');
    const titleStudentInput = document.getElementById('cardTitleStudentInput');
    const titleStaffInput = document.getElementById('cardTitleStaffInput');
    const validThruInput = document.getElementById('validThruInput');
    const backInstructionsInput = document.getElementById('backInstructionsInput');
    const studentBtn = document.getElementById('previewSampleStudentBtn');
    const staffBtn = document.getElementById('previewSampleStaffBtn');
    const fieldToggles = Array.from(document.querySelectorAll('.id-field-toggle'));

    let activeSampleKind = 'student';
    const orientationLabels = {
        portrait: @json(__('id_cards.hero.portrait')),
        landscape: @json(__('id_cards.hero.landscape')),
    };

    function applyAccentColor(color) {
        if (!color) {
            return;
        }
        document.documentElement.style.setProperty('--id-accent', color);
        document.documentElement.style.setProperty('--id-accent-dark', 'color-mix(in srgb, ' + color + ' 76%, #0f172a)');
        document.documentElement.style.setProperty('--id-accent-soft', 'color-mix(in srgb, ' + color + ' 10%, #ffffff)');
        document.documentElement.style.setProperty('--id-accent-border', 'color-mix(in srgb, ' + color + ' 28%, #ffffff)');
    }

    function syncPreview() {
        if (!stage) {
            return;
        }

        const orientation = orientationSelect ? orientationSelect.value : 'portrait';
        const targetKey = activeSampleKind + '-' + orientation;

        stage.querySelectorAll('[data-preview-variant]').forEach(function (el) {
            el.classList.toggle('d-none', el.getAttribute('data-preview-variant') !== targetKey);
        });

        if (orientationBadge) {
            orientationBadge.textContent = orientationLabels[orientation] || orientation;
        }

        const showBack = showBackSideToggle ? showBackSideToggle.checked : true;
        stage.querySelectorAll('[data-card-side="back"]').forEach(function (el) {
            el.classList.toggle('id-field-hidden', !showBack);
        });

        if (titleStudentInput) {
            const val = titleStudentInput.value.trim() || 'STUDENT IDENTITY CARD';
            stage.querySelectorAll('.id-ribbon-title[data-card-role="title_student"]').forEach(function (el) {
                el.textContent = val;
            });
        }

        if (titleStaffInput) {
            const val = titleStaffInput.value.trim() || 'STAFF IDENTITY CARD';
            stage.querySelectorAll('.id-ribbon-title[data-card-role="title_staff"]').forEach(function (el) {
                el.textContent = val;
            });
        }

        if (validThruInput) {
            const val = validThruInput.value.trim();
            stage.querySelectorAll('[data-card-role="valid_thru"]').forEach(function (el) {
                el.textContent = val !== '' ? val : (el.getAttribute('data-default-valid') || '');
            });
        }

        if (backInstructionsInput) {
            const val = backInstructionsInput.value.trim();
            stage.querySelectorAll('[data-card-role="instructions"]').forEach(function (el) {
                el.textContent = val;
            });
            stage.querySelectorAll('[data-card-role="instructions_panel"]').forEach(function (el) {
                el.classList.toggle('id-field-hidden', val === '');
            });
        }

        fieldToggles.forEach(function (toggle) {
            const field = toggle.getAttribute('data-target-field');
            if (!field) {
                return;
            }
            stage.querySelectorAll('[data-card-field="' + field + '"]').forEach(function (el) {
                el.classList.toggle('id-field-hidden', !toggle.checked);
            });
        });
    }

    if (picker && hexInput) {
        picker.addEventListener('input', function () {
            hexInput.value = picker.value;
            applyAccentColor(picker.value);
        });
    }

    if (orientationSelect) {
        orientationSelect.addEventListener('change', syncPreview);
    }
    if (showBackSideToggle) {
        showBackSideToggle.addEventListener('change', syncPreview);
    }
    if (titleStudentInput) {
        titleStudentInput.addEventListener('input', syncPreview);
    }
    if (titleStaffInput) {
        titleStaffInput.addEventListener('input', syncPreview);
    }
    if (validThruInput) {
        validThruInput.addEventListener('input', syncPreview);
    }
    if (backInstructionsInput) {
        backInstructionsInput.addEventListener('input', syncPreview);
    }
    fieldToggles.forEach(function (toggle) {
        toggle.addEventListener('change', syncPreview);
    });

    if (studentBtn && staffBtn) {
        studentBtn.addEventListener('click', function () {
            activeSampleKind = 'student';
            studentBtn.classList.add('btn-primary');
            studentBtn.classList.remove('btn-outline-primary');
            staffBtn.classList.add('btn-outline-primary');
            staffBtn.classList.remove('btn-primary');
            syncPreview();
        });
        staffBtn.addEventListener('click', function () {
            activeSampleKind = 'staff';
            staffBtn.classList.add('btn-primary');
            staffBtn.classList.remove('btn-outline-primary');
            studentBtn.classList.add('btn-outline-primary');
            studentBtn.classList.remove('btn-primary');
            syncPreview();
        });
    }

    if (picker) {
        applyAccentColor(picker.value);
    }
    syncPreview();
});
</script>
@endsection
