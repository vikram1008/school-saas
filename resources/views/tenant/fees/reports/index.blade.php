@extends('layouts.tenant')

@section('title', __('fees.reports.page_title'))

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

    .fee-filter-actions {
        container-type: inline-size;
    }

    .fee-filter-actions .btn .ti {
        flex-shrink: 0;
        font-size: 1rem;
        line-height: 1;
    }

    @container (max-width: 250px) {
        .fee-filter-actions .btn .ti {
            display: none;
        }
    }

    .fee-kpi-grid .card-body {
        padding: 1.1rem 1.15rem;
    }

    .fee-kpi-grid .app-stat-icon-wrap {
        width: 44px;
        height: 44px;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .fee-kpi-grid .app-stat-value {
        font-size: clamp(1.12rem, 1.35vw, 1.45rem);
        line-height: 1.25;
        white-space: nowrap;
    }

    .fee-kpi-grid .app-stat-label {
        font-size: 0.84rem;
        margin-bottom: 0.25rem;
    }
</style>
@endsection

@section('content')
@php
    $currency = \App\Helpers\Helpers::currencySymbol();
    $tabMeta = [
        'daily' => [
            'label' => __('fees.reports.tabs.daily'),
            'desc' => __('fees.reports.tabs.daily_desc'),
            'icon' => 'calendar-dollar',
            'color' => 'success',
        ],
        'summary' => [
            'label' => __('fees.reports.tabs.summary'),
            'desc' => __('fees.reports.tabs.summary_desc'),
            'icon' => 'chart-pie',
            'color' => 'primary',
        ],
        'defaulters' => [
            'label' => __('fees.reports.tabs.defaulters'),
            'desc' => __('fees.reports.tabs.defaulters_desc'),
            'icon' => 'alert-triangle',
            'color' => 'danger',
        ],
        'monthly' => [
            'label' => __('fees.reports.tabs.monthly'),
            'desc' => __('fees.reports.tabs.monthly_desc'),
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

    $heroMetricLabel = $tab === 'defaulters'
        ? __('fees.reports.pending_balance_label')
        : __('fees.reports.total_collected_label');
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
        :badge="__('fees.reports.badge')"
        badgeIcon="report-money"
        :title="__('fees.reports.title')"
        :subtitle="__('fees.reports.subtitle')"
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform: none; letter-spacing: 0;">
                <i class="ti tabler-calendar-event"></i>
                {{ __('fees.metrics.session_label') }}: <strong>{{ $filters['academicYear']?->name ?? __('fees.metrics.all_academic_years') }}</strong>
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
                    <i class="ti tabler-arrow-left me-1"></i> {{ __('fees.nav.collections') }}
                </a>

                <div class="btn-group">
                    <button type="button"
                            class="btn fw-semibold px-3 dropdown-toggle text-nowrap"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            style="background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.32); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-download me-1"></i> {{ __('fees.reports.export') }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end app-dropdown-menu">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2"
                               href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'xlsx'])) }}">
                                <i class="ti tabler-file-spreadsheet text-success"></i>
                                <span>{{ __('fees.reports.export_xlsx') }}</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2"
                               href="{{ route('tenant.fees.reports.export', array_merge($currentQuery, ['format' => 'csv'])) }}">
                                <i class="ti tabler-file-text text-info"></i>
                                <span>{{ __('fees.reports.export_csv') }}</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <a href="{{ route('tenant.fees.reports.print', $currentQuery) }}"
                   target="_blank"
                   class="btn fw-semibold px-3 shadow-sm text-nowrap"
                   style="background: #fff; color: #0f766e; border-radius: .75rem; border: none; font-weight: 700;">
                    <i class="ti tabler-printer me-1"></i> {{ __('fees.reports.print_report') }}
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
    <x-card :title="__('fees.reports.filters.title')" icon="adjustments-horizontal" bordered class="mb-4">
        <x-slot:actions>
            @if($activeFilterCount > 0)
                <span class="badge bg-label-primary rounded-pill">{{ __('fees.reports.filters.active_count', ['count' => $activeFilterCount]) }}</span>
            @endif
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span class="text-muted small me-1 d-none d-md-inline">{{ __('fees.metrics.quick_dates') }}</span>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-date-preset="today">{{ __('fees.metrics.today') }}</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-date-preset="week">{{ __('fees.metrics.last_7_days') }}</button>
                <button type="button" class="btn btn-outline-secondary fee-preset-btn" data-date-preset="month">{{ __('fees.metrics.this_month') }}</button>
                @if($filters['from_date'] || $filters['to_date'])
                    <button type="button" class="btn btn-outline-danger fee-preset-btn" data-date-preset="clear">{{ __('fees.metrics.all_dates') }}</button>
                @endif
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('tenant.fees.reports.index') }}" id="feeReportsFilterForm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <label class="form-label app-form-label" for="filterAcademicYear">{{ __('fees.metrics.academic_year') }}</label>
                    <select name="academic_year_id" id="filterAcademicYear" class="form-select">
                        <option value="all" {{ $filters['academic_year_id'] === 'all' ? 'selected' : '' }}>{{ __('fees.metrics.all_academic_years') }}</option>
                        @foreach($filters['academicYears'] as $year)
                            <option value="{{ $year->id }}" {{ (string) $filters['academic_year_id'] === (string) $year->id ? 'selected' : '' }}>
                                {{ $year->name }}{{ $year->is_active ? ' ' . __('fees.metrics.active_suffix') : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <x-date-picker
                        name="from_date"
                        id="filterFromDate"
                        :label="$tab === 'defaulters' ? __('fees.reports.filters.due_from_date') : __('fees.metrics.from_date')"
                        :value="$filters['from_date']"
                        :placeholder="__('fees.metrics.from_date_placeholder')"
                    />
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <x-date-picker
                        name="to_date"
                        id="filterToDate"
                        :label="$tab === 'defaulters' ? __('fees.reports.filters.due_to_date') : __('fees.metrics.to_date')"
                        :value="$filters['to_date']"
                        :placeholder="__('fees.metrics.to_date_placeholder')"
                    />
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <label class="form-label app-form-label" for="filterClassId">{{ __('fees.reports.filters.class') }}</label>
                    <select name="class_id" id="filterClassId" class="form-select">
                        <option value="">{{ __('fees.reports.filters.all_classes') }}</option>
                        @foreach($filters['classes'] as $class)
                            <option value="{{ $class->id }}" {{ (int) $filters['class_id'] === $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <label class="form-label app-form-label" for="filterSectionId">{{ __('fees.reports.filters.section') }}</label>
                    <select name="section_id" id="filterSectionId" class="form-select">
                        <option value="">{{ __('fees.reports.filters.all_sections') }}</option>
                        @foreach($filters['sections'] as $section)
                            <option value="{{ $section->id }}" {{ (int) $filters['section_id'] === $section->id ? 'selected' : '' }}>
                                {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <label class="form-label app-form-label" for="filterPaymentMode">{{ __('fees.reports.filters.payment_mode') }}</label>
                    <select name="payment_mode" id="filterPaymentMode" class="form-select" {{ $tab === 'defaulters' ? 'disabled' : '' }}>
                        <option value="">{{ $tab === 'defaulters' ? __('fees.reports.filters.na_for_dues') : __('fees.reports.filters.all_payment_modes') }}</option>
                        @foreach($filters['paymentModes'] as $modeKey => $modeLabel)
                            <option value="{{ $modeKey }}" {{ $filters['payment_mode'] === $modeKey ? 'selected' : '' }}>
                                {{ __('fees.payment_modes.' . $modeKey) !== 'fees.payment_modes.' . $modeKey ? __('fees.payment_modes.' . $modeKey) : $modeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <label class="form-label app-form-label" for="filterFeeHeadId">{{ __('fees.reports.filters.fee_head') }}</label>
                    <select name="fee_head_id" id="filterFeeHeadId" class="form-select">
                        <option value="">{{ __('fees.reports.filters.all_fee_heads') }}</option>
                        @foreach($filters['feeHeads'] as $head)
                            <option value="{{ $head->id }}" {{ (int) $filters['fee_head_id'] === $head->id ? 'selected' : '' }}>
                                {{ $head->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <div class="d-flex gap-2 fee-filter-actions">
                        <button type="submit" class="btn btn-primary app-btn text-nowrap flex-fill">
                            <i class="ti tabler-filter flex-shrink-0"></i>
                            <span>{{ __('fees.reports.filters.apply') }}</span>
                        </button>
                        <a href="{{ route('tenant.fees.reports.index', ['tab' => $tab]) }}"
                           class="btn btn-outline-secondary app-btn text-nowrap"
                           title="{{ __('fees.metrics.reset_title') }}">
                            <i class="ti tabler-refresh flex-shrink-0"></i>
                            <span>{{ __('fees.metrics.reset') }}</span>
                        </a>
                    </div>
                </div>
            </div>

            @if($activeFilterCount > 0)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
                    <span class="text-muted small fw-semibold">{{ __('fees.reports.filters.applied_scope') }}</span>
                    @if($filters['from_date'] || $filters['to_date'])
                        <span class="badge bg-label-info rounded-pill">
                            <i class="ti tabler-calendar me-1"></i>
                            {{ $filters['from_date'] ?: __('fees.reports.filters.scope_start') }} &rarr; {{ $filters['to_date'] ?: __('fees.reports.filters.scope_latest') }}
                        </span>
                    @endif
                    @if($selectedClass)
                        <span class="badge bg-label-primary rounded-pill">
                            {{ __('fees.reports.filters.scope_class', ['name' => $selectedClass->name . ($selectedSection ? ' - ' . $selectedSection->name : '')]) }}
                        </span>
                    @endif
                    @if($filters['payment_mode'])
                        @php
                            $modeKey = $filters['payment_mode'];
                            $modeTranslated = __('fees.payment_modes.' . $modeKey) !== 'fees.payment_modes.' . $modeKey
                                ? __('fees.payment_modes.' . $modeKey)
                                : ($filters['paymentModes'][$modeKey] ?? strtoupper($modeKey));
                        @endphp
                        <span class="badge bg-label-success rounded-pill">
                            {{ __('fees.reports.filters.scope_mode', ['name' => $modeTranslated]) }}
                        </span>
                    @endif
                    @if($selectedFeeHead)
                        <span class="badge bg-label-warning rounded-pill">
                            {{ __('fees.reports.filters.scope_head', ['name' => $selectedFeeHead->name]) }}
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
            sectionSelect.innerHTML = '<option value="">' + @json(__('fees.reports.filters.all_sections')) + '</option>';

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
