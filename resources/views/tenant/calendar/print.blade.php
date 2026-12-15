@php
    use App\Models\SchoolSettings;
    use Carbon\Carbon;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $month = (int) ($wall['month'] ?? now()->month);
    $year = (int) ($wall['year'] ?? now()->year);
    $monthName = strtoupper((string) ($wall['month_name'] ?? Carbon::createFromDate($year, $month, 1)->format('F')));
    $weeks = $wall['weeks'] ?? [];
    $highlights = $wall['highlights'] ?? [];
    $summary = $wall['summary'] ?? ['total_days' => 30, 'sundays' => 4, 'holiday_days' => 0, 'working_days' => 26];

    $currentDate = Carbon::createFromDate($year, $month, 1);
    $prevMonth = $currentDate->copy()->subMonth();
    $nextMonth = $currentDate->copy()->addMonth();
    $printRouteName = $printRouteName ?? 'tenant.calendar.print';
    $printYearRouteName = $printYearRouteName ?? 'tenant.calendar.print-year';

    $monthsList = [];
    for ($m = 1; $m <= 12; $m++) {
        $monthsList[$m] = Carbon::createFromDate($year, $m, 1)->format('F');
    }

    $colorBgMap = [
        'primary' => ['bg' => '#eef2ff', 'text' => '#3730a3', 'border' => '#696cff'],
        'danger' => ['bg' => '#fef2f2', 'text' => '#991b1b', 'border' => '#ea5455'],
        'warning' => ['bg' => '#fffbeb', 'text' => '#92400e', 'border' => '#ff9f43'],
        'success' => ['bg' => '#ecfdf5', 'text' => '#065f46', 'border' => '#28c76f'],
        'info' => ['bg' => '#ecfeff', 'text' => '#155e75', 'border' => '#00cfe8'],
        'secondary' => ['bg' => '#f1f5f9', 'text' => '#334155', 'border' => '#64748b'],
    ];

    $weekCount = max(5, count($weeks));
    $cellHeight = $weekCount >= 6 ? '74px' : '86px';
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', __('calendar.menu.title') . ' — ' . $monthName . ' ' . $year)

