@extends('layouts.tenant')

@section('title', 'Accounts and Fee Reports')

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
    ])
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
        'resources/assets/vendor/libs/apex-charts/apexcharts.js',
    ])
@endsection

@section('page-style')
<style>
    .fee-reports-hero {
        overflow: visible !important;
        z-index: 20;
    }

    .fee-reports-hero .dropdown-menu {
        z-index: 1060;
    }

    .fee-report-tab-card {
        border: 1px solid var(--app-border-subtle);
        border-radius: var(--app-radius-xl);
        background: var(--app-surface-bg);
        padding: 0.95rem 1rem;
        transition: var(--app-transition-base);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        height: 100%;
        box-shadow: var(--app-shadow-subtle);
    }

    .fee-report-tab-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--app-shadow-hover);
        border-color: rgba(16, 185, 129, 0.45);
    }

    .fee-report-tab-card.is-active {
        border-color: #10b981;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.09) 0%, rgba(16, 185, 129, 0.02) 100%);
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.14);
    }

    .fee-report-tab-icon {
        width: 42px;
        height: 42px;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .fee-preset-btn {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.65rem;
        border-radius: 50rem;
    }

    .fee-dtr-table td {
        padding: 0.35rem 0.5rem;
        font-size: 0.85rem;
    }

    .fee-dtr-label {
        font-weight: 600;
        color: #697a8d;
        width: 140px;
    }
</style>
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $tabMeta = [
        'daily' => [
            'label' => 'Daily Collection',
            'desc' => 'Receipt-wise & modes',
            'icon' => 'calendar-dollar',
            'color' => 'success',
        ],
        'summary' => [
            'label' => 'Collection Summary',
            'desc' => 'Fee-head & class totals',
            'icon' => 'chart-pie',
            'color' => 'primary',
        ],
        'defaulters' => [
            'label' => 'Pending Dues',
            'desc' => 'Student-wise defaulters',
            'icon' => 'alert-triangle',
            'color' => 'danger',
        ],
        'monthly' => [
            'label' => 'Monthly Financial',
            'desc' => 'Academic year trend',
            'icon' => 'calendar-stats',
            'color' => 'info',
        ],
    ];

    $baseFilterQuery = array_filter([
        'academic_year_id' => $filters['academic_year_id'],
        'from_date' => $filters['from_date'],
        'to_date' => $filters['to_date'],
        'class_id' => $filters['class_id'],
        'section_id' => $filters['section_id'],
        'payment_mode' => $filters['payment_mode'],
        'fee_head_id' => $filters['fee_head_id'],
    ], static fn ($v) => $v !== null && $v !== '');

    $currentQuery = array_merge(['tab' => $tab], $baseFilterQuery);

    $sectionsMap = $filters['sectionsByClass']->map(function ($list) {
        return $list->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values();
    });

    $heroMetricLabel = $tab === 'defaulters' ? 'Pending Balance' : 'Total Collected';
    $heroMetricValue = $tab === 'defaulters'
        ? $currency . number_format($report['summary']['total_balance'] ?? 0, 2)
        : $currency . number_format($report['summary']['grand_total'] ?? ($report['summary']['total_collected'] ?? 0), 2);

    $activeFilterCount = collect([
        $filters['from_date'],
        $filters['to_date'],
        $filters['class_id'],
        $filters['section_id'],
        $filters['payment_mode'],
        $filters['fee_head_id'],
    ])->filter(fn ($v) => $v !== null && $v !== '')->count();

    $selectedClass = $filters['class_id'] ? $filters['classes']->firstWhere('id', $filters['class_id']) : null;
    $selectedSection = $filters['section_id'] ? $filters['sections']->firstWhere('id', $filters['section_id']) : null;
    $selectedFeeHead = $filters['fee_head_id'] ? $filters['feeHeads']->firstWhere('id', $filters['fee_head_id']) : null;
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Executive Hero Banner --}}
    <x-hero-banner
        class="fee-reports-hero"
        gradient="success"
        badge="Accounts & Finance"
        badgeIcon="report-money"
        title="Accounts & Reports / लेखा और रिपोर्ट"
        subtitle="Real-time fee collections, head & class analytics, defaulter tracking, and academic-year statements."
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-calendar-event"></i>
                Session: <strong>{{ $filters['academicYear']?->name ?? 'All Years' }}</strong>
            </span>
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-currency-rupee"></i>
                {{ $heroMetricLabel }}: <strong>{{ $heroMetricValue }}</strong>
            </span>
        </div>

        <x-slot:actions>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('tenant.fees.metrics.index') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-chart-area-line me-1"></i> {{ __('fees.nav.metrics_short') }}
                </a>

                <a href="{{ route('tenant.fees.collections.index') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-arrow-left me-1"></i> Collections
                </a>

                <div class="btn-group">
                    <button type="button"
                            class="btn fw-semibold px-3 dropdown-toggle text-nowrap"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-download me-1"></i> Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end app-dropdown-menu">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2"
                               href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'xlsx'])) }}">
                                <i class="ti tabler-file-spreadsheet text-success"></i>
                                <span>Excel Workbook (.xlsx)</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2"
                               href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'csv'])) }}">
                                <i class="ti tabler-file-text text-info"></i>
                                <span>CSV Spreadsheet (.csv)</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <a href="{{ route('tenant.fees.reports.print', $currentQuery) }}"
                   target="_blank"
                   class="btn fw-semibold px-3 shadow-sm text-nowrap"
                   style="background: #fff; color: #0f766e; border-radius: .75rem; border: none; font-weight: 700;">
                    <i class="ti tabler-printer me-1"></i> Print Report
                </a>
            </div>
        </x-slot:actions>
    </x-hero-banner>

    {{-- Report Switcher Cards --}}
    <div class="row g-3 mb-4">
        @foreach($tabMeta as $tabKey => $meta)
            @php
                $isActive = $tab === $tabKey;
                $tabLinkParams = array_merge($baseFilterQuery, ['tab' => $tabKey]);
            @endphp
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('tenant.fees.reports.index', $tabLinkParams) }}"
                   class="fee-report-tab-card {{ $isActive ? 'is-active' : '' }}">
                    <span class="fee-report-tab-icon bg-label-{{ $meta['color'] }}">
                        <i class="ti tabler-{{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                    </span>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold text-heading small">{{ $meta['label'] }}</div>
                        <div class="text-muted" style="font-size: 0.76rem;">{{ $meta['desc'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Filter Workspace --}}
    <x-card title="Report Filters & Scope" icon="adjustments-horizontal" bordered class="mb-4">
        <x-slot:actions>
            @if($activeFilterCount > 0)
                <span class="badge bg-label-primary rounded-pill">{{ $activeFilterCount }} active</span>
            @endif
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span class="text-muted small me-1 d-none d-md-inline">Quick Dates:</span>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-date-preset="today">Today</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-date-preset="week">Last 7 Days</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-date-preset="month">This Month</button>
                @if($filters['from_date'] || $filters['to_date'])
                    <button type="button" class="btn btn-outline-danger fee-preset-btn" data-date-preset="clear">All Dates</button>
                @endif
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('tenant.fees.reports.index') }}" id="feeReportsFilterForm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="filterAcademicYear">Academic Year</label>
                    <select name="academic_year_id" id="filterAcademicYear" class="form-select">
                        <option value="all" {{ $filters['academic_year_id'] === 'all' ? 'selected' : '' }}>All Academic Years</option>
                        @foreach($filters['academicYears'] as $year)
                            <option value="{{ $year->id }}" {{ (string) $filters['academic_year_id'] === (string) $year->id ? 'selected' : '' }}>
                                {{ $year->name }}{{ $year->is_active ? ' (Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-date-picker
                        name="from_date"
                        id="filterFromDate"
                        :label="$tab === 'defaulters' ? 'Due From Date' : 'From Date'"
                        :value="$filters['from_date']"
                        placeholder="From date"
                    />
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <x-date-picker
                        name="to_date"
                        id="filterToDate"
                        :label="$tab === 'defaulters' ? 'Due To Date' : 'To Date'"
                        :value="$filters['to_date']"
                        placeholder="To date"
                    />
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="filterClassId">Class</label>
                    <select name="class_id" id="filterClassId" class="form-select">
                        <option value="">All Classes</option>
                        @foreach($filters['classes'] as $class)
                            <option value="{{ $class->id }}" {{ (int) $filters['class_id'] === $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="filterSectionId">Section</label>
                    <select name="section_id" id="filterSectionId" class="form-select">
                        <option value="">All Sections</option>
                        @foreach($filters['sections'] as $section)
                            <option value="{{ $section->id }}" {{ (int) $filters['section_id'] === $section->id ? 'selected' : '' }}>
                                {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="filterPaymentMode">Payment Mode</label>
                    <select name="payment_mode" id="filterPaymentMode" class="form-select" {{ $tab === 'defaulters' ? 'disabled' : '' }}>
                        <option value="">{{ $tab === 'defaulters' ? 'N/A for Unpaid Dues' : 'All Payment Modes' }}</option>
                        @foreach($filters['paymentModes'] as $modeKey => $modeLabel)
                            <option value="{{ $modeKey }}" {{ $filters['payment_mode'] === $modeKey ? 'selected' : '' }}>
                                {{ $modeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label app-form-label" for="filterFeeHeadId">Fee Head</label>
                    <select name="fee_head_id" id="filterFeeHeadId" class="form-select">
                        <option value="">All Fee Heads</option>
                        @foreach($filters['feeHeads'] as $head)
                            <option value="{{ $head->id }}" {{ (int) $filters['fee_head_id'] === $head->id ? 'selected' : '' }}>
                                {{ $head->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary app-btn text-nowrap flex-fill">
                            <i class="ti tabler-filter"></i> Apply Filters
                        </button>
                        <a href="{{ route('tenant.fees.reports.index', ['tab' => $tab]) }}"
                           class="btn btn-outline-secondary app-btn text-nowrap"
                           title="Reset all filters">
                            <i class="ti tabler-refresh"></i> Reset
                        </a>
                    </div>
                </div>
            </div>

            @if($activeFilterCount > 0)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
                    <span class="text-muted small fw-semibold">Applied Scope:</span>
                    @if($filters['from_date'] || $filters['to_date'])
                        <span class="badge bg-label-info rounded-pill">
                            <i class="ti tabler-calendar me-1"></i>
                            {{ $filters['from_date'] ?: 'Start' }} &rarr; {{ $filters['to_date'] ?: 'Latest' }}
                        </span>
                    @endif
                    @if($selectedClass)
                        <span class="badge bg-label-primary rounded-pill">
                            Class: {{ $selectedClass->name }}{{ $selectedSection ? ' - ' . $selectedSection->name : '' }}
                        </span>
                    @endif
                    @if($filters['payment_mode'])
                        <span class="badge bg-label-success rounded-pill">
                            Mode: {{ $filters['paymentModes'][$filters['payment_mode']] ?? strtoupper($filters['payment_mode']) }}
                        </span>
                    @endif
                    @if($selectedFeeHead)
                        <span class="badge bg-label-warning rounded-pill">
                            Head: {{ $selectedFeeHead->name }}
                        </span>
                    @endif
                </div>
            @endif
        </form>
    </x-card>

    {{-- Active Report Content --}}
    @if($tab === 'summary')
        @include('tenant.fees.reports.partials._summary')
    @elseif($tab === 'defaulters')
        @include('tenant.fees.reports.partials._defaulters')
    @elseif($tab === 'monthly')
        @include('tenant.fees.reports.partials._monthly')
    @else
        @include('tenant.fees.reports.partials._daily')
    @endif

</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('feeReportsFilterForm');
    const classSelect = document.getElementById('filterClassId');
    const sectionSelect = document.getElementById('filterSectionId');
    const sectionsByClass = @json($sectionsMap);

    if (classSelect && sectionSelect) {
        classSelect.addEventListener('change', function () {
            const classId = this.value;
            const sections = sectionsByClass[classId] || [];
            sectionSelect.innerHTML = '<option value="">All Sections</option>';

            sections.forEach(function (sec) {
                const opt = document.createElement('option');
                opt.value = sec.id;
                opt.textContent = sec.name;
                sectionSelect.appendChild(opt);
            });
        });
    }

    function formatLocalYmd(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function setPickerValue(inputId, dateStr) {
        const el = document.getElementById(inputId);
        if (!el) return;
        if (el._flatpickr) {
            dateStr ? el._flatpickr.setDate(dateStr, true) : el._flatpickr.clear();
        } else {
            el.value = dateStr || '';
        }
    }

    document.querySelectorAll('[data-date-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const preset = this.dataset.datePreset;
            const today = new Date();
            let fromStr = '';
            let toStr = '';

            if (preset === 'today') {
                fromStr = formatLocalYmd(today);
                toStr = fromStr;
            } else if (preset === 'week') {
                const start = new Date(today);
                start.setDate(today.getDate() - 6);
                fromStr = formatLocalYmd(start);
                toStr = formatLocalYmd(today);
            } else if (preset === 'month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                fromStr = formatLocalYmd(start);
                toStr = formatLocalYmd(today);
            }

            setPickerValue('filterFromDate', fromStr);
            setPickerValue('filterToDate', toStr);
            if (form) {
                form.submit();
            }
        });
    });
})();
</script>
@endpush
