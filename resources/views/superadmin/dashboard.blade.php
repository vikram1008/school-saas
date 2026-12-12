@extends('layouts.superadmin.superadmin')

@section('title', 'Super Admin Dashboard')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
    'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  ])
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

  {{-- ── Hero Banner ─────────────────────────────────────── --}}
  <x-hero-banner
    badge="Super Admin"
    badgeIcon="shield-check"
    title="Welcome back, {{ auth()->user()->name }}! 🚀"
    subtitle="Here's a live overview of all your schools & revenue today."
  >
    <x-slot:stats>
      <div class="app-hero-stat-box">
        <div style="color:rgba(255,255,255,.75); font-size:.75rem; margin-bottom:.2rem;">Today</div>
        <div style="color:#fff; font-weight:700; font-size:1.05rem;">{{ now()->format('d M') }}</div>
        <div style="color:rgba(255,255,255,.75); font-size:.75rem;">{{ now()->format('Y') }}</div>
      </div>
      <div class="app-hero-stat-box">
        <div style="color:rgba(255,255,255,.75); font-size:.75rem; margin-bottom:.2rem;">Schools</div>
        <div style="color:#fff; font-weight:800; font-size:1.6rem; line-height:1.1;">{{ $totalSchools }}</div>
        <div style="color:rgba(255,255,255,.75); font-size:.75rem;">Total</div>
        @if($newSchoolsThisMonth > 0)
          <span style="position:absolute; top:-8px; right:-8px; background:#28c76f; color:#fff; font-size:.65rem; font-weight:700; padding:.2rem .5rem; border-radius:50rem; border:2px solid rgba(255,255,255,.3);">
            +{{ $newSchoolsThisMonth }} new
          </span>
        @endif
      </div>
      @if(($overdueRevenue ?? 0) > 0)
        <div class="app-hero-stat-box" style="background: rgba(255,75,75,.15); border-color: rgba(255,75,75,.3);">
          <div style="color:rgba(255,255,255,.75); font-size:.72rem; margin-bottom:.2rem;">At Risk</div>
          <div style="color:#ff6b6b; font-weight:800; font-size:1.15rem;">₹{{ number_format($overdueRevenue) }}</div>
          <div style="color:rgba(255,255,255,.75); font-size:.7rem;">Overdue</div>
        </div>
      @endif
    </x-slot:stats>
  </x-hero-banner>

  {{-- ── Stat Cards ───────────────────────────────────────── --}}
  <div class="row g-4 mb-5">

    {{-- Total Schools --}}
    <div class="col-sm-6 col-xl-3">
      <x-stat-card
        title="Total Schools"
        value="{{ $totalSchools }}"
        icon="building"
        color="primary"
        badge="Tenants"
      >
        <div class="d-flex gap-3">
          <x-badge color="success" dot pulse variant="label" class="fw-semibold">
            {{ $activeSchools }} Active
          </x-badge>
          <x-badge color="danger" dot variant="label" class="fw-semibold">
            {{ $inactiveSchools }} Inactive
          </x-badge>
        </div>
      </x-stat-card>
    </div>

    {{-- Active Students --}}
    <div class="col-sm-6 col-xl-3">
      <x-stat-card
        title="Active Students"
        value="{{ number_format($totalStudents) }}"
        icon="users"
        color="success"
        badge="Live"
        subtitle="Across {{ $activeSchools }} active {{ Str::plural('school', $activeSchools) }}"
      />
    </div>

    {{-- Monthly Revenue --}}
    <div class="col-sm-6 col-xl-3">
      <x-stat-card
        title="Monthly Revenue"
        value="₹{{ number_format($currentMonthRev) }}"
        icon="currency-rupee"
        color="warning"
        badge="{{ now()->format('M') }}"
        subtitle="{{ number_format($totalStudents) }} students × avg rate"
      />
    </div>

    {{-- Annual Projection --}}
    <div class="col-sm-6 col-xl-3">
      <x-stat-card
        title="Annual Projection"
        value="₹{{ number_format($currentMonthRev * 12) }}"
        icon="chart-line"
        color="info"
        badge="Projected"
        subtitle="At current student count"
      />
    </div>

  </div>

  {{-- ── Top Analytics Row: Revenue Trend + Subscription Health ─ --}}
  <div class="row g-4 mb-4">

    {{-- Revenue Trend --}}
    <div class="col-lg-8">
      <div class="card h-100" style="border-radius:1rem; border:none;">
        <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 py-3 border-bottom" style="background:transparent;">
          <div>
            <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
              <span class="avatar-initial rounded bg-label-primary" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                <i class="icon-base ti tabler-chart-bar text-primary" style="font-size:1rem;"></i>
              </span>
              Revenue Trend
            </h5>
            <p class="text-muted small mb-0 mt-1">Collected vs pending billing — last 6 months</p>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($momGrowthPct !== null)
              <span class="badge rounded-pill bg-label-{{ $momGrowthPct >= 0 ? 'success' : 'danger' }} px-3">
                <i class="icon-base ti tabler-{{ $momGrowthPct >= 0 ? 'trending-up' : 'trending-down' }} me-1"></i>
                {{ $momGrowthPct >= 0 ? '+' : '' }}{{ $momGrowthPct }}% MoM
              </span>
            @endif
            <span class="badge bg-label-primary rounded-pill px-3">
              ₹{{ number_format($currentMonthRev) }} this month
            </span>
          </div>
        </div>

        <div class="card-body">
          {{-- Summary Strip --}}
          <div class="row g-3 mb-4">
            <div class="col-sm-4">
              <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                <span class="text-muted small d-block">6-Month Total</span>
                <span class="fw-bold fs-5 text-heading">₹{{ number_format($sixMonthTotal) }}</span>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                <span class="text-muted small d-block">Monthly Average</span>
                <span class="fw-bold fs-5 text-heading">₹{{ number_format($sixMonthAvg) }}</span>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                <span class="text-muted small d-block">Peak Month</span>
                <span class="fw-bold fs-5 text-primary">
                  {{ $peakMonth && $peakMonth['revenue'] > 0 ? $peakMonth['month'] . ' · ₹' . number_format($peakMonth['revenue']) : '—' }}
                </span>
              </div>
            </div>
          </div>

          @if($sixMonthTotal > 0)
            <div style="position:relative; height:240px;">
              <canvas id="revenueChart"></canvas>
            </div>
          @else
            <x-empty-state
              icon="chart-bar-off"
              color="primary"
              compact
              title="No revenue recorded yet in the last 6 months."
            />
          @endif
        </div>
      </div>
    </div>

    {{-- Subscription Health --}}
    <div class="col-lg-4">
      <div class="card h-100" style="border-radius:1rem; border:none;">
        <div class="card-header d-flex justify-content-between align-items-center py-3 border-bottom" style="background:transparent;">
          <div>
            <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
              <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                <i class="icon-base ti tabler-receipt text-warning" style="font-size:1rem;"></i>
              </span>
              Subscription Health
            </h5>
            <p class="text-muted small mb-0 mt-1">Enforcement &amp; billing status</p>
          </div>
          <a href="{{ route('superadmin.subscriptions.index') }}" class="btn btn-sm btn-outline-warning rounded-pill px-3">
            Manage
          </a>
        </div>

        <div class="card-body d-flex flex-column justify-content-between">
          <div>
            @php
              $healthRows = [
                ['label' => 'Active', 'count' => $subscriptionHealth['active'], 'color' => 'success', 'icon' => 'circle-check'],
                ['label' => 'Grace Warning', 'count' => $subscriptionHealth['grace_warning'], 'color' => 'warning', 'icon' => 'alert-triangle'],
                ['label' => 'Read-Only', 'count' => $subscriptionHealth['grace_readonly'], 'color' => 'danger', 'icon' => 'lock'],
                ['label' => 'Suspended', 'count' => $subscriptionHealth['suspended'], 'color' => 'dark', 'icon' => 'lock'],
              ];
            @endphp

            @foreach($healthRows as $row)
              @php
                $share = $totalSchools > 0 ? round(($row['count'] / $totalSchools) * 100) : 0;
              @endphp
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="small fw-semibold d-flex align-items-center gap-2">
                    <span class="badge badge-dot bg-{{ $row['color'] }}"></span>
                    {{ $row['label'] }}
                  </span>
                  <span class="small fw-bold">
                    {{ $row['count'] }} <span class="text-muted fw-normal">({{ $share }}%)</span>
                  </span>
                </div>
                <div class="progress" style="height:6px;">
                  <div class="progress-bar bg-{{ $row['color'] }}" role="progressbar" style="width:{{ $share }}%;"></div>
                </div>
              </div>
            @endforeach
          </div>

          <div class="mt-2 pt-3 border-top">
            @if(($overdueRevenue ?? 0) > 0)
              <div class="alert alert-danger py-2 px-3 mb-0 d-flex justify-content-between align-items-center small">
                <span><i class="icon-base ti tabler-alert-triangle me-1"></i>Overdue Balance</span>
                <strong>₹{{ number_format($overdueRevenue) }}</strong>
              </div>
            @else
              <div class="alert alert-success py-2 px-3 mb-0 small">
                <i class="icon-base ti tabler-circle-check me-1"></i>
                All school subscriptions are up to date.
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

  </div>

  {{-- ── Schools Overview (Standard Expandable DataTable) ──── --}}
  <div class="card mb-4">
    @if(count($schoolStats) === 0)
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0 fw-bold">Schools Overview</h5>
          <p class="text-muted small mb-0">Live student counts &amp; billing per school</p>
        </div>
        <a href="{{ route('superadmin.schools.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          <i class="icon-base ti tabler-arrow-right me-1"></i> View All
        </a>
      </div>
      <div class="card-body p-0">
        <x-empty-state
          icon="building-off"
          color="primary"
          title="No schools provisioned yet."
        >
          <x-slot:action>
            <x-button href="{{ route('superadmin.schools.create') }}" variant="primary" size="sm" icon="plus" class="rounded-pill">
              Add First School
            </x-button>
          </x-slot:action>
        </x-empty-state>
      </div>
    @else
      <div class="card-datatable pt-0">
        <table id="schoolsOverviewTable" class="datatables-basic table">
          <thead>
            <tr>
              <th></th>
              <th>School</th>
              <th>Domain</th>
              <th class="text-center">Students</th>
              <th class="text-center">Rate</th>
              <th class="text-end">Monthly Bill</th>
              <th class="text-center">Status</th>
              <th class="none">Subscription</th>
              <th class="none">Billing Cycle</th>
              <th class="none">Pending Balance</th>
              <th class="none">Location</th>
              <th class="none">Email</th>
              <th class="none">Provisioned</th>
              <th class="none">Quick Links</th>
            </tr>
          </thead>
          <tbody>
            @foreach($schoolStats as $stat)
              @php
                $subColors = [
                  'active' => 'success',
                  'grace_warning' => 'warning',
                  'grace_readonly' => 'danger',
                  'suspended' => 'dark',
                ];
              @endphp
              <tr>
                <td></td>

                {{-- School --}}
                <td data-order="{{ strtolower($stat['name']) }}">
                  <div class="d-flex align-items-center gap-2">
                    @if($stat['has_logo'])
                      <img src="{{ $stat['logo_url'] }}" alt="{{ $stat['name'] }}" class="rounded flex-shrink-0" width="36" height="36" style="object-fit:contain;">
                    @else
                      <div class="avatar avatar-sm flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-primary">
                          {{ mb_strtoupper(mb_substr($stat['name'], 0, 2)) }}
                        </span>
                      </div>
                    @endif
                    <div>
                      <a href="{{ route('superadmin.schools.show', $stat['id']) }}" class="fw-semibold text-body d-block">
                        {{ $stat['name'] }}
                      </a>
                      <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $stat['billing_cycle'])) }}</small>
                    </div>
                  </div>
                </td>

                {{-- Domain --}}
                <td>
                  @if($stat['domain'])
                    <span class="text-muted small">{{ $stat['domain'] }}</span>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>

                {{-- Students --}}
                <td class="text-center fw-semibold" data-order="{{ $stat['students'] }}">
                  {{ number_format($stat['students']) }}
                </td>

                {{-- Rate --}}
                <td class="text-center" data-order="{{ $stat['rate'] }}">
                  <span class="badge bg-label-secondary">₹{{ $stat['rate'] }}/student</span>
                </td>

                {{-- Monthly Bill --}}
                <td class="text-end fw-bold text-success" data-order="{{ $stat['monthly_bill'] }}">
                  ₹{{ number_format($stat['monthly_bill']) }}
                </td>

                {{-- Status --}}
                <td class="text-center">
                  <span class="badge rounded-pill bg-label-{{ $stat['is_active'] ? 'success' : 'danger' }}">
                    {{ $stat['is_active'] ? 'Active' : 'Inactive' }}
                  </span>
                </td>

                {{-- Expandable Child Details --}}
                <td>
                  <span class="badge bg-label-{{ $subColors[$stat['subscription_status']] ?? 'secondary' }}">
                    {{ ucfirst(str_replace('_', ' ', $stat['subscription_status'])) }}
                  </span>
                </td>
                <td>{{ ucfirst(str_replace('_', ' ', $stat['billing_cycle'])) }}</td>
                <td>
                  @if($stat['unpaid_amount'] > 0)
                    <span class="fw-semibold text-danger">₹{{ number_format($stat['unpaid_amount']) }}</span>
                    <span class="text-muted small">({{ $stat['unpaid_count'] }} {{ Str::plural('cycle', $stat['unpaid_count']) }})</span>
                  @else
                    <span class="text-success small">Settled</span>
                  @endif
                </td>
                <td>{{ $stat['location'] ?: '—' }}</td>
                <td>
                  <a href="mailto:{{ $stat['email'] }}">{{ $stat['email'] }}</a>
                </td>
                <td>{{ $stat['provisioned_at'] ?: '—' }}</td>
                <td>
                  <div class="d-flex gap-2">
                    <a href="{{ route('superadmin.schools.show', $stat['id']) }}" class="btn btn-sm btn-outline-primary">
                      <i class="icon-base ti tabler-eye me-1"></i>School Profile
                    </a>
                    <a href="{{ route('superadmin.subscriptions.show', $stat['id']) }}" class="btn btn-sm btn-outline-warning">
                      <i class="icon-base ti tabler-receipt me-1"></i>Billing History
                    </a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr class="table-light">
              <th></th>
              <th colspan="2" class="fw-bold text-muted text-uppercase small">Totals</th>
              <th class="text-center fw-bold">{{ number_format($totalStudents) }}</th>
              <th></th>
              <th class="text-end fw-bold text-success">₹{{ number_format($currentMonthRev) }}</th>
              <th></th>
            </tr>
          </tfoot>
        </table>
      </div>
    @endif
  </div>

  {{-- ── Bottom Row: Revenue Breakdown & Quick Actions ──────── --}}
  <div class="row g-4">

    {{-- Revenue Breakdown --}}
    <div class="col-lg-7">
      <div class="card h-100" style="border-radius:1rem; border:none;">
        <div class="card-header py-3 border-bottom d-flex justify-content-between align-items-center" style="background:transparent;">
          <div>
            <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
              <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                <i class="icon-base ti tabler-chart-donut text-warning" style="font-size:1rem;"></i>
              </span>
              Revenue Breakdown
            </h5>
            <p class="text-muted small mb-0 mt-1">Active monthly share per school — {{ now()->format('M Y') }}</p>
          </div>
          @if($currentMonthRev > 0)
            <span class="fw-bold text-success">₹{{ number_format($currentMonthRev) }}</span>
          @endif
        </div>
        <div class="card-body">
          @php
            $revColors = ['primary', 'success', 'warning', 'info', 'danger', 'secondary'];
            $billingSchools = collect($schoolStats)->where('monthly_bill', '>', 0)->sortByDesc('monthly_bill')->values();
          @endphp
          @forelse($billingSchools as $stat)
            @php
              $pct   = $currentMonthRev > 0 ? round(($stat['monthly_bill'] / $currentMonthRev) * 100) : 0;
              $color = $revColors[$loop->index % count($revColors)];
            @endphp
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1">
                <a href="{{ route('superadmin.schools.show', $stat['id']) }}" class="small fw-semibold text-body text-truncate me-2">
                  {{ $stat['name'] }}
                </a>
                <span class="small fw-bold text-success">₹{{ number_format($stat['monthly_bill']) }} <span class="text-muted fw-normal">({{ $pct }}%)</span></span>
              </div>
              <div class="progress" style="height:7px; border-radius:50rem;">
                <div class="progress-bar bg-{{ $color }}" role="progressbar" style="width:{{ $pct }}%; border-radius:50rem;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
              </div>
            </div>
          @empty
            <x-empty-state
              icon="chart-bar-off"
              color="warning"
              compact
              title="No active monthly revenue data yet."
            />
          @endforelse
        </div>
      </div>
    </div>

    {{-- Quick Actions --}}
    <div class="col-lg-5">
      <div class="card h-100" style="border-radius:1rem; border:none;">
        <div class="card-header py-3 border-bottom" style="background:transparent;">
          <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <span class="avatar-initial rounded bg-label-info" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
              <i class="icon-base ti tabler-bolt text-info" style="font-size:1rem;"></i>
            </span>
            Quick Actions
          </h5>
        </div>
        <div class="card-body d-flex flex-column gap-2">

          <a href="{{ route('superadmin.schools.create') }}" class="d-flex align-items-center gap-3 text-decoration-none p-2 rounded-3" style="border:1px solid var(--bs-border-color); transition:all .2s ease;" onmouseenter="this.style.borderColor='#696cff';this.style.background='var(--bs-primary-bg-subtle)'" onmouseleave="this.style.borderColor='var(--bs-border-color)';this.style.background=''">
            <span class="avatar-initial rounded bg-label-primary" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1.1rem;flex-shrink:0;">
              <i class="icon-base ti tabler-plus text-primary"></i>
            </span>
            <div class="flex-grow-1">
              <div class="fw-semibold text-body" style="font-size:.875rem;">Add New School</div>
              <div class="text-muted" style="font-size:.75rem;">Register a new tenant</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-muted"></i>
          </a>

          <a href="{{ route('superadmin.schools.index') }}" class="d-flex align-items-center gap-3 text-decoration-none p-2 rounded-3" style="border:1px solid var(--bs-border-color); transition:all .2s ease;" onmouseenter="this.style.borderColor='#28c76f';this.style.background='var(--bs-success-bg-subtle)'" onmouseleave="this.style.borderColor='var(--bs-border-color)';this.style.background=''">
            <span class="avatar-initial rounded bg-label-success" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1.1rem;flex-shrink:0;">
              <i class="icon-base ti tabler-building text-success"></i>
            </span>
            <div class="flex-grow-1">
              <div class="fw-semibold text-body" style="font-size:.875rem;">Manage Schools</div>
              <div class="text-muted" style="font-size:.75rem;">View all tenants</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-muted"></i>
          </a>

          <a href="{{ route('superadmin.subscriptions.index') }}" class="d-flex align-items-center gap-3 text-decoration-none p-2 rounded-3" style="border:1px solid var(--bs-border-color); transition:all .2s ease;" onmouseenter="this.style.borderColor='#ffab00';this.style.background='var(--bs-warning-bg-subtle)'" onmouseleave="this.style.borderColor='var(--bs-border-color)';this.style.background=''">
            <span class="avatar-initial rounded bg-label-warning" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1.1rem;flex-shrink:0;">
              <i class="icon-base ti tabler-receipt text-warning"></i>
            </span>
            <div class="flex-grow-1">
              <div class="fw-semibold text-body" style="font-size:.875rem;">Subscriptions</div>
              <div class="text-muted" style="font-size:.75rem;">Billing &amp; plans</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-muted"></i>
          </a>

          <a href="{{ route('superadmin.settings.index') }}" class="d-flex align-items-center gap-3 text-decoration-none p-2 rounded-3" style="border:1px solid var(--bs-border-color); transition:all .2s ease;" onmouseenter="this.style.borderColor='#8592a3';this.style.background='var(--bs-secondary-bg-subtle)'" onmouseleave="this.style.borderColor='var(--bs-border-color)';this.style.background=''">
            <span class="avatar-initial rounded bg-label-secondary" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1.1rem;flex-shrink:0;">
              <i class="icon-base ti tabler-settings text-secondary"></i>
            </span>
            <div class="flex-grow-1">
              <div class="fw-semibold text-body" style="font-size:.875rem;">Global Settings</div>
              <div class="text-muted" style="font-size:.75rem;">Configure platform</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-muted"></i>
          </a>

        </div>
      </div>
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
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
  (function () {
    const canvas = document.getElementById('revenueChart');
    if (canvas && typeof Chart !== 'undefined') {
      const labels    = @json(array_column($monthlyRevenueChart, 'month'));
      const collected = @json(array_column($monthlyRevenueChart, 'collected'));
      const pending   = @json(array_column($monthlyRevenueChart, 'pending'));

      const isDark  = document.documentElement.classList.contains('dark-layout');
      const gridCol = isDark ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.05)';
      const textCol = isDark ? 'rgba(255,255,255,.6)'  : 'rgba(100,116,139,.85)';

      new Chart(canvas, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Collected (₹)',
              data: collected,
              backgroundColor: 'rgba(40, 199, 111, 0.85)',
              borderColor: 'rgba(40, 199, 111, 1)',
              borderWidth: 1,
              borderRadius: 6,
              borderSkipped: false,
            },
            {
              label: 'Pending / Billed (₹)',
              data: pending,
              backgroundColor: 'rgba(105, 108, 255, 0.35)',
              borderColor: 'rgba(105, 108, 255, 0.85)',
              borderWidth: 1,
              borderRadius: 6,
              borderSkipped: false,
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: {
            mode: 'index',
            intersect: false
          },
          plugins: {
            legend: {
              position: 'top',
              align: 'end',
              labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                color: textCol,
                boxWidth: 8
              }
            },
            tooltip: {
              callbacks: {
                label: ctx => ctx.dataset.label + ': ₹' + ctx.parsed.y.toLocaleString('en-IN'),
                footer: items => {
                  const total = items.reduce((sum, item) => sum + item.parsed.y, 0);
                  return 'Total: ₹' + total.toLocaleString('en-IN');
                }
              }
            }
          },
          scales: {
            x: {
              stacked: true,
              grid: { display: false },
              ticks: { color: textCol, font: { size: 12, weight: '600' } }
            },
            y: {
              stacked: true,
              grid: { color: gridCol },
              ticks: {
                color: textCol,
                callback: val => '₹' + (val >= 1000 ? (val / 1000).toFixed(0) + 'k' : val)
              },
              beginAtZero: true
            }
          }
        }
      });
    }
  })();

  document.addEventListener('DOMContentLoaded', function () {
    const tableEl = document.getElementById('schoolsOverviewTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
      return;
    }

    const escapeHtml = (value) => {
      if (value === null || value === undefined) {
        return '';
      }
      return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    };

    const tableTitle = document.createElement('h5');
    tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
    tableTitle.innerHTML = 'Schools Overview <span class="badge bg-label-primary ms-1">{{ count($schoolStats) }}</span>';

    const viewAllBtn = document.createElement('a');
    viewAllBtn.href = @json(route('superadmin.schools.index'));
    viewAllBtn.className = 'btn btn-sm btn-outline-primary';
    viewAllBtn.innerHTML = '<i class="icon-base ti tabler-arrow-right me-1"></i>View All';

    new window.DataTable(tableEl, {
      order: [[5, 'desc']],
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      columnDefs: [
        {
          targets: 0,
          className: 'control',
          orderable: false,
          searchable: false,
          responsivePriority: 1
        },
        { targets: 1, responsivePriority: 1 },
        { targets: 2, responsivePriority: 4 },
        { targets: 3, responsivePriority: 2 },
        { targets: 4, responsivePriority: 5 },
        { targets: 5, responsivePriority: 2 },
        { targets: 6, responsivePriority: 3 }
      ],
      layout: {
        top2Start: {
          rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
          features: [tableTitle]
        },
        top2End: {
          features: [viewAllBtn]
        },
        topStart: {
          rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
          features: [
            {
              pageLength: {
                menu: [10, 25, 50, 100],
                text: 'Show _MENU_ entries'
              }
            }
          ]
        },
        topEnd: {
          search: {
            placeholder: 'Search school, domain...'
          }
        },
        bottomStart: {
          rowClass: 'row mx-3 justify-content-between',
          features: ['info']
        },
        bottomEnd: 'paging'
      },
      language: {
        paginate: {
          next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
          previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
          first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
          last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
        }
      },
      responsive: {
        details: {
          type: 'column',
          target: 0,
          renderer: function (api, rowIdx, columns) {
            const hiddenCols = columns.filter(function (col) {
              return col.hidden && col.title !== '';
            });

            if (!hiddenCols.length) {
              return false;
            }

            const rowsHtml = hiddenCols
              .map(function (col) {
                return `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                  <td>${escapeHtml(col.title)}:</td>
                  <td>${col.data}</td>
                </tr>`;
              })
              .join('');

            const div = document.createElement('div');
            div.classList.add('table-responsive');
            const table = document.createElement('table');
            table.classList.add('table', 'datatables-basic', 'mb-0');
            const tbody = document.createElement('tbody');
            tbody.innerHTML = rowsHtml;
            table.appendChild(tbody);
            div.appendChild(table);

            return div;
          }
        }
      },
      initComplete: function () {
        const container = tableEl.closest('.dt-container');
        if (!container) {
          return;
        }
        const elementsToModify = [
          { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-4' },
          { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
          { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
          { selector: '.dt-layout-end', classToAdd: 'mt-0' },
          { selector: '.dt-layout-end .dt-search', classToAdd: 'mt-0 mt-md-6 mb-4 mb-md-6' },
          { selector: '.dt-layout-start', classToAdd: 'mt-0' },
          { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
        ];

        elementsToModify.forEach(({ selector, classToRemove, classToAdd }) => {
          container.querySelectorAll(selector).forEach((element) => {
            if (classToRemove) {
              classToRemove.split(' ').forEach((className) => element.classList.remove(className));
            }
            if (classToAdd) {
              classToAdd.split(' ').forEach((className) => element.classList.add(className));
            }
          });
        });
      }
    });
  });
</script>
@endpush
