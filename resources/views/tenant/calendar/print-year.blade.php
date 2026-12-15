@php
    use App\Models\SchoolSettings;
    use Carbon\Carbon;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $year = (int) ($yearData['year'] ?? now()->year);
    $months = $yearData['months'] ?? [];
    $highlights = $yearData['highlights'] ?? [];
    $summary = $yearData['summary'] ?? ['total_days' => 365, 'sundays' => 52, 'holiday_days' => 0, 'working_days' => 313, 'total_events' => 0];
    $printYearRouteName = $printYearRouteName ?? 'tenant.calendar.print-year';
    $printMonthRouteName = $printMonthRouteName ?? 'tenant.calendar.print';
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', __('calendar.year_view.page_title', ['year' => $year]))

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

    .yr-header {
        background: #ffffff;
        color: #0f172a;
        padding: 10px 18px 9px;
        border-top: 3px solid var(--brand);
        border-bottom: 2px solid #1e293b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
    }

    .yr-brand {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        flex: 1;
    }

    .yr-logo {
        width: 44px;
        height: 44px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 3px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .yr-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .yr-school-name {
        font-size: 16px;
        font-weight: 800;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
        color: #0f172a;
    }

    .yr-school-sub {
        font-size: 9.5px;
        color: #475569;
        margin: 2px 0 0;
    }

    .yr-title-box {
        text-align: right;
        background: #f8fafc;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        padding: 6px 14px;
        flex-shrink: 0;
    }

    .yr-title-kicker {
        font-size: 8.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #475569;
    }

    .yr-title-main {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.1;
    }

    .yr-title-sub {
        font-size: 9.5px;
        font-weight: 600;
        color: #334155;
        margin-top: 2px;
    }

    .yr-body {
        padding: 10px 14px;
    }

    .yr-grid-12 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }

    .yr-month-box {
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        overflow: hidden;
        background: #ffffff;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .yr-month-title {
        background: #f1f5f9;
        border-bottom: 1px solid #cbd5e1;
        padding: 3px 6px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        color: #0f172a;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .yr-month-meta {
        font-size: 8px;
        font-weight: 600;
        color: #475569;
        text-transform: none;
    }

    .yr-mini-cal {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        text-align: center;
        font-size: 8.5px;
    }

    .yr-mini-cal th {
        padding: 2px 0;
        font-size: 7.5px;
        font-weight: 700;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
    }

    .yr-mini-cal th.sun {
        color: #b91c1c;
    }

    .yr-mini-cal td {
        padding: 1.5px 0;
        height: 15px;
        font-variant-numeric: tabular-nums;
    }

    .yr-d {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 15px;
        height: 14px;
        border-radius: 3px;
        font-weight: 600;
        color: #0f172a;
        position: relative;
    }

    .yr-d.out {
        color: #cbd5e1;
    }

    .yr-d.sun:not(.out) {
        color: #dc2626;
    }

    .yr-d.hol:not(.out) {
        background: #fee2e2;
        color: #991b1b;
        font-weight: 800;
    }

    .yr-d.ev:not(.hol):not(.out) {
        background: #e0e7ff;
        color: #3730a3;
        font-weight: 800;
    }

    .yr-bottom {
        margin-top: 8px;
        display: grid;
        grid-template-columns: 1.8fr 1fr;
        gap: 8px;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .yr-panel {
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        padding: 6px 9px;
        background: #f8fafc;
    }

    .yr-panel-title {
        font-size: 8.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #334155;
        margin: 0 0 4px;
    }

    .yr-events-cols {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 2px 10px;
    }

    .yr-ev-row {
        font-size: 8.5px;
        display: flex;
        align-items: center;
        gap: 4px;
        min-width: 0;
    }

    .yr-ev-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .yr-ev-txt {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #334155;
    }

    .yr-stats-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 5px;
        margin-top: 5px;
    }

    .yr-stat-box {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 3px 4px;
        text-align: center;
    }

    .yr-stat-val {
        font-size: 11.5px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }

    .yr-stat-lbl {
        font-size: 7.5px;
        text-transform: uppercase;
        color: #64748b;
        font-weight: 700;
    }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <a href="{{ $backUrl }}" class="print-btn print-btn-outline">
            ← {{ __('calendar.actions.back_to_calendar') }}
        </a>
        <a href="{{ route($printYearRouteName, ['year' => $year - 1]) }}" class="print-btn print-btn-light">
            ‹ {{ $year - 1 }}
        </a>
        <form method="GET" action="{{ route($printYearRouteName) }}" style="display:inline-flex;gap:6px;align-items:center;">
            <input type="number" name="year" value="{{ $year }}" min="2020" max="2100"
                   class="print-btn print-btn-light" style="width:82px;padding:6px 8px;">
            <button type="submit" class="print-btn print-btn-outline-brand">{{ __('calendar.actions.go') }}</button>
        </form>
        <a href="{{ route($printYearRouteName, ['year' => $year + 1]) }}" class="print-btn print-btn-light">
            {{ $year + 1 }} ›
        </a>
    </div>

    <div class="print-toolbar-end">
        <a href="{{ route($printMonthRouteName, ['month' => now()->month, 'year' => $year]) }}" class="print-btn print-btn-outline-brand">
            {{ __('calendar.actions.print_month') }}
        </a>
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            {{ __('calendar.actions.print_year') }}
        </button>
    </div>
