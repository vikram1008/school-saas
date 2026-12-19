@extends('layouts.tenant')

@section('title', __('student.portal.profile_title') . ' - ' . $student->localized_full_name)

@section('content')
@php
    use App\Models\StudentDocument;
    use App\Models\StudentFamilyDetail;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $studentAddress = $student->relationLoaded('address')
        ? $student->getRelation('address')
        : $student->address()->first();

    $legacyAddress = $student->getAttributes()['address'] ?? null;
    $hasLegacyAddress = filled($legacyAddress) || filled($student->city) || filled($student->state) || filled($student->pincode);

    $family = $student->familyDetail;
    $academicHistory = $student->academicHistory;
    $bank = $student->bankDetail;
    $subjects = $student->subjects;
    $documents = $student->documents ?? collect();
    $parents = $student->parents ?? collect();

    $verifiedDocsCount = $documents->where('is_verified', true)->count();
    $pendingDocsCount = $documents->where('is_verified', false)->count();

    $docTypeLabels = StudentDocument::typeLabels();
    $uploadedTypes = $documents->pluck('document_type')->unique()->all();
    $missingDocTypes = collect($docTypeLabels)
        ->reject(fn (string $label, string $type): bool => in_array($type, $uploadedTypes, true) || $type === 'other');

    $maskAadhaar = static function (?string $value): string {
        if (! $value) {
            return '—';
        }
        $clean = preg_replace('/\s+/', '', $value);

        return strlen($clean) >= 4 ? 'XXXX XXXX ' . substr($clean, -4) : $value;
    };

    $maskAccount = static function (?string $value): string {
        if (! $value) {
            return '—';
        }
        $clean = preg_replace('/\s+/', '', $value);

        return strlen($clean) > 4 ? str_repeat('•', max(4, strlen($clean) - 4)) . substr($clean, -4) : $clean;
    };

    $hasPreviousAcademic = $academicHistory && (
        filled($academicHistory->previous_school_name)
        || filled($academicHistory->last_class_attended)
        || filled($academicHistory->tc_number)
    );

    $hasSubjects = $subjects && collect(range(1, 5))->contains(fn (int $i): bool => filled($subjects->{"subject_{$i}"}));
    $hasBank = $bank && (filled($bank->account_number) || filled($bank->bank_name));

    $statusBadgeClass = match ($student->status) {
        'active' => 'bg-label-success',
        'inactive' => 'bg-label-secondary',
        'graduated' => 'bg-label-info',
        'transferred' => 'bg-label-warning',
        'dropped' => 'bg-label-danger',
        default => 'bg-label-secondary',
    };
@endphp

