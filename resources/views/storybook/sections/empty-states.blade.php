@component('storybook.partials.example', [
    'id' => 'empty-standard',
    'title' => 'Standard Empty State with Primary CTA',
    'description' => 'Use <code>&lt;x-empty-state&gt;</code> on blank resource pages and zero-result tables.',
    'canvas' => true,
])
  <x-card>
    <x-empty-state
      icon="building-off"
      color="info"
      title="No Schools Provisioned Yet"
      description="Get started by onboarding your first school tenant to unlock admissions, fees, and portal features."
    >
      <x-slot:action>
        <x-button variant="primary" icon="plus" class="rounded-pill">Create First School</x-button>
      </x-slot:action>
    </x-empty-state>
  </x-card>

  @slot('code')
@verbatim
<x-empty-state
    icon="building-off"
    color="info"
    title="No Schools Provisioned Yet"
    description="Get started by onboarding your first school tenant."
>
    <x-slot:action>
        <x-button variant="primary" icon="plus" class="rounded-pill">Create First School</x-button>
    </x-slot:action>
</x-empty-state>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'empty-colors',
    'title' => 'Semantic Color Tints',
    'description' => 'Icon badges cleanly inherit <code>bg-label-{color}</code> and <code>text-{color}</code> in both Light and Dark themes.',
    'canvas' => true,
])
  <div class="row g-3">
    <div class="col-md-4">
      <x-card class="h-100">
        <x-empty-state icon="folder-off" color="primary" compact title="No Documents" description="Uploaded files will appear here." />
      </x-card>
    </div>
    <div class="col-md-4">
      <x-card class="h-100">
        <x-empty-state icon="alert-circle" color="warning" compact title="Pending Approvals" description="All leave requests are reviewed." />
      </x-card>
    </div>
    <div class="col-md-4">
      <x-card class="h-100">
        <x-empty-state icon="circle-check" color="success" compact title="All Caught Up" description="No overdue fee invoices." />
      </x-card>
    </div>
  </div>

  @slot('code')
@verbatim
<x-empty-state icon="folder-off" color="primary" compact title="No Documents" description="Uploaded files will appear here." />
<x-empty-state icon="alert-circle" color="warning" compact title="Pending Approvals" description="All leave requests are reviewed." />
<x-empty-state icon="circle-check" color="success" compact title="All Caught Up" description="No overdue fee invoices." />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'empty-compact',
    'title' => 'Compact Dashboard Widget Mode',
    'description' => 'Pass <code>compact</code> inside dashboard widgets to tighten vertical rhythm and icon sizing.',
    'canvas' => true,
])
  <div class="row">
    <div class="col-md-6">
      <x-card title="Recent Notices" icon="bell">
        <x-empty-state
          icon="bell-off"
          color="info"
          compact
          title="No Notices Published Yet"
          description="Announcements and circulars will appear here."
        >
          <x-slot:action>
            <x-button variant="outline-info" size="sm" icon="plus" class="rounded-pill">Post Notice</x-button>
          </x-slot:action>
        </x-empty-state>
      </x-card>
    </div>
  </div>

  @slot('code')
@verbatim
<x-card title="Recent Notices" icon="bell">
    <x-empty-state
        icon="bell-off"
        color="info"
        compact
        title="No Notices Published Yet"
        description="Announcements and circulars will appear here."
    >
        <x-slot:action>
            <x-button variant="outline-info" size="sm" icon="plus" class="rounded-pill">Post Notice</x-button>
        </x-slot:action>
    </x-empty-state>
</x-card>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'empty-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'icon', 'type' => 'string', 'default' => "'folder-off'", 'description' => 'Tabler icon name for centered illustration badge'],
        ['name' => 'title', 'type' => 'string', 'default' => "'No records found'", 'description' => 'Heading text'],
        ['name' => 'description', 'type' => 'string|null', 'default' => 'null', 'description' => 'Supporting explanation'],
        ['name' => 'color', 'type' => 'string', 'default' => "'primary'", 'description' => '<code>primary | secondary | success | warning | danger | info</code>'],
        ['name' => 'compact', 'type' => 'bool', 'default' => 'false', 'description' => 'Tighter padding and smaller icon container for cards'],
    ],
    'slots' => [
        ['name' => 'action', 'usage' => '&lt;x-slot:action&gt;', 'description' => 'Primary CTA button below description'],
        ['name' => 'default', 'usage' => 'Fallback slot', 'description' => 'Rendered below description when <code>action</code> slot is omitted'],
    ],
])
