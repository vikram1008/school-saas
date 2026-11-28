@component('storybook.partials.example', [
    'id' => 'alert-colors',
    'title' => 'Semantic Alerts',
    'description' => 'Automatic default icons and close buttons adapt seamlessly in Light and Dark mode.',
])
  <div class="d-flex flex-column gap-3">
    <x-alert color="primary" title="Information Notice" class="mb-0">
      Academic session 2026-2027 timetable templates are ready for review.
    </x-alert>
    <x-alert color="success" title="Operation Succeeded" class="mb-0">
      School tenant updated cleanly with no validation conflicts.
    </x-alert>
    <x-alert color="warning" title="Subscription Expiring Soon" class="mb-0">
      Two tenant plans renew within the next 7 days.
    </x-alert>
    <x-alert color="danger" title="Action Required" class="mb-0">
      Failed to sync attendance webhook. Please verify your endpoint credentials.
    </x-alert>
  </div>

  @slot('code')
@verbatim
<x-alert color="primary" title="Information Notice">
    Academic session 2026-2027 timetable templates are ready for review.
</x-alert>
<x-alert color="success" title="Operation Succeeded">
    School tenant updated cleanly with no validation conflicts.
</x-alert>
<x-alert color="warning" title="Subscription Expiring Soon">...</x-alert>
<x-alert color="danger" title="Action Required">...</x-alert>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'alert-options',
    'title' => 'Custom Icon & Non-Dismissible Alerts',
    'description' => 'Override the default icon via <code>icon</code> or lock persistent warnings with <code>:dismissible="false"</code>.',
])
  <div class="d-flex flex-column gap-3">
    <x-alert color="info" icon="sparkles" title="New Feature Available" :dismissible="false" class="mb-0">
      Dark mode is now supported across all School SaaS dashboards and components.
    </x-alert>
    <x-alert color="dark" icon="shield-lock" :dismissible="false" class="mb-0">
      Read-only audit mode enabled for archived academic years.
    </x-alert>
  </div>

  @slot('code')
@verbatim
<x-alert color="info" icon="sparkles" title="New Feature Available" :dismissible="false">
    Dark mode is now supported across all School SaaS dashboards and components.
</x-alert>
<x-alert color="dark" icon="shield-lock" :dismissible="false">
    Read-only audit mode enabled for archived academic years.
</x-alert>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'alert-props',
    'rows' => [
        ['name' => 'color', 'type' => 'string', 'default' => "'primary'", 'description' => '<code>primary | success | warning | danger | info | dark</code>'],
        ['name' => 'title', 'type' => 'string|null', 'default' => 'null', 'description' => 'Optional bold heading above body text'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Overrides automatic icon mapped from <code>color</code>'],
        ['name' => 'dismissible', 'type' => 'bool', 'default' => 'true', 'description' => 'Renders Bootstrap dismiss close button'],
    ],
])
