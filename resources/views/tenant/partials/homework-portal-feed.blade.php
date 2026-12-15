@once
<style>
    .hw-portal-desc.is-collapsed {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>
@endonce

@php
    $statusMeta = \App\Models\HomeworkSubmission::statusMeta();
    $weekStart = $referenceDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $weekEnd = $referenceDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
    $prevDate = $viewMode === 'daily'
        ? $referenceDate->copy()->subDay()->toDateString()
        : $referenceDate->copy()->subWeek()->toDateString();
    $nextDate = $viewMode === 'daily'
        ? $referenceDate->copy()->addDay()->toDateString()
        : $referenceDate->copy()->addWeek()->toDateString();
@endphp

{{-- Summary KPIs --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-stat-card
            :title="__('homework.stats.total')"
            :value="$summary['total'] ?? 0"
            icon="notebook"
            color="primary"
        />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card
            :title="__('homework.stats.homework')"
            :value="$summary['homework_count'] ?? 0"
            icon="home-edit"
            color="warning"
        />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card
            :title="__('homework.stats.classwork')"
            :value="$summary['classwork_count'] ?? 0"
            icon="chalkboard"
            color="info"
        />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card
            :title="__('homework.stats.checked')"
            :value="$summary['checked_count'] ?? 0"
            icon="circle-check"
            color="success"
        />
    </div>
</div>

{{-- Daily / Weekly Filter Toolbar --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ $filterAction }}" class="row g-3 align-items-end">
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 border-bottom">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ $filterAction . '?' . http_build_query(array_merge(request()->except('page'), ['view' => 'daily'])) }}"
                       class="btn {{ $viewMode === 'daily' ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="ti tabler-calendar-event me-1"></i>{{ __('homework.filters.daily') }}
                    </a>
                    <a href="{{ $filterAction . '?' . http_build_query(array_merge(request()->except('page'), ['view' => 'weekly'])) }}"
                       class="btn {{ $viewMode === 'weekly' ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="ti tabler-calendar-week me-1"></i>{{ __('homework.filters.weekly') }}
                    </a>
                    <a href="{{ $filterAction . '?' . http_build_query(array_merge(request()->except('page'), ['view' => 'all'])) }}"
                       class="btn {{ $viewMode === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="ti tabler-list me-1"></i>{{ __('homework.filters.all') }}
                    </a>
                </div>

                @if($viewMode !== 'all')
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ $filterAction . '?' . http_build_query(array_merge(request()->except('page'), ['view' => $viewMode, 'date' => $prevDate])) }}"
                           class="btn btn-sm btn-icon btn-label-secondary" title="{{ __('homework.filters.previous') }}">
                            <i class="ti tabler-chevron-left"></i>
                        </a>
                        <span class="badge bg-label-primary px-3 py-2 fw-semibold">
                            @if($viewMode === 'daily')
                                {{ $referenceDate->format('D, d M Y') }}
                            @else
                                {{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }}
                            @endif
                        </span>
                        <a href="{{ $filterAction . '?' . http_build_query(array_merge(request()->except('page'), ['view' => $viewMode, 'date' => $nextDate])) }}"
                           class="btn btn-sm btn-icon btn-label-secondary" title="{{ __('homework.filters.next') }}">
                            <i class="ti tabler-chevron-right"></i>
                        </a>
                    </div>
                @endif
            </div>

            <input type="hidden" name="view" value="{{ $viewMode }}">

            @if($viewMode !== 'all')
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <x-date-picker
                        name="date"
                        id="hwPortalFilterDate"
                        :label="__('homework.filters.date')"
                        :value="$referenceDate->toDateString()"
                        :placeholder="__('homework.filters.select_date')"
                    />
                </div>
            @endif

            <div class="{{ $viewMode !== 'all' ? 'col-lg-3' : 'col-lg-4' }} col-md-6 col-sm-6">
                <label class="form-label app-form-label">{{ __('homework.filters.subject') }}</label>
                <select name="subject" class="form-select">
                    <option value="">{{ __('homework.filters.all_subjects') }}</option>
                    @foreach($subjects as $subj)
                        <option value="{{ $subj }}" {{ mb_strtolower(trim((string) ($filters['subject'] ?? ''))) === mb_strtolower(trim($subj)) ? 'selected' : '' }}>
                            {{ $subj }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="{{ $viewMode !== 'all' ? 'col-lg-3' : 'col-lg-4' }} col-md-6 col-sm-6">
                <label class="form-label app-form-label">{{ __('homework.filters.type') }}</label>
                <select name="type" class="form-select">
                    <option value="">{{ __('homework.filters.all_types') }}</option>
                    <option value="homework" {{ ($filters['type'] ?? '') === 'homework' ? 'selected' : '' }}>{{ __('homework.types.homework') }}</option>
                    <option value="classwork" {{ ($filters['type'] ?? '') === 'classwork' ? 'selected' : '' }}>{{ __('homework.types.classwork') }}</option>
                </select>
            </div>

            <div class="{{ $viewMode !== 'all' ? 'col-lg-3' : 'col-lg-4' }} col-md-6 col-sm-6">
                <label class="form-label app-form-label">{{ __('homework.filters.status') }}</label>
                <select name="status" class="form-select">
                    <option value="">{{ __('homework.filters.all_statuses') }}</option>
                    @foreach($statusMeta as $key => $meta)
                        <option value="{{ $key }}" {{ ($filters['status'] ?? '') === $key ? 'selected' : '' }}>
                            {{ __('homework.statuses.' . $key) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-1">
                <a href="{{ $filterAction }}" class="btn btn-label-secondary">
                    <i class="ti tabler-refresh me-1"></i> {{ __('homework.filters.reset') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="ti tabler-filter me-1"></i> {{ __('homework.filters.apply') }}
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Homework & Classwork Feed --}}
<div class="d-flex flex-column gap-3">
    @forelse($homeworks as $hw)
        @php
            $submission = $hw->submissions->first();
            $statusKey = $submission?->status ?? 'pending';
            $statusInfo = $statusMeta[$statusKey] ?? $statusMeta['pending'];
            $isOverdue = $hw->isDueSoonOrOverdue() && $statusKey === 'pending';
            $accentColor = $hw->type === 'classwork' ? 'var(--bs-info)' : 'var(--bs-primary)';
        @endphp
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="homework-{{ $hw->id }}" style="border-left: 4px solid {{ $accentColor }} !important;">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                    <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                        <span class="avatar-initial rounded-3 bg-label-{{ $hw->type === 'classwork' ? 'info' : 'primary' }}" style="width:46px;height:46px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="ti {{ $hw->type === 'classwork' ? 'tabler-chalkboard' : 'tabler-notebook' }} fs-4"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="badge bg-label-{{ $hw->type === 'classwork' ? 'info' : 'primary' }} rounded-pill">
                                    {{ $hw->type === 'classwork' ? __('homework.types.classwork') : __('homework.types.homework') }}
                                </span>
                                <span class="badge bg-label-secondary rounded-pill">{{ $hw->subject_name }}</span>
                                <h5 class="fw-bold mb-0 text-heading">{{ $hw->title }}</h5>
                            </div>
                            @if($hw->title_hi)
                                <p class="text-muted small mb-0">{{ $hw->title_hi }}</p>
                            @endif
                            <div class="text-muted small mt-1 d-flex align-items-center flex-wrap gap-2">
                                <span>
                                    <i class="ti tabler-calendar me-1"></i>{{ __('homework.portal.assigned_on') }} <strong>{{ $hw->work_date?->format('d M Y') }}</strong>
                                </span>
                                @if($hw->creator)
                                    <span>· {{ __('homework.portal.by_teacher', ['name' => $hw->creator->name]) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                        @if($hw->due_date)
                            <span class="badge bg-label-{{ $isOverdue ? 'danger' : 'warning' }} rounded-pill px-3 py-1">
                                <i class="ti tabler-calendar-due me-1"></i>
                                {{ __('homework.portal.due', ['date' => $hw->due_date->format('d M Y')]) }}
                            </span>
                        @endif
                        <span class="badge bg-label-{{ $statusInfo['color'] }} rounded-pill px-3 py-1">
                            <i class="ti {{ $statusInfo['icon'] }} me-1"></i>
                            {{ __('homework.statuses.' . $statusKey) }}
                        </span>
                    </div>
                </div>

                @if($hw->description)
                    <div class="border-top mt-3 pt-3">
                        <div class="text-heading hw-portal-desc is-collapsed" id="hwDesc-{{ $hw->id }}" style="line-height: 1.65;">
                            {!! nl2br(e(trim($hw->description))) !!}
                        </div>
                        <button type="button"
                                class="btn btn-xs btn-label-secondary rounded-pill mt-2 hw-desc-toggle"
                                data-target="hwDesc-{{ $hw->id }}"
                                aria-expanded="false">
                            <i class="ti tabler-chevron-down me-1"></i>
                            <span class="hw-desc-toggle-label">{{ __('homework.portal.read_more') }}</span>
                        </button>
                    </div>
                @endif

                @if($submission?->remarks)
                    <div class="alert alert-secondary mt-3 mb-0 py-2 px-3 small">
                        <i class="ti tabler-message-circle me-1"></i>
                        <strong>{{ __('homework.portal.teacher_remarks') }}</strong> {{ $submission->remarks }}
                    </div>
                @endif

                @if($hw->attachments->isNotEmpty())
                    <div class="border-top mt-3 pt-3 d-flex flex-wrap gap-2">
                        @foreach($hw->attachments as $attachment)
                            <a href="{{ $downloadUrlBuilder($hw, $attachment) }}"
                               class="btn btn-sm btn-outline-primary rounded-pill">
                                <i class="ti tabler-download me-1"></i>
                                {{ $attachment->file_name }}
                                <span class="text-muted ms-1">({{ $attachment->formattedSize() }})</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="notebook-off"
                    color="primary"
                    :title="__('homework.portal.empty_title')"
                    :description="__('homework.portal.empty_desc')"
                />
            </div>
        </div>
    @endforelse
</div>

@if($homeworks->hasPages())
    <div class="mt-4">
        {{ $homeworks->links() }}
    </div>
@endif

@pushOnce('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const readMoreText = @json(__('homework.portal.read_more'));
    const showLessText = @json(__('homework.portal.show_less'));

    document.querySelectorAll('.hw-desc-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const descEl = targetId ? document.getElementById(targetId) : null;
            if (!descEl) return;

            const isNowExpanded = descEl.classList.toggle('is-collapsed') === false;
            btn.setAttribute('aria-expanded', isNowExpanded ? 'true' : 'false');

            const icon = btn.querySelector('i');
            const label = btn.querySelector('.hw-desc-toggle-label');
            if (icon) {
                icon.className = isNowExpanded ? 'ti tabler-chevron-up me-1' : 'ti tabler-chevron-down me-1';
            }
            if (label) {
                label.textContent = isNowExpanded ? showLessText : readMoreText;
            }
        });
    });
});
</script>
@endPushOnce
