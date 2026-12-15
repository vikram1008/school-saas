@extends('layouts.tenant')

@php
    $year = (int) ($yearData['year'] ?? now()->year);
    $months = $yearData['months'] ?? [];
    $summary = $yearData['summary'] ?? ['total_days' => 365, 'sundays' => 52, 'holiday_days' => 0, 'working_days' => 313, 'total_events' => 0];
    $highlights = $yearData['highlights'] ?? [];
    $itemsByDate = $yearData['items_by_date'] ?? [];
@endphp

@section('title', __('calendar.year_view.page_title', ['year' => $year]))

@section('page-style')
<style>
    .year-month-card {
        border: 1px solid var(--bs-border-color);
        border-radius: 0.9rem;
        background: var(--bs-card-bg);
        overflow: hidden;
        height: 100%;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .year-month-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    }

    .year-month-head {
        padding: 0.65rem 0.9rem;
        border-bottom: 1px solid var(--bs-border-color);
        background: var(--bs-body-bg);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .year-mini-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        text-align: center;
        font-size: 0.78rem;
    }

    .year-mini-table th {
        padding: 0.35rem 0.15rem;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--bs-secondary-color);
        border-bottom: 1px solid var(--bs-border-color);
    }

    .year-mini-table th.is-sun {
        color: #ea5455;
    }

    .year-mini-table td {
        padding: 0.22rem 0.1rem;
        vertical-align: middle;
    }

    .year-day-btn {
        width: 28px;
        height: 28px;
        border-radius: 0.45rem;
        border: 1px solid transparent;
        background: transparent;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--bs-heading-color);
        position: relative;
        cursor: pointer;
        padding: 0;
        line-height: 1;
    }

    .year-day-btn:hover {
        background: rgba(105, 108, 255, 0.1);
    }

    .year-day-btn.is-outside {
        color: var(--bs-secondary-color);
        opacity: 0.3;
        pointer-events: none;
    }

    .year-day-btn.is-sunday:not(.is-outside) {
        color: #ea5455;
    }

    .year-day-btn.is-holiday:not(.is-outside) {
        background: rgba(234, 84, 85, 0.14);
        color: #b91c1c;
        border-color: rgba(234, 84, 85, 0.35);
    }

    .year-day-btn.has-event:not(.is-holiday):not(.is-outside) {
        background: rgba(105, 108, 255, 0.1);
        border-color: rgba(105, 108, 255, 0.28);
    }

    .year-day-btn.is-today {
        box-shadow: 0 0 0 2px #696cff;
        font-weight: 800;
    }

    .year-day-dots {
        display: flex;
        gap: 2px;
        position: absolute;
        bottom: 2px;
    }

    .year-day-dot {
        width: 4px;
        height: 4px;
        border-radius: 50%;
    }

    .cal-stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.42rem 0.85rem;
        border-radius: 0.65rem;
        border: 1px solid var(--bs-border-color);
        background: var(--bs-card-bg);
        font-size: 0.8rem;
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-label-primary rounded-pill">{{ $portalBadge ?? __('calendar.menu.title') }}</span>
                @if(!empty($activeYear))
                    <span class="badge bg-label-info rounded-pill">{{ __('calendar.stats.session') }} {{ $activeYear->name }}</span>
                @endif
            </div>
            <h4 class="fw-bold mb-1 text-heading">{{ __('calendar.year_view.heading', ['year' => $year]) }}</h4>
            <p class="text-muted small mb-0">{{ __('calendar.year_view.subheading') }}</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group">
                <a href="{{ route($yearRouteName, ['year' => $year - 1]) }}" class="btn btn-outline-secondary">‹ {{ $year - 1 }}</a>
                <span class="btn btn-outline-secondary fw-bold disabled">{{ $year }}</span>
                <a href="{{ route($yearRouteName, ['year' => $year + 1]) }}" class="btn btn-outline-secondary">{{ $year + 1 }} ›</a>
            </div>

            <a href="{{ $calendarUrl }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                <i class="ti tabler-calendar me-1"></i> {{ __('calendar.actions.month_view') }}
            </a>

            <a href="{{ $printYearUrl }}" target="_blank" class="btn btn-primary btn-sm fw-semibold">
                <i class="ti tabler-printer me-1"></i> {{ __('calendar.actions.print_year') }}
            </a>
        </div>
    </div>

    {{-- Yearly Stats & Legend --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="cal-stat-chip">
                <i class="ti tabler-calendar text-secondary"></i>
                <span class="text-muted">{{ __('calendar.year_view.total_days') }}:</span>
                <strong class="text-heading">{{ $summary['total_days'] }}</strong>
            </span>
            <span class="cal-stat-chip">
                <i class="ti tabler-sun text-warning"></i>
                <span class="text-muted">{{ __('calendar.year_view.total_sundays') }}:</span>
                <strong class="text-heading">{{ $summary['sundays'] }}</strong>
            </span>
            <span class="cal-stat-chip">
                <i class="ti tabler-calendar-off text-danger"></i>
                <span class="text-muted">{{ __('calendar.year_view.total_holidays') }}:</span>
                <strong class="text-danger">{{ $summary['holiday_days'] }}</strong>
            </span>
            <span class="cal-stat-chip">
                <i class="ti tabler-briefcase text-success"></i>
                <span class="text-muted">{{ __('calendar.year_view.total_working') }}:</span>
                <strong class="text-success">{{ $summary['working_days'] }}</strong>
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3 small">
            @foreach($categories as $catMeta)
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:{{ $catMeta['hex'] }};"></span>
                    <span>{{ $catMeta['label'] }}</span>
                </span>
            @endforeach
        </div>
    </div>

    <div class="alert alert-light border d-flex align-items-center gap-2 py-2 px-3 small mb-4">
        <i class="ti tabler-info-circle text-primary"></i>
        <span>{{ __('calendar.year_view.click_day_hint') }}</span>
    </div>

    {{-- 12 Months Grid --}}
    <div class="row g-4 mb-4">
        @foreach($months as $mNum => $mData)
            <div class="col-md-6 col-xl-4">
                <div class="year-month-card">
                    <div class="year-month-head">
                        <div>
                            <h6 class="fw-bold mb-0 text-heading">{{ $mData['month_name'] }} {{ $year }}</h6>
                            <small class="text-muted" style="font-size: 0.72rem;">
                                {{ __('calendar.year_view.working_pill', ['count' => $mData['summary']['working_days']]) }}
                                · {{ __('calendar.year_view.holiday_pill', ['count' => $mData['summary']['holiday_days']]) }}
                            </small>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <a href="{{ $calendarUrl }}?month={{ $mNum }}&year={{ $year }}"
                               class="btn btn-xs btn-label-primary rounded-pill"
                               title="{{ __('calendar.actions.month_view') }}">
                                {{ __('calendar.year_view.open_month') }}
                            </a>
                            <a href="{{ route($printRouteName, ['month' => $mNum, 'year' => $year]) }}"
                               target="_blank"
                               class="btn btn-xs btn-icon btn-label-secondary rounded-pill"
                               title="{{ __('calendar.actions.print_month') }}">
                                <i class="ti tabler-printer"></i>
                            </a>
                        </div>
                    </div>

                    <div class="p-2">
                        <table class="year-mini-table">
                            <thead>
                                <tr>
                                    <th class="is-sun">{{ __('calendar.print.weekdays_narrow.sun') }}</th>
                                    <th>{{ __('calendar.print.weekdays_narrow.mon') }}</th>
                                    <th>{{ __('calendar.print.weekdays_narrow.tue') }}</th>
                                    <th>{{ __('calendar.print.weekdays_narrow.wed') }}</th>
                                    <th>{{ __('calendar.print.weekdays_narrow.thu') }}</th>
                                    <th>{{ __('calendar.print.weekdays_narrow.fri') }}</th>
                                    <th>{{ __('calendar.print.weekdays_narrow.sat') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($mData['weeks'] as $week)
                                    <tr>
                                        @foreach($week as $cell)
                                            @php
                                                $dayEvents = $cell['events'] ?? [];
                                                $btnClasses = ['year-day-btn'];
                                                if (! $cell['in_month']) {
                                                    $btnClasses[] = 'is-outside';
                                                }
                                                if ($cell['is_sunday']) {
                                                    $btnClasses[] = 'is-sunday';
                                                }
                                                if ($cell['is_holiday']) {
                                                    $btnClasses[] = 'is-holiday';
                                                }
                                                if ($cell['is_today'] && $cell['in_month']) {
                                                    $btnClasses[] = 'is-today';
                                                }
                                                if (! empty($dayEvents)) {
                                                    $btnClasses[] = 'has-event';
                                                }
                                                $titles = collect($dayEvents)->pluck('title')->implode(', ');
                                            @endphp
                                            <td>
                                                <button type="button"
                                                        class="{{ implode(' ', $btnClasses) }} js-year-day-btn"
                                                        data-date="{{ $cell['date_string'] }}"
                                                        title="{{ $titles }}">
                                                    <span>{{ $cell['day_number'] }}</span>
                                                    @if(!empty($dayEvents))
                                                        <span class="year-day-dots">
                                                            @foreach(array_slice($dayEvents, 0, 3) as $ev)
                                                                <span class="year-day-dot" style="background: {{ $ev['extendedProps']['colorHex'] ?? '#696cff' }};"></span>
                                                            @endforeach
                                                        </span>
                                                    @endif
                                                </button>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Annual Events & Holidays Index --}}
    <div class="card border shadow-none" style="border-radius: 1rem;">
        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">{{ __('calendar.year_view.all_events_title', ['year' => $year]) }}</h6>
            <span class="badge bg-label-primary rounded-pill">{{ __('calendar.year_view.events_count', ['count' => count($highlights)]) }}</span>
        </div>
        <div class="card-body p-3">
            @if(empty($highlights))
                <p class="text-muted small mb-0">{{ __('calendar.year_view.no_year_events', ['year' => $year]) }}</p>
            @else
                <div class="row g-2">
                    @foreach($highlights as $hl)
                        @php
                            $hp = $hl['extendedProps'] ?? [];
                            $hStart = $hp['startDate'] ?? $hl['start'];
                            $hEnd = $hp['endDate'] ?? $hStart;
                            $dateText = \App\Services\SchoolCalendarService::formatDateRangeLabel($hStart, $hEnd, true);
                        @endphp
                        <div class="col-md-6 col-lg-4">
                            <div class="p-2 px-3 rounded-3 border d-flex align-items-start gap-2 h-100">
                                <span class="rounded-circle flex-shrink-0 mt-1" style="width:9px;height:9px;background:{{ $hp['colorHex'] ?? '#696cff' }};"></span>
                                <div class="min-width-0">
                                    <div class="fw-semibold small text-heading">{{ $hl['title'] }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $dateText }} · {{ $hp['categoryLabel'] ?? '' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Day Events Inspector Modal --}}
<div class="modal fade" id="yearDayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold" id="yearDayModalTitle"></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('calendar.actions.close') }}"></button>
            </div>
            <div class="modal-body" id="yearDayModalBody"></div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">{{ __('calendar.actions.close') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemsByDate = @json($itemsByDate);
    const noEventsText = @json(__('calendar.year_view.no_day_events'));
    const titleTemplate = @json(__('calendar.year_view.day_events_title', ['date' => '__DATE__']));
    const modalEl = document.getElementById('yearDayModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const titleEl = document.getElementById('yearDayModalTitle');
    const bodyEl = document.getElementById('yearDayModalBody');

    document.querySelectorAll('.js-year-day-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!modal) return;
            const dateStr = btn.dataset.date;
            const events = itemsByDate[dateStr] || [];
            titleEl.textContent = titleTemplate.replace('__DATE__', dateStr);

            if (events.length === 0) {
                bodyEl.innerHTML = `<p class="text-muted small mb-0">${noEventsText}</p>`;
            } else {
                bodyEl.innerHTML = events.map(ev => {
                    const p = ev.extendedProps || {};
                    const color = p.color || 'primary';
                    const loc = p.location ? `<div class="text-muted small mt-1"><i class="ti tabler-map-pin me-1"></i>${p.location}</div>` : '';
                    const desc = p.description ? `<div class="small mt-1">${p.description}</div>` : '';
                    return `
                        <div class="p-3 rounded-3 border mb-2">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="badge bg-label-${color}">${p.categoryLabel || ''}</span>
                                <small class="text-muted">${p.audienceLabel || ''}</small>
                            </div>
                            <div class="fw-bold text-heading">${ev.title}</div>
                            ${loc}${desc}
                        </div>
                    `;
                }).join('');
            }
            modal.show();
        });
    });
});
</script>
@endsection