<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    <div class="row g-3 g-lg-4 align-items-start">

        {{-- SIDEBAR RAIL (shown below main tabs on mobile, left column on desktop) --}}
        <div class="col-lg-4 order-2 order-lg-1">
            <div class="stu-profile-sticky d-flex flex-column gap-3">

                {{-- Enrollment & Portal Account --}}
                <div class="card stu-card">
                    <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between gap-2">
                        <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                            <i class="icon-base ti tabler-id-badge-2 text-primary fs-5"></i>
                            <span>{{ __('student.admin.academic_account') }}</span>
                        </h6>
                        <span class="badge {{ $statusBadgeClass }} rounded-pill text-capitalize" style="font-size: 0.7rem;">
                            {{ __('student.statuses.' . ($student->status ?? 'active')) }}
                        </span>
                    </div>

                    <div class="card-body p-3 px-sm-4">
                        <div class="stu-kv-list">
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.common.admission_number') }}</span>
                                <span class="stu-kv-val font-monospace text-primary">{{ $student->admission_number ?? '—' }}</span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.sr_number') }}</span>
                                <span class="stu-kv-val font-monospace">{{ $student->sr_number ?: '—' }}</span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.class_section') }}</span>
                                <span class="stu-kv-val">{{ $student->class_section }}</span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.academic_year') }}</span>
                                <span class="stu-kv-val">{{ $student->academicYear?->name ?? $activeYear?->name ?? '—' }}</span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.admission_date') }}</span>
                                <span class="stu-kv-val">
                                    {{ $student->admission_date?->format('d M Y') ?? ($student->admission_year ?? '—') }}
                                </span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.login_id') }}</span>
                                <span class="stu-kv-val font-monospace small">
                                    {{ $student->user?->displayLoginId() ?? auth('tenant')->user()?->displayLoginId() ?? '—' }}
                                </span>
                            </div>
                            @if($student->user)
                                <div class="stu-kv-row">
                                    <span class="stu-kv-key">{{ __('student.admin.portal_access') }}</span>
                                    <span class="stu-kv-val">
                                        <span class="badge {{ $student->user->is_active ? 'bg-label-success' : 'bg-label-danger' }} rounded-pill" style="font-size: 0.68rem;">
                                            {{ $student->user->is_active ? __('student.statuses.active') : __('student.statuses.inactive') }}
                                        </span>
                                    </span>
                                </div>
                            @endif
                        </div>

                        <div class="mt-3 pt-3 border-top">
                            <a href="{{ route('tenant.account.password.edit') }}"
                               class="btn btn-sm btn-outline-primary rounded-pill w-100 d-inline-flex align-items-center justify-content-center gap-1">
                                <i class="icon-base ti tabler-key"></i>
                                <span>{{ __('student.actions.change_password') }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Contact Details --}}
                <div class="card stu-card">
                    <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4">
                        <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                            <i class="icon-base ti tabler-address-book text-primary fs-5"></i>
                            <span>{{ __('student.admin.contact') }}</span>
                        </h6>
                    </div>
                    <div class="card-body p-3 px-sm-4">
                        <div class="stu-kv-list">
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.mobile') }}</span>
                                <span class="stu-kv-val font-monospace">
                                    @if($student->phone)
                                        <a href="tel:{{ $student->phone }}" class="text-heading text-decoration-none">{{ $student->phone }}</a>
                                    @else
                                        <span class="text-muted fw-normal">—</span>
                                    @endif
                                </span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.whatsapp') }}</span>
                                <span class="stu-kv-val font-monospace">
                                    {{ $student->whatsapp ?: '—' }}
                                </span>
                            </div>
                            <div class="stu-kv-row">
                                <span class="stu-kv-key">{{ __('student.admin.contact_email') }}</span>
                                <span class="stu-kv-val small">
                                    @if($student->email)
                                        <a href="mailto:{{ $student->email }}" class="text-heading text-decoration-none">{{ $student->email }}</a>
                                    @else
                                        <span class="text-muted fw-normal">—</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Record Correction Help --}}
                <div class="card stu-card">
                    <div class="card-body p-3 px-sm-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="icon-base ti tabler-info-circle text-info fs-5 mt-1 flex-shrink-0"></i>
                            <div class="small">
                                <div class="fw-semibold text-heading mb-1">{{ __('student.profile.need_correction') }}</div>
                                <p class="text-muted mb-0" style="line-height: 1.5;">
                                    {{ __('student.profile.correction_help') }}
                                </p>
                                @if(tenant('phone') || tenant('email'))
                                    <div class="d-flex flex-wrap gap-3 mt-2">
                                        @if(tenant('phone'))
                                            <a href="tel:{{ tenant('phone') }}" class="fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                                <i class="icon-base ti tabler-phone"></i>
                                                <span>{{ tenant('phone') }}</span>
                                            </a>
                                        @endif
                                        @if(tenant('email'))
                                            <a href="mailto:{{ tenant('email') }}" class="fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                                <i class="icon-base ti tabler-mail"></i>
                                                <span>{{ tenant('email') }}</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- MAIN COLUMN: Section Tabs & Profile Details (shown first on mobile) --}}
        <div class="col-lg-8 order-1 order-lg-2">

            {{-- Section Navigation Tabs --}}
            <div class="stu-subnav-card mb-3 mb-lg-4">
                <ul class="nav nav-pills stu-subnav border-0" id="studentProfileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="stu-subnav-link active"
                                id="profile-tab-personal"
                                data-bs-toggle="pill"
                                data-bs-target="#profile-pane-personal"
                                data-hash="#personal"
                                type="button"
                                role="tab"
                                aria-controls="profile-pane-personal"
                                aria-selected="true">
                            <i class="icon-base ti tabler-user fs-5"></i>
                            <span>{{ __('student.profile.personal_address') }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="stu-subnav-link"
                                id="profile-tab-family"
                                data-bs-toggle="pill"
                                data-bs-target="#profile-pane-family"
                                data-hash="#family"
                                type="button"
                                role="tab"
                                aria-controls="profile-pane-family"
                                aria-selected="false">
                            <i class="icon-base ti tabler-users-group fs-5"></i>
                            <span>{{ __('student.admin.family_details') }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="stu-subnav-link"
                                id="profile-tab-documents"
                                data-bs-toggle="pill"
                                data-bs-target="#profile-pane-documents"
                                data-hash="#documents"
                                type="button"
                                role="tab"
                                aria-controls="profile-pane-documents"
                                aria-selected="false">
                            <i class="icon-base ti tabler-file-text fs-5"></i>
                            <span>{{ __('student.admin.documents') }}</span>
                            <span class="stu-count-pill">{{ $documents->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="stu-subnav-link"
                                id="profile-tab-academics"
                                data-bs-toggle="pill"
                                data-bs-target="#profile-pane-academics"
                                data-hash="#academics"
                                type="button"
                                role="tab"
                                aria-controls="profile-pane-academics"
                                aria-selected="false">
                            <i class="icon-base ti tabler-school fs-5"></i>
                            <span>{{ __('student.profile.academics_bank') }}</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content p-0" id="studentProfileTabContent">

                {{-- ── TAB 1: PERSONAL & ADDRESS ─────────────────────────────────── --}}
                <div class="tab-pane fade show active" id="profile-pane-personal" role="tabpanel" aria-labelledby="profile-tab-personal">

                    {{-- Personal Details Card --}}
                    <div class="card stu-card mb-3 mb-lg-4">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-user text-primary fs-5"></i>
                                <span>{{ __('student.admin.personal_information') }}</span>
                            </h6>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            <div class="row g-3">
                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.first_name') }}</div>
                                    <div class="stu-field-value">
                                        {{ $student->localized('first_name') }}
                                        @if(! \App\Support\LocaleManager::usesHindiColumns() && $student->first_name_hi)
                                            <div class="text-muted fw-normal small">{{ $student->first_name_hi }}</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.last_name') }}</div>
                                    <div class="stu-field-value">
                                        {{ $student->localized('last_name') ?: '—' }}
                                        @if(! \App\Support\LocaleManager::usesHindiColumns() && $student->last_name_hi)
                                            <div class="text-muted fw-normal small">{{ $student->last_name_hi }}</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.date_of_birth') }}</div>
                                    <div class="stu-field-value">
                                        {{ $student->date_of_birth?->format('d M Y') ?? '—' }}
                                        @if($student->date_of_birth)
                                            <span class="text-muted fw-normal small">({{ $student->date_of_birth->age }} yrs)</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.gender') }}</div>
                                    <div class="stu-field-value">{{ $student->gender ? __('student.admin.' . $student->gender) : '—' }}</div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.blood_group') }}</div>
                                    <div class="stu-field-value">
                                        @if($student->blood_group)
                                            <span class="badge bg-label-danger rounded-pill">{{ $student->blood_group }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.category') }}</div>
                                    <div class="stu-field-value">
                                        @if($student->category)
                                            <span class="badge bg-label-secondary text-uppercase">{{ $student->category === 'general' ? __('student.admin.general') : $student->category }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.aadhaar') }}</div>
                                    <div class="stu-field-value font-monospace">{{ $maskAadhaar($student->aadhaar_number) }}</div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.jan_aadhaar') }}</div>
                                    <div class="stu-field-value font-monospace">{{ $student->jan_aadhaar_number ?: '—' }}</div>
                                </div>

                                <div class="col-12 col-md-4">
                                    <div class="stu-field-label">{{ __('student.admin.special_categories') }}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if($student->minority_status)
                                            <span class="badge bg-label-info rounded-pill">{{ __('student.admin.minority') }}</span>
                                        @endif
                                        @if($student->bpl_status)
                                            <span class="badge bg-label-warning rounded-pill">{{ __('student.admin.bpl_status') }} / EWS</span>
                                        @endif
                                        @if($student->cwsn_type)
                                            <span class="badge bg-label-danger rounded-pill">{{ __('student.admin.cwsn') }}: {{ $student->cwsn_type }}</span>
                                        @endif
                                        @if(! $student->minority_status && ! $student->bpl_status && ! $student->cwsn_type)
                                            <span class="stu-field-value text-muted fw-normal">{{ __('student.admin.none') }}</span>
                                        @endif
                                    </div>
                                </div>

                                @if($student->localized('identification_mark'))
                                    <div class="col-12 col-md-6">
                                        <div class="stu-field-label">{{ __('student.admin.identification_mark') }}</div>
                                        <div class="stu-field-value">
                                            {{ $student->localized('identification_mark') }}
                                            @if(! \App\Support\LocaleManager::usesHindiColumns() && $student->identification_mark_hi)
                                                <div class="text-muted fw-normal small">{{ $student->identification_mark_hi }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if($student->localized('dob_in_words'))
                                    <div class="col-12 col-md-6">
                                        <div class="stu-field-label">{{ __('student.admin.dob_words_en') }}</div>
                                        <div class="stu-field-value">
                                            {{ $student->localized('dob_in_words') }}
                                            @if(! \App\Support\LocaleManager::usesHindiColumns() && $student->dob_in_words_hi)
                                                <div class="text-muted fw-normal small">{{ $student->dob_in_words_hi }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Residential Address Card --}}
                    <div class="card stu-card">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-map-pin text-warning fs-5"></i>
                                <span>{{ __('student.profile.residential_address') }}</span>
                            </h6>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            @if($studentAddress)
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="stu-field-label d-flex align-items-center gap-1 mb-2">
                                            <i class="icon-base ti tabler-home text-primary"></i>
                                            <span>{{ __('student.admin.permanent_address') }}</span>
                                        </div>
                                        @php
                                            $permLine1 = trim(($studentAddress->localized('perm_house_no') ?? '') . ' ' . ($studentAddress->localized('perm_street') ?? ''));
                                            $permLine2 = collect([$studentAddress->localized('perm_village_city'), $studentAddress->localized('perm_tehsil')])->filter()->implode(', ');
                                            $permLine3 = collect([$studentAddress->localized('perm_district'), $studentAddress->localized('perm_state')])->filter()->implode(', ');
                                        @endphp
                                        <p class="stu-field-value mb-1">
                                            {{ $permLine1 !== '' ? $permLine1 : '—' }}
                                        </p>
                                        @if($permLine2 !== '')
                                            <p class="text-muted small mb-1">{{ $permLine2 }}</p>
                                        @endif
                                        @if($permLine3 !== '' || $studentAddress->perm_pincode)
                                            <p class="text-muted small mb-0">
                                                {{ $permLine3 }}
                                                @if($studentAddress->perm_pincode)
                                                    <strong class="text-heading">{{ $permLine3 !== '' ? ' - ' : '' }}{{ $studentAddress->perm_pincode }}</strong>
                                                @endif
                                            </p>
                                        @endif
                                        @if(! \App\Support\LocaleManager::usesHindiColumns() && ($studentAddress->perm_village_city_hi || $studentAddress->perm_street_hi))
                                            <p class="text-muted small mt-2 mb-0">
                                                हिं: {{ trim(($studentAddress->perm_house_no_hi ?? '') . ' ' . ($studentAddress->perm_street_hi ?? '') . ' ' . ($studentAddress->perm_village_city_hi ?? '')) }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="col-md-6">
                                        <div class="stu-field-label d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <i class="icon-base ti tabler-mail-fast text-info"></i>
                                                <span>{{ __('student.admin.correspondence_address') }}</span>
                                            </span>
                                            @if($studentAddress->same_as_permanent)
                                                <span class="badge bg-label-info rounded-pill text-capitalize" style="font-size: 0.66rem;">{{ __('student.admin.same_as_permanent') }}</span>
                                            @endif
                                        </div>
                                        @if($studentAddress->same_as_permanent)
                                            <p class="stu-field-value mb-1">
                                                {{ $permLine1 !== '' ? $permLine1 : '—' }}
                                            </p>
                                            @if($permLine2 !== '')
                                                <p class="text-muted small mb-1">{{ $permLine2 }}</p>
                                            @endif
                                            @if($permLine3 !== '' || $studentAddress->perm_pincode)
                                                <p class="text-muted small mb-0">
                                                    {{ $permLine3 }}
                                                    @if($studentAddress->perm_pincode)
                                                        <strong class="text-heading">{{ $permLine3 !== '' ? ' - ' : '' }}{{ $studentAddress->perm_pincode }}</strong>
                                                    @endif
                                                </p>
                                            @endif
                                        @else
                                            @php
                                                $corrLine1 = trim(($studentAddress->localized('corr_house_no') ?? '') . ' ' . ($studentAddress->localized('corr_street') ?? ''));
                                                $corrLine2 = collect([$studentAddress->localized('corr_village_city'), $studentAddress->localized('corr_tehsil')])->filter()->implode(', ');
                                                $corrLine3 = collect([$studentAddress->localized('corr_district'), $studentAddress->localized('corr_state')])->filter()->implode(', ');
                                            @endphp
                                            <p class="stu-field-value mb-1">
                                                {{ $corrLine1 !== '' ? $corrLine1 : '—' }}
                                            </p>
                                            @if($corrLine2 !== '')
                                                <p class="text-muted small mb-1">{{ $corrLine2 }}</p>
                                            @endif
                                            @if($corrLine3 !== '' || $studentAddress->corr_pincode)
                                                <p class="text-muted small mb-0">
                                                    {{ $corrLine3 }}
                                                    @if($studentAddress->corr_pincode)
                                                        <strong class="text-heading">{{ $corrLine3 !== '' ? ' - ' : '' }}{{ $studentAddress->corr_pincode }}</strong>
                                                    @endif
                                                </p>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @elseif($hasLegacyAddress)
                                <div>
                                    <div class="stu-field-label">{{ __('student.admin.address') }}</div>
                                    <div class="stu-field-value">{{ $legacyAddress ?: '—' }}</div>
                                    @php
                                        $cityState = collect([$student->city, $student->state])->filter()->implode(', ');
                                    @endphp
                                    @if($cityState !== '' || $student->pincode)
                                        <div class="text-muted small mt-1">
                                            {{ $cityState }}
                                            @if($student->pincode)
                                                {{ $cityState !== '' ? ' - ' : '' }}{{ $student->pincode }}
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @else
                                <x-empty-state
                                    icon="map-pin-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_address')"
                                />
                            @endif
                        </div>
                    </div>

                </div>

                {{-- ── TAB 2: FAMILY & GUARDIANS ─────────────────────────────────── --}}
                <div class="tab-pane fade" id="profile-pane-family" role="tabpanel" aria-labelledby="profile-tab-family">

                    <div class="card stu-card mb-3 mb-lg-4">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-users-group text-success fs-5"></i>
                                <span>{{ __('student.admin.family_details') }}</span>
                            </h6>
                        </div>

                        <div class="card-body p-3 p-sm-4">
                            @if($family)
                                {{-- Father --}}
                                <div class="stu-family-block">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="badge bg-label-primary rounded-pill px-2.5 py-1">{{ __('student.admin.father_name') }}</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.name') }}</div>
                                            <div class="stu-field-value">
                                                {{ $family->localized('father_name') ?: '—' }}
                                                @if(! \App\Support\LocaleManager::usesHindiColumns() && $family->father_name_hi)
                                                    <div class="text-muted fw-normal small">{{ $family->father_name_hi }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.occupation') }}</div>
                                            <div class="stu-field-value">
                                                {{ $family->localized('father_occupation') ?: '—' }}
                                                @if(! \App\Support\LocaleManager::usesHindiColumns() && $family->father_occupation_hi)
                                                    <div class="text-muted fw-normal small">{{ $family->father_occupation_hi }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.mobile') }}</div>
                                            <div class="stu-field-value font-monospace">
                                                @if($family->father_mobile)
                                                    <a href="tel:{{ $family->father_mobile }}" class="text-heading text-decoration-none">{{ $family->father_mobile }}</a>
                                                @else
                                                    —
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.annual_income') }}</div>
                                            <div class="stu-field-value">
                                                {{ StudentFamilyDetail::formatAnnualIncome($family->father_annual_income) }}
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.father_aadhaar') }}</div>
                                            <div class="stu-field-value font-monospace">{{ $maskAadhaar($family->father_aadhaar) }}</div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Mother --}}
                                <div class="stu-family-block">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="badge bg-label-danger rounded-pill px-2.5 py-1">{{ __('student.admin.mother_name') }}</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.name') }}</div>
                                            <div class="stu-field-value">
                                                {{ $family->localized('mother_name') ?: '—' }}
                                                @if(! \App\Support\LocaleManager::usesHindiColumns() && $family->mother_name_hi)
                                                    <div class="text-muted fw-normal small">{{ $family->mother_name_hi }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.occupation') }}</div>
                                            <div class="stu-field-value">
                                                {{ $family->localized('mother_occupation') ?: '—' }}
                                                @if(! \App\Support\LocaleManager::usesHindiColumns() && $family->mother_occupation_hi)
                                                    <div class="text-muted fw-normal small">{{ $family->mother_occupation_hi }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.mobile') }}</div>
                                            <div class="stu-field-value font-monospace">
                                                @if($family->mother_mobile)
                                                    <a href="tel:{{ $family->mother_mobile }}" class="text-heading text-decoration-none">{{ $family->mother_mobile }}</a>
                                                @else
                                                    —
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.annual_income') }}</div>
                                            <div class="stu-field-value">
                                                {{ StudentFamilyDetail::formatAnnualIncome($family->mother_annual_income) }}
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.admin.mother_aadhaar') }}</div>
                                            <div class="stu-field-value font-monospace">{{ $maskAadhaar($family->mother_aadhaar) }}</div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Guardian --}}
                                @if($family->localized('guardian_name') || $family->guardian_mobile)
                                    <div class="stu-family-block">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="badge bg-label-info rounded-pill px-2.5 py-1">{{ __('student.admin.guardian_name') }}</span>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-6 col-md-4">
                                                <div class="stu-field-label">{{ __('student.admin.name') }}</div>
                                                <div class="stu-field-value">
                                                    {{ $family->localized('guardian_name') ?: '—' }}
                                                    @if(! \App\Support\LocaleManager::usesHindiColumns() && $family->guardian_name_hi)
                                                        <div class="text-muted fw-normal small">{{ $family->guardian_name_hi }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <div class="stu-field-label">{{ __('student.admin.guardian_relationship') }}</div>
                                                <div class="stu-field-value">
                                                    {{ $family->localized('guardian_relationship') ?: '—' }}
                                                    @if(! \App\Support\LocaleManager::usesHindiColumns() && $family->guardian_relationship_hi)
                                                        <span class="text-muted fw-normal small">({{ $family->guardian_relationship_hi }})</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <div class="stu-field-label">{{ __('student.admin.guardian_mobile') }}</div>
                                                <div class="stu-field-value font-monospace">
                                                    @if($family->guardian_mobile)
                                                        <a href="tel:{{ $family->guardian_mobile }}" class="text-heading text-decoration-none">{{ $family->guardian_mobile }}</a>
                                                    @else
                                                        —
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <div class="stu-field-label">{{ __('student.admin.occupation') }}</div>
                                                <div class="stu-field-value">{{ $family->guardian_occupation ?: '—' }}</div>
                                            </div>
                                            <div class="col-6 col-md-4">
                                                <div class="stu-field-label">{{ __('student.admin.annual_income') }}</div>
                                                <div class="stu-field-value">
                                                    {{ StudentFamilyDetail::formatAnnualIncome($family->guardian_annual_income) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <x-empty-state
                                    icon="user-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_family_details')"
                                />
                            @endif
                        </div>
                    </div>

                    {{-- Linked Parent Portal Accounts --}}
                    <div class="card stu-card">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between gap-2">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-heart-handshake text-info fs-5"></i>
                                <span>{{ __('student.profile.linked_parent_accounts') }}</span>
                            </h6>
                            <span class="badge bg-label-info rounded-pill">{{ $parents->count() }}</span>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            @if($parents->isNotEmpty())
                                <div class="stu-kv-list">
                                    @foreach($parents as $parent)
                                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 {{ !$loop->last ? 'pb-3 mb-3 border-bottom' : '' }}">
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="fw-bold text-heading">{{ $parent->localized_full_name }}</span>
                                                    <span class="badge bg-label-secondary rounded-pill text-capitalize" style="font-size: 0.68rem;">
                                                        {{ $parent->pivot
                                                            ? \App\Support\LocaleManager::localizedValue($parent->pivot, 'relationship', __('student.admin.parent'))
                                                            : ($parent->relation ?? __('student.admin.parent')) }}
                                                        @if($parent->pivot?->is_primary)
                                                            &bull; {{ __('student.profile.primary') }}
                                                        @endif
                                                    </span>
                                                </div>
                                                @if($parent->mobile || $parent->phone || $parent->user)
                                                    <div class="small text-muted mt-1 d-flex flex-wrap gap-3">
                                                        @if($parent->mobile || $parent->phone)
                                                            <span class="font-monospace">
                                                                <i class="icon-base ti tabler-phone me-1"></i>{{ $parent->mobile ?: $parent->phone }}
                                                            </span>
                                                        @endif
                                                        @if($parent->user)
                                                            <span class="text-break font-monospace">
                                                                <i class="icon-base ti tabler-id-badge-2 me-1"></i>{{ $parent->user->displayLoginId() }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                            @if($parent->user)
                                                <span class="badge {{ $parent->user->is_active ? 'bg-label-success' : 'bg-label-secondary' }} rounded-pill align-self-start align-self-sm-center flex-shrink-0" style="font-size: 0.7rem;">
                                                    {{ $parent->user->is_active ? __('student.statuses.active') : __('student.statuses.inactive') }}
                                                </span>
                                            @else
                                                <span class="badge bg-label-secondary rounded-pill align-self-start align-self-sm-center flex-shrink-0" style="font-size: 0.7rem;">
                                                    {{ __('student.profile.no_portal_login') }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <x-empty-state
                                    icon="user-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_parent_accounts')"
                                />
                            @endif
                        </div>
                    </div>

                </div>

                {{-- ── TAB 3: UPLOADED DOCUMENTS ─────────────────────────────────── --}}
                <div class="tab-pane fade" id="profile-pane-documents" role="tabpanel" aria-labelledby="profile-tab-documents">

                    {{-- Uploaded Documents --}}
                    <div class="card stu-card mb-3 mb-lg-4">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-file-check text-primary fs-5"></i>
                                <span>{{ __('student.admin.documents') }}</span>
                            </h6>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-label-primary rounded-pill" style="font-size: 0.72rem;">
                                    {{ __('student.profile.uploaded_count', ['count' => $documents->count()]) }}
                                </span>
                                <span class="badge bg-label-success rounded-pill" style="font-size: 0.72rem;">
                                    {{ $verifiedDocsCount }} {{ __('student.profile.verified') }}
                                </span>
                                @if($pendingDocsCount > 0)
                                    <span class="badge bg-label-warning rounded-pill" style="font-size: 0.72rem;">
                                        {{ $pendingDocsCount }} {{ __('student.statuses.pending') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="card-body p-3 p-sm-4">
                            @if($documents->isNotEmpty())
                                <div class="row g-3">
                                    @foreach($documents as $doc)
                                        @php
                                            $docLabel = $docTypeLabels[$doc->document_type] ?? Str::headline((string) $doc->document_type);
                                            $ext = strtolower(pathinfo((string) ($doc->original_name ?: $doc->file_path), PATHINFO_EXTENSION));
                                            $fileIcon = match (true) {
                                                $ext === 'pdf' => 'tabler-file-type-pdf',
                                                in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) => 'tabler-photo',
                                                default => 'tabler-file-text',
                                            };
                                        @endphp
                                        <div class="col-md-6">
                                            <div class="stu-doc-row d-flex flex-column justify-content-between gap-2">
                                                <div class="d-flex align-items-start gap-3">
                                                    <div class="avatar avatar-sm flex-shrink-0 mt-1">
                                                        <span class="avatar-initial rounded-3 bg-label-{{ $doc->is_verified ? 'success' : 'info' }}">
                                                            <i class="icon-base ti {{ $fileIcon }}"></i>
                                                        </span>
                                                    </div>
                                                    <div class="min-w-0 flex-grow-1">
                                                        <div class="fw-bold text-heading small">{{ $docLabel }}</div>
                                                        <div class="text-muted small text-truncate" title="{{ $doc->original_name }}">
                                                            {{ $doc->original_name ?: basename((string) $doc->file_path) }}
                                                        </div>
                                                        <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                                            @if($doc->is_verified)
                                                                <span class="badge bg-label-success rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 0.66rem;">
                                                                    <i class="icon-base ti tabler-shield-check"></i>
                                                                    <span>{{ __('student.profile.verified') }}</span>
                                                                </span>
                                                            @else
                                                                <span class="badge bg-label-warning rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 0.66rem;">
                                                                    <i class="icon-base ti tabler-clock"></i>
                                                                    <span>{{ __('student.profile.pending_verification') }}</span>
                                                                </span>
                                                            @endif
                                                            @if($doc->created_at)
                                                                <span class="text-muted" style="font-size: 0.7rem;">
                                                                    {{ $doc->created_at->format('d M Y') }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        @if($doc->notes)
                                                            <p class="text-muted small mb-0 mt-1">
                                                                <i class="icon-base ti tabler-note me-1"></i>{{ $doc->notes }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if($doc->file_path)
                                                    <div class="d-flex align-items-center gap-2 pt-2 border-top">
                                                        <a href="{{ Storage::url($doc->file_path) }}"
                                                           target="_blank"
                                                           rel="noopener"
                                                           class="btn btn-xs btn-outline-primary rounded-pill flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1">
                                                            <i class="icon-base ti tabler-eye"></i>
                                                            <span>{{ __('student.actions.view_details') }}</span>
                                                        </a>
                                                        <a href="{{ Storage::url($doc->file_path) }}"
                                                           download="{{ $doc->original_name ?: basename((string) $doc->file_path) }}"
                                                           class="btn btn-xs btn-label-secondary rounded-pill d-inline-flex align-items-center justify-content-center gap-1">
                                                            <i class="icon-base ti tabler-download"></i>
                                                            <span>{{ __('student.actions.download') }}</span>
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <x-empty-state
                                    icon="file-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_documents')"
                                    :description="__('student.profile.documents_description')"
                                />
                            @endif
                        </div>
                    </div>

                    {{-- Pending / Optional Document Checklist --}}
                    @if($missingDocTypes->isNotEmpty())
                        <div class="card stu-card">
                            <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4 d-flex justify-content-between align-items-center gap-2">
                                <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                    <i class="icon-base ti tabler-checklist text-secondary fs-5"></i>
                                    <span>{{ __('student.profile.not_on_file') }}</span>
                                </h6>
                                <span class="badge bg-label-secondary rounded-pill">{{ $missingDocTypes->count() }}</span>
                            </div>
                            <div class="card-body p-3 p-sm-4">
                                <div class="row g-2">
                                    @foreach($missingDocTypes as $type => $label)
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-bottom">
                                                <span class="small text-muted">{{ $label }}</span>
                                                <span class="badge bg-label-secondary rounded-pill flex-shrink-0" style="font-size: 0.65rem;">
                                                    {{ __('student.profile.not_uploaded') }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                </div>

                {{-- ── TAB 4: ACADEMICS, SUBJECTS & BANK ─────────────────────────── --}}
                <div class="tab-pane fade" id="profile-pane-academics" role="tabpanel" aria-labelledby="profile-tab-academics">

                    {{-- Enrolled Subjects --}}
                    <div class="card stu-card mb-3 mb-lg-4">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-books text-primary fs-5"></i>
                                <span>{{ __('student.profile.enrolled_subjects') }}</span>
                            </h6>
                            @if($subjects?->stream && $subjects->stream !== 'na')
                                <span class="badge bg-label-primary rounded-pill">
                                    {{ __('student.profile.stream', ['stream' => __('student.profile.streams.' . $subjects->stream)]) }}
                                </span>
                            @endif
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            @if($hasSubjects)
                                <div class="row g-3">
                                    @foreach(range(1, 5) as $i)
                                        @if($subjects->{"subject_{$i}"})
                                            <div class="col-6 col-md-4">
                                                <div class="stu-field-label">{{ __('student.common.subject') }} {{ $i }}</div>
                                                <div class="stu-field-value">{{ $subjects->localized("subject_{$i}") }}</div>
                                                @if(! \App\Support\LocaleManager::usesHindiColumns() && $subjects->{"subject_{$i}_hi"})
                                                    <div class="text-muted small">{{ $subjects->{"subject_{$i}_hi"} }}</div>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach

                                    @if($subjects->additional_subject)
                                        <div class="col-6 col-md-4">
                                            <div class="stu-field-label">{{ __('student.profile.additional_subject') }}</div>
                                            <div class="stu-field-value">{{ $subjects->localized('additional_subject') }}</div>
                                            @if(! \App\Support\LocaleManager::usesHindiColumns() && $subjects->additional_subject_hi)
                                                <div class="text-muted small">{{ $subjects->additional_subject_hi }}</div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @else
                                <x-empty-state
                                    icon="books-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_subjects')"
                                />
                            @endif
                        </div>
                    </div>

                    {{-- Previous School History --}}
                    <div class="card stu-card mb-3 mb-lg-4">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-school text-info fs-5"></i>
                                <span>{{ __('student.admin.previous_school') }}</span>
                            </h6>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            @if($hasPreviousAcademic)
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <div class="stu-field-label">{{ __('student.admin.previous_school_name') }}</div>
                                        <div class="stu-field-value">{{ $academicHistory->previous_school_name ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="stu-field-label">{{ __('student.admin.school_type') }}</div>
                                        <div class="stu-field-value">{{ $academicHistory->previous_school_type ? __('student.admin.' . $academicHistory->previous_school_type) : '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="stu-field-label">{{ __('student.admin.last_class') }}</div>
                                        <div class="stu-field-value">{{ $academicHistory->last_class_attended ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="stu-field-label">{{ __('student.admin.result') }}</div>
                                        <div class="stu-field-value">{{ $academicHistory->last_result ? __('student.admin.' . $academicHistory->last_result) : '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="stu-field-label">{{ __('student.admin.percentage_grade') }}</div>
                                        <div class="stu-field-value">{{ $academicHistory->percentage_grade ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="stu-field-label">{{ __('student.admin.tc_number') }}</div>
                                        <div class="stu-field-value font-monospace">{{ $academicHistory->tc_number ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="stu-field-label">{{ __('student.admin.tc_issue_date') }}</div>
                                        <div class="stu-field-value">{{ $academicHistory->tc_issue_date?->format('d M Y') ?? '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.medium') }}</div>
                                        <div class="stu-field-value text-capitalize">
                                            {{ $academicHistory->medium_of_instruction ? __('student.admin.' . $academicHistory->medium_of_instruction) : '—' }}
                                            @if($academicHistory->medium_other)
                                                ({{ $academicHistory->medium_other }})
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <x-empty-state
                                    icon="school-off"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_previous_school')"
                                />
                            @endif
                        </div>
                    </div>

                    {{-- Bank Account Details --}}
                    <div class="card stu-card">
                        <div class="card-header bg-transparent border-bottom py-3 px-3 px-sm-4 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <h6 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                                <i class="icon-base ti tabler-building-bank text-success fs-5"></i>
                                <span>{{ __('student.admin.bank_details') }}</span>
                            </h6>
                            <small class="text-muted">{{ __('student.profile.scholarships_dbt') }}</small>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            @if($hasBank)
                                <div class="row g-3">
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.bank_name') }}</div>
                                        <div class="stu-field-value">{{ $bank->bank_name ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.branch') }}</div>
                                        <div class="stu-field-value">{{ $bank->bank_branch ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.account_number') }}</div>
                                        <div class="stu-field-value font-monospace text-primary">{{ $maskAccount($bank->account_number) }}</div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.ifsc_code') }}</div>
                                        <div class="stu-field-value font-monospace">{{ $bank->ifsc_code ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.account_holder_name') }}</div>
                                        <div class="stu-field-value">{{ $bank->account_holder_name ?: '—' }}</div>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="stu-field-label">{{ __('student.admin.account_holder') }}</div>
                                        <div class="stu-field-value">{{ $bank->account_holder ? __('student.admin.' . $bank->account_holder) : '—' }}</div>
                                    </div>
                                </div>
                            @else
                                <x-empty-state
                                    icon="building-bank"
                                    color="secondary"
                                    compact
                                    :title="__('student.profile.no_bank_details')"
                                />
                            @endif
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    (function () {
        'use strict';

        var tabContainer = document.getElementById('studentProfileTabs');
        if (!tabContainer) {
            return;
        }

        var tabButtons = tabContainer.querySelectorAll('[data-bs-toggle="pill"]');

        var activateTabByHash = function (hash) {
            if (!hash) {
                return;
            }
            var targetButton = tabContainer.querySelector('[data-hash="' + hash + '"]');
            if (targetButton && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(targetButton).show();
            }
        };

        activateTabByHash(window.location.hash);

        tabButtons.forEach(function (button) {
            button.addEventListener('shown.bs.tab', function (event) {
                var hash = event.target.getAttribute('data-hash');
                if (hash && window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', hash);
                }
            });
        });
    })();
</script>
@endpush