@section('print-styles')
<style>
    @page {
        size: A4 landscape;
        margin: 6mm;
    }

    .print-sheet {
        border-radius: 6px;
        border: 1px solid #94a3b8;
    }

    /* Clean, Ink-Saving Print-Friendly Header */
    .wall-header {
        background: #ffffff;
        color: #0f172a;
        padding: 12px 18px 10px;
        border-top: 3px solid var(--brand);
        border-bottom: 2px solid #1e293b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .wall-brand-wrap {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex: 1;
    }

    .wall-logo {
        width: 48px;
        height: 48px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 3px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .wall-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }

    .wall-school-name {
        font-size: 17px;
        font-weight: 800;
        letter-spacing: 0.015em;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
        color: #0f172a;
    }

    .wall-school-hi {
        font-size: 11.5px;
        font-weight: 600;
        color: #334155;
        margin: 1px 0 0;
    }

    .wall-school-meta {
        font-size: 10px;
        color: #475569;
        margin: 2px 0 0;
        line-height: 1.35;
    }

    .wall-month-card {
        flex-shrink: 0;
        text-align: right;
        background: #f8fafc;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        padding: 7px 14px;
        min-width: 215px;
    }

    .wall-month-kicker {
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #475569;
        margin-bottom: 2px;
    }

    .wall-month-title {
        font-size: 20px;
        font-weight: 800;
        letter-spacing: 0.03em;
        line-height: 1.1;
        color: #0f172a;
        margin: 0;
    }

    .wall-month-sub {
        margin-top: 3px;
        font-size: 10px;
        color: #334155;
        font-weight: 600;
    }

    /* Wall Grid */
    .wall-body {
        padding: 10px 16px 12px;
    }

    .wall-grid-wrap {
        border: 1.5px solid #94a3b8;
        border-radius: 6px;
        overflow: hidden;
    }

    .wall-grid {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        margin: 0;
    }

    .wall-grid thead th {
        background: #f1f5f9;
        color: #0f172a;
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        text-align: center;
        padding: 6px 4px;
        border-bottom: 1.5px solid #94a3b8;
        border-right: 1px solid #cbd5e1;
    }

    .wall-grid thead th:last-child {
        border-right: none;
    }

    .wall-grid thead th.wall-sun-head {
        background: #fef2f2;
        color: #991b1b;
    }

    .wall-grid tbody td {
        height: {{ $cellHeight }};
        vertical-align: top;
        padding: 4px 5px;
        border-right: 1px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
        background: #ffffff;
        overflow: hidden;
    }

    .wall-grid tbody tr:last-child td {
        border-bottom: none;
    }

    .wall-grid tbody td:last-child {
        border-right: none;
    }

    .wall-grid tbody td.wall-cell-outside {
        background: #f8fafc;
    }

    .wall-grid tbody td.wall-cell-sunday:not(.wall-cell-outside) {
        background: #fffafa;
    }

    .wall-grid tbody td.wall-cell-holiday:not(.wall-cell-outside) {
        background: #fef2f2;
    }

    .wall-cell-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        margin-bottom: 3px;
    }

    .wall-day-num {
        font-size: 13px;
        font-weight: 800;
        line-height: 1;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }

    .wall-cell-outside .wall-day-num {
        color: #94a3b8;
        font-weight: 600;
    }

    .wall-cell-sunday:not(.wall-cell-outside) .wall-day-num,
    .wall-cell-holiday:not(.wall-cell-outside) .wall-day-num {
        color: #b91c1c;
    }

    .wall-holiday-tag {
        font-size: 7.5px;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #991b1b;
        background: #fee2e2;
        border: 1px solid #fecaca;
        border-radius: 3px;
        padding: 1px 4px;
        line-height: 1.1;
    }

    .wall-events-stack {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .wall-event-chip {
        display: block;
        font-size: 9px;
        font-weight: 600;
        line-height: 1.22;
        padding: 2px 4px;
        border-radius: 3px;
        border-left: 2.5px solid #696cff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .wall-more-pill {
        font-size: 8.5px;
        font-weight: 700;
        color: #475569;
        padding-left: 2px;
    }

    /* Bottom Legend + Highlights */
    .wall-bottom-bar {
        margin-top: 10px;
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 10px;
        align-items: stretch;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .wall-box {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 8px 11px;
        background: #f8fafc;
    }

    .wall-box-title {
        font-size: 9.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #334155;
        margin: 0 0 6px;
    }

    .wall-highlights-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 4px 12px;
    }

    .wall-highlight-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 10px;
        line-height: 1.3;
        min-width: 0;
    }

    .wall-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .wall-highlight-date {
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
    }

    .wall-highlight-name {
        color: #334155;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wall-legend-row {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 10px;
        margin-bottom: 8px;
    }

    .wall-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 9.5px;
        font-weight: 600;
        color: #334155;
    }

    .wall-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 6px;
    }

    .wall-stat-mini {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        padding: 4px 6px;
        text-align: center;
    }

    .wall-stat-num {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }

    .wall-stat-lbl {
        font-size: 8.5px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        font-weight: 700;
    }

    @media print {
        .print-sheet {
            border-radius: 4px !important;
        }
    }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <a href="{{ $backUrl ?? route('tenant.calendar.index') }}" class="print-btn print-btn-outline">
            ← {{ __('calendar.actions.back_to_calendar') }}
        </a>
        <a href="{{ route($printRouteName, ['month' => $prevMonth->month, 'year' => $prevMonth->year]) }}"
           class="print-btn print-btn-light">
            ‹ {{ $prevMonth->format('M Y') }}
        </a>
        <form method="GET" action="{{ route($printRouteName) }}" class="d-inline-flex align-items-center gap-1" style="display:inline-flex;gap:6px;align-items:center;">
            <select name="month" class="print-btn print-btn-light" style="padding:6px 10px;">
                @foreach($monthsList as $mNum => $mLabel)
                    <option value="{{ $mNum }}" {{ $mNum === $month ? 'selected' : '' }}>{{ $mLabel }}</option>
                @endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" min="2020" max="2100"
                   class="print-btn print-btn-light" style="width:76px;padding:6px 8px;">
            <button type="submit" class="print-btn print-btn-outline-brand">{{ __('calendar.actions.go') }}</button>
        </form>
        <a href="{{ route($printRouteName, ['month' => $nextMonth->month, 'year' => $nextMonth->year]) }}"
           class="print-btn print-btn-light">
            {{ $nextMonth->format('M Y') }} ›
        </a>
    </div>

    <div class="print-toolbar-end">
        <a href="{{ route($printYearRouteName, ['year' => $year]) }}" class="print-btn print-btn-outline-brand">
            {{ __('calendar.actions.print_year') }}
        </a>
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            {{ __('calendar.actions.print_wall_calendar') }}
        </button>
    </div>
