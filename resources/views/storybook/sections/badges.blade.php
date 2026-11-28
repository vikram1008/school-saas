@component('storybook.partials.example', [
    'id' => 'badge-variants',
    'title' => 'Label, Solid & Outline Variants',
    'description' => 'Use <code>variant="label"</code> (default), <code>solid</code>, or <code>outline</code> across all semantic colors.',
])
  <div class="d-flex flex-column gap-3">
    <div class="d-flex flex-wrap gap-2">
      <x-badge color="primary" variant="label">Primary</x-badge>
      <x-badge color="secondary" variant="label">Secondary</x-badge>
      <x-badge color="success" variant="label">Success</x-badge>
      <x-badge color="danger" variant="label">Danger</x-badge>
      <x-badge color="warning" variant="label">Warning</x-badge>
      <x-badge color="info" variant="label">Info</x-badge>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <x-badge color="primary" variant="solid">Primary</x-badge>
      <x-badge color="secondary" variant="solid">Secondary</x-badge>
      <x-badge color="success" variant="solid">Success</x-badge>
      <x-badge color="danger" variant="solid">Danger</x-badge>
      <x-badge color="warning" variant="solid">Warning</x-badge>
      <x-badge color="info" variant="solid">Info</x-badge>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <x-badge color="primary" variant="outline">Primary</x-badge>
      <x-badge color="secondary" variant="outline">Secondary</x-badge>
      <x-badge color="success" variant="outline">Success</x-badge>
      <x-badge color="danger" variant="outline">Danger</x-badge>
      <x-badge color="warning" variant="outline">Warning</x-badge>
      <x-badge color="info" variant="outline">Info</x-badge>
    </div>
  </div>

  @slot('code')
@verbatim
<x-badge color="primary" variant="label">Primary</x-badge>
<x-badge color="success" variant="solid">Success</x-badge>
<x-badge color="warning" variant="outline">Warning</x-badge>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'badge-status',
    'title' => 'Live Pulsing Dots, Pills & Icons',
    'description' => 'Combine <code>dot</code>, <code>pulse</code>, <code>pill</code>, and <code>icon</code> for live tenant or payment statuses.',
])
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <x-badge color="success" dot pulse variant="label" pill>Live Active</x-badge>
    <x-badge color="danger" dot variant="label" pill>Suspended</x-badge>
    <x-badge color="warning" variant="outline" pill icon="alert-triangle">Payment Overdue</x-badge>
    <x-badge color="info" variant="label" pill icon="clock">Pending Review</x-badge>
    <x-badge color="primary" variant="solid" dot pulse pill>Online Now</x-badge>
  </div>

  @slot('code')
@verbatim
<x-badge color="success" dot pulse variant="label" pill>Live Active</x-badge>
<x-badge color="danger" dot variant="label" pill>Suspended</x-badge>
<x-badge color="warning" variant="outline" pill icon="alert-triangle">Payment Overdue</x-badge>
<x-badge color="primary" variant="solid" dot pulse pill>Online Now</x-badge>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'badge-props',
    'rows' => [
        ['name' => 'color', 'type' => 'string', 'default' => "'primary'", 'description' => '<code>primary | secondary | success | danger | warning | info | dark</code>'],
        ['name' => 'variant', 'type' => 'string', 'default' => "'label'", 'description' => '<code>label</code>, <code>solid</code>, or <code>outline</code>'],
        ['name' => 'pill', 'type' => 'bool', 'default' => 'false', 'description' => 'Applies <code>rounded-pill</code> corners'],
        ['name' => 'dot', 'type' => 'bool', 'default' => 'false', 'description' => 'Prepends a status indicator dot'],
        ['name' => 'pulse', 'type' => 'bool', 'default' => 'false', 'description' => 'Animates a radar pulse ring on the dot'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon name inside badge'],
    ],
])
