@extends('layouts.tenant')

@section('title', __('banners.hero.title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    .banners-dt.dataTable.dtr-column > tbody > tr > td.control::before,
    .banners-dt.dataTable.dtr-column > tbody > tr > th.control::before {
        content: "+";
        background-color: var(--bs-primary);
    }

    .banners-dt.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before,
    .banners-dt.dataTable.dtr-column > tbody > tr.dtr-expanded > th.control::before {
        content: "−";
        background-color: var(--bs-secondary);
    }

    .banners-dt > tbody > tr.child > td.child {
        padding: 0.85rem 1.15rem;
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    .banners-dt > tbody > tr.child .banners-dtr-table td {
        padding: 0.45rem 0.35rem;
        vertical-align: top;
        border-bottom: 1px solid var(--bs-border-color);
    }

    .banners-dt > tbody > tr.child .banners-dtr-table tr:last-child td {
        border-bottom: 0;
    }

    .banners-dt > tbody > tr.child .banners-dtr-label {
        width: 28%;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--bs-secondary-color);
        white-space: nowrap;
        padding-inline-end: 0.85rem !important;
    }

    .banner-thumb-swatch {
        width: 44px;
        height: 44px;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
    }

    .banner-thumb-swatch img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Refined Color Swatch Grid for Birthday Modal */
    .bnr-swatch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(125px, 1fr));
        gap: 0.65rem;
    }

    .bnr-swatch-tile {
        cursor: pointer;
        border: 1.5px solid var(--bs-border-color);
        border-radius: 0.85rem;
        padding: 0.55rem 0.65rem;
        background: var(--bs-card-bg);
        display: flex;
        align-items: center;
        gap: 0.55rem;
        text-align: start;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .bnr-swatch-tile.is-selected {
        border-color: var(--bs-primary);
        background-color: rgba(var(--bs-primary-rgb), 0.045);
        box-shadow: 0 0 0 2px rgba(var(--bs-primary-rgb), 0.15);
    }

    .bnr-swatch-dot {
        width: 26px;
        height: 26px;
        border-radius: 0.5rem;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        border: 1px solid rgba(15, 23, 42, 0.14);
    }

    .bnr-swatch-tile.is-selected .bnr-swatch-dot {
        color: #fff;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.45);
    }

    .bnr-swatch-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--bs-heading-color);
        line-height: 1.2;
    }

    /* Sleek Segmented Control */
    .bnr-segmented {
        display: inline-flex;
        align-items: center;
        padding: 3px;
        border-radius: 999px;
        background-color: rgba(var(--bs-primary-rgb), 0.08);
        border: 1px solid rgba(var(--bs-primary-rgb), 0.14);
        gap: 2px;
    }

    .bnr-segmented-btn {
        border: 0;
        background: transparent;
        color: var(--bs-secondary-color);
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.28rem 0.75rem;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .bnr-segmented-btn.is-active {
        background-color: var(--bs-card-bg);
        color: var(--bs-primary);
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
    }

    .bnr-kpi-card {
        border: 1px solid var(--bs-border-color);
        border-radius: 0.85rem;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }

    .bnr-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
        border-color: rgba(var(--bs-primary-rgb), 0.4);
    }

    .bnr-kpi-card.is-active-filter {
        border-color: var(--bs-primary);
        box-shadow: 0 0 0 2px rgba(var(--bs-primary-rgb), 0.12);
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <x-hero-banner
        :title="__('banners.hero.title')"
        :subtitle="__('banners.hero.subtitle')"
        :badge="__('banners.hero.badge')"
        badgeIcon="sparkles"
        gradient="primary"
    >
        <x-slot:actions>
            <div class="d-flex flex-wrap gap-2">
                <button type="button"
                        class="btn fw-semibold px-3"
                        style="background: rgba(255,255,255,0.18); color: #fff; border: 1px solid rgba(255,255,255,0.3); border-radius: .75rem;"
                        data-bs-toggle="modal"
                        data-bs-target="#birthdaySettingsModal">
                    <i class="ti tabler-cake me-1"></i> {{ __('banners.actions.birthday_settings') }}
                </button>
                <a href="{{ route('tenant.banners.create') }}"
                   class="btn fw-semibold px-4"
                   style="background: #fff; color: #4338ca; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.15);">
                    <i class="ti tabler-plus me-1"></i> {{ __('banners.actions.create_banner') }}
                </a>
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @if(session('success'))
        <x-alert color="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif

    @if($errors->any())
        <x-alert color="danger" class="mb-4">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- Compact KPI Summary Strip --}}
    <div class="row g-3 mb-3">
        @php
            $kpiCards = [
                [
                    'label' => __('banners.stats.active_now'),
                    'value' => $statusCounts[\App\Models\PortalBanner::STATUS_ACTIVE],
                    'icon' => 'tabler-broadcast',
                    'color' => 'success',
                    'href' => route('tenant.banners.index', ['status' => 'active']),
                    'active' => $statusFilter === 'active',
                ],
                [
                    'label' => __('banners.stats.scheduled'),
                    'value' => $statusCounts[\App\Models\PortalBanner::STATUS_SCHEDULED],
                    'icon' => 'tabler-calendar-clock',
                    'color' => 'info',
                    'href' => route('tenant.banners.index', ['status' => 'scheduled']),
                    'active' => $statusFilter === 'scheduled',
                ],
                [
                    'label' => __('banners.stats.expired'),
                    'value' => $statusCounts[\App\Models\PortalBanner::STATUS_EXPIRED],
                    'icon' => 'tabler-clock-off',
                    'color' => 'secondary',
                    'href' => route('tenant.banners.index', ['status' => 'expired']),
                    'active' => $statusFilter === 'expired',
                ],
            ];
        @endphp

        @foreach($kpiCards as $kpi)
            <div class="col-6 col-lg-3">
                <a href="{{ $kpi['href'] }}"
                   class="card bnr-kpi-card text-decoration-none h-100 {{ $kpi['active'] ? 'is-active-filter' : '' }}">
                    <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="text-muted small fw-medium text-truncate">{{ $kpi['label'] }}</div>
                            <div class="fs-4 fw-bold text-heading lh-sm mt-1">{{ $kpi['value'] }}</div>
                        </div>
                        <span class="avatar avatar-md rounded-3 bg-label-{{ $kpi['color'] }} d-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti {{ $kpi['icon'] }} fs-4"></i>
                        </span>
                    </div>
                </a>
            </div>
        @endforeach

        <div class="col-6 col-lg-3">
            <button type="button"
                    class="card bnr-kpi-card text-start w-100 h-100"
                    data-bs-toggle="modal"
                    data-bs-target="#birthdaySettingsModal">
                <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="text-muted small fw-medium text-truncate">{{ __('banners.stats.birthdays_today') }}</div>
                        <div class="d-flex align-items-baseline gap-2 mt-1">
                            <span class="fs-4 fw-bold text-heading lh-sm">{{ $todayStudentBirthdaysCount + $todayStaffBirthdaysCount }}</span>
                            <span class="text-muted text-truncate" style="font-size: 0.72rem;">
                                {{ __('banners.stats.birthdays_sub', ['students' => $todayStudentBirthdaysCount, 'staff' => $todayStaffBirthdaysCount]) }}
                            </span>
                        </div>
                    </div>
                    <span class="avatar avatar-md rounded-3 bg-label-warning d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="ti tabler-cake fs-4"></i>
                    </span>
                </div>
            </button>
        </div>
    </div>

    {{-- Birthday Automation Quick Status Strip --}}
    <div class="card mb-3">
        <div class="card-body py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="avatar avatar-md bg-label-warning rounded-3 d-flex align-items-center justify-content-center flex-shrink-0">
                    <i class="ti tabler-cake fs-4"></i>
                </span>
                <div>
                    <div class="fw-bold text-heading">{{ __('banners.birthday.modal_title') }}</div>
                    <div class="d-flex flex-wrap gap-2 mt-1">
                        <span class="badge bg-label-{{ $birthdaySettings->student_birthday_enabled ? 'success' : 'secondary' }} rounded-pill">
                            <i class="ti tabler-{{ $birthdaySettings->student_birthday_enabled ? 'check' : 'x' }} me-1"></i>{{ __('banners.portals.student') }}
                        </span>
                        <span class="badge bg-label-{{ $birthdaySettings->parent_child_birthday_enabled ? 'success' : 'secondary' }} rounded-pill">
                            <i class="ti tabler-{{ $birthdaySettings->parent_child_birthday_enabled ? 'check' : 'x' }} me-1"></i>{{ __('banners.portals.parent') }}
                        </span>
                        <span class="badge bg-label-{{ $birthdaySettings->staff_birthday_enabled ? 'success' : 'secondary' }} rounded-pill">
                            <i class="ti tabler-{{ $birthdaySettings->staff_birthday_enabled ? 'check' : 'x' }} me-1"></i>{{ __('banners.portals.staff') }}
                        </span>
                    </div>
                </div>
            </div>
            <button type="button"
                    class="btn btn-sm btn-label-primary fw-semibold rounded-pill px-3 flex-shrink-0"
                    data-bs-toggle="modal"
                    data-bs-target="#birthdaySettingsModal">
                <i class="ti tabler-eye me-1"></i>{{ __('banners.actions.preview') }} &amp; Configure
            </button>
        </div>
    </div>

    {{-- Filter & Status Strip --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.banners.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-7">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach(['all', 'active', 'scheduled', 'expired', 'draft'] as $st)
                            @php
                                $isCurrent = $statusFilter === $st;
                                $count = $statusCounts[$st] ?? 0;
                            @endphp
                            <a href="{{ route('tenant.banners.index', array_filter(['status' => $st !== 'all' ? $st : null, 'category' => $categoryFilter ?: null, 'portal' => $portalFilter ?: null])) }}"
                               class="btn btn-sm {{ $isCurrent ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                                {{ __('banners.statuses.' . $st) }}
                                <span class="badge {{ $isCurrent ? 'bg-white text-primary' : 'bg-secondary bg-opacity-25 text-body' }} ms-1 rounded-pill">{{ $count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 ms-lg-auto">
                    <label class="form-label small text-muted mb-1">{{ __('banners.table.col_category') }}</label>
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('banners.statuses.all') }}</option>
                        @foreach($categories as $catKey => $catMeta)
                            <option value="{{ $catKey }}" @selected($categoryFilter === $catKey)>{{ $catMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small text-muted mb-1">{{ __('banners.form.portals') }}</label>
                    <select name="portal" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('banners.statuses.all') }}</option>
                        @foreach($portals as $pKey => $pMeta)
                            <option value="{{ $pKey }}" @selected($portalFilter === $pKey)>{{ $pMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                @if($statusFilter !== 'all')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
            </form>
        </div>
    </div>

    {{-- Banners DataTable --}}
    <div class="card">
        <div class="card-datatable table-responsive">
            <table id="bannersTable" class="datatables-basic table table-hover align-middle mb-0 banners-dt">
                <thead>
                    <tr>
                        <th></th>
                        <th>{{ __('banners.table.col_banner') }}</th>
                        <th>{{ __('banners.table.col_category') }}</th>
                        <th>{{ __('banners.table.col_audience') }}</th>
                        <th>{{ __('banners.table.col_schedule') }}</th>
                        <th>{{ __('banners.table.col_status') }}</th>
                        <th>{{ __('banners.table.col_message') }}</th>
                        <th>{{ __('banners.table.col_cta') }}</th>
                        <th>{{ __('banners.table.col_priority') }}</th>
                        <th>{{ __('banners.table.col_created_by') }}</th>
                        <th class="text-end">{{ __('banners.table.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($banners as $banner)
                        @php
                            $lifecycle = $banner->lifecycleStatus($nowInTimezone);
                            $catMeta = $banner->categoryMeta();
                            $themeMeta = $banner->themeMeta();
                            $statusBadge = match($lifecycle) {
                                'active' => ['color' => 'success', 'icon' => 'tabler-circle-check'],
                                'scheduled' => ['color' => 'info', 'icon' => 'tabler-calendar-clock'],
                                'expired' => ['color' => 'secondary', 'icon' => 'tabler-clock-off'],
                                default => ['color' => 'warning', 'icon' => 'tabler-pencil'],
                            };

                            $startLocal = $banner->starts_at?->copy()->timezone($timezone);
                            $endLocal = $banner->expires_at?->copy()->timezone($timezone);

                            $targetLabels = match($banner->target_scope) {
                                'classes' => collect($banner->targetIdsFor('class'))->map(fn ($id) => $classNamesById->get($id))->filter()->values()->all(),
                                'sections' => collect($banner->targetIdsFor('section'))->map(fn ($id) => $sectionNamesById->get($id))->filter()->values()->all(),
                                'students' => collect($banner->targetIdsFor('student'))->map(fn ($id) => $studentNamesById->get($id))->filter()->values()->all(),
                                'staff_roles' => collect($banner->target_staff_roles ?? [])->map(fn ($r) => ucfirst($r))->all(),
                                'staff_members' => collect($banner->targetIdsFor('staff'))->map(fn ($id) => $staffNamesById->get($id))->filter()->values()->all(),
                                default => [],
                            };

                            $previewPayload = [
                                'title' => $banner->title,
                                'title_hi' => $banner->title_hi,
                                'message' => $banner->message,
                                'message_hi' => $banner->message_hi,
                                'cta_label' => $banner->cta_label,
                                'cta_label_hi' => $banner->cta_label_hi,
                                'cta_url' => $banner->cta_url,
                                'category_label' => $catMeta['label'],
                                'icon' => $banner->resolvedIcon(),
                                'theme' => $themeMeta,
                                'display_mode' => $banner->display_mode,
                                'image_url' => $banner->imageUrl(),
                            ];
                        @endphp
                        <tr>
                            <td></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="banner-thumb-swatch shadow-sm"
                                         style="background: {{ $themeMeta['gradient'] }}; color: {{ $themeMeta['text_color'] }}; border: 1px solid {{ $themeMeta['border'] }};">
                                        @if($banner->display_mode === 'image' && $banner->imageUrl())
                                            <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}">
                                        @else
                                            <i class="ti {{ $banner->resolvedIcon() }} fs-4"></i>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-heading text-truncate" style="max-width: 260px;">
                                            {{ $banner->title }}
                                        </div>
                                        @if($banner->title_hi)
                                            <div class="text-muted small text-truncate" style="max-width: 260px;">
                                                <span class="badge bg-label-warning me-1" style="font-size: 0.65rem;">हिं</span>{{ $banner->title_hi }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $catMeta['color'] }} rounded-pill">
                                    <i class="ti {{ $catMeta['icon'] }} me-1"></i>{{ $catMeta['label'] }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    @foreach(($banner->portal_audiences ?? []) as $pKey)
                                        @php $pm = $portals[$pKey] ?? null; @endphp
                                        @if($pm)
                                            <span class="badge bg-label-{{ $pm['color'] }}" style="font-size: 0.7rem;">
                                                <i class="ti {{ $pm['icon'] }} me-1"></i>{{ $pm['label'] }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                                <div class="small text-muted">
                                    {{ $scopes[$banner->target_scope] ?? $banner->target_scope }}
                                    @if(!empty($targetLabels))
                                        ({{ count($targetLabels) }})
                                    @endif
                                </div>
                            </td>
                            <td class="small">
                                <div class="text-heading">
                                    <i class="ti tabler-player-play text-success me-1"></i>
                                    {{ $startLocal ? $startLocal->format('d M Y, h:i A') : __('banners.labels.immediate') }}
                                </div>
                                <div class="text-muted mt-1">
                                    <i class="ti tabler-clock-stop text-danger me-1"></i>
                                    {{ $endLocal ? $endLocal->format('d M Y, h:i A') : __('banners.labels.permanent') }}
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $statusBadge['color'] }} rounded-pill">
                                    <i class="ti {{ $statusBadge['icon'] }} me-1"></i>
                                    {{ __('banners.statuses.' . $lifecycle) }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $banner->message ?: '—' }}</div>
                                @if($banner->message_hi)
                                    <div class="text-muted small mt-1">{{ $banner->message_hi }}</div>
                                @endif
                                @if(!empty($targetLabels))
                                    <div class="mt-2 d-flex flex-wrap gap-1">
                                        @foreach($targetLabels as $tl)
                                            <span class="badge bg-label-secondary">{{ $tl }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($banner->cta_label || $banner->cta_url)
                                    <span class="fw-semibold">{{ $banner->cta_label ?: 'Link' }}</span>
                                    @if($banner->cta_url)
                                        <code class="ms-1 small">{{ $banner->cta_url }}</code>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-label-dark">{{ $banner->priority }}</span>
                            </td>
                            <td>{{ $banner->creator?->name ?? 'System' }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-label-info js-quick-preview"
                                            data-preview='@json($previewPayload)'
                                            title="{{ __('banners.actions.preview') }}">
                                        <i class="ti tabler-eye"></i>
                                    </button>
                                    <form action="{{ route('tenant.banners.toggle-publish', $banner) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="btn btn-sm btn-icon btn-label-{{ $banner->is_published ? 'secondary' : 'success' }}"
                                                title="{{ $banner->is_published ? __('banners.actions.unpublish') : __('banners.actions.publish') }}">
                                            <i class="ti {{ $banner->is_published ? 'tabler-player-pause' : 'tabler-player-play' }}"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('tenant.banners.edit', $banner) }}"
                                       class="btn btn-sm btn-icon btn-label-primary"
                                       title="{{ __('banners.actions.edit') }}">
                                        <i class="ti tabler-edit"></i>
                                    </a>
                                    <form action="{{ route('tenant.banners.destroy', $banner) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm(@js(__('banners.table.confirm_delete')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-icon btn-label-danger"
                                                title="{{ __('banners.actions.delete') }}">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Quick Banner Preview Modal --}}
<div class="modal fade" id="quickBannerPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold mb-0">
                    <i class="ti tabler-eye text-primary me-1"></i>{{ __('banners.form.live_preview') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-end mb-3">
                    <div class="bnr-segmented" role="group">
                        <button type="button" class="bnr-segmented-btn js-qp-lang is-active" data-lang="en">{{ __('banners.form.preview_en') }}</button>
                        <button type="button" class="bnr-segmented-btn js-qp-lang" data-lang="hi">{{ __('banners.form.preview_hi') }}</button>
                    </div>
                </div>
                <div id="qpBannerCard" class="rounded-4 p-4 position-relative overflow-hidden shadow-sm">
                    <div class="d-flex align-items-start gap-3">
                        <div id="qpIconBox"
                             class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 48px; height: 48px;">
                            <i id="qpIcon" class="ti tabler-confetti fs-3"></i>
                        </div>
                        <div class="flex-grow-1">
                            <span id="qpBadge" class="badge rounded-pill mb-1"></span>
                            <h5 id="qpTitle" class="fw-bold mb-1"></h5>
                            <p id="qpMessage" class="mb-0 small"></p>
                            <a id="qpCta" href="javascript:void(0);" class="btn btn-light btn-sm fw-semibold rounded-pill px-3 mt-3 d-none">
                                <span id="qpCtaLabel"></span>
                                <i class="ti tabler-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('tenant.banners.partials.birthday-modal')
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('page-script')
    @include('tenant.banners.partials.scripts')
@endsection
