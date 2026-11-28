@component('storybook.partials.example', [
    'id' => 'hero-banner-demo',
    'title' => 'Primary Gradient Hero with Stat Boxes',
    'description' => 'Ideal for dashboard headers with frosted glass metric cards via <code>&lt;x-slot:stats&gt;</code>.',
])
  <x-hero-banner
    badge="Super Admin"
    badgeIcon="shield-check"
    title="Welcome back, Administrator!"
    subtitle="Here's a live overview of schools, billing, and system health."
  >
    <x-slot:stats>
      <div class="app-hero-stat-box">
        <div class="app-hero-subtitle small">Schools</div>
        <div class="text-white fw-bold fs-4">24</div>
        <div class="app-hero-subtitle small">Active</div>
      </div>
      <div class="app-hero-stat-box">
        <div class="app-hero-subtitle small">Uptime</div>
        <div class="text-white fw-bold fs-4">99.9%</div>
        <div class="app-hero-subtitle small">30 Days</div>
      </div>
    </x-slot:stats>
  </x-hero-banner>

  @slot('code')
@verbatim
<x-hero-banner
    badge="Super Admin"
    badgeIcon="shield-check"
    title="Welcome back, Administrator!"
    subtitle="Here's a live overview of schools, billing, and system health."
>
    <x-slot:stats>
        <div class="app-hero-stat-box">
            <div class="app-hero-subtitle small">Schools</div>
            <div class="text-white fw-bold fs-4">24</div>
            <div class="app-hero-subtitle small">Active</div>
        </div>
    </x-slot:stats>
</x-hero-banner>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'hero-gradients',
    'title' => 'Gradient Themes',
    'description' => 'Switch mood using <code>gradient</code>: <code>primary</code>, <code>success</code>, <code>warning</code>, <code>info</code>, or <code>dark</code>.',
])
  <x-hero-banner gradient="success" badge="Fee Collection" badgeIcon="cash" title="Term 2 Collection Open" subtitle="Online payments &amp; automated receipts are active for all classes." />
  <x-hero-banner gradient="info" badge="Notice Board" badgeIcon="speakerphone" title="Academic Calendar 2026-27" subtitle="Review upcoming exams, holidays, and parent-teacher conferences." />
  <x-hero-banner gradient="dark" class="mb-0" badge="System Audit" badgeIcon="lock" title="Security &amp; Compliance" subtitle="All tenant databases are encrypted and backed up nightly." />

  @slot('code')
@verbatim
<x-hero-banner gradient="success" badge="Fee Collection" badgeIcon="cash" title="Term 2 Collection Open" subtitle="..." />
<x-hero-banner gradient="info" badge="Notice Board" badgeIcon="speakerphone" title="Academic Calendar 2026-27" subtitle="..." />
<x-hero-banner gradient="dark" badge="System Audit" badgeIcon="lock" title="Security & Compliance" subtitle="..." />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'hero-actions',
    'title' => 'Hero with CTA Action Buttons',
    'description' => 'Use <code>&lt;x-slot:actions&gt;</code> for prominent header buttons.',
])
  <x-hero-banner gradient="warning" class="mb-0" badge="Admissions" badgeIcon="school" title="2026-27 Admissions Window" subtitle="18 new student applications awaiting verification.">
    <x-slot:actions>
      <x-button variant="light" icon="plus" class="fw-semibold">New Application</x-button>
    </x-slot:actions>
  </x-hero-banner>

  @slot('code')
@verbatim
<x-hero-banner gradient="warning" badge="Admissions" badgeIcon="school" title="2026-27 Admissions Window" subtitle="18 new student applications awaiting verification.">
    <x-slot:actions>
        <x-button variant="light" icon="plus" class="fw-semibold">New Application</x-button>
    </x-slot:actions>
</x-hero-banner>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'hero-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'title', 'type' => 'string', 'default' => 'Required', 'description' => 'Primary hero heading'],
        ['name' => 'subtitle', 'type' => 'string|null', 'default' => 'null', 'description' => 'Supporting description text'],
        ['name' => 'badge', 'type' => 'string|null', 'default' => 'null', 'description' => 'Top frosted pill label'],
        ['name' => 'badgeIcon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon inside the pill'],
        ['name' => 'gradient', 'type' => 'string', 'default' => "'primary'", 'description' => '<code>primary | success | warning | info | dark</code>'],
    ],
    'slots' => [
        ['name' => 'default', 'usage' => 'Below subtitle', 'description' => 'Optional inline badges or secondary content'],
        ['name' => 'stats', 'usage' => '&lt;x-slot:stats&gt;', 'description' => 'Right-aligned <code>.app-hero-stat-box</code> blocks'],
        ['name' => 'actions', 'usage' => '&lt;x-slot:actions&gt;', 'description' => 'Right-aligned CTA buttons'],
    ],
])
