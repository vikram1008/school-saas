@component('storybook.partials.example', [
    'id' => 'page-header-breadcrumbs',
    'title' => 'Page Header with Breadcrumbs & Actions',
    'description' => 'Standard top-of-page header combining breadcrumb navigation, heading, subtitle, and responsive action buttons.',
    'canvas' => true,
])
  <div class="p-3 rounded-3 border" style="background: var(--app-surface-bg); border-color: var(--app-border-subtle) !important;">
    <x-page-header
      class="mb-0"
      title="Fee Structure"
      subtitle="Manage fee templates, instalments, and late fine policies"
      :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => '#page-header-breadcrumbs'],
        ['label' => 'Finance', 'url' => '#page-header-breadcrumbs'],
        ['label' => 'Fee Structure'],
      ]"
    >
      <x-slot:actions>
        <x-button variant="outline-secondary" size="sm" icon="download">Export</x-button>
        <x-button variant="primary" size="sm" icon="plus">Create Fee Head</x-button>
      </x-slot:actions>
    </x-page-header>
  </div>

  @slot('code')
@verbatim
<x-page-header
    title="Fee Structure"
    subtitle="Manage fee templates, instalments, and late fine policies"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('tenant.dashboard')],
        ['label' => 'Finance', 'url' => route('tenant.fees.index')],
        ['label' => 'Fee Structure'],
    ]"
>
    <x-slot:actions>
        <x-button variant="outline-secondary" size="sm" icon="download">Export</x-button>
        <x-button variant="primary" size="sm" icon="plus">Create Fee Head</x-button>
    </x-slot:actions>
</x-page-header>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'page-header-minimal',
    'title' => 'Minimal Header (No Breadcrumbs)',
    'description' => 'When used on top-level overview pages, omit <code>breadcrumbs</code> for a clean title + CTA layout.',
])
  <x-page-header class="mb-0" title="School Notices" subtitle="Broadcast announcements to parents, teachers, and students">
    <x-slot:actions>
      <x-button variant="label-primary" icon="bell-plus">Publish Notice</x-button>
    </x-slot:actions>
  </x-page-header>

  @slot('code')
@verbatim
<x-page-header title="School Notices" subtitle="Broadcast announcements to parents, teachers, and students">
    <x-slot:actions>
        <x-button variant="label-primary" icon="bell-plus">Publish Notice</x-button>
    </x-slot:actions>
</x-page-header>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'page-header-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'title', 'type' => 'string', 'default' => 'Required', 'description' => 'Main heading displayed in <code>&lt;h4&gt;</code>'],
        ['name' => 'subtitle', 'type' => 'string|null', 'default' => 'null', 'description' => 'Optional helper description below the title'],
        ['name' => 'breadcrumbs', 'type' => 'array', 'default' => '[]', 'description' => 'List of <code>[\'label\' => ..., \'url\' => ...]</code> items'],
    ],
    'slots' => [
        ['name' => 'actions', 'usage' => '&lt;x-slot:actions&gt;', 'description' => 'Right-aligned action buttons'],
    ],
])
