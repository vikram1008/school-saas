@php
    $isEdit = isset($banner) && $banner?->exists;
    $startLocal = $isEdit ? $banner->starts_at?->copy()->timezone($timezone) : null;
    $endLocal = $isEdit ? $banner->expires_at?->copy()->timezone($timezone) : null;

    $currentCategory = old('category', $isEdit ? $banner->category : \App\Models\PortalBanner::CATEGORY_OCCASION);
    $currentDisplayMode = old('display_mode', $isEdit ? $banner->display_mode : \App\Models\PortalBanner::DISPLAY_THEME);
    $currentTheme = old('theme_preset', $isEdit ? $banner->theme_preset : 'saffron');
    $currentIcon = old('icon', $isEdit ? $banner->resolvedIcon() : ($categories[$currentCategory]['icon'] ?? 'tabler-confetti'));
    $currentPortals = old('portal_audiences', $isEdit ? ($banner->portal_audiences ?? []) : ['student', 'parent']);
    $currentScope = old('target_scope', $isEdit ? $banner->target_scope : \App\Models\PortalBanner::SCOPE_ALL);
    $currentClassIds = old('target_class_ids', $isEdit ? $banner->targetIdsFor('class') : []);
    $currentSectionIds = old('target_section_ids', $isEdit ? $banner->targetIdsFor('section') : []);
    $currentStudentIds = old('target_student_ids', $isEdit ? $banner->targetIdsFor('student') : []);
    $currentStaffRoles = old('target_staff_roles', $isEdit ? ($banner->target_staff_roles ?? []) : []);
    $currentStaffIds = old('target_staff_ids', $isEdit ? $banner->targetIdsFor('staff') : []);

    $currentIsPermanent = (bool) old('is_permanent', $isEdit ? ($banner->expires_at === null) : ($currentCategory === \App\Models\PortalBanner::CATEGORY_PERMANENT));
    $currentIsPublished = (bool) old('is_published', $isEdit ? $banner->is_published : true);
    $currentIsDismissible = (bool) old('is_dismissible', $isEdit ? $banner->is_dismissible : true);
    $currentPriority = old('priority', $isEdit ? $banner->priority : 10);

    $currentStartDate = old('start_date', $startLocal?->format('Y-m-d') ?? '');
    $currentStartTime = old('start_time', $startLocal?->format('H:i') ?? '');
    $currentEndDate = old('end_date', $endLocal?->format('Y-m-d') ?? '');
    $currentEndTime = old('end_time', $endLocal?->format('H:i') ?? '');
    $existingImageUrl = $isEdit ? $banner->imageUrl() : null;
@endphp

