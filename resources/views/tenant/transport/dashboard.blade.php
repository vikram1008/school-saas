@extends('layouts.tenant')

@section('title', __('transport.hero.dashboard_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
@php
    use App\Helpers\Helpers;
    use App\Models\TransportRoute;
    $currency = Helpers::currencySymbol();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    <x-hero-banner
        gradient="warning"
        :badge="__('transport.hero.badge')"
        badgeIcon="bus"
        :title="__('transport.hero.dashboard_title')"
        :subtitle="__('transport.hero.dashboard_subtitle')"
    >
        <div class="d-flex flex-wrap gap-2">
            <span class="app-hero-pill" style="text-transform:none;letter-spacing:0;">
                <i class="ti tabler-calendar-event"></i>
                {{ $activeYear?->name ?? __('transport.reports.all_academic_years') }}
            </span>
            <span class="app-hero-pill" style="text-transform:none;letter-spacing:0;">
                <i class="ti tabler-armchair"></i>
                {{ $stats['total_riders'] }} / {{ $stats['total_capacity'] }} Seats ({{ $stats['utilization_pct'] }}%)
            </span>
        </div>

        <x-slot:actions>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('tenant.transport.reports.index') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                    <i class="ti tabler-chart-area-line me-1"></i> {{ __('transport.menu.reports') }}
                </a>
                @if($canManage)
                <a href="{{ route('tenant.transport.allocations') }}"
                   class="btn fw-semibold px-3 text-nowrap"
                   style="background: #fff; color: #d97706; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);">
                    <i class="ti tabler-user-plus me-1"></i> {{ __('transport.actions.assign_commuter') }}
                </a>
                @endif
            </div>
        </x-slot:actions>
    </x-hero-banner>

    @include('tenant.transport._nav_bar')

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-stat-card
                :title="__('transport.stats.fleet_active')"
                :value="$stats['active_vehicles'] . ' / ' . $stats['total_vehicles']"
                icon="bus"
                color="primary"
                :badge="$stats['total_crew'] . ' Crew'"
                :subtitle="$stats['maintenance_vehicles'] . ' in maintenance'"
                :href="route('tenant.transport.vehicles')"
            />
        </div>
        <div class="col-6 col-lg-3">
            <x-stat-card
                :title="__('transport.stats.total_riders')"
                :value="number_format($stats['total_riders'])"
                icon="users-group"
                color="success"
                :badge="$stats['utilization_pct'] . '% Full'"
                :subtitle="$stats['student_riders'] . ' students · ' . $stats['staff_riders'] . ' staff'"
                :href="route('tenant.transport.allocations')"
            >
                <div class="progress" style="height: 6px; border-radius: 50rem;">
                    <div class="progress-bar bg-success" style="width: {{ min(100, $stats['utilization_pct']) }}%;"></div>
                </div>
            </x-stat-card>
        </div>
        <div class="col-6 col-lg-3">
            <x-stat-card
                :title="__('transport.stats.monthly_revenue')"
                :value="$currency . number_format($stats['expected_monthly_revenue'], 0)"
                icon="cash"
                color="info"
                :badge="$stats['active_routes'] . ' Routes'"
                :subtitle="'Month cost: ' . $currency . number_format($stats['month_operating_cost'], 0)"
                :href="route('tenant.transport.reports.index')"
            />
        </div>
        <div class="col-6 col-lg-3">
            <x-stat-card
                :title="__('transport.stats.compliance_alerts')"
                :value="$stats['compliance_alerts']"
                icon="shield-exclamation"
                :color="$stats['expired_alerts'] > 0 ? 'danger' : ($stats['compliance_alerts'] > 0 ? 'warning' : 'success')"
                :badge="$stats['expired_alerts'] > 0 ? $stats['expired_alerts'] . ' Expired' : '30-Day Window'"
                :subtitle="$stats['compliance_alerts'] > 0 ? 'Documents / licenses need attention' : 'All documents compliant'"
                :href="route('tenant.transport.vehicles')"
            />
        </div>
    </div>

    <div class="row g-4">
        {{-- Active Routes & Capacity --}}
        <div class="col-12 col-xl-8">
            <x-card :title="__('transport.menu.routes')" icon="route" bordered class="h-100">
                <x-slot:actions>
                    <a href="{{ route('tenant.transport.routes') }}" class="btn btn-sm btn-outline-primary rounded-pill">
                        Manage Routes <i class="ti tabler-arrow-right ms-1"></i>
                    </a>
                </x-slot:actions>

                @if($routes->isEmpty())
                    <x-empty-state
                        icon="route-off"
                        color="secondary"
                        compact
                        title="No Bus Routes Configured"
                        description="Add vehicles, drivers, and bus routes with stop-wise fares to start allocating students."
                    />
                @else
                    <div class="table-responsive">
                        <table id="dashboardRoutesTable" class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Route</th>
                                    <th>Vehicle &amp; Crew</th>
                                    <th class="text-center">Stops</th>
                                    <th style="min-width:150px;">Occupancy</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($routes as $route)
                                    @php
                                        $cap = (int) ($route->vehicle?->seating_capacity ?? 0);
                                        $occ = (int) ($route->active_riders_count ?? 0);
                                        $pct = $cap > 0 ? round(min(100, ($occ / $cap) * 100), 1) : 0;
                                        $occColor = $pct >= 95 ? 'danger' : ($pct >= 75 ? 'warning' : 'success');
                                    @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('tenant.transport.routes.show', $route) }}" class="fw-bold text-heading text-decoration-none">
                                                <span class="badge bg-label-primary me-1">{{ $route->route_code }}</span>
                                                {{ $route->displayName() }}
                                            </a>
                                            <div class="small text-muted mt-1">
                                                @if($route->morning_start_time)
                                                    <i class="ti tabler-sun me-1"></i>{{ $route->morning_start_time }}
                                                @endif
                                                @if($route->afternoon_departure_time)
                                                    · <i class="ti tabler-sunset-2 me-1"></i>{{ $route->afternoon_departure_time }}
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold small text-heading">{{ $route->vehicle?->vehicle_code ?? 'Unassigned' }}</div>
                                            <div class="small text-muted">
                                                {{ $route->driver?->displayName() ?? 'No driver' }}
                                                @if($route->driver?->phone)
                                                    · {{ $route->driver->phone }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-label-info rounded-pill">{{ $route->stops_count ?? $route->stops->count() }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="fw-semibold">{{ $occ }} / {{ $cap ?: '—' }}</span>
                                                <span class="text-{{ $occColor }} fw-bold">{{ $pct }}%</span>
                                            </div>
                                            <div class="progress" style="height:6px;border-radius:50rem;">
                                                <div class="progress-bar bg-{{ $occColor }}" style="width:{{ $pct }}%;"></div>
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('tenant.transport.routes.show', $route) }}" class="btn btn-sm btn-icon btn-outline-primary" title="View Route & Stops">
                                                <i class="ti tabler-eye"></i>
                                            </a>
                                            <a href="{{ route('tenant.transport.routes.manifest', $route) }}" target="_blank" class="btn btn-sm btn-icon btn-outline-secondary" title="Print Manifest">
                                                <i class="ti tabler-printer"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Right Column: Compliance Alerts + Recent Allocations --}}
        <div class="col-12 col-xl-4 d-flex flex-column gap-4">
            <x-card :title="__('transport.stats.compliance_alerts')" icon="shield-exclamation" bordered>
                @if($compliance['items']->isEmpty())
                    <x-empty-state
                        icon="shield-check"
                        color="success"
                        compact
                        title="All Clear"
                        description="No vehicle documents or driving licenses expiring in the next 30 days."
                    />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach($compliance['items']->take(6) as $alert)
                            @php $isExpired = $alert['state'] === 'expired'; @endphp
                            <div class="d-flex justify-content-between align-items-center p-2 rounded-3 border {{ $isExpired ? 'border-danger-subtle bg-label-danger' : 'border-warning-subtle bg-label-warning' }}">
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-heading text-truncate">{{ $alert['entity_name'] }}</div>
                                    <div class="small text-muted">{{ $alert['document'] }} · {{ Helpers::formatDate($alert['expiry_date']) }}</div>
                                </div>
                                <span class="badge bg-{{ $isExpired ? 'danger' : 'warning' }} rounded-pill flex-shrink-0 ms-2">
                                    {{ $isExpired ? abs($alert['days_remaining']) . 'd ago' : $alert['days_remaining'] . 'd left' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Recent Allocations" icon="ticket" bordered>
                <x-slot:actions>
                    <a href="{{ route('tenant.transport.allocations') }}" class="small fw-semibold text-primary text-decoration-none">View All</a>
                </x-slot:actions>
                @if($recentAllocations->isEmpty())
                    <x-empty-state
                        icon="user-off"
                        color="secondary"
                        compact
                        title="No Allocations Yet"
                    />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach($recentAllocations->take(5) as $alloc)
                            <div class="d-flex align-items-center justify-content-between gap-2 pb-2 border-bottom">
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-heading text-truncate">{{ $alloc->passengerName() }}</div>
                                    <div class="small text-muted text-truncate">
                                        {{ $alloc->route?->route_code }} · {{ $alloc->pickupStop?->displayName() ?? 'Route Stop' }}
                                    </div>
                                </div>
                                <span class="badge bg-label-primary font-monospace flex-shrink-0">{{ $alloc->pass_number }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</div>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@push('scripts')
@include('tenant.transport.partials._datatable_init')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('dashboardRoutesTable');
    if (el) {
        window.initTransportDataTable(el, {
            pageLength: 10,
            lengthMenu: [10, 15, 25],
            lengthChange: false,
            searching: true,
            ordering: false,
            inlineCard: true,
            language: { search: '', searchPlaceholder: 'Search routes...' }
        });
    }
});
</script>
@endpush