@endsection

@section('sheet')
    {{-- Clean Print-Friendly Header --}}
    <div class="wall-header">
        <div class="wall-brand-wrap">
            @if($sch?->logo)
                <div class="wall-logo">
                    <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.wall-logo').style.display='none'">
                </div>
            @endif
            <div style="min-width: 0;">
                <h1 class="wall-school-name">{{ $sch?->school_name ?: config('app.name') }}</h1>
                @if($sch?->school_name_hi)
                    <p class="wall-school-hi">{{ $sch->school_name_hi }}</p>
                @endif
                <p class="wall-school-meta">
                    @if($sch?->tagline)
                        <em>{{ $sch->tagline }}</em>
                        @if($sch?->full_address || $sch?->phone || $sch?->email) &nbsp;·&nbsp; @endif
                    @endif
                    @if($sch?->full_address){{ $sch->full_address }}@endif
                    @if($sch?->phone) &nbsp;·&nbsp; {{ $sch->phone }} @endif
                    @if($sch?->email) &nbsp;·&nbsp; {{ $sch->email }} @endif
                </p>
            </div>
        </div>

        <div class="wall-month-card">
            <div class="wall-month-kicker">{{ $portalLabel ?? __('calendar.print.official_title') }}</div>
            <h2 class="wall-month-title">{{ $monthName }} {{ $year }}</h2>
            <div class="wall-month-sub">
                @if(!empty($activeYear))
                    {{ __('calendar.stats.session') }} {{ $activeYear->name }} &nbsp;·&nbsp;
                @endif
                {{ __('calendar.print.working_days_count', ['count' => $summary['working_days']]) }}
            </div>
        </div>
    </div>

    {{-- Wall Calendar Body --}}
    <div class="wall-body">
        <div class="wall-grid-wrap">
            <table class="wall-grid">
                <thead>
                    <tr>
                        <th class="wall-sun-head">{{ __('calendar.print.weekdays.sun') }}</th>
                        <th>{{ __('calendar.print.weekdays.mon') }}</th>
                        <th>{{ __('calendar.print.weekdays.tue') }}</th>
                        <th>{{ __('calendar.print.weekdays.wed') }}</th>
                        <th>{{ __('calendar.print.weekdays.thu') }}</th>
                        <th>{{ __('calendar.print.weekdays.fri') }}</th>
                        <th>{{ __('calendar.print.weekdays.sat') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($weeks as $week)
                        <tr>
                            @foreach($week as $cell)
                                @php
                                    $classes = [];
                                    if (! $cell['in_month']) {
                                        $classes[] = 'wall-cell-outside';
                                    }
                                    if ($cell['is_sunday']) {
                                        $classes[] = 'wall-cell-sunday';
                                    }
                                    if ($cell['is_holiday']) {
                                        $classes[] = 'wall-cell-holiday';
                                    }
                                    $dayEvents = $cell['events'] ?? [];
                                    $visibleEvents = array_slice($dayEvents, 0, 3);
                                    $extraCount = max(0, count($dayEvents) - 3);
                                @endphp
                                <td class="{{ implode(' ', $classes) }}">
                                    <div class="wall-cell-top">
                                        <span class="wall-day-num">{{ $cell['day_number'] }}</span>
                                        @if($cell['in_month'] && $cell['is_holiday'])
                                            <span class="wall-holiday-tag">{{ __('calendar.print.holiday_tag') }}</span>
                                        @endif
                                    </div>

                                    @if($cell['in_month'] && !empty($visibleEvents))
                                        <div class="wall-events-stack">
                                            @foreach($visibleEvents as $ev)
                                                @php
                                                    $props = $ev['extendedProps'] ?? [];
                                                    $evColor = $props['color'] ?? 'primary';
                                                    $palette = $colorBgMap[$evColor] ?? $colorBgMap['primary'];
                                                    $timePrefix = (!($props['allDay'] ?? true) && !empty($props['startTime']))
                                                        ? $props['startTime'] . ' '
                                                        : '';
                                                @endphp
                                                <span class="wall-event-chip"
                                                      style="background-color: {{ $palette['bg'] }}; color: {{ $palette['text'] }}; border-left-color: {{ $palette['border'] }};">
                                                    {{ $timePrefix }}{{ $ev['title'] }}
                                                </span>
                                            @endforeach
                                            @if($extraCount > 0)
                                                <span class="wall-more-pill">{{ __('calendar.print.more_count', ['count' => $extraCount]) }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Bottom Summary & Highlights --}}
        <div class="wall-bottom-bar">
            <div class="wall-box">
                <div class="wall-box-title">{{ __('calendar.print.highlights_title') }}</div>
                @if(empty($highlights))
                    <div class="text-muted" style="font-size: 10.5px;">
                        {{ __('calendar.print.no_highlights', ['month' => $monthName, 'year' => $year]) }}
                    </div>
                @else
                    <div class="wall-highlights-grid">
                        @foreach(array_slice($highlights, 0, 10) as $hl)
                            @php
                                $hp = $hl['extendedProps'] ?? [];
                                $hStart = $hp['startDate'] ?? $hl['start'];
                                $hEnd = $hp['endDate'] ?? $hStart;
                                $dateLabel = \App\Services\SchoolCalendarService::formatDateRangeLabel($hStart, $hEnd);
                            @endphp
                            <div class="wall-highlight-item">
                                <span class="wall-dot" style="background-color: {{ $hp['colorHex'] ?? '#696cff' }};"></span>
                                <span class="wall-highlight-date">{{ $dateLabel }}:</span>
                                <span class="wall-highlight-name">{{ $hl['title'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if(count($highlights) > 10)
                        <div class="text-muted" style="font-size: 9px; margin-top: 4px;">
                            {{ __('calendar.print.additional_events', ['count' => count($highlights) - 10]) }}
                        </div>
                    @endif
                @endif
            </div>

            <div class="wall-box">
                <div class="wall-box-title">{{ __('calendar.print.legend_title') }}</div>
                <div class="wall-legend-row">
                    @foreach($categories as $catMeta)
                        <span class="wall-legend-item">
                            <span class="wall-dot" style="background-color: {{ $catMeta['hex'] }};"></span>
                            <span>{{ $catMeta['label'] }}</span>
                        </span>
                    @endforeach
                </div>
                <div class="wall-stats-grid">
                    <div class="wall-stat-mini">
                        <div class="wall-stat-num">{{ $summary['total_days'] }}</div>
                        <div class="wall-stat-lbl">{{ __('calendar.print.days_short') }}</div>
                    </div>
                    <div class="wall-stat-mini">
                        <div class="wall-stat-num" style="color:#dc2626;">{{ $summary['sundays'] }}</div>
                        <div class="wall-stat-lbl">{{ __('calendar.print.sundays_short') }}</div>
                    </div>
                    <div class="wall-stat-mini">
                        <div class="wall-stat-num" style="color:#b91c1c;">{{ $summary['holiday_days'] }}</div>
                        <div class="wall-stat-lbl">{{ __('calendar.print.holidays_short') }}</div>
                    </div>
                    <div class="wall-stat-mini">
                        <div class="wall-stat-num" style="color:#15803d;">{{ $summary['working_days'] }}</div>
                        <div class="wall-stat-lbl">{{ __('calendar.print.working_short') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('tenant.partials.print-footer-strip', ['sch' => $sch])
@endsection