@if($errors->any())
    <div class="alert alert-danger alert-dismissible mb-4">
        <div class="fw-semibold mb-1">
            <i class="ti tabler-alert-circle me-1"></i> Please fix the highlighted fields:
        </div>
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row g-4">
    {{-- Left Column: Structured Configuration Cards --}}
    <div class="col-lg-8">

        {{-- Card 1: Category & Bilingual Content --}}
        <div class="card mb-4">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-primary rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-speakerphone fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('banners.form.section_content') }}</h6>
            </div>
            <div class="card-body pt-4">
                <label class="form-label fw-semibold mb-2">
                    {{ __('banners.form.category') }} <span class="text-danger">*</span>
                </label>
                <div class="row g-3 mb-4">
                    @foreach($categories as $catKey => $catMeta)
                        <div class="col-sm-6">
                            <input type="radio"
                                   class="btn-check js-category-radio"
                                   name="category"
                                   id="catRadio_{{ $catKey }}"
                                   value="{{ $catKey }}"
                                   data-default-theme="{{ $catMeta['default_theme'] }}"
                                   data-default-icon="{{ $catMeta['icon'] }}"
                                   @checked($currentCategory === $catKey)>
                            <label class="bnr-choice-card {{ $currentCategory === $catKey ? 'is-selected' : '' }} p-3 d-flex align-items-start gap-3 h-100 w-100"
                                   for="catRadio_{{ $catKey }}">
                                <span class="avatar-initial rounded-3 bg-label-{{ $catMeta['color'] }} flex-shrink-0 d-flex align-items-center justify-content-center"
                                      style="width: 40px; height: 40px;">
                                    <i class="ti {{ $catMeta['icon'] }} fs-4"></i>
                                </span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="fw-bold text-heading small">{{ $catMeta['label'] }}</span>
                                        <span class="bnr-check-dot"><i class="ti tabler-check"></i></span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.76rem; line-height: 1.35;">
                                        {{ $catMeta['description'] }}
                                    </div>
                                </div>
                            </label>
                        </div>
                    @endforeach
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="bannerTitle">
                            {{ __('banners.form.title_en') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="title"
                               id="bannerTitle"
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', $isEdit ? $banner->title : '') }}"
                               maxlength="255"
                               required
                               placeholder="e.g. Happy Independence Day / Submit Class 6 Marks">
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="bannerTitleHi">
                            {{ __('banners.form.title_hi') }}
                        </label>
                        <input type="text"
                               name="title_hi"
                               id="bannerTitleHi"
                               class="form-control @error('title_hi') is-invalid @enderror"
                               value="{{ old('title_hi', $isEdit ? $banner->title_hi : '') }}"
                               maxlength="255"
                               placeholder="जैसे स्वतंत्रता दिवस की शुभकामनाएँ">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="bannerMessage">
                            {{ __('banners.form.message_en') }}
                        </label>
                        <textarea name="message"
                                  id="bannerMessage"
                                  rows="3"
                                  class="form-control @error('message') is-invalid @enderror"
                                  maxlength="2000"
                                  placeholder="Optional supporting message or instructions...">{{ old('message', $isEdit ? $banner->message : '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="bannerMessageHi">
                            {{ __('banners.form.message_hi') }}
                        </label>
                        <textarea name="message_hi"
                                  id="bannerMessageHi"
                                  rows="3"
                                  class="form-control @error('message_hi') is-invalid @enderror"
                                  maxlength="2000"
                                  placeholder="हिन्दी संदेश...">{{ old('message_hi', $isEdit ? $banner->message_hi : '') }}</textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="bannerCtaLabel">{{ __('banners.form.cta_label_en') }}</label>
                        <input type="text"
                               name="cta_label"
                               id="bannerCtaLabel"
                               class="form-control"
                               value="{{ old('cta_label', $isEdit ? $banner->cta_label : '') }}"
                               maxlength="100"
                               placeholder="e.g. View Calendar">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="bannerCtaLabelHi">{{ __('banners.form.cta_label_hi') }}</label>
                        <input type="text"
                               name="cta_label_hi"
                               id="bannerCtaLabelHi"
                               class="form-control"
                               value="{{ old('cta_label_hi', $isEdit ? $banner->cta_label_hi : '') }}"
                               maxlength="100"
                               placeholder="जैसे कैलेंडर देखें">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="bannerCtaUrl">{{ __('banners.form.cta_url') }}</label>
                        <input type="text"
                               name="cta_url"
                               id="bannerCtaUrl"
                               class="form-control @error('cta_url') is-invalid @enderror"
                               value="{{ old('cta_url', $isEdit ? $banner->cta_url : '') }}"
                               maxlength="500"
                               placeholder="/calendar or https://...">
                        @error('cta_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Visual Style & Media --}}
        <div class="card mb-4">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-warning rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-palette fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('banners.form.section_visual') }}</h6>
            </div>
            <div class="card-body pt-4">
                <label class="form-label fw-semibold mb-2">{{ __('banners.form.display_mode') }}</label>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <input type="radio"
                               class="btn-check js-display-mode"
                               name="display_mode"
                               id="displayModeTheme"
                               value="theme"
                               @checked($currentDisplayMode === 'theme')>
                        <label class="bnr-choice-card {{ $currentDisplayMode === 'theme' ? 'is-selected' : '' }} p-3 d-flex align-items-start gap-3 h-100 w-100"
                               for="displayModeTheme">
                            <span class="avatar-initial rounded-3 bg-label-primary flex-shrink-0 d-flex align-items-center justify-content-center"
                                  style="width: 40px; height: 40px;">
                                <i class="ti tabler-layout-cards fs-4"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-bold text-heading small">{{ __('banners.form.mode_theme') }}</span>
                                    <span class="bnr-check-dot"><i class="ti tabler-check"></i></span>
                                </div>
                                <div class="text-muted" style="font-size: 0.76rem;">{{ __('banners.form.mode_theme_desc') }}</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-sm-6">
                        <input type="radio"
                               class="btn-check js-display-mode"
                               name="display_mode"
                               id="displayModeImage"
                               value="image"
                               @checked($currentDisplayMode === 'image')>
                        <label class="bnr-choice-card {{ $currentDisplayMode === 'image' ? 'is-selected' : '' }} p-3 d-flex align-items-start gap-3 h-100 w-100"
                               for="displayModeImage">
                            <span class="avatar-initial rounded-3 bg-label-info flex-shrink-0 d-flex align-items-center justify-content-center"
                                  style="width: 40px; height: 40px;">
                                <i class="ti tabler-photo-up fs-4"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-bold text-heading small">{{ __('banners.form.mode_image') }}</span>
                                    <span class="bnr-check-dot"><i class="ti tabler-check"></i></span>
                                </div>
                                <div class="text-muted" style="font-size: 0.76rem;">{{ __('banners.form.mode_image_desc') }}</div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Image Upload Dropzone (shown immediately below Display Style when Custom Banner Image is selected) --}}
                <div id="bannerImageUploadGroup" class="{{ $currentDisplayMode === 'image' ? '' : 'd-none' }} mb-4">
                    <label class="form-label fw-semibold mb-2">{{ __('banners.form.banner_image') }}</label>
                    <div class="bnr-dropzone p-4 text-center" id="bannerDropzone">
                        <input type="file"
                               name="banner_image"
                               id="bannerImageInput"
                               class="d-none"
                               accept="image/jpeg,image/png,image/webp">
                        <span class="avatar avatar-md bg-label-primary rounded-circle mb-2 d-inline-flex align-items-center justify-content-center">
                            <i class="ti tabler-cloud-upload fs-4"></i>
                        </span>
                        <div class="fw-semibold text-heading" id="bannerDropzoneFilename">{{ __('banners.form.banner_image_drop') }}</div>
                        <small class="text-muted d-block mt-1">{{ __('banners.form.banner_image_hint') }}</small>
                    </div>
                    @if($existingImageUrl)
                        <div class="d-flex align-items-center justify-content-between mt-2 p-2 px-3 border rounded-3">
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $existingImageUrl }}" alt="Current banner" class="rounded" style="width: 56px; height: 32px; object-fit: cover;">
                                <span class="small text-muted">Current uploaded image</span>
                            </div>
                            <div class="form-check mb-0">
                                <input type="checkbox" name="remove_image" value="1" class="form-check-input" id="bannerRemoveImage">
                                <label class="form-check-label small text-danger" for="bannerRemoveImage">{{ __('banners.form.remove_image') }}</label>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Sleek Theme Color Swatch Grid (hidden when Custom Banner Image is selected) --}}
                <div class="mb-4 {{ $currentDisplayMode === 'image' ? 'd-none' : '' }}" id="bannerThemePresetGroup">
                    <label class="form-label fw-semibold mb-2">{{ __('banners.form.theme_preset') }}</label>
                    <input type="hidden" name="theme_preset" id="bannerThemePreset" value="{{ $currentTheme }}">
                    <div class="bnr-swatch-grid" id="bannerThemeGrid">
                        @foreach($themes as $tKey => $tMeta)
                            <button type="button"
                                    class="bnr-swatch-tile {{ $currentTheme === $tKey ? 'is-selected' : '' }}"
                                    data-theme="{{ $tKey }}"
                                    data-gradient="{{ $tMeta['gradient'] }}">
                                <span class="bnr-swatch-dot" style="background: {{ $tMeta['gradient'] }};">
                                    <i class="ti tabler-check fs-6"></i>
                                </span>
                                <span class="bnr-swatch-label">{{ $tMeta['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Icon Picker Grid --}}
                <div class="mb-1">
                    <label class="form-label fw-semibold mb-2">{{ __('banners.form.icon') }}</label>
                    <input type="hidden" name="icon" id="bannerIcon" value="{{ $currentIcon }}">
                    <div class="bnr-icon-grid" id="bannerIconGrid">
                        @foreach($icons as $iconKey => $iconLabel)
                            <button type="button"
                                    class="bnr-icon-btn {{ $currentIcon === $iconKey ? 'is-selected' : '' }}"
                                    data-icon="{{ $iconKey }}">
                                <i class="ti {{ $iconKey }} fs-5"></i>
                                <span>{{ $iconLabel }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 3: Target Portals & Audience --}}
        <div class="card mb-4">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-info rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-users-group fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('banners.form.section_audience') }}</h6>
            </div>
            <div class="card-body pt-4">
                <label class="form-label fw-semibold mb-2">
                    {{ __('banners.form.portals') }} <span class="text-danger">*</span>
                </label>
                <div class="row g-3 mb-4">
                    @foreach($portals as $pKey => $pMeta)
                        @php $isPortalSelected = in_array($pKey, $currentPortals, true); @endphp
                        <div class="col-sm-4">
                            <input type="checkbox"
                                   class="btn-check js-portal-audience"
                                   name="portal_audiences[]"
                                   id="portalCheck_{{ $pKey }}"
                                   value="{{ $pKey }}"
                                   data-label="{{ $pMeta['label'] }}"
                                   @checked($isPortalSelected)>
                            <label class="bnr-choice-card {{ $isPortalSelected ? 'is-selected' : '' }} p-3 d-flex align-items-center justify-content-between gap-2 w-100"
                                   for="portalCheck_{{ $pKey }}">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-initial rounded-3 bg-label-{{ $pMeta['color'] }} d-flex align-items-center justify-content-center"
                                          style="width: 34px; height: 34px;">
                                        <i class="ti {{ $pMeta['icon'] }} fs-5"></i>
                                    </span>
                                    <span class="fw-semibold small text-heading">{{ $pMeta['label'] }}</span>
                                </div>
                                <span class="bnr-check-dot"><i class="ti tabler-check"></i></span>
                            </label>
                        </div>
                    @endforeach
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="bannerTargetScope">
                            {{ __('banners.form.target_scope') }} <span class="text-danger">*</span>
                        </label>
                        <select name="target_scope" id="bannerTargetScope" class="form-select" required>
                            @foreach($scopes as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected($currentScope === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 {{ $currentScope === 'classes' ? '' : 'd-none' }} js-scope-group" data-scope="classes">
                        <label class="form-label fw-semibold">{{ __('banners.form.select_classes') }} <span class="text-danger">*</span></label>
                        <select name="target_class_ids[]" id="targetClassIds" class="form-select banner-select2" multiple>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" @selected(in_array($cls->id, $currentClassIds))>{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 {{ $currentScope === 'sections' ? '' : 'd-none' }} js-scope-group" data-scope="sections">
                        <label class="form-label fw-semibold">{{ __('banners.form.select_sections') }} <span class="text-danger">*</span></label>
                        <select name="target_section_ids[]" id="targetSectionIds" class="form-select banner-select2" multiple>
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" @selected(in_array($sec->id, $currentSectionIds))>{{ $sec->class?->name }} — {{ $sec->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 {{ $currentScope === 'students' ? '' : 'd-none' }} js-scope-group" data-scope="students">
                        <label class="form-label fw-semibold">{{ __('banners.form.select_students') }} <span class="text-danger">*</span></label>
                        <select name="target_student_ids[]" id="targetStudentIds" class="form-select banner-select2" multiple>
                            @foreach($students as $stu)
                                <option value="{{ $stu->id }}" @selected(in_array($stu->id, $currentStudentIds))>
                                    {{ $stu->first_name }} {{ $stu->last_name }} ({{ $stu->admission_number }} · {{ $stu->class?->name }} {{ $stu->section?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 {{ $currentScope === 'staff_roles' ? '' : 'd-none' }} js-scope-group" data-scope="staff_roles">
                        <label class="form-label fw-semibold">{{ __('banners.form.select_staff_roles') }} <span class="text-danger">*</span></label>
                        <select name="target_staff_roles[]" id="targetStaffRoles" class="form-select banner-select2" multiple>
                            @foreach($staffRoles as $role)
                                <option value="{{ $role }}" @selected(in_array($role, $currentStaffRoles, true))>{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 {{ $currentScope === 'staff_members' ? '' : 'd-none' }} js-scope-group" data-scope="staff_members">
                        <label class="form-label fw-semibold">{{ __('banners.form.select_staff_members') }} <span class="text-danger">*</span></label>
                        <select name="target_staff_ids[]" id="targetStaffIds" class="form-select banner-select2" multiple>
                            @foreach($staffMembers as $stf)
                                <option value="{{ $stf->id }}" @selected(in_array($stf->id, $currentStaffIds))>
                                    {{ $stf->first_name }} {{ $stf->last_name }}{{ $stf->employee_code ? ' ('.$stf->employee_code.')' : '' }}{{ $stf->designation ? ' — '.$stf->designation : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 4: Schedule & Automated Expiration --}}
        <div class="card">
            <div class="card-header border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm bg-label-success rounded-3 d-flex align-items-center justify-content-center">
                        <i class="ti tabler-calendar-time fs-5"></i>
                    </span>
                    <h6 class="mb-0 fw-bold">{{ __('banners.form.section_schedule') }}</h6>
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="is_permanent" value="1" id="bannerIsPermanent" @checked($currentIsPermanent)>
                    <label class="form-check-label fw-semibold" for="bannerIsPermanent">{{ __('banners.form.is_permanent') }}</label>
                </div>
            </div>
            <div class="card-body pt-4">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold" for="bannerStartDate">{{ __('banners.form.start_date') }}</label>
                        <input type="text" name="start_date" id="bannerStartDate" class="form-control flatpickr-input" value="{{ $currentStartDate }}" placeholder="YYYY-MM-DD" autocomplete="off">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold" for="bannerStartTime">{{ __('banners.form.start_time') }}</label>
                        <input type="text" name="start_time" id="bannerStartTime" class="form-control flatpickr-input" value="{{ $currentStartTime }}" placeholder="HH:MM" autocomplete="off">
                    </div>
                    <div class="col-6 col-md-3 js-expiry-field {{ $currentIsPermanent ? 'd-none' : '' }}">
                        <label class="form-label small fw-semibold" for="bannerEndDate">{{ __('banners.form.end_date') }}</label>
                        <input type="text" name="end_date" id="bannerEndDate" class="form-control flatpickr-input" value="{{ $currentEndDate }}" placeholder="YYYY-MM-DD" autocomplete="off">
                    </div>
                    <div class="col-6 col-md-3 js-expiry-field {{ $currentIsPermanent ? 'd-none' : '' }}">
                        <label class="form-label small fw-semibold" for="bannerEndTime">{{ __('banners.form.end_time') }}</label>
                        <input type="text" name="end_time" id="bannerEndTime" class="form-control flatpickr-input" value="{{ $currentEndTime }}" placeholder="23:59" autocomplete="off">
                    </div>

                    <div class="col-12 js-expiry-field {{ $currentIsPermanent ? 'd-none' : '' }}">
                        <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                            <span class="small text-muted">{{ __('banners.form.quick_presets') }}:</span>
                            <button type="button" class="btn btn-xs btn-label-primary rounded-pill js-expiry-preset" data-preset="today">{{ __('banners.form.preset_today_eod') }}</button>
                            <button type="button" class="btn btn-xs btn-label-primary rounded-pill js-expiry-preset" data-preset="3d">{{ __('banners.form.preset_3_days') }}</button>
                            <button type="button" class="btn btn-xs btn-label-primary rounded-pill js-expiry-preset" data-preset="7d">{{ __('banners.form.preset_7_days') }}</button>
                            <button type="button" class="btn btn-xs btn-label-primary rounded-pill js-expiry-preset" data-preset="month">{{ __('banners.form.preset_month_end') }}</button>
                        </div>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold d-inline-flex align-items-center gap-1" for="bannerPriority">
                            <span>{{ __('banners.form.priority') }}</span>
                            <button type="button"
                                    class="btn btn-link p-0 text-muted lh-1 bnr-priority-hint"
                                    data-bs-toggle="popover"
                                    data-bs-trigger="hover focus click"
                                    data-bs-placement="top"
                                    data-bs-title="{{ __('banners.form.priority') }}"
                                    data-bs-content="{{ __('banners.form.priority_help') }}"
                                    aria-label="Priority help">
                                <i class="ti tabler-help-circle fs-6"></i>
                            </button>
                        </label>
                        <input type="number" name="priority" id="bannerPriority" class="form-control" min="0" max="100" value="{{ $currentPriority }}">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_published" value="1" id="bannerIsPublished" @checked($currentIsPublished)>
                            <label class="form-check-label fw-medium" for="bannerIsPublished">{{ __('banners.form.is_published') }}</label>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_dismissible" value="1" id="bannerIsDismissible" @checked($currentIsDismissible)>
                            <label class="form-check-label fw-medium" for="bannerIsDismissible">{{ __('banners.form.is_dismissible') }}</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Sticky Live Preview & Summary --}}
    <div class="col-lg-4">
        <div class="bnr-sticky-sidebar">
            <div class="card mb-4">
                <div class="card-header border-bottom d-flex align-items-center justify-content-between py-3">
                    <h6 class="mb-0 fw-bold d-flex align-items-center gap-2">
                        <i class="ti tabler-eye text-primary"></i>
                        <span>{{ __('banners.form.live_preview') }}</span>
                    </h6>
                    <div class="bnr-segmented" role="group">
                        <button type="button" class="bnr-segmented-btn js-preview-lang is-active" data-lang="en">{{ __('banners.form.preview_en') }}</button>
                        <button type="button" class="bnr-segmented-btn js-preview-lang" data-lang="hi">{{ __('banners.form.preview_hi') }}</button>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <div class="bnr-preview-frame mb-3">
                        <div id="bannerLivePreview"
                             class="rounded-4 p-3 position-relative overflow-hidden shadow-sm"
                             style="background: {{ $themes[$currentTheme]['gradient'] ?? $themes['saffron']['gradient'] }}; background-size: cover; background-position: center; color: {{ $themes[$currentTheme]['text_color'] ?? '#ffffff' }}; border: 1px solid {{ $themes[$currentTheme]['border'] ?? 'transparent' }};">
                            <div class="d-flex align-items-start gap-2">
                                <div id="previewIconBox"
                                     class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width: 40px; height: 40px; background: {{ $themes[$currentTheme]['badge_bg'] ?? 'rgba(255,255,255,0.2)' }}; border: 1px solid {{ $themes[$currentTheme]['border'] ?? 'rgba(255,255,255,0.28)' }}; color: {{ $themes[$currentTheme]['badge_text'] ?? '#ffffff' }};">
                                    <i id="previewIconEl" class="ti {{ $currentIcon }} fs-4"></i>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <span id="previewCategoryBadge"
                                          class="badge rounded-pill mb-1"
                                          style="background: {{ $themes[$currentTheme]['badge_bg'] ?? 'rgba(255,255,255,0.22)' }}; color: {{ $themes[$currentTheme]['badge_text'] ?? '#ffffff' }}; font-size: 0.68rem;">
                                        {{ $categories[$currentCategory]['label'] ?? '' }}
                                    </span>
                                    <h6 id="previewTitleEl" class="fw-bold mb-1 text-break" style="color: {{ $themes[$currentTheme]['text_color'] ?? '#ffffff' }};">Happy Independence Day!</h6>
                                    <p id="previewMessageEl" class="mb-0 small text-break" style="font-size: 0.78rem; color: {{ $themes[$currentTheme]['muted_color'] ?? 'rgba(255,255,255,0.9)' }};">
                                        Your banner message will appear here.
                                    </p>
                                    <div class="mt-2">
                                        <a id="previewCtaEl" href="javascript:void(0);" class="btn {{ $themes[$currentTheme]['cta_class'] ?? 'btn-light' }} btn-xs fw-semibold rounded-pill px-3 d-none">
                                            <span id="previewCtaLabel">Learn More</span>
                                            <i class="ti tabler-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Live Configuration Summary (clean white card) --}}
                    <div class="bnr-summary-box">
                        <div class="small fw-bold text-uppercase text-muted mb-2 d-flex align-items-center gap-1">
                            <i class="ti tabler-list-check text-primary"></i>
                            <span>{{ __('banners.form.summary_title') }}</span>
                        </div>
                        <div class="d-flex justify-content-between small py-2 border-bottom">
                            <span class="text-muted">{{ __('banners.form.portals') }}</span>
                            <span class="fw-semibold text-heading text-end" id="summaryPortalsText">—</span>
                        </div>
                        <div class="d-flex justify-content-between small py-2 border-bottom">
                            <span class="text-muted">{{ __('banners.form.target_scope') }}</span>
                            <span class="fw-semibold text-heading text-end" id="summaryScopeText">—</span>
                        </div>
                        <div class="d-flex justify-content-between small py-2 border-bottom">
                            <span class="text-muted">{{ __('banners.labels.starts') }}</span>
                            <span class="fw-semibold text-heading text-end" id="summaryStartText">{{ __('banners.labels.immediate') }}</span>
                        </div>
                        <div class="d-flex justify-content-between small pt-2">
                            <span class="text-muted">{{ __('banners.labels.expires') }}</span>
                            <span class="fw-semibold text-heading text-end" id="summaryExpiryText">{{ __('banners.labels.permanent') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-footer border-top d-flex flex-column gap-2">
                    <button type="submit" class="btn btn-primary fw-semibold w-100">
                        <i class="ti tabler-check me-1"></i>
                        {{ $isEdit ? __('banners.actions.update_banner') : __('banners.actions.save_banner') }}
                    </button>
                    <a href="{{ route('tenant.banners.index') }}" class="btn btn-label-secondary w-100">
                        {{ __('banners.actions.cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
