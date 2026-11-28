@component('storybook.partials.example', [
    'id' => 'stat-cards-grid',
    'title' => 'KPI Color Grid',
    'description' => 'Pair semantic <code>color</code> themes with Tabler icons and top-right status pills.',
    'canvas' => true,
])
  <div class="row g-3">
    <div class="col-sm-6 col-xl-4">
      <x-stat-card title="Total Schools" value="24" icon="building" color="primary" badge="Tenants" trend="up" trendValue="+4 new" subtitle="vs last month" />
    </div>
    <div class="col-sm-6 col-xl-4">
      <x-stat-card title="Monthly Revenue" value="₹1,85,000" icon="currency-rupee" color="success" badge="Nov" trend="up" trendValue="+12.4%" subtitle="collected" />
    </div>
    <div class="col-sm-6 col-xl-4">
      <x-stat-card title="Pending Renewals" value="3" icon="clock-exclamation" color="warning" badge="Due Soon" trend="down" trendValue="-2" subtitle="since Monday" />
    </div>
  </div>

  @slot('code')
@verbatim
<x-stat-card
    title="Total Schools"
    value="24"
    icon="building"
    color="primary"
    badge="Tenants"
    trend="up"
    trendValue="+4 new"
    subtitle="vs last month"
/>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'stat-cards-trends',
    'title' => 'Trends & Footer Breakdown Slot',
    'description' => 'Use the default slot to embed mini status breakdowns beneath the metric.',
    'canvas' => true,
])
  <div class="row g-3">
    <div class="col-md-6">
      <x-stat-card title="Active Subscriptions" value="94.2%" icon="shield-check" color="info" badge="Health" trend="up" trendValue="+1.8%" subtitle="retention">
        <div class="d-flex flex-wrap gap-2">
          <x-badge color="success" dot pulse variant="label" pill>22 Active</x-badge>
          <x-badge color="danger" dot variant="label" pill>2 Suspended</x-badge>
        </div>
      </x-stat-card>
    </div>
    <div class="col-md-6">
      <x-stat-card title="Overdue Invoices" value="₹28,400" icon="alert-triangle" color="danger" badge="Action Needed" trend="down" trendValue="-8.5%" subtitle="vs last week">
        <div class="d-flex justify-content-between align-items-center small">
          <span class="text-muted">4 schools pending</span>
          <span class="text-danger fw-semibold">Follow up</span>
        </div>
      </x-stat-card>
    </div>
  </div>

  @slot('code')
@verbatim
<x-stat-card title="Active Subscriptions" value="94.2%" icon="shield-check" color="info" badge="Health" trend="up" trendValue="+1.8%" subtitle="retention">
    <div class="d-flex flex-wrap gap-2">
        <x-badge color="success" dot pulse variant="label" pill>22 Active</x-badge>
        <x-badge color="danger" dot variant="label" pill>2 Suspended</x-badge>
    </div>
</x-stat-card>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'stat-cards-clickable',
    'title' => 'Clickable Stat Card (Anchor Mode)',
    'description' => 'Passing <code>href</code> turns the entire KPI card into an accessible anchor with focus ring support.',
    'canvas' => true,
])
  <div class="row g-3">
    <div class="col-md-6">
      <x-stat-card href="#stat-cards-clickable" title="View Student Directory" value="1,420" icon="users" color="primary" badge="Open →" subtitle="Click card to navigate" />
    </div>
  </div>

  @slot('code')
@verbatim
<x-stat-card
    href="{{ route('superadmin.schools.index') }}"
    title="View Student Directory"
    value="1,420"
    icon="users"
    color="primary"
    badge="Open →"
    subtitle="Click card to navigate"
/>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'stat-cards-props',
    'rows' => [
        ['name' => 'title', 'type' => 'string', 'default' => 'Required', 'description' => 'Metric label shown beneath the value'],
        ['name' => 'value', 'type' => 'string|number', 'default' => 'Required', 'description' => 'Primary KPI figure'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon rendered in tinted square'],
        ['name' => 'color', 'type' => 'string', 'default' => "'primary'", 'description' => '<code>primary | success | warning | danger | info | secondary</code>'],
        ['name' => 'badge', 'type' => 'string|null', 'default' => 'null', 'description' => 'Top-right pill label'],
        ['name' => 'badgeColor', 'type' => 'string|null', 'default' => 'null', 'description' => 'Optional override for badge color'],
        ['name' => 'trend', 'type' => 'string|null', 'default' => 'null', 'description' => '<code>up</code> (green arrow) or <code>down</code> (red arrow)'],
        ['name' => 'trendValue', 'type' => 'string|null', 'default' => 'null', 'description' => 'Delta string such as <code>+12.4%</code>'],
        ['name' => 'subtitle', 'type' => 'string|null', 'default' => 'null', 'description' => 'Comparison context (e.g. <code>vs last month</code>)'],
        ['name' => 'href', 'type' => 'string|null', 'default' => 'null', 'description' => 'Renders the entire card as a clickable link'],
    ],
])
