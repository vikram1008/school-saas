@component('storybook.partials.example', [
    'id' => 'dropdown-basic',
    'title' => 'Button Trigger Variants & Sizes',
    'description' => 'Configure trigger button styling using <code>variant</code>, <code>size</code>, <code>icon</code>, and <code>triggerText</code>.',
])
  <div class="d-flex flex-wrap align-items-center gap-3">
    <x-dropdown triggerText="Action Menu" variant="primary" icon="bolt">
      <a class="dropdown-item d-flex align-items-center gap-2" href="#dropdown-basic">
        <i class="ti tabler-edit"></i> Edit Record
      </a>
      <a class="dropdown-item d-flex align-items-center gap-2" href="#dropdown-basic">
        <i class="ti tabler-copy"></i> Duplicate
      </a>
      <div class="dropdown-divider"></div>
      <a class="dropdown-item text-danger d-flex align-items-center gap-2" href="#dropdown-basic">
        <i class="ti tabler-trash"></i> Delete
      </a>
    </x-dropdown>

    <x-dropdown triggerText="Export" variant="label-secondary" size="sm" icon="download" align="start">
      <a class="dropdown-item" href="#dropdown-basic">Export CSV</a>
      <a class="dropdown-item" href="#dropdown-basic">Export PDF</a>
    </x-dropdown>

    <x-dropdown variant="label-primary" size="sm" aria-label="More options">
      <a class="dropdown-item" href="#dropdown-basic">View Details</a>
      <a class="dropdown-item" href="#dropdown-basic">Suspend School</a>
    </x-dropdown>
  </div>

  @slot('code')
@verbatim
<x-dropdown triggerText="Action Menu" variant="primary" icon="bolt">
    <a class="dropdown-item" href="#">Edit Record</a>
    <a class="dropdown-item" href="#">Duplicate</a>
    <div class="dropdown-divider"></div>
    <a class="dropdown-item text-danger" href="#">Delete</a>
</x-dropdown>

<x-dropdown triggerText="Export" variant="label-secondary" size="sm" icon="download" align="start">
    <a class="dropdown-item" href="#">Export CSV</a>
    <a class="dropdown-item" href="#">Export PDF</a>
</x-dropdown>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'dropdown-custom',
    'title' => 'Custom Trigger Slot & Menu Alignment',
    'description' => 'Pass <code>&lt;x-slot:trigger&gt;</code> to turn any avatar, card chip, or custom badge into a dropdown trigger.',
])
  <div class="d-flex flex-wrap align-items-center gap-4">
    <x-dropdown align="start">
      <x-slot:trigger>
        <div class="d-inline-flex align-items-center gap-2 p-2 rounded-3 border" style="border-color: var(--app-border-subtle) !important;">
          <x-avatar name="Vikram Kumar" size="sm" color="primary" status="online" />
          <div class="text-start">
            <div class="fw-semibold small text-heading lh-1">Vikram Kumar</div>
            <small class="text-muted" style="font-size: 0.72rem;">Super Admin</small>
          </div>
          <i class="ti tabler-chevron-down text-muted ms-1"></i>
        </div>
      </x-slot:trigger>

      <a class="dropdown-item" href="#dropdown-custom"><i class="ti tabler-user me-2"></i>Profile</a>
      <a class="dropdown-item" href="#dropdown-custom"><i class="ti tabler-settings me-2"></i>Settings</a>
      <div class="dropdown-divider"></div>
      <a class="dropdown-item text-danger" href="#dropdown-custom"><i class="ti tabler-logout me-2"></i>Sign Out</a>
    </x-dropdown>
  </div>

  @slot('code')
@verbatim
<x-dropdown align="start">
    <x-slot:trigger>
        <div class="d-inline-flex align-items-center gap-2">
            <x-avatar name="Vikram Kumar" size="sm" color="primary" status="online" />
            <span class="fw-semibold">Vikram Kumar</span>
        </div>
    </x-slot:trigger>

    <a class="dropdown-item" href="#">Profile</a>
    <a class="dropdown-item" href="#">Settings</a>
</x-dropdown>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'dropdown-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'triggerText', 'type' => 'string|null', 'default' => 'null', 'description' => 'Text shown on default trigger button'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon (defaults to <code>dots-vertical</code>)'],
        ['name' => 'variant', 'type' => 'string', 'default' => "'light'", 'description' => 'Button variant for default trigger'],
        ['name' => 'size', 'type' => 'string|null', 'default' => 'null', 'description' => '<code>sm</code> or <code>lg</code>'],
        ['name' => 'align', 'type' => 'string', 'default' => "'end'", 'description' => 'Menu alignment: <code>start</code> or <code>end</code>'],
    ],
    'slots' => [
        ['name' => 'trigger', 'usage' => '&lt;x-slot:trigger&gt;', 'description' => 'Replaces default button trigger with custom element'],
        ['name' => 'default', 'usage' => 'Menu items', 'description' => '<code>.dropdown-item</code> links or dividers'],
    ],
])
