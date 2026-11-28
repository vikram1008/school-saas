@component('storybook.partials.example', [
    'id' => 'card-basic',
    'title' => 'Basic Card with Header Actions & Footer',
    'description' => 'Use <code>&lt;x-card&gt;</code> with <code>actions</code> and <code>footer</code> slots for structured panels.',
    'canvas' => true,
])
  <x-card title="Student Enrollment Statistics" subtitle="Session 2026-2027" icon="school" hoverable bordered>
    <x-slot:actions>
      <x-badge color="success" dot pulse variant="label" pill>Live</x-badge>
      <x-button variant="outline-primary" size="sm" icon="filter">Filter</x-button>
    </x-slot:actions>

    <p class="text-muted mb-0">
      The card container encapsulates body content with adaptive Light &amp; Dark surfaces, subtle hairline borders, and smooth hover elevation.
    </p>

    <x-slot:footer>
      <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted">Updated 5 minutes ago</small>
        <x-button variant="label-primary" size="sm" icon="arrow-right" iconPosition="end">Details</x-button>
      </div>
    </x-slot:footer>
  </x-card>

  @slot('code')
@verbatim
<x-card title="Student Enrollment Statistics" subtitle="Session 2026-2027" icon="school" hoverable bordered>
    <x-slot:actions>
        <x-badge color="success" dot pulse variant="label" pill>Live</x-badge>
        <x-button variant="outline-primary" size="sm" icon="filter">Filter</x-button>
    </x-slot:actions>

    <p class="text-muted mb-0">Main card body content goes here.</p>

    <x-slot:footer>
        <small class="text-muted">Updated 5 minutes ago</small>
    </x-slot:footer>
</x-card>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'card-variants',
    'title' => 'Hoverable vs Static Bordered Cards',
    'description' => 'Compare default elevation with interactive <code>hoverable</code> lift cards side-by-side.',
    'canvas' => true,
])
  <div class="row g-3">
    <div class="col-md-6">
      <x-card title="Interactive Hover Card" icon="pointer" hoverable>
        <p class="text-muted small mb-0">Hover over this card to preview smooth elevation lift and subtle primary border accent.</p>
      </x-card>
    </div>
    <div class="col-md-6">
      <x-card title="Bordered Divider Card" icon="layout-list" bordered>
        <p class="text-muted small mb-0">Includes crisp header and footer hairline borders adapting to Light and Dark modes.</p>
        <x-slot:footer>
          <small class="text-muted">Static footer section</small>
        </x-slot:footer>
      </x-card>
    </div>
  </div>

  @slot('code')
@verbatim
<x-card title="Interactive Hover Card" icon="pointer" hoverable>
    ...
</x-card>

<x-card title="Bordered Divider Card" icon="layout-list" bordered>
    ...
    <x-slot:footer>
        <small class="text-muted">Static footer section</small>
    </x-slot:footer>
</x-card>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'card-custom',
    'title' => 'Custom Header & Minimal Body Card',
    'description' => 'Override the header with <code>&lt;x-slot:header&gt;</code> or omit header props for a clean surface container.',
    'canvas' => true,
])
  <x-card>
    <x-slot:header>
      <div class="d-flex align-items-center gap-2">
        <x-avatar name="Principal Office" size="sm" color="info" />
        <div>
          <div class="fw-semibold text-heading">Custom Header Slot</div>
          <small class="text-muted">Full control over header markup</small>
        </div>
      </div>
    </x-slot:header>
    <x-slot:actions>
      <x-badge color="info" variant="label" pill>Pinned</x-badge>
    </x-slot:actions>

    <p class="text-muted mb-0">Useful when combining avatars, status pills, or multi-line metadata in card headers.</p>
  </x-card>

  @slot('code')
@verbatim
<x-card>
    <x-slot:header>
        <div class="d-flex align-items-center gap-2">
            <x-avatar name="Principal Office" size="sm" color="info" />
            <div>
                <div class="fw-semibold text-heading">Custom Header Slot</div>
                <small class="text-muted">Full control over header markup</small>
            </div>
        </div>
    </x-slot:header>
    <x-slot:actions>
        <x-badge color="info" variant="label" pill>Pinned</x-badge>
    </x-slot:actions>
    ...
</x-card>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'card-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'title', 'type' => 'string|null', 'default' => 'null', 'description' => 'Header heading text'],
        ['name' => 'subtitle', 'type' => 'string|null', 'default' => 'null', 'description' => 'Muted subtitle below the title'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon beside the card title'],
        ['name' => 'hoverable', 'type' => 'bool', 'default' => 'false', 'description' => 'Enables smooth lift and shadow on hover'],
        ['name' => 'bordered', 'type' => 'bool', 'default' => 'false', 'description' => 'Adds outer border and header/footer dividers'],
        ['name' => 'headerClass', 'type' => 'string', 'default' => "''", 'description' => 'Extra utility classes for <code>.card-header</code>'],
        ['name' => 'bodyClass', 'type' => 'string', 'default' => "''", 'description' => 'Extra utility classes for <code>.card-body</code>'],
        ['name' => 'footerClass', 'type' => 'string', 'default' => "''", 'description' => 'Extra utility classes for <code>.card-footer</code>'],
    ],
    'slots' => [
        ['name' => 'default', 'usage' => 'Card body', 'description' => 'Main content rendered inside <code>.card-body</code>'],
        ['name' => 'actions', 'usage' => '&lt;x-slot:actions&gt;', 'description' => 'Right-aligned header buttons or badges'],
        ['name' => 'header', 'usage' => '&lt;x-slot:header&gt;', 'description' => 'Replaces default title/subtitle header'],
        ['name' => 'footer', 'usage' => '&lt;x-slot:footer&gt;', 'description' => 'Optional card footer area'],
    ],
])
