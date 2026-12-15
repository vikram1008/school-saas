@php
    $isEdit = isset($homework) && $homework->exists;
    $currentType = old('type', $isEdit ? $homework->type : 'homework');
    $currentClassId = old('class_id', $isEdit ? $homework->class_id : ($selectedClassId ?? ''));
    $currentSectionId = old('section_id', $isEdit ? ($homework->section_id ?? '') : ($selectedSectionId ?? ''));
    $currentSubjectName = old('subject_name', $isEdit ? $homework->subject_name : '');
    $currentClassSubjectId = old('class_subject_id', $isEdit ? ($homework->class_subject_id ?? '') : '');
    $currentWorkDate = old('work_date', $isEdit && $homework->work_date ? $homework->work_date->toDateString() : now()->toDateString());
    $currentDueDate = old('due_date', $isEdit && $homework->due_date ? $homework->due_date->toDateString() : '');
    $currentPublished = old('is_published', $isEdit ? $homework->is_published : true);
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
    {{-- Left Column: Work Type, Content, Attachments --}}
    <div class="col-lg-8">
        {{-- Card 1: Work Type & Assignment Content --}}
        <div class="card mb-4">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-primary rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-notebook fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('homework.form.section_type_content') }}</h6>
            </div>
            <div class="card-body pt-4">
                {{-- Interactive Work Type Cards --}}
                <label class="form-label app-form-label mb-2">
                    {{ __('homework.form.work_type') }} <span class="required-mark">*</span>
                </label>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <input type="radio" class="btn-check hw-type-radio" name="type" id="hwTypeHomework" value="homework" {{ $currentType === 'homework' ? 'checked' : '' }} required>
                        <label class="hw-type-card {{ $currentType === 'homework' ? 'is-selected' : '' }} p-3 d-flex align-items-start gap-3 h-100 w-100" for="hwTypeHomework" data-type="homework">
                            <span class="avatar-initial rounded-3 bg-label-primary flex-shrink-0" style="width:42px;height:42px;display:flex;align-items:center;justify-content:center;">
                                <i class="ti tabler-home-edit fs-4"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-bold text-heading">{{ __('homework.types.homework') }}</span>
                                    <span class="hw-type-check"><i class="ti tabler-check"></i></span>
                                </div>
                                <div class="text-muted small">{{ __('homework.types.homework_desc') }}</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-sm-6">
                        <input type="radio" class="btn-check hw-type-radio" name="type" id="hwTypeClasswork" value="classwork" {{ $currentType === 'classwork' ? 'checked' : '' }} required>
                        <label class="hw-type-card {{ $currentType === 'classwork' ? 'is-selected' : '' }} p-3 d-flex align-items-start gap-3 h-100 w-100" for="hwTypeClasswork" data-type="classwork">
                            <span class="avatar-initial rounded-3 bg-label-info flex-shrink-0" style="width:42px;height:42px;display:flex;align-items:center;justify-content:center;">
                                <i class="ti tabler-chalkboard fs-4"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-bold text-heading">{{ __('homework.types.classwork') }}</span>
                                    <span class="hw-type-check"><i class="ti tabler-check"></i></span>
                                </div>
                                <div class="text-muted small">{{ __('homework.types.classwork_desc') }}</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="hwTitleInput" class="form-label app-form-label">
                            {{ __('homework.form.title') }} <span class="required-mark">*</span>
                        </label>
                        <input type="text"
                               id="hwTitleInput"
                               name="title"
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', $isEdit ? $homework->title : '') }}"
                               placeholder="{{ __('homework.form.title_placeholder') }}"
                               required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="hwTitleHiInput" class="form-label app-form-label">
                            {{ __('homework.form.title_hi') }}
                        </label>
                        <input type="text"
                               id="hwTitleHiInput"
                               name="title_hi"
                               class="form-control"
                               value="{{ old('title_hi', $isEdit ? $homework->title_hi : '') }}"
                               placeholder="{{ __('homework.form.title_hi_placeholder') }}">
                    </div>

                    <div class="col-12">
                        <label for="hwDescriptionInput" class="form-label app-form-label">
                            {{ __('homework.form.description') }}
                        </label>
                        <textarea id="hwDescriptionInput"
                                  name="description"
                                  rows="5"
                                  class="form-control"
                                  placeholder="{{ __('homework.form.description_placeholder') }}">{{ old('description', $isEdit ? $homework->description : '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Worksheets & Attachments --}}
        <div class="card">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-dark rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-paperclip fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('homework.form.section_attachments') }}</h6>
            </div>
            <div class="card-body pt-4">
                <div class="hw-dropzone p-4 text-center" id="hwDropzone">
                    <input type="file"
                           id="hwAttachmentsInput"
                           name="attachments[]"
                           class="d-none"
                           multiple
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.webp,.zip">
                    <span class="avatar avatar-md bg-label-primary rounded-circle mb-2 d-inline-flex align-items-center justify-content-center">
                        <i class="ti tabler-cloud-upload fs-4"></i>
                    </span>
                    <div class="fw-semibold text-heading">{{ __('homework.form.upload_label') }}</div>
                    <small class="text-muted d-block mt-1">{{ __('homework.form.upload_hint') }}</small>
                </div>

                <div id="hwSelectedFilesList" class="mt-3 d-flex flex-column gap-2 d-none"></div>

                @if($isEdit && $homework->attachments->isNotEmpty())
                    <div class="mt-4 pt-3 border-top">
                        <label class="form-label app-form-label mb-2">{{ __('homework.form.existing_attachments') }}</label>
                        <div class="d-flex flex-column gap-2">
                            @foreach($homework->attachments as $attachment)
                                <div class="d-flex align-items-center justify-content-between p-2 px-3 border rounded-3">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <i class="ti tabler-file-text text-primary fs-5"></i>
                                        <a href="{{ route('tenant.homework.attachments.download', [$homework, $attachment]) }}" class="fw-medium text-truncate">
                                            {{ $attachment->file_name }}
                                        </a>
                                        <span class="badge bg-label-secondary rounded-pill">{{ $attachment->formattedSize() }}</span>
                                    </div>
                                    <div class="form-check form-switch mb-0 flex-shrink-0">
                                        <input class="form-check-input" type="checkbox" name="remove_attachment_ids[]" value="{{ $attachment->id }}" id="removeAtt{{ $attachment->id }}">
                                        <label class="form-check-label small text-danger fw-semibold" for="removeAtt{{ $attachment->id }}">{{ __('homework.form.remove') }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right Column: Target, Schedule, Visibility & Actions --}}
    <div class="col-lg-4">
        {{-- Card 3: Target Class & Subject --}}
        <div class="card mb-4">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-info rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-school fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('homework.form.section_target') }}</h6>
            </div>
            <div class="card-body pt-4 d-flex flex-column gap-3">
                <div>
                    <label for="hwClassSelect" class="form-label app-form-label">
                        {{ __('homework.form.class') }} <span class="required-mark">*</span>
                    </label>
                    <select name="class_id" class="form-select @error('class_id') is-invalid @enderror" id="hwClassSelect" required>
                        <option value="">{{ __('homework.form.select_class') }}</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ (int) $currentClassId === (int) $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="hwSectionSelect" class="form-label app-form-label">
                        {{ __('homework.form.section') }}
                    </label>
                    <select name="section_id" class="form-select @error('section_id') is-invalid @enderror" id="hwSectionSelect">
                        <option value="">{{ __('homework.statuses.all_sections') }}</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" {{ (string) $currentSectionId === (string) $section->id ? 'selected' : '' }}>
                                {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-1">{{ __('homework.form.section_hint') }}</small>
                </div>

                <div>
                    <label for="hwSubjectSelect" class="form-label app-form-label">
                        {{ __('homework.form.subject') }} <span class="required-mark">*</span>
                    </label>
                    <input type="hidden" name="class_subject_id" id="hwClassSubjectId" value="{{ $currentClassSubjectId }}">
                    <select name="subject_name" class="form-select @error('subject_name') is-invalid @enderror" id="hwSubjectSelect" required>
                        <option value="">{{ __('homework.form.select_subject') }}</option>
                        @foreach($subjects as $subj)
                            <option value="{{ $subj['subject_name'] }}"
                                    data-class-subject-id="{{ $subj['class_subject_id'] ?? '' }}"
                                    data-subject-hi="{{ $subj['subject_name_hi'] ?? '' }}"
                                    {{ mb_strtolower(trim((string) $currentSubjectName)) === mb_strtolower(trim($subj['subject_name'])) ? 'selected' : '' }}>
                                {{ $subj['subject_name'] }}{{ !empty($subj['subject_name_hi']) ? ' ('.$subj['subject_name_hi'].')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="subject_name_hi" id="hwSubjectNameHi" value="{{ old('subject_name_hi', $isEdit ? $homework->subject_name_hi : '') }}">
                </div>
            </div>
        </div>

        {{-- Card 4: Schedule & Flatpickr Dates --}}
        <div class="card mb-4">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-warning rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-calendar-event fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('homework.form.section_schedule') }}</h6>
            </div>
            <div class="card-body pt-4 d-flex flex-column gap-3">
                <x-date-picker
                    name="work_date"
                    id="hwWorkDateInput"
                    :label="__('homework.form.work_date')"
                    :value="$currentWorkDate"
                    :placeholder="__('homework.filters.select_date')"
                    :clearable="false"
                    required
                />

                <div>
                    <x-date-picker
                        name="due_date"
                        id="hwDueDateInput"
                        :label="__('homework.form.due_date')"
                        :value="$currentDueDate"
                        :placeholder="__('homework.filters.select_date')"
                    />
                    <div class="d-flex align-items-center gap-1 flex-wrap mt-2">
                        <span class="text-muted small me-1">{{ __('homework.form.quick_due') }}</span>
                        <button type="button" class="btn btn-xs btn-label-secondary rounded-pill hw-due-preset" data-days="0">{{ __('homework.form.today') }}</button>
                        <button type="button" class="btn btn-xs btn-label-secondary rounded-pill hw-due-preset" data-days="1">{{ __('homework.form.tomorrow') }}</button>
                        <button type="button" class="btn btn-xs btn-label-secondary rounded-pill hw-due-preset" data-days="3">{{ __('homework.form.plus_3_days') }}</button>
                        <button type="button" class="btn btn-xs btn-label-secondary rounded-pill hw-due-preset" data-days="7">{{ __('homework.form.plus_1_week') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 5: Publishing & Notifications --}}
        <div class="card">
            <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                <span class="avatar avatar-sm bg-label-success rounded-3 d-flex align-items-center justify-content-center">
                    <i class="ti tabler-bell-ringing fs-5"></i>
                </span>
                <h6 class="mb-0 fw-bold">{{ __('homework.form.section_visibility') }}</h6>
            </div>
            <div class="card-body pt-4 d-flex flex-column gap-3">
                <div class="p-3 rounded-3 border">
                    <div class="form-check form-switch mb-1">
                        <input type="hidden" name="is_published" value="0">
                        <input class="form-check-input" type="checkbox" name="is_published" value="1" id="hwIsPublished" {{ $currentPublished ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="hwIsPublished">{{ __('homework.form.publish_label') }}</label>
                    </div>
                    <small class="text-muted d-block">{{ __('homework.form.publish_hint') }}</small>
                </div>

                <div class="p-3 rounded-3 border">
                    <div class="form-check form-switch mb-1">
                        <input type="hidden" name="notify_students" value="0">
                        <input class="form-check-input" type="checkbox" name="notify_students" value="1" id="hwNotifyStudents" {{ old('notify_students', ! $isEdit) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="hwNotifyStudents">{{ __('homework.form.notify_label') }}</label>
                    </div>
                    <small class="text-muted d-block">{{ __('homework.form.notify_hint') }}</small>
                </div>

                <div class="d-grid gap-2 mt-2">
                    <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                        <i class="ti {{ $isEdit ? 'tabler-device-floppy' : 'tabler-send' }} me-1"></i>
                        {{ $isEdit ? __('homework.actions.update') : __('homework.actions.save_post') }}
                    </button>
                    <a href="{{ $isEdit ? route('tenant.homework.show', $homework) : route('tenant.homework.index') }}" class="btn btn-label-secondary">
                        {{ __('homework.actions.cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const syncWorkTypeCards = () => {
        document.querySelectorAll('.hw-type-radio').forEach(radio => {
            const label = document.querySelector(`label[for="${radio.id}"]`);
            if (label) {
                label.classList.toggle('is-selected', radio.checked);
            }
        });
    };
    document.querySelectorAll('.hw-type-radio').forEach(radio => {
        radio.addEventListener('change', syncWorkTypeCards);
    });
    syncWorkTypeCards();

    const classEl = document.getElementById('hwClassSelect');
    const sectionEl = document.getElementById('hwSectionSelect');
    const subjectEl = document.getElementById('hwSubjectSelect');
    const classSubjectIdEl = document.getElementById('hwClassSubjectId');
    const subjectHiEl = document.getElementById('hwSubjectNameHi');

    function syncSelectedSubjectMeta() {
        const opt = subjectEl?.options[subjectEl.selectedIndex];
        if (!opt) return;
        classSubjectIdEl.value = opt.dataset.classSubjectId || '';
        subjectHiEl.value = opt.dataset.subjectHi || '';
    }

    async function refreshFormMetadata() {
        const classId = classEl?.value || '';
        const sectionId = sectionEl?.value || '';
        if (!classId) {
            sectionEl.innerHTML = `<option value="">${@json(__('homework.statuses.all_sections'))}</option>`;
            subjectEl.innerHTML = `<option value="">${@json(__('homework.form.select_subject'))}</option>`;
            return;
        }
        const url = new URL(@json(route('tenant.homework.metadata')), window.location.origin);
        url.searchParams.set('class_id', classId);
        if (sectionId) url.searchParams.set('section_id', sectionId);
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();

        const prevSec = sectionEl.value;
        sectionEl.innerHTML = `<option value="">${@json(__('homework.statuses.all_sections'))}</option>`;
        (data.sections || []).forEach(sec => {
            const opt = document.createElement('option');
            opt.value = sec.id;
            opt.textContent = sec.name;
            if (String(sec.id) === String(prevSec)) opt.selected = true;
            sectionEl.appendChild(opt);
        });

        const prevSubj = subjectEl.value;
        subjectEl.innerHTML = `<option value="">${@json(__('homework.form.select_subject'))}</option>`;
        (data.subjects || []).forEach(subj => {
            const opt = document.createElement('option');
            opt.value = subj.subject_name;
            opt.textContent = subj.subject_name + (subj.subject_name_hi ? ` (${subj.subject_name_hi})` : '');
            opt.dataset.classSubjectId = subj.class_subject_id || '';
            opt.dataset.subjectHi = subj.subject_name_hi || '';
            if (subj.subject_name.toLowerCase() === prevSubj.toLowerCase()) opt.selected = true;
            subjectEl.appendChild(opt);
        });
        syncSelectedSubjectMeta();
    }

    subjectEl?.addEventListener('change', syncSelectedSubjectMeta);
    classEl?.addEventListener('change', () => {
        if (sectionEl) sectionEl.value = '';
        refreshFormMetadata();
    });
    sectionEl?.addEventListener('change', refreshFormMetadata);

    // Quick Due Date Presets synced with Flatpickr
    const workDateEl = document.getElementById('hwWorkDateInput');
    const dueDateEl = document.getElementById('hwDueDateInput');
    document.querySelectorAll('.hw-due-preset').forEach(btn => {
        btn.addEventListener('click', () => {
            const days = parseInt(btn.dataset.days || '0', 10);
            const baseStr = workDateEl?.value || '';
            const baseDate = baseStr ? new Date(baseStr + 'T00:00:00') : new Date();
            baseDate.setDate(baseDate.getDate() + days);
            const yyyy = baseDate.getFullYear();
            const mm = String(baseDate.getMonth() + 1).padStart(2, '0');
            const dd = String(baseDate.getDate()).padStart(2, '0');
            const target = `${yyyy}-${mm}-${dd}`;
            if (dueDateEl?._flatpickr) {
                dueDateEl._flatpickr.setDate(target, true);
            } else if (dueDateEl) {
                dueDateEl.value = target;
            }
        });
    });

    // Dropzone + File Preview Queue
    const dropzone = document.getElementById('hwDropzone');
    const fileInput = document.getElementById('hwAttachmentsInput');
    const fileListEl = document.getElementById('hwSelectedFilesList');
    let queuedFiles = [];

    const formatBytes = (bytes) => {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return bytes + ' B';
    };

    const syncInputFiles = () => {
        if (typeof DataTransfer === 'undefined' || !fileInput) return;
        const dt = new DataTransfer();
        queuedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    };

    const renderQueuedFiles = () => {
        if (!fileListEl) return;
        if (!queuedFiles.length) {
            fileListEl.classList.add('d-none');
            fileListEl.innerHTML = '';
            return;
        }
        fileListEl.classList.remove('d-none');
        fileListEl.innerHTML = '';
        queuedFiles.forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between p-2 px-3 border rounded-3 bg-body-tertiary';
            row.innerHTML = `
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="ti tabler-file text-primary fs-5"></i>
                    <span class="fw-medium text-truncate small"></span>
                    <span class="badge bg-label-secondary rounded-pill">${formatBytes(file.size)}</span>
                </div>
                <button type="button" class="btn btn-xs btn-icon btn-label-danger" aria-label="Remove">
                    <i class="ti tabler-x"></i>
                </button>
            `;
            row.querySelector('span.fw-medium').textContent = file.name;
            row.querySelector('button').addEventListener('click', () => {
                queuedFiles.splice(index, 1);
                syncInputFiles();
                renderQueuedFiles();
            });
            fileListEl.appendChild(row);
        });
    };

    const addFiles = (files) => {
        Array.from(files || []).forEach(file => {
            if (queuedFiles.length < 5) {
                queuedFiles.push(file);
            }
        });
        syncInputFiles();
        renderQueuedFiles();
    };

    dropzone?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', (e) => {
        queuedFiles = Array.from(e.target.files || []).slice(0, 5);
        syncInputFiles();
        renderQueuedFiles();
    });
    dropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('is-dragover');
    });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
    dropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('is-dragover');
        addFiles(e.dataTransfer?.files);
    });
});
</script>
@endpush
