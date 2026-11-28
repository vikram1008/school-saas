@component('storybook.partials.example', [
    'id' => 'modal-sizes',
    'title' => 'Modal Sizes & Trigger Slot',
    'description' => 'Provide a <code>&lt;x-slot:trigger&gt;</code> or invoke any modal via standard Bootstrap <code>data-bs-target</code>.',
])
  <div class="d-flex flex-wrap gap-2">
    <x-modal id="docModalSmall" title="Small Confirmation" size="sm">
      <x-slot:trigger>
        <x-button variant="label-danger" icon="trash">Small Modal</x-button>
      </x-slot:trigger>
      <p class="mb-0 text-muted">Are you sure you want to archive this academic notice? It can be restored later from archives.</p>
      <x-slot:footer>
        <x-button variant="label-secondary" data-bs-dismiss="modal">Cancel</x-button>
        <x-button variant="danger" icon="archive" data-bs-dismiss="modal">Archive</x-button>
      </x-slot:footer>
    </x-modal>

    <x-modal id="docModalMedium" title="Standard Details Modal">
      <x-slot:trigger>
        <x-button variant="primary" icon="window">Default Modal</x-button>
      </x-slot:trigger>
      <p class="mb-0">This dialog automatically adapts its surface, close button, and borders between Light and Dark themes.</p>
      <x-slot:footer>
        <x-button variant="label-secondary" data-bs-dismiss="modal">Close</x-button>
        <x-button variant="primary" data-bs-dismiss="modal">Got It</x-button>
      </x-slot:footer>
    </x-modal>

    <x-modal id="docModalLarge" title="Large Modal Preview" size="lg">
      <x-slot:trigger>
        <x-button variant="outline-primary" icon="arrows-maximize">Large Modal</x-button>
      </x-slot:trigger>
      <p class="text-muted mb-0">Ideal for multi-column forms, fee breakdowns, or student record previews.</p>
      <x-slot:footer>
        <x-button variant="label-secondary" data-bs-dismiss="modal">Dismiss</x-button>
      </x-slot:footer>
    </x-modal>
  </div>

  @slot('code')
@verbatim
<x-modal id="confirmArchiveModal" title="Small Confirmation" size="sm">
    <x-slot:trigger>
        <x-button variant="label-danger" icon="trash">Archive</x-button>
    </x-slot:trigger>

    <p class="mb-0 text-muted">Are you sure you want to archive this record?</p>

    <x-slot:footer>
        <x-button variant="label-secondary" data-bs-dismiss="modal">Cancel</x-button>
        <x-button variant="danger" icon="archive">Archive</x-button>
    </x-slot:footer>
</x-modal>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'modal-patterns',
    'title' => 'Static Backdrop & Form Modal',
    'description' => 'Prevent accidental dismissal during form entry with <code>staticBackdrop</code> and <code>scrollable</code>.',
])
  <x-modal id="docModalForm" title="Quick Add Notice" size="md" staticBackdrop scrollable>
    <x-slot:trigger>
      <x-button variant="label-primary" icon="bell-plus">Open Form Modal</x-button>
    </x-slot:trigger>

    <x-input name="modal_notice_title" label="Notice Title" placeholder="Annual Sports Day" required />
    <x-select name="modal_audience" label="Target Audience" :options="['all' => 'All Users', 'parents' => 'Parents Only', 'staff' => 'Teachers & Staff']" selected="all" />
    <x-textarea name="modal_message" label="Message" rows="3" placeholder="Write announcement details..." />

    <x-slot:footer>
      <x-button variant="label-secondary" data-bs-dismiss="modal">Cancel</x-button>
      <x-button variant="primary" icon="send" data-bs-dismiss="modal">Publish Notice</x-button>
    </x-slot:footer>
  </x-modal>

  @slot('code')
@verbatim
<x-modal id="quickNoticeModal" title="Quick Add Notice" staticBackdrop scrollable>
    <x-slot:trigger>
        <x-button variant="label-primary" icon="bell-plus">Open Form Modal</x-button>
    </x-slot:trigger>

    <x-input name="title" label="Notice Title" required />
    <x-textarea name="message" label="Message" rows="3" />

    <x-slot:footer>
        <x-button variant="label-secondary" data-bs-dismiss="modal">Cancel</x-button>
        <x-button variant="primary" icon="send">Publish Notice</x-button>
    </x-slot:footer>
</x-modal>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'modal-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'id', 'type' => 'string', 'default' => 'Required', 'description' => 'Unique DOM ID for Bootstrap modal targeting'],
        ['name' => 'title', 'type' => 'string|null', 'default' => 'null', 'description' => 'Modal header title'],
        ['name' => 'size', 'type' => 'string|null', 'default' => 'null', 'description' => '<code>sm | lg | xl | fullscreen</code>'],
        ['name' => 'centered', 'type' => 'bool', 'default' => 'true', 'description' => 'Vertically centers modal dialog'],
        ['name' => 'scrollable', 'type' => 'bool', 'default' => 'false', 'description' => 'Enables independent modal body scrolling'],
        ['name' => 'staticBackdrop', 'type' => 'bool', 'default' => 'false', 'description' => 'Prevents closing when clicking outside backdrop'],
    ],
    'slots' => [
        ['name' => 'trigger', 'usage' => '&lt;x-slot:trigger&gt;', 'description' => 'Optional button or link that opens the modal'],
        ['name' => 'header', 'usage' => '&lt;x-slot:header&gt;', 'description' => 'Custom header content'],
        ['name' => 'default', 'usage' => 'Modal body', 'description' => 'Main modal body markup'],
        ['name' => 'footer', 'usage' => '&lt;x-slot:footer&gt;', 'description' => 'Action buttons footer'],
    ],
])
