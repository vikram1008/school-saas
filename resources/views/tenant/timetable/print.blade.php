@php
    use App\Models\SchoolSettings;

    $sch = $schoolSettings ?? SchoolSettings::current();
    $classLabel = $class?->name ?: 'All Classes';
    $sectionLabel = $section ? 'Section ' . $section->name : 'All Sections';
@endphp
@extends('layouts.print', ['orientation' => 'landscape'])

@section('title', 'Timetable — ' . ($class?->name ?? 'Class'))

@section('print-styles')
    <style>
        .tt-table {
            table-layout: fixed;
            width: 100%;
        }

        .tt-period-cell {
            height: 62px;
            vertical-align: middle !important;
            padding: 7px 6px !important;
        }

        .tt-break-cell {
            background: #f8fafc !important;
            color: #475569;
            font-weight: 700;
            letter-spacing: 0.04em;
            padding: 8px 10px !important;
        }
    </style>
@endsection

@section('toolbar')
    <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Print Timetable</span>
    </button>
    <div class="print-toolbar-end">
        @if(auth('tenant')->user()?->isParent() && isset($student))
            <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Timetable</span>
            </a>
        @elseif(auth('tenant')->user()?->hasPermission('can_manage_timetable'))
            <a href="{{ route('tenant.timetable.index', array_filter(['class_id' => $class?->id, 'section_id' => $section?->id])) }}"
               class="print-btn print-btn-outline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Timetable</span>
            </a>
        @endif
        @php
            $ttFallbackUrl = auth('tenant')->user()?->isParent() && isset($student)
                ? route('tenant.parent-portal.timetable', $student->id)
                : (auth('tenant')->user()?->hasPermission('can_manage_timetable')
                    ? route('tenant.timetable.index', array_filter(['class_id' => $class?->id, 'section_id' => $section?->id]))
                    : route('tenant.dashboard'));
        @endphp
        <button type="button" onclick="closePrintView(@js($ttFallbackUrl))" class="print-btn print-btn-light">
            Close
        </button>
    </div>
@endsection

@section('sheet')
    {{-- School Header --}}
    @include('tenant.partials.print-header', [
        'sch' => $sch,
        'badgeLabel' => 'TIME TABLE',
        'badgeMain' => 'समय-सारणी',
        'badgeSub' => $classLabel . ($section ? ' — ' . $sectionLabel : ''),
    ])

    {{-- Summary Strip (always 3 fixed columns) --}}
    <div class="doc-summary-strip doc-cols-3">
        <div>
            <div class="doc-summary-label">Class</div>
            <div class="doc-summary-val">{{ $classLabel }}</div>
        </div>
        <div>
            <div class="doc-summary-label">Section</div>
            <div class="doc-summary-val">{{ $section?->name ?? 'All' }}</div>
        </div>
        <div class="text-end">
            <div class="doc-summary-label">Academic Year</div>
            <div class="doc-summary-val">{{ $activeYear?->name ?? '—' }}</div>
        </div>
    </div>

    <div class="doc-body">
        <div class="doc-table-wrap">
            <table class="doc-table doc-table-bordered text-center tt-table">
                <thead>
                    <tr>
                        <th style="width: 96px;">Period</th>
                        <th style="width: 82px;">Time</th>
                        @foreach($days as $dayName)
                            <th>{{ $dayName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($slots->unique('period_number')->sortBy('period_number') as $slot)
                        <tr>
                            <td class="fw-bold text-dark">
                                {{ $slot->period_name }}
                            </td>
                            <td class="text-muted tabular-nums" style="font-size: 10.5px; line-height: 1.3;">
                                {{ $slot->start_time }}<br>{{ $slot->end_time }}
                            </td>
                            @if($slot->is_break)
                                <td colspan="{{ count($days) }}" class="tt-break-cell">
                                    ——— {{ $slot->period_name }} ———
                                </td>
                            @else
                                @foreach($days as $dayNum => $dayName)
                                    @php $entry = $grid[$slot->period_number][$dayNum] ?? null; @endphp
                                    <td class="tt-period-cell">
                                        @if($entry)
                                            <div class="fw-bold text-dark" style="font-size: 12px; line-height: 1.25;">
                                                {{ $entry->subject_name }}
                                            </div>
                                            @if($entry->subject_name_hi)
                                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">
                                                    {{ $entry->subject_name_hi }}
                                                </div>
                                            @endif
                                            @if($entry->teacher)
                                                <div class="text-success fw-semibold" style="font-size: 10px; margin-top: 2px;">
                                                    {{ $entry->teacher->full_name }}
                                                </div>
                                            @endif
                                            @if($entry->room_number)
                                                <div class="text-muted" style="font-size: 10px;">
                                                    Room: {{ $entry->room_number }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($days) + 2 }}" class="text-muted">No timetable slots configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="doc-footer-block" style="margin-top: 16px;">
            <p class="text-muted tabular-nums" style="font-size: 11px; margin: 0;">
                Generated: {{ now()->format('d M Y') }} · {{ $sch?->school_name ?: config('app.name') }}
            </p>
            <div class="text-center" style="min-width: 170px;">
                @if($sch?->principal_signature_url)
                    <img src="{{ $sch->principal_signature_url }}"
                         alt="Principal Signature"
                         style="max-height: 36px; max-width: 130px; object-fit: contain; display: block; margin: 0 auto 4px;">
                @else
                    <div style="border-top: 1px solid #94a3b8; width: 160px; margin: 22px auto 4px;"></div>
                @endif
                <p class="text-muted" style="font-size: 10.5px; letter-spacing: 0.04em; text-transform: uppercase; margin: 0;">
                    Principal / Academic In-Charge
                </p>
            </div>
        </div>
    </div>

    {{-- Bottom Affiliation / Contact Strip --}}
    @include('tenant.partials.print-footer-strip', ['sch' => $sch])
@endsection
