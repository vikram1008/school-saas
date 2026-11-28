@component('storybook.partials.example', [
    'id' => 'avatar-colors',
    'title' => 'Initials & Semantic Colors',
    'description' => 'Pass <code>name</code> to auto-generate two-letter initials, or explicitly supply <code>initials</code>.',
])
  <div class="d-flex flex-wrap align-items-center gap-3">
    <x-avatar name="Vikram Kumar" color="primary" />
    <x-avatar name="Sarah Jenkins" color="success" />
    <x-avatar name="Amit Patel" color="info" />
    <x-avatar name="Riya Sharma" color="warning" />
    <x-avatar name="System Admin" color="danger" />
    <x-avatar initials="GS" color="secondary" />
  </div>

  @slot('code')
@verbatim
<x-avatar name="Vikram Kumar" color="primary" />
<x-avatar name="Sarah Jenkins" color="success" />
<x-avatar name="Amit Patel" color="info" />
<x-avatar name="Riya Sharma" color="warning" />
<x-avatar initials="GS" color="secondary" />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'avatar-sizes',
    'title' => 'Sizes & Shapes',
    'description' => 'Scale from <code>xs</code> to <code>xl</code> and pick <code>circle</code> or <code>rounded</code> corners.',
])
  <div class="d-flex flex-wrap align-items-center gap-3">
    <x-avatar name="Extra Small" size="xs" color="primary" />
    <x-avatar name="Small User" size="sm" color="info" />
    <x-avatar name="Medium User" size="md" color="success" />
    <x-avatar name="Large User" size="lg" color="warning" />
    <x-avatar name="Extra Large" size="xl" color="danger" />
    <x-avatar name="Rounded Box" size="lg" rounded="rounded" color="primary" />
  </div>

  @slot('code')
@verbatim
<x-avatar name="Extra Small" size="xs" color="primary" />
<x-avatar name="Small User" size="sm" color="info" />
<x-avatar name="Medium User" size="md" color="success" />
<x-avatar name="Large User" size="lg" color="warning" />
<x-avatar name="Extra Large" size="xl" color="danger" />
<x-avatar name="Rounded Box" size="lg" rounded="rounded" color="primary" />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'avatar-status',
    'title' => 'Presence Status Indicators & Avatar Group',
    'description' => 'Display live user presence with <code>status</code> (<code>online</code>, <code>offline</code>, <code>busy</code>, <code>away</code>) or stack avatars using Vuexy <code>.avatar-group</code>.',
])
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
    <div class="d-flex align-items-center gap-3">
      <x-avatar name="Online Teacher" color="primary" status="online" />
      <x-avatar name="Away Staff" color="warning" status="away" />
      <x-avatar name="Busy Admin" color="danger" status="busy" />
      <x-avatar name="Offline Parent" color="secondary" status="offline" />
    </div>

    <div class="d-flex align-items-center avatar-group">
      <x-avatar name="Ananya Verma" color="primary" class="pull-up" title="Ananya Verma" />
      <x-avatar name="Rohan Mehta" color="success" class="pull-up" title="Rohan Mehta" />
      <x-avatar name="Kavita Rao" color="info" class="pull-up" title="Kavita Rao" />
      <x-avatar initials="+5" color="secondary" class="pull-up" title="5 more staff" />
    </div>
  </div>

  @slot('code')
@verbatim
<x-avatar name="Online Teacher" color="primary" status="online" />
<x-avatar name="Away Staff" color="warning" status="away" />
<x-avatar name="Busy Admin" color="danger" status="busy" />
<x-avatar name="Offline Parent" color="secondary" status="offline" />

<div class="d-flex align-items-center avatar-group">
    <x-avatar name="Ananya Verma" color="primary" class="pull-up" />
    <x-avatar name="Rohan Mehta" color="success" class="pull-up" />
    <x-avatar initials="+5" color="secondary" class="pull-up" />
</div>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'avatar-props',
    'rows' => [
        ['name' => 'src', 'type' => 'string|null', 'default' => 'null', 'description' => 'Image URL; falls back to initials when omitted'],
        ['name' => 'name', 'type' => 'string|null', 'default' => 'null', 'description' => 'Used for <code>alt</code> text and auto-generated initials'],
        ['name' => 'initials', 'type' => 'string|null', 'default' => 'null', 'description' => 'Manual initials override'],
        ['name' => 'size', 'type' => 'string', 'default' => "'md'", 'description' => '<code>xs | sm | md | lg | xl</code>'],
        ['name' => 'color', 'type' => 'string', 'default' => "'primary'", 'description' => 'Label tint color for initials fallback'],
        ['name' => 'rounded', 'type' => 'string', 'default' => "'circle'", 'description' => '<code>circle</code>, <code>rounded</code>, or <code>rounded-pill</code>'],
        ['name' => 'status', 'type' => 'string|null', 'default' => 'null', 'description' => '<code>online | offline | busy | away</code>'],
    ],
])
