@extends('layouts.tenant')

@section('title', __('student.parent_portal.dashboard_title'))

@section('content')
@php
    use Illuminate\Support\Facades\Storage;

    $childCount = $studentData->count();
    $isMultiChild = $childCount > 1;
    $isExpandedByDefault = ! $isMultiChild;

    $avatarGradients = [
        'linear-gradient(135deg, #3b82f6, #1d4ed8)',
        'linear-gradient(135deg, #8b5cf6, #6d28d9)',
        'linear-gradient(135deg, #0d9488, #0f766e)',
        'linear-gradient(135deg, #f59e0b, #d97706)',
        'linear-gradient(135deg, #ec4899, #be185d)',
    ];
@endphp

<div class="parent-portal-dashboard">

    {{-- ── 1. HERO GREETING BANNER ── --}}
    <div class="card border-0 mb-4 overflow-hidden shadow-sm"
         style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #9333ea 100%); color: #fff; border-radius: 1rem;">
        <div class="card-body p-4 position-relative">
            <div class="position-absolute end-0 top-0 translate-middle-y me-4 opacity-25 d-none d-md-block" style="pointer-events:none;">
                <i class="icon-base ti tabler-school" style="font-size: 10.5rem; line-height: 1; color: #fff;"></i>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 position-relative" style="z-index: 1;">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge rounded-pill" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); font-weight: 500;">
                            <i class="icon-base ti tabler-user-heart me-1"></i> {{ __('student.parent_portal.dashboard_title') }}
                        </span>
                        @if($activeYear)
                            <span class="badge rounded-pill" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); font-weight: 500;">
                                <i class="icon-base ti tabler-calendar me-1"></i> {{ $activeYear->name }}
                            </span>
                        @endif
                    </div>

                    <h3 class="text-white fw-bold mb-1">
                        {{ __('student.parent_portal.greeting', ['name' => $parent->localized_full_name]) }} 🙏
                    </h3>
                    <p class="mb-0 text-white opacity-75 small">
                        {{ tenant()?->localized('school_name', config('app.name')) }}
                    </p>
                </div>

                {{-- Hero Quick Counters --}}
                <div class="d-flex gap-2 flex-wrap">
                    <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); min-width: 100px;">
                        <span class="fs-4 fw-bold text-white d-block lh-1 mb-1">{{ $childCount }}</span>
                        <span class="text-white-50" style="font-size: 11px;">{{ trans_choice('student.parent_portal.children_enrolled', $childCount, ['count' => $childCount]) }}</span>
                    </div>

                    @if(Helper::hasModule('fees'))
                        @php
                            $totalBalance = $studentData->sum('fee_balance');
                        @endphp
                        <div class="px-3 py-2 rounded-3 text-center" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); min-width: 115px;">
                            <span class="fs-4 fw-bold text-white d-block lh-1 mb-1">
                                {{ Helper::formatCurrency($totalBalance) }}
                            </span>
                            <span class="text-white-50" style="font-size: 11px;">
                                {{ $totalBalance > 0 ? __('student.parent_portal.total_due') : __('student.parent_portal.fees_cleared') }} ✓
                            </span>
                        </div>
                    @endif

                    @if(Helper::hasModule('notices') && $notices->count() > 0)
                        <a href="#recent-notices" class="px-3 py-2 rounded-3 text-center text-decoration-none pp-hero-counter-link" style="background: rgba(255,255,255,0.16); backdrop-filter: blur(10px); min-width: 100px;">
                            <span class="fs-4 fw-bold text-white d-block lh-1 mb-1">{{ $notices->count() }}</span>
                            <span class="text-white-50" style="font-size: 11px;">{{ __('student.parent_portal.active_notices') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Occasion, Greeting & Announcement Banners --}}
    @include('tenant.partials.portal-banners', ['portalBanners' => $portalBanners ?? collect(), 'portalKey' => 'parent'])

    {{-- ── 2. CHILDREN SECTION HEADER ── --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h5 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
                <i class="icon-base ti tabler-users text-primary"></i>
                <span>{{ __('student.parent_portal.children') }}</span>
            </h5>
            @if($isMultiChild)
                <span class="badge bg-label-primary rounded-pill">{{ trans_choice('student.parent_portal.children_enrolled', $childCount, ['count' => $childCount]) }}</span>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($isMultiChild)
                <button type="button"
                        id="ppToggleAllBtn"
                        class="btn btn-sm btn-label-secondary rounded-pill"
                        data-expanded="false">
                    <i class="icon-base ti tabler-chevrons-down me-1 pp-toggle-all-icon"></i>
                    <span class="pp-toggle-all-label">{{ __('student.parent_portal.expand_all') }}</span>
                </button>
            @endif

            @if($childCount > 0 && Helper::hasModule('leave'))
                <a href="{{ route('tenant.leave.create') }}" class="btn btn-sm btn-outline-primary rounded-pill">
                    <i class="icon-base ti tabler-calendar-plus me-1"></i> {{ __('student.portal.dashboard.apply_leave') }}
                </a>
            @endif
        </div>
    </div>

    {{-- ── 3. CHILDREN CARDS (ESSENTIAL SUMMARY + PROGRESSIVE DISCLOSURE) ── --}}
    @forelse($studentData as $index => $data)
        @php
            $student = $data['student'];
            $attPct = $data['attendance_pct'];
            $feeBal = $data['fee_balance'];
            $feeTot = $data['fee_total'] ?? 0;
            $feePaid = $data['fee_paid'] ?? 0;
            $feePct = $feeTot > 0 ? min(100, round(($feePaid / $feeTot) * 100)) : 100;
            $latestExam = $data['latest_exam'];
            $latestRes = $data['latest_result'];
            $todayPeriods = $data['today_periods'] ?? collect();
            $hasTimetable = $data['has_timetable'] ?? false;
            $activeBooks = $data['active_books'] ?? collect();
            $overdueBooksCount = $data['overdue_books_count'] ?? 0;
            $transportAllocation = $data['transport_allocation'] ?? null;
            $initials = strtoupper(mb_substr($student->localized('first_name'), 0, 1).mb_substr($student->localized('last_name'), 0, 1));
            $avatarGradient = $avatarGradients[$index % count($avatarGradients)];
            $collapseId = 'childDetails' . $student->id;
        @endphp

        <div class="card mb-3 border shadow-sm rounded-4 overflow-hidden pp-child-card">
            {{-- Essential Summary Strip (Always Visible) --}}
            <div class="card-body p-3 p-md-4 pp-child-summary">
                <div class="row g-3 align-items-center">

                    {{-- Student Identity --}}
                    <div class="col-12 col-lg-4">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0 overflow-hidden"
                                 style="background: {{ $avatarGradient }}; width: 48px; height: 48px; font-size: 1.05rem;">
                                @if($student->photo)
                                    <img src="{{ Storage::url($student->photo) }}"
                                         alt="{{ $student->localized_full_name }}"
                                         class="w-100 h-100"
                                         style="object-fit: cover;"
                                         onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                    <span class="d-none">{{ $initials }}</span>
                                @else
                                    <span>{{ $initials }}</span>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h5 class="mb-0 fw-bold text-heading text-truncate">{{ $student->localized_full_name }}</h5>
                                    <span class="badge bg-label-success rounded-pill px-2 py-1" style="font-size: 11px;">
                                        {{ __('student.statuses.' . ($student->status ?? 'active')) }}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-1 flex-wrap text-muted" style="font-size: 12px;">
                                    <span class="badge bg-label-primary rounded-pill">
                                        <i class="icon-base ti tabler-school me-1"></i> {{ $student->class_section }}
                                    </span>
                                    <span>·</span>
                                    <span>{{ __('student.common.admission_number') }}: <strong class="text-heading">{{ $student->admission_number }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Essential At-a-Glance Metrics --}}
                    <div class="col-12 col-lg-5">
                        <div class="d-flex flex-wrap gap-2 pp-essential-metrics">
                            @if(Helper::hasModule('student_attendance'))
                                <div class="pp-metric-chip border rounded-3 px-3 py-2 bg-body">
                                    <span class="d-block text-muted text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.03em;">{{ __('student.parent_portal.attendance') }}</span>
                                    <div class="d-flex align-items-baseline gap-1 mt-1">
                                        <span class="fw-bold fs-6 {{ $attPct >= 75 ? 'text-success' : 'text-danger' }}">{{ $attPct }}%</span>
                                        <span class="text-muted" style="font-size: 11px;">({{ $data['attended'] }}/{{ $data['total_days'] }}d)</span>
                                    </div>
                                </div>
                            @endif

                            @if(Helper::hasModule('fees'))
                                <div class="pp-metric-chip border rounded-3 px-3 py-2 bg-body">
                                    <span class="d-block text-muted text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.03em;">{{ __('student.parent_portal.fees') }}</span>
                                    <div class="d-flex align-items-baseline gap-1 mt-1">
                                        @if($feeBal > 0)
                                            <span class="fw-bold fs-6 text-danger">{{ Helper::formatCurrency($feeBal) }}</span>
                                            <span class="badge bg-label-danger rounded-pill" style="font-size: 10px;">{{ __('student.parent_portal.due') }}</span>
                                        @else
                                            <span class="fw-bold fs-6 text-success">{{ __('student.statuses.paid') }} ✓</span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if(Helper::hasModule('exams_results'))
                                <div class="pp-metric-chip border rounded-3 px-3 py-2 bg-body">
                                    <span class="d-block text-muted text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.03em;">{{ __('student.parent_portal.latest_result') }}</span>
                                    <div class="d-flex align-items-baseline gap-1 mt-1">
                                        @if($latestExam && $latestRes)
                                            <span class="fw-bold fs-6 text-primary">{{ $latestRes['overall_pct'] }}%</span>
                                            @if($latestRes['overall_grade'])
                                                <span class="badge bg-label-primary rounded-pill" style="font-size: 10px;">{{ $latestRes['overall_grade']->grade }}</span>
                                            @endif
                                        @else
                                            <span class="fw-semibold small text-muted">{{ __('student.statuses.pending') }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if(Helper::hasModule('library') && $overdueBooksCount > 0)
                                <div class="pp-metric-chip border border-danger-subtle rounded-3 px-3 py-2 bg-label-danger">
                                    <span class="d-block text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.03em;">{{ __('student.parent_portal.library_alert') }}</span>
                                    <div class="fw-bold small mt-1">
                                        {{ $overdueBooksCount }} {{ __('student.statuses.overdue') }}
                                    </div>
                                </div>
                            @elseif(Helper::hasModule('timetable') && $todayPeriods->isNotEmpty())
                                <div class="pp-metric-chip border rounded-3 px-3 py-2 bg-body d-none d-sm-block">
                                    <span class="d-block text-muted text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.03em;">{{ __('student.parent_portal.today') }}</span>
                                    <div class="fw-semibold small text-heading mt-1">
                                        {{ trans_choice('student.parent_portal.classes_scheduled_today', $todayPeriods->count(), ['count' => $todayPeriods->count()]) }}
                                    </div>
                                </div>
                            @endif

                            @if(Helper::hasModule('transport') && $transportAllocation)
                                <div class="pp-metric-chip border rounded-3 px-3 py-2 bg-body d-none d-md-block">
                                    <span class="d-block text-muted text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.03em;">{{ __('student.parent_portal.bus_route') }}</span>
                                    <div class="fw-semibold small text-heading mt-1">
                                        {{ $transportAllocation->route?->route_code ?? __('student.statuses.active') }}
                                        @if($transportAllocation->pickupStop?->pickup_time)
                                            <span class="text-muted fw-normal">· {{ $transportAllocation->pickupStop->pickup_time }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Primary Actions: Expand/Collapse + View Details --}}
                    <div class="col-12 col-lg-3">
                        <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                            <button type="button"
                                    class="btn btn-sm btn-label-secondary rounded-pill pp-expand-btn"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#{{ $collapseId }}"
                                    aria-expanded="{{ $isExpandedByDefault ? 'true' : 'false' }}"
                                    aria-controls="{{ $collapseId }}">
                                <span class="pp-expand-label">{{ $isExpandedByDefault ? __('student.parent_portal.collapse') : __('student.parent_portal.quick_view') }}</span>
                                <i class="icon-base ti tabler-chevron-down ms-1 pp-chevron"></i>
                            </button>

                            <a href="{{ route('tenant.parent-portal.child', $student->id) }}"
                               class="btn btn-sm btn-primary rounded-pill px-3">
                                <span>{{ __('student.parent_portal.view_details') }}</span>
                                <i class="icon-base ti tabler-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Collapsible Detailed Breakdown --}}
            <div id="{{ $collapseId }}" class="collapse {{ $isExpandedByDefault ? 'show' : '' }} pp-child-collapse">
                <div class="card-body p-4 border-top bg-body bg-opacity-25">

                    {{-- Quick Module Shortcuts --}}
                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3 pb-3 border-bottom">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">
                            {{ __('student.parent_portal.quick_modules_for', ['name' => $student->localized('first_name')]) }}
                        </span>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if(Helper::hasModule('student_attendance'))
                                <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                                   class="btn btn-xs btn-label-primary rounded-pill">
                                    <i class="icon-base ti tabler-calendar-check me-1"></i> {{ __('student.parent_portal.attendance') }}
                                </a>
                            @endif
                            @if(Helper::hasModule('fees'))
                                <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                                   class="btn btn-xs btn-label-success rounded-pill">
                                    <i class="icon-base ti tabler-receipt-2 me-1"></i> {{ __('student.parent_portal.fees') }}
                                </a>
                            @endif
                            @if(Helper::hasModule('exams_results'))
                                <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                                   class="btn btn-xs btn-label-info rounded-pill">
                                    <i class="icon-base ti tabler-certificate me-1"></i> {{ __('student.nav.results') }}
                                </a>
                            @endif
                            @if(Helper::hasModule('timetable'))
                                <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                                   class="btn btn-xs btn-label-warning rounded-pill">
                                    <i class="icon-base ti tabler-clock-hour-4 me-1"></i> {{ __('student.nav.timetable') }}
                                </a>
                            @endif
                            @if(Helper::hasModule('homework'))
                                <a href="{{ route('tenant.parent-portal.homework', $student->id) }}"
                                   class="btn btn-xs btn-label-primary rounded-pill">
                                    <i class="icon-base ti tabler-notebook me-1"></i> {{ __('homework.menu.short') }}
                                </a>
                            @endif
                            @if(Helper::hasModule('library'))
                                <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                                   class="btn btn-xs btn-label-secondary rounded-pill">
                                    <i class="icon-base ti tabler-books me-1"></i> {{ __('student.nav.library') }}
                                </a>
                            @endif
                            @if(Helper::hasModule('transport'))
                                <a href="{{ route('tenant.parent-portal.transport', $student->id) }}"
                                   class="btn btn-xs btn-label-warning rounded-pill">
                                    <i class="icon-base ti tabler-bus me-1"></i> {{ __('student.parent_portal.bus_route') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- 3-Column KPI Grid --}}
                    @if(Helper::hasModule('student_attendance', 'fees', 'exams_results'))
                        <div class="row g-3 mb-3">
                            {{-- KPI 1: Monthly Attendance --}}
                            @if(Helper::hasModule('student_attendance'))
                                <div class="col-lg-4 col-md-6">
                                    <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between shadow-none transition-hover">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted fw-semibold small text-uppercase">{{ __('student.portal.dashboard.monthly_attendance') }}</span>
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle {{ $attPct >= 75 ? 'bg-label-success' : 'bg-label-danger' }}">
                                                        <i class="icon-base ti tabler-calendar-check fs-5"></i>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                                <h3 class="fw-bold mb-0 {{ $attPct >= 75 ? 'text-success' : 'text-danger' }}">
                                                    {{ $attPct }}%
                                                </h3>
                                                <span class="badge {{ $attPct >= 85 ? 'bg-label-success' : ($attPct >= 75 ? 'bg-label-info' : 'bg-label-danger') }} rounded-pill small">
                                                            {{ $attPct >= 85 ? __('student.parent_portal.excellent') : ($attPct >= 75 ? __('student.parent_portal.regular') : __('student.portal.dashboard.attendance_low')) }}
                                                </span>
                                            </div>

                                            <div class="progress mb-2" style="height: 6px;">
                                                <div class="progress-bar {{ $attPct >= 75 ? 'bg-success' : 'bg-danger' }}"
                                                     role="progressbar"
                                                     style="width: {{ $attPct }}%;"
                                                     aria-valuenow="{{ $attPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>

                                            <p class="text-muted small mb-0">
                                                {{ __('student.parent_portal.attended_work_days', ['attended' => $data['attended'], 'total' => $data['total_days']]) }}
                                            </p>
                                        </div>

                                        <div class="mt-3 pt-2 border-top">
                                            <a href="{{ route('tenant.parent-portal.attendance', $student->id) }}"
                                               class="btn btn-sm btn-outline-primary w-100 rounded-pill">
                                                <i class="icon-base ti tabler-calendar me-1"></i> {{ __('student.parent_portal.view_calendar_history') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- KPI 2: Fee Balance & Payment --}}
                            @if(Helper::hasModule('fees'))
                                <div class="col-lg-4 col-md-6">
                                    <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between shadow-none transition-hover">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted fw-semibold small text-uppercase">{{ __('student.parent_portal.fee_status') }}</span>
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle {{ $feeBal > 0 ? 'bg-label-danger' : 'bg-label-success' }}">
                                                        <i class="icon-base ti tabler-currency-rupee fs-5"></i>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                                <h3 class="fw-bold mb-0 {{ $feeBal > 0 ? 'text-danger' : 'text-success' }}">
                                                    {{ Helper::formatCurrency($feeBal) }}
                                                </h3>
                                                <span class="badge {{ $feeBal > 0 ? 'bg-label-danger' : 'bg-label-success' }} rounded-pill small">
                                                    {{ $feeBal > 0 ? __('student.parent_portal.due_pending') : __('student.parent_portal.all_paid') }}
                                                </span>
                                            </div>

                                            <div class="progress mb-2" style="height: 6px;">
                                                <div class="progress-bar bg-success"
                                                     role="progressbar"
                                                     style="width: {{ $feePct }}%;"
                                                     aria-valuenow="{{ $feePct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>

                                            <p class="text-muted small mb-0">
                                                {{ __('student.parent_portal.paid') }} <strong>{{ Helper::formatCurrency($feePaid) }}</strong>
                                                @if($feeTot > 0)
                                                    {{ __('student.parent_portal.of_total_fees', ['total' => Helper::formatCurrency($feeTot)]) }}
                                                @else
                                                    ({{ __('student.portal.dashboard.no_fee_demands') }})
                                                @endif
                                            </p>
                                        </div>

                                        <div class="mt-3 pt-2 border-top">
                                            <a href="{{ route('tenant.parent-portal.fees', $student->id) }}"
                                               class="btn btn-sm {{ $feeBal > 0 ? 'btn-danger' : 'btn-outline-success' }} w-100 rounded-pill">
                                                <i class="icon-base ti tabler-receipt me-1"></i>
                                                {{ $feeBal > 0 ? __('student.parent_portal.view_due_demands') : __('student.parent_portal.view_payment_receipts') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- KPI 3: Latest Academic Result --}}
                            @if(Helper::hasModule('exams_results'))
                                <div class="col-lg-4 col-md-12">
                                    <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between shadow-none transition-hover">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted fw-semibold small text-uppercase">{{ __('student.parent_portal.academic_performance') }}</span>
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle bg-label-info">
                                                        <i class="icon-base ti tabler-award fs-5"></i>
                                                    </span>
                                                </div>
                                            </div>

                                            @if($latestExam && $latestRes)
                                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                                    <h3 class="fw-bold mb-0 text-primary">
                                                        {{ $latestRes['overall_pct'] }}%
                                                    </h3>
                                                    @if($latestRes['overall_grade'])
                                                        <span class="badge bg-label-primary rounded-pill small">
                                                            {{ __('student.actions.grade_label', ['grade' => $latestRes['overall_grade']->grade]) }}
                                                        </span>
                                                    @endif
                                                    <span class="badge {{ $latestRes['overall_passed'] ? 'bg-label-success' : 'bg-label-danger' }} rounded-pill small">
                                                        {{ $latestRes['overall_passed'] ? __('student.actions.passed') . ' ✓' : __('student.actions.needs_retake') }}
                                                    </span>
                                                </div>
                                                <p class="text-heading fw-semibold small mb-1">
                                                    {{ $latestExam->localized('name') }}
                                                </p>
                                                <p class="text-muted small mb-0">
                                                    {{ __('student.actions.score', ['score' => $latestRes['total_marks'], 'maximum' => $latestRes['total_max']]) }}
                                                </p>
                                            @else
                                                <div class="py-2">
                                                    <h5 class="fw-semibold text-muted mb-1">{{ __('student.portal.results.results_pending_title') }}</h5>
                                                    <p class="text-muted small mb-0">
                                                        {{ __('student.actions.exam_marks_pending') }}
                                                    </p>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="mt-3 pt-2 border-top">
                                            <a href="{{ route('tenant.parent-portal.results', $student->id) }}"
                                               class="btn btn-sm btn-outline-info w-100 rounded-pill">
                                                <i class="icon-base ti tabler-certificate me-1"></i>
                                                {{ $latestExam ? __('student.actions.view_report_card') : __('student.actions.check_all_results') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Today's Timetable & Library Books Summary Row --}}
                    @if(Helper::hasModule('timetable', 'library'))
                        <div class="row g-3 mb-3">
                            @if(Helper::hasModule('timetable'))
                                <div class="{{ Helper::hasModule('library') ? 'col-lg-6' : 'col-12' }}">
                                    <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted fw-semibold small text-uppercase">
                                                    Today's Schedule / आज की कक्षाएं ({{ now()->format('D') }})
                                                </span>
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle bg-label-warning">
                                                        <i class="icon-base ti tabler-clock-hour-4 fs-5"></i>
                                                    </span>
                                                </div>
                                            </div>

                                            @if($todayPeriods->isNotEmpty())
                                                <div class="d-flex flex-wrap gap-1 mb-2">
                                                    @foreach($todayPeriods->take(4) as $periodRow)
                                                        <span class="badge bg-label-primary rounded-pill fw-normal">
                                                            {{ $periodRow['entry']->localized('subject_name') }}
                                                        </span>
                                                    @endforeach
                                                    @if($todayPeriods->count() > 4)
                                                        <span class="badge bg-label-secondary rounded-pill fw-normal">
                                                            +{{ $todayPeriods->count() - 4 }} more
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-muted small mb-0">
                                                    <strong>{{ $todayPeriods->count() }}</strong> {{ Str::plural('class', $todayPeriods->count()) }} scheduled today
                                                </p>
                                            @elseif($hasTimetable)
                                                <p class="text-muted small mb-0">
                                                    No classes scheduled for today ({{ now()->format('l') }}).
                                                </p>
                                            @else
                                                <p class="text-muted small mb-0">
                                                    Class timetable has not been published yet.
                                                </p>
                                            @endif
                                        </div>

                                        <div class="mt-3 pt-2 border-top">
                                            <a href="{{ route('tenant.parent-portal.timetable', $student->id) }}"
                                               class="btn btn-sm btn-outline-warning w-100 rounded-pill">
                                                <i class="icon-base ti tabler-calendar-time me-1"></i> {{ __('student.actions.view_timetable') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(Helper::hasModule('library'))
                                <div class="{{ Helper::hasModule('timetable') ? 'col-lg-6' : 'col-12' }}">
                                    <div class="border rounded-3 p-3 h-100 bg-body d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted fw-semibold small text-uppercase">
                                                    Library Books / पुस्तकालय पुस्तकें
                                                </span>
                                                <div class="avatar avatar-sm flex-shrink-0">
                                                    <span class="avatar-initial rounded-circle {{ $overdueBooksCount > 0 ? 'bg-label-danger' : 'bg-label-info' }}">
                                                        <i class="icon-base ti tabler-books fs-5"></i>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                                <h4 class="fw-bold mb-0 text-heading">{{ $activeBooks->count() }}</h4>
                                                <span class="text-muted small">{{ Str::plural('book', $activeBooks->count()) }} issued</span>
                                                @if($overdueBooksCount > 0)
                                                    <span class="badge bg-label-danger rounded-pill small">
                                                        {{ $overdueBooksCount }} Overdue
                                                    </span>
                                                @endif
                                            </div>

                                            @if($activeBooks->isNotEmpty())
                                                <p class="text-muted small mb-0 text-truncate">
                                                    Next due: <strong class="text-heading">{{ $activeBooks->first()->book?->title }}</strong>
                                                    ({{ $activeBooks->first()->due_date?->format('d M Y') }})
                                                </p>
                                            @else
                                                <p class="text-muted small mb-0">
                                                    No library books currently checked out.
                                                </p>
                                            @endif
                                        </div>

                                        <div class="mt-3 pt-2 border-top">
                                            <a href="{{ route('tenant.parent-portal.library', $student->id) }}"
                                               class="btn btn-sm btn-outline-secondary w-100 rounded-pill">
                                                <i class="icon-base ti tabler-book-2 me-1"></i> {{ __('student.library.borrowing_history') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Secondary Quick Info Ribbon --}}
                    <div class="bg-body rounded-3 p-3 border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="row g-3 flex-grow-1" style="font-size: 13px;">
                            <div class="col-6 col-sm-3">
                                <span class="text-muted d-block small">{{ __('student.parent_portal.date_of_birth') }}</span>
                                <span class="fw-semibold text-heading">
                                    {{ $student->date_of_birth ? $student->date_of_birth->format('d M Y') : '—' }}
                                </span>
                            </div>
                            <div class="col-6 col-sm-3">
                                <span class="text-muted d-block small">{{ __('student.parent_portal.blood_group') }}</span>
                                <span class="fw-semibold text-heading">{{ $student->blood_group ?? '—' }}</span>
                            </div>
                            <div class="col-6 col-sm-3">
                                <span class="text-muted d-block small">{{ __('student.parent_portal.gender') }}</span>
                                <span class="fw-semibold text-heading">{{ $student->gender ? __('student.admin.' . $student->gender) : '—' }}</span>
                            </div>
                            <div class="col-6 col-sm-3">
                                <span class="text-muted d-block small">
                                    {{ $student->sr_number ? __('student.parent_portal.sr_session') : __('student.parent_portal.admission_session') }}
                                </span>
                                <span class="fw-semibold text-heading">
                                    @if($student->sr_number)
                                        {{ $student->sr_number }} · {{ $student->admission_year ?? '—' }}
                                    @else
                                        {{ $student->admission_year ?? '—' }}
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex-shrink-0">
                            <a href="{{ route('tenant.parent-portal.child', $student->id) }}"
                               class="btn btn-sm btn-outline-primary rounded-pill">
                                Full Child Profile <i class="icon-base ti tabler-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="user-off"
                    color="warning"
                    :title="__('student.parent_portal.no_children')"
                    :description="__('student.parent_portal.no_children_description')"
                >
                    <x-slot:action>
                        <x-button href="mailto:{{ tenant('email') }}" variant="primary" icon="mail" class="rounded-pill">
                            Contact School Administration
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        </div>
    @endforelse

    {{-- ── 4. RECENT NOTICES & ANNOUNCEMENTS ── --}}
    @if(Helper::hasModule('notices') && $notices->count() > 0)
        <div id="recent-notices" class="card border-0 shadow-sm rounded-4 mt-4">
            <div class="card-header bg-body border-bottom d-flex justify-content-between align-items-center py-3 px-4">
                <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-speakerphone text-warning fs-5"></i>
                    <span>{{ __('student.notices.title') }}</span>
                </h5>
                <a href="{{ route('tenant.parent-portal.notices') }}"
                   class="btn btn-sm btn-outline-warning rounded-pill">
                    View All Notices <i class="icon-base ti tabler-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach($notices as $notice)
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded-3 border bg-body h-100 d-flex gap-3 align-items-start shadow-none position-relative notice-card"
                                 style="cursor: pointer;"
                                 data-bs-toggle="modal"
                                 data-bs-target="#noticeModal{{ $notice->id }}">
                                <div class="avatar avatar-md flex-shrink-0">
                                    <span class="avatar-initial rounded-circle bg-label-warning">
                                        <i class="icon-base ti tabler-bell fs-5"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h6 class="fw-bold mb-0 text-heading text-truncate">
                                            {{ $notice->localized('title') }}
                                        </h6>
                                        <span class="badge bg-label-secondary text-nowrap flex-shrink-0" style="font-size: 10px;">
                                            {{ $notice->published_at?->format('d M Y') }}
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                                        {{ $notice->localized('content') }}
                                    </p>
                                    <div class="d-flex align-items-center text-warning small fw-semibold">
                                        <span>{{ __('student.notices.read') }}</span>
                                        <i class="icon-base ti tabler-chevron-right ms-1"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Notice Details Modals --}}
        @foreach($notices as $notice)
            <div class="modal fade" id="noticeModal{{ $notice->id }}" tabindex="-1" aria-labelledby="noticeModalLabel{{ $notice->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header border-bottom py-3 px-4 bg-body">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar avatar-md flex-shrink-0">
                                    <span class="avatar-initial rounded-circle bg-label-warning">
                                        <i class="icon-base ti tabler-speakerphone fs-5"></i>
                                    </span>
                                </div>
                                <div>
                                    <h5 class="modal-title fw-bold text-heading mb-0" id="noticeModalLabel{{ $notice->id }}">
                                        {{ $notice->localized('title') }}
                                    </h5>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                                <span class="badge bg-label-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                    <i class="icon-base ti tabler-calendar fs-6"></i>
                                    {{ __('student.actions.published') }} {{ $notice->published_at?->format('d M Y, h:i A') ?? '—' }}
                                </span>
                                @if($notice->expires_at)
                                    <span class="badge bg-label-warning rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                        <i class="icon-base ti tabler-clock fs-6"></i>
                                        {{ __('student.actions.valid_until') }} {{ $notice->expires_at->format('d M Y') }}
                                    </span>
                                @endif
                            </div>

                            {{-- English Content --}}
                            <div class="p-3 bg-body rounded-3 border mb-3">
                                <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                                    {!! nl2br(e(trim($notice->localized('content')))) !!}
                                </div>
                            </div>

                        </div>
                        <div class="modal-footer border-top py-3 px-4 bg-body d-flex justify-content-between">
                            <a href="{{ route('tenant.parent-portal.notices') }}#notice-{{ $notice->id }}"
                               class="btn btn-outline-warning rounded-pill btn-sm">
                                <i class="icon-base ti tabler-arrow-right me-1"></i> {{ __('student.actions.view_notice_page') }}
                            </a>
                            <button type="button" class="btn btn-secondary rounded-pill btn-sm" data-bs-dismiss="modal">
                                {{ __('student.actions.close') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

</div>

<style>
.pp-hero-counter-link {
    transition: background-color 0.15s ease, transform 0.15s ease;
}
.pp-hero-counter-link:hover {
    background: rgba(255, 255, 255, 0.25) !important;
    transform: translateY(-1px);
}
.pp-child-card {
    border-color: var(--bs-border-color) !important;
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}
.pp-child-card:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06) !important;
}
.pp-metric-chip {
    min-width: 105px;
    flex: 1 1 auto;
}
@media (min-width: 992px) {
    .pp-metric-chip {
        flex: 0 1 auto;
    }
}
.pp-expand-btn .pp-chevron {
    transition: transform 0.2s ease;
}
.pp-expand-btn[aria-expanded="true"] .pp-chevron {
    transform: rotate(180deg);
}
.notice-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}
.notice-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08) !important;
    border-color: var(--bs-warning) !important;
}
.transition-hover {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.transition-hover:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06) !important;
}
</style>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const collapses = Array.from(document.querySelectorAll('.pp-child-collapse'));
    const toggleAllBtn = document.getElementById('ppToggleAllBtn');

    function syncButtonForCollapse(collapseEl, isShown) {
        const trigger = document.querySelector('[data-bs-target="#' + collapseEl.id + '"]');
        if (!trigger) {
            return;
        }
        trigger.setAttribute('aria-expanded', isShown ? 'true' : 'false');
        const label = trigger.querySelector('.pp-expand-label');
        if (label) {
            label.textContent = isShown ? @json(__('student.parent_portal.collapse')) : @json(__('student.parent_portal.quick_view'));
        }
    }

    function syncToggleAllState() {
        if (!toggleAllBtn || collapses.length === 0) {
            return;
        }
        const allExpanded = collapses.every(function (el) {
            return el.classList.contains('show');
        });
        toggleAllBtn.dataset.expanded = allExpanded ? 'true' : 'false';
        const label = toggleAllBtn.querySelector('.pp-toggle-all-label');
        const icon = toggleAllBtn.querySelector('.pp-toggle-all-icon');
        if (label) {
            label.textContent = allExpanded ? @json(__('student.parent_portal.collapse_all')) : @json(__('student.parent_portal.expand_all'));
        }
        if (icon) {
            icon.classList.toggle('tabler-chevrons-up', allExpanded);
            icon.classList.toggle('tabler-chevrons-down', !allExpanded);
        }
    }

    collapses.forEach(function (el) {
        el.addEventListener('shown.bs.collapse', function () {
            syncButtonForCollapse(el, true);
            syncToggleAllState();
        });
        el.addEventListener('hidden.bs.collapse', function () {
            syncButtonForCollapse(el, false);
            syncToggleAllState();
        });
    });

    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function () {
            const shouldExpand = toggleAllBtn.dataset.expanded !== 'true';
            collapses.forEach(function (el) {
                if (window.bootstrap && window.bootstrap.Collapse) {
                    const instance = window.bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
                    if (shouldExpand) {
                        instance.show();
                    } else {
                        instance.hide();
                    }
                } else {
                    el.classList.toggle('show', shouldExpand);
                    syncButtonForCollapse(el, shouldExpand);
                }
            });
            if (!window.bootstrap || !window.bootstrap.Collapse) {
                syncToggleAllState();
            }
        });
        syncToggleAllState();
    }
});
</script>
@endpush
@endsection