@endsection

@section('sheet')
    {{-- Clean Print-Friendly Year Header --}}
    <div class="yr-header">
        <div class="yr-brand">
            @if($sch?->logo)
                <div class="yr-logo">
                    <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.yr-logo').style.display='none'">
                </div>
            @endif
            <div style="min-width: 0;">
                <h1 class="yr-school-name">{{ $sch?->school_name ?: config('app.name') }}</h1>
                <p class="yr-school-sub">
                    @if($sch?->school_name_hi){{ $sch->school_name_hi }} &nbsp;·&nbsp; @endif
                    @if($sch?->full_address){{ $sch->full_address }}@endif
                    @if($sch?->phone) &nbsp;·&nbsp; {{ $sch->phone }} @endif
                </p>
            </div>
        </div>

        <div class="yr-title-box">
            <div class="yr-title-kicker">{{ $portalLabel ?? __('calendar.print.official_title') }}</div>
            <h2 class="yr-title-main">{{ $year }}</h2>
            <div class="yr-title-sub">
                @if(!empty($activeYear))
                    {{ __('calendar.stats.session') }} {{ $activeYear->name }} &nbsp;·&nbsp;
                @endif
                {{ __('calendar.print.working_days_count', ['count' => $summary['working_days']]) }}
            </div>
        </div>
    </div>

    {{-- 12 Months Wall Grid --}}
    <div class="yr-body">
        <div class="yr-grid-12">
            @foreach($months as $mData)
                <div class="yr-month-box">
                    <div class="yr-month-title">
                        <span>{{ $mData['month_name'] }}</span>
                        <span class="yr-month-meta">{{ $mData['summary']['working_days'] }}W · {{ $mData['summary']['holiday_days'] }}H</span>
                    </div>
                    <table class="yr-mini-cal">
                        <thead>
                            <tr>
                                <th class="sun">{{ __('calendar.print.weekdays_narrow.sun') }}</th>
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
                                            $cls = ['yr-d'];
                                            if (! $cell['in_month']) $cls[] = 'out';
                                            if ($cell['is_sunday']) $cls[] = 'sun';
                                            if ($cell['is_holiday']) $cls[] = 'hol';
                                            if (!empty($cell['events'])) $cls[] = 'ev';
                                        @endphp
                                        <td><span class="{{ implode(' ', $cls) }}">{{ $cell['day_number'] }}</span></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>

        <div class="yr-bottom">
            <div class="yr-panel">
                <div class="yr-panel-title">{{ __('calendar.year_view.all_events_title', ['year' => $year]) }}</div>
                @if(empty($highlights))
                    <div class="text-muted" style="font-size: 9px;">{{ __('calendar.year_view.no_year_events', ['year' => $year]) }}</div>
                @else
                    <div class="yr-events-cols">
                        @foreach(array_slice($highlights, 0, 18) as $hl)
                            @php
                                $hp = $hl['extendedProps'] ?? [];
                                $hStart = $hp['startDate'] ?? $hl['start'];
                                $hEnd = $hp['endDate'] ?? $hStart;
                                $dLabel = \App\Services\SchoolCalendarService::formatDateRangeLabel($hStart, $hEnd);
                            @endphp
                            <div class="yr-ev-row">
                                <span class="yr-ev-dot" style="background: {{ $hp['colorHex'] ?? '#696cff' }};"></span>
                                <span class="yr-ev-txt"><strong>{{ $dLabel }}:</strong> {{ $hl['title'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="yr-panel">
                <div class="yr-panel-title">{{ __('calendar.print.legend_title') }}</div>
                <div style="display:flex;flex-wrap:wrap;gap:4px 8px;font-size:8.5px;">
                    @foreach($categories as $catMeta)
                        <span style="display:inline-flex;align-items:center;gap:3px;">
                            <span class="yr-ev-dot" style="background:{{ $catMeta['hex'] }};"></span>
                            <span>{{ $catMeta['label'] }}</span>
                        </span>
                    @endforeach
                </div>
                <div class="yr-stats-4">
                    <div class="yr-stat-box">
                        <div class="yr-stat-val">{{ $summary['total_days'] }}</div>
                        <div class="yr-stat-lbl">{{ __('calendar.print.days_short') }}</div>
                    </div>
                    <div class="yr-stat-box">
                        <div class="yr-stat-val" style="color:#dc2626;">{{ $summary['sundays'] }}</div>
                        <div class="yr-stat-lbl">{{ __('calendar.print.sundays_short') }}</div>
                    </div>
                    <div class="yr-stat-box">
                        <div class="yr-stat-val" style="color:#b91c1c;">{{ $summary['holiday_days'] }}</div>
                        <div class="yr-stat-lbl">{{ __('calendar.print.holidays_short') }}</div>
                    </div>
                    <div class="yr-stat-box">
                        <div class="yr-stat-val" style="color:#15803d;">{{ $summary['working_days'] }}</div>
                        <div class="yr-stat-lbl">{{ __('calendar.print.working_short') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('tenant.partials.print-footer-strip', ['sch' => $sch])
@endsection
