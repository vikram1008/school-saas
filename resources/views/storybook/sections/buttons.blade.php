@component('storybook.partials.example', [
    'id' => 'basic-buttons',
    'title' => 'Basic Buttons',
    'description' => 'Solid semantic variants for primary actions and state-driven interactions (<code>primary</code>, <code>secondary</code>, <code>success</code>, <code>danger</code>, <code>warning</code>, <code>info</code>, <code>dark</code>).',
])
  <div class="d-flex flex-wrap gap-2">
    <x-button variant="primary">Primary</x-button>
    <x-button variant="secondary">Secondary</x-button>
    <x-button variant="success">Success</x-button>
    <x-button variant="danger">Danger</x-button>
    <x-button variant="warning">Warning</x-button>
    <x-button variant="info">Info</x-button>
    <x-button variant="dark">Dark</x-button>
  </div>

  @slot('code')
@verbatim
<x-button variant="primary">Primary</x-button>
<x-button variant="secondary">Secondary</x-button>
<x-button variant="success">Success</x-button>
<x-button variant="danger">Danger</x-button>
<x-button variant="warning">Warning</x-button>
<x-button variant="info">Info</x-button>
<x-button variant="dark">Dark</x-button>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'label-buttons',
    'title' => 'Label Buttons (Soft Background)',
    'description' => 'Subtle tinted buttons using <code>variant="label-*"</code> that automatically adapt their contrast in both Light and Dark themes.',
])
  <div class="d-flex flex-wrap gap-2">
    <x-button variant="label-primary">Primary</x-button>
    <x-button variant="label-secondary">Secondary</x-button>
    <x-button variant="label-success">Success</x-button>
    <x-button variant="label-danger">Danger</x-button>
    <x-button variant="label-warning">Warning</x-button>
    <x-button variant="label-info">Info</x-button>
  </div>

  @slot('code')
@verbatim
<x-button variant="label-primary">Primary</x-button>
<x-button variant="label-secondary">Secondary</x-button>
<x-button variant="label-success">Success</x-button>
<x-button variant="label-danger">Danger</x-button>
<x-button variant="label-warning">Warning</x-button>
<x-button variant="label-info">Info</x-button>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'outline-buttons',
    'title' => 'Outline Buttons',
    'description' => 'Low-emphasis bordered actions using <code>variant="outline-*"</code>.',
])
  <div class="d-flex flex-wrap gap-2">
    <x-button variant="outline-primary">Primary</x-button>
    <x-button variant="outline-secondary">Secondary</x-button>
    <x-button variant="outline-success">Success</x-button>
    <x-button variant="outline-danger">Danger</x-button>
    <x-button variant="outline-warning">Warning</x-button>
    <x-button variant="outline-info">Info</x-button>
  </div>

  @slot('code')
@verbatim
<x-button variant="outline-primary">Primary</x-button>
<x-button variant="outline-secondary">Secondary</x-button>
<x-button variant="outline-success">Success</x-button>
<x-button variant="outline-danger">Danger</x-button>
<x-button variant="outline-warning">Warning</x-button>
<x-button variant="outline-info">Info</x-button>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'buttons-icons',
    'title' => 'Buttons with Icons & Pill Shape',
    'description' => 'Pass any Tabler icon name via <code>icon</code>. Empty slots automatically render square icon-only buttons.',
])
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <x-button variant="primary" icon="plus">Add School</x-button>
    <x-button variant="label-success" icon="check">Approve Leave</x-button>
    <x-button variant="outline-primary" icon="arrow-right" iconPosition="end">Next Step</x-button>
    <x-button variant="primary" icon="sparkles" class="rounded-pill">Pill CTA</x-button>
    <x-button variant="label-info" icon="download" aria-label="Download" />
    <x-button variant="label-danger" size="sm" icon="trash" aria-label="Delete" />
  </div>

  @slot('code')
@verbatim
<x-button variant="primary" icon="plus">Add School</x-button>
<x-button variant="label-success" icon="check">Approve Leave</x-button>
<x-button variant="outline-primary" icon="arrow-right" iconPosition="end">Next Step</x-button>
<x-button variant="primary" icon="sparkles" class="rounded-pill">Pill CTA</x-button>
<x-button variant="label-info" icon="download" aria-label="Download" />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'buttons-sizes',
    'title' => 'Sizes, Loading, Disabled & Link Anchor',
    'description' => 'Control sizing with <code>size</code>, show an inline spinner via <code>loading</code>, or pass <code>href</code> to render an <code>&lt;a&gt;</code> tag.',
])
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <x-button variant="primary" size="sm">Small</x-button>
    <x-button variant="primary">Regular</x-button>
    <x-button variant="primary" size="lg">Large</x-button>
    <x-button variant="primary" loading>Saving...</x-button>
    <x-button variant="secondary" disabled>Disabled</x-button>
    <x-button href="#buttons-sizes" variant="outline-primary" icon="external-link" iconPosition="end">Link Anchor</x-button>
  </div>

  @slot('code')
@verbatim
<x-button variant="primary" size="sm">Small</x-button>
<x-button variant="primary">Regular</x-button>
<x-button variant="primary" size="lg">Large</x-button>
<x-button variant="primary" loading>Saving...</x-button>
<x-button variant="secondary" disabled>Disabled</x-button>
<x-button href="/schools" variant="outline-primary" icon="external-link" iconPosition="end">Link Anchor</x-button>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'buttons-props',
    'rows' => [
        ['name' => 'variant', 'type' => 'string', 'default' => "'primary'", 'description' => '<code>primary | secondary | success | danger | warning | info | dark | light | outline-* | label-*</code>'],
        ['name' => 'size', 'type' => 'string|null', 'default' => 'null', 'description' => '<code>sm</code>, <code>lg</code>, or default medium'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon name without <code>ti tabler-</code> prefix'],
        ['name' => 'iconPosition', 'type' => 'string', 'default' => "'start'", 'description' => '<code>start</code> or <code>end</code>'],
        ['name' => 'href', 'type' => 'string|null', 'default' => 'null', 'description' => 'Renders an <code>&lt;a&gt;</code> tag instead of <code>&lt;button&gt;</code>'],
        ['name' => 'type', 'type' => 'string', 'default' => "'button'", 'description' => 'Button type attribute (<code>button</code>, <code>submit</code>, <code>reset</code>)'],
        ['name' => 'loading', 'type' => 'bool', 'default' => 'false', 'description' => 'Displays spinner and disables clicking'],
        ['name' => 'disabled', 'type' => 'bool', 'default' => 'false', 'description' => 'Applies disabled state and <code>aria-disabled</code> for anchors'],
    ],
])
