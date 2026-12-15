@php
    $canManage = $canManage ?? false;
    $categories = $categories ?? \App\Models\SchoolEvent::categories();
    $audiences = $audiences ?? \App\Models\SchoolEvent::audiences();
    $colors = $colors ?? \App\Models\SchoolEvent::colors();
    $classes = $classes ?? collect();
    $monthSummary = $monthSummary ?? ['working_days' => 0, 'holiday_days' => 0, 'sundays' => 0, 'total_days' => 30];
    $upcomingEvents = $upcomingEvents ?? collect();
@endphp

{{-- Quick Stats & Actions Strip --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="cal-stat-chip">
            <i class="ti tabler-briefcase text-primary"></i>
            <span class="text-muted">{{ __('calendar.stats.working_days') }}</span>
            <strong class="text-heading">{{ $monthSummary['working_days'] }}</strong>
        </span>
        <span class="cal-stat-chip">
            <i class="ti tabler-calendar-off text-danger"></i>
            <span class="text-muted">{{ __('calendar.stats.holidays') }}</span>
            <strong class="text-danger">{{ $monthSummary['holiday_days'] }}</strong>
        </span>
        <span class="cal-stat-chip">
            <i class="ti tabler-sun text-warning"></i>
            <span class="text-muted">{{ __('calendar.stats.sundays') }}</span>
            <strong class="text-heading">{{ $monthSummary['sundays'] }}</strong>
        </span>
        @if(!empty($activeYear))
            <span class="cal-stat-chip">
                <i class="ti tabler-school text-info"></i>
                <span class="text-muted">{{ __('calendar.stats.session') }}</span>
                <strong class="text-heading">{{ $activeYear->name }}</strong>
            </span>
        @endif
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        @if(!empty($studentFilterOptions) && $studentFilterOptions->count() > 1)
            <select id="calChildFilter" class="form-select form-select-sm" style="width: auto; min-width: 190px;">
                <option value="">{{ __('calendar.actions.all_children') }}</option>
                @foreach($studentFilterOptions as $child)
                    <option value="{{ $child->id }}">{{ $child->first_name }} ({{ $child->class?->name ?? 'Class' }})</option>
                @endforeach
            </select>
        @endif

        @if(!empty($yearViewUrl))
            <a href="{{ $yearViewUrl }}?year={{ now()->year }}"
               id="btnFullYearView"
               class="btn btn-outline-secondary btn-sm fw-semibold">
                <i class="ti tabler-calendar-stats me-1"></i> {{ __('calendar.actions.full_year_view') }}
            </a>
        @endif

        <a href="{{ $printUrl }}?month={{ now()->month }}&year={{ now()->year }}"
           id="btnPrintWallCalendar"
           target="_blank"
           class="btn btn-outline-primary btn-sm fw-semibold">
            <i class="ti tabler-printer me-1"></i> {{ __('calendar.actions.print_month') }}
        </a>

        @if(!empty($printYearUrl))
            <a href="{{ $printYearUrl }}?year={{ now()->year }}"
               id="btnPrintYearCalendar"
               target="_blank"
               class="btn btn-primary btn-sm fw-semibold">
                <i class="ti tabler-calendar-month me-1"></i> {{ __('calendar.actions.print_year') }}
            </a>
        @endif
    </div>
</div>

{{-- Separated Sidebar Card + Main FullCalendar Card --}}
<div class="school-cal-layout app-calendar-wrapper" id="schoolCalendarWrapper">
    {{-- Left Filter & Mini-Cal Card --}}
    <aside class="school-cal-sidebar-card app-calendar-sidebar" id="app-calendar-sidebar">
        <div class="p-3 border-bottom">
            @if($canManage)
                <button type="button" class="btn btn-primary w-100 fw-semibold" id="btnOpenAddEventModal">
                    <i class="ti tabler-plus me-1"></i> {{ __('calendar.actions.add_event') }}
                </button>
            @else
                <div class="d-flex align-items-center gap-2 text-muted small py-1">
                    <i class="ti tabler-eye text-primary"></i>
                    <span class="fw-semibold text-heading">{{ __('calendar.sidebar.readonly_view') }}</span>
                </div>
            @endif
        </div>

        {{-- Inline Mini Navigator --}}
        <div class="px-2 py-2 border-bottom d-flex justify-content-center">
            <div class="inline-calendar" id="calMiniFlatpickr"></div>
        </div>

        {{-- Category Filters --}}
        <div class="p-3 border-bottom">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <small class="text-uppercase text-muted fw-bold" style="letter-spacing: 0.05em;">{{ __('calendar.sidebar.categories') }}</small>
                <label class="form-check form-check-inline m-0 small" style="cursor: pointer;">
                    <input class="form-check-input" type="checkbox" id="calSelectAllCategories" checked>
                    <span class="form-check-label small">{{ __('calendar.sidebar.all') }}</span>
                </label>
            </div>

            <div class="d-flex flex-column gap-1">
                @foreach($categories as $catKey => $catMeta)
                    <label class="school-cal-filter-item">
                        <input class="form-check-input mt-0 js-cal-category-filter"
                               type="checkbox"
                               value="{{ $catKey }}"
                               checked>
                        <span class="school-cal-dot" style="background-color: {{ $catMeta['hex'] }};"></span>
                        <span class="small fw-medium text-heading">{{ $catMeta['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Linked Overlays --}}
        <div class="p-3 border-bottom">
            <small class="text-uppercase text-muted fw-bold d-block mb-2" style="letter-spacing: 0.05em;">{{ __('calendar.sidebar.linked_overlays') }}</small>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="calToggleExams" checked>
                <label class="form-check-label small" for="calToggleExams">
                    {{ __('calendar.sidebar.exam_schedules') }} <span class="badge bg-label-warning ms-1" style="font-size: 10px;">{{ __('calendar.sidebar.auto_badge') }}</span>
                </label>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="calToggleMilestones" checked>
                <label class="form-check-label small" for="calToggleMilestones">
                    {{ __('calendar.sidebar.session_milestones') }} <span class="badge bg-label-primary ms-1" style="font-size: 10px;">{{ __('calendar.sidebar.auto_badge') }}</span>
                </label>
            </div>
        </div>

        {{-- Upcoming Highlights --}}
        <div class="p-3">
            <small class="text-uppercase text-muted fw-bold d-block mb-2" style="letter-spacing: 0.05em;">{{ __('calendar.sidebar.upcoming_events') }}</small>
            <div class="d-flex flex-column gap-2">
                @forelse($upcomingEvents as $upEvent)
                    <div class="upcoming-event-row" style="border-left-color: {{ $upEvent->colorHex() }};">
                        <div class="fw-semibold small text-heading text-truncate">{{ $upEvent->localized('title', $upEvent->title) }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;">
                            {{ $upEvent->start_date->format('d M') }}
                            @if($upEvent->end_date->ne($upEvent->start_date))
                                – {{ $upEvent->end_date->format('d M') }}
                            @endif
                            · {{ $upEvent->categoryMeta()['short'] }}
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">{{ __('calendar.sidebar.no_upcoming') }}</p>
                @endforelse
            </div>
        </div>
    </aside>

    {{-- Main FullCalendar Card --}}
    <div class="school-cal-main-card app-calendar-content">
        <div class="app-overlay"></div>
        <div id="schoolCalendar"></div>
    </div>
</div>

{{-- Event Detail Modal (used for Read-Only portals & Linked Exams/Milestones) --}}
<div class="modal fade" id="calEventDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge rounded-pill" id="detailCategoryBadge">Event</span>
                    <span class="badge bg-label-secondary rounded-pill d-none" id="detailReadonlyBadge">{{ __('calendar.modal.linked_readonly') }}</span>
                    <span class="badge bg-label-danger rounded-pill d-none" id="detailHolidayBadge">{{ __('calendar.modal.school_holiday') }}</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('calendar.actions.close') }}"></button>
            </div>
            <div class="modal-body">
                <h5 class="fw-bold text-heading mb-1" id="detailTitle"></h5>
                <p class="text-muted small mb-3 d-none" id="detailTitleHi"></p>

                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti tabler-calendar text-primary"></i>
                        <span id="detailDateText" class="fw-medium"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 d-none" id="detailTimeRow">
                        <i class="ti tabler-clock text-info"></i>
                        <span id="detailTimeText"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 d-none" id="detailLocationRow">
                        <i class="ti tabler-map-pin text-danger"></i>
                        <span id="detailLocationText"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="ti tabler-users text-success"></i>
                        <span id="detailAudienceText"></span>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-3 bg-body-tertiary d-none" id="detailDescriptionBox">
                    <div class="small text-body" id="detailDescriptionText" style="white-space: pre-line;"></div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('calendar.actions.close') }}</button>
            </div>
        </div>
    </div>
</div>

@if($canManage)
{{-- Add / Edit School Event Modal --}}
<div class="modal fade" id="calEventFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="calEventForm" data-no-loading="true">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="calFormModalTitle">{{ __('calendar.modal.add_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('calendar.actions.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none mb-3" id="calFormErrors"></div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold" for="calInputTitle">{{ __('calendar.modal.event_title') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="calInputTitle" name="title" required placeholder="{{ __('calendar.modal.event_title_placeholder') }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold" for="calInputTitleHi">{{ __('calendar.modal.event_title_hi') }}</label>
                            <input type="text" class="form-control" id="calInputTitleHi" name="title_hi" placeholder="{{ __('calendar.modal.event_title_hi_placeholder') }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="calInputCategory">{{ __('calendar.modal.category') }} <span class="text-danger">*</span></label>
                            <select class="form-select" id="calInputCategory" name="category" required>
                                @foreach($categories as $catKey => $catMeta)
                                    <option value="{{ $catKey }}"
                                            data-color="{{ $catMeta['color'] }}"
                                            data-holiday="{{ $catMeta['default_holiday'] ? '1' : '0' }}">
                                        {{ $catMeta['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="calInputAudience">{{ __('calendar.modal.audience') }} <span class="text-danger">*</span></label>
                            <select class="form-select" id="calInputAudience" name="audience_type" required>
                                @foreach($audiences as $audKey => $audLabel)
                                    <option value="{{ $audKey }}">{{ $audLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 d-none" id="calClassTargetWrap">
                            <label class="form-label fw-semibold">{{ __('calendar.modal.select_classes') }} <span class="text-danger">*</span></label>
                            @if($classes->isEmpty())
                                <div class="text-muted small">{{ __('calendar.modal.no_classes') }}</div>
                            @else
                                <div class="row g-2 p-2 rounded-3 border bg-body-tertiary">
                                    @foreach($classes as $schoolClass)
                                        <div class="col-6 col-sm-4 col-md-3">
                                            <label class="form-check mb-0 small" style="cursor: pointer;">
                                                <input class="form-check-input js-cal-target-class"
                                                       type="checkbox"
                                                       name="target_class_ids[]"
                                                       value="{{ $schoolClass->id }}">
                                                <span class="form-check-label">{{ $schoolClass->name }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="calInputStartDate">{{ __('calendar.modal.start_date') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control flatpickr-input" id="calInputStartDate" name="start_date" placeholder="YYYY-MM-DD" autocomplete="off" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="calInputEndDate">{{ __('calendar.modal.end_date') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control flatpickr-input" id="calInputEndDate" name="end_date" placeholder="YYYY-MM-DD" autocomplete="off" required>
                        </div>

                        <div class="col-md-4 d-flex align-items-end pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="calInputAllDay" name="all_day" checked>
                                <label class="form-check-label fw-semibold" for="calInputAllDay">{{ __('calendar.modal.all_day') }}</label>
                            </div>
                        </div>

                        <div class="col-md-6 d-none cal-time-row">
                            <label class="form-label fw-semibold" for="calInputStartTime">{{ __('calendar.modal.start_time') }}</label>
                            <input type="text" class="form-control flatpickr-input" id="calInputStartTime" name="start_time" value="09:00" placeholder="HH:MM" autocomplete="off">
                        </div>
                        <div class="col-md-6 d-none cal-time-row">
                            <label class="form-label fw-semibold" for="calInputEndTime">{{ __('calendar.modal.end_time') }}</label>
                            <input type="text" class="form-control flatpickr-input" id="calInputEndTime" name="end_time" value="11:00" placeholder="HH:MM" autocomplete="off">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold d-block">{{ __('calendar.modal.color_badge') }}</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($colors as $colorKey => $colorMeta)
                                    <div>
                                        <input type="radio" class="btn-check" name="color" id="calColor_{{ $colorKey }}" value="{{ $colorKey }}" {{ $colorKey === 'primary' ? 'checked' : '' }}>
                                        <label class="color-pill-radio" for="calColor_{{ $colorKey }}">
                                            <span class="school-cal-dot" style="background-color: {{ $colorMeta['hex'] }};"></span>
                                            <span>{{ $colorMeta['label'] }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="calInputLocation">{{ __('calendar.modal.location') }}</label>
                            <input type="text" class="form-control" id="calInputLocation" name="location" placeholder="{{ __('calendar.modal.location_placeholder') }}">
                        </div>

                        <div class="col-md-6 d-flex flex-column justify-content-end gap-2 pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="calInputIsHoliday" name="is_holiday">
                                <label class="form-check-label small fw-medium" for="calInputIsHoliday">
                                    {{ __('calendar.modal.counts_as_holiday') }}
                                </label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="calInputIsPublished" name="is_published" checked>
                                <label class="form-check-label small fw-medium" for="calInputIsPublished">
                                    {{ __('calendar.modal.is_published') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="calInputDescription">{{ __('calendar.modal.description') }}</label>
                            <textarea class="form-control" id="calInputDescription" name="description" rows="3" placeholder="{{ __('calendar.modal.description_placeholder') }}"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top justify-content-between">
                    <button type="button" class="btn btn-outline-danger d-none" id="btnDeleteCalEvent">
                        <i class="ti tabler-trash me-1"></i> {{ __('calendar.actions.delete') }}
                    </button>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('calendar.actions.cancel') }}</button>
                        <button type="submit" class="btn btn-primary fw-semibold" id="btnSaveCalEvent">
                            <i class="ti tabler-device-floppy me-1"></i> {{ __('calendar.actions.save') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
