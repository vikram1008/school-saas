@component('storybook.partials.example', [
    'id' => 'table-standard',
    'title' => 'Standard Data Table with Avatars, Badges & Actions',
    'description' => 'Wrap tables with <code>&lt;x-table&gt;</code> for rounded borders, consistent uppercase headers, and responsive horizontal scrolling.',
    'canvas' => true,
])
  <x-table hover>
    <x-slot:header>
      <tr>
        <th>School</th>
        <th>Domain</th>
        <th class="text-center">Students</th>
        <th class="text-center">Status</th>
        <th class="text-end">Actions</th>
      </tr>
    </x-slot:header>

    <tr>
      <td>
        <div class="d-flex align-items-center gap-2">
          <x-avatar name="Delhi Public School" size="sm" color="primary" />
          <div>
            <div class="fw-semibold text-heading">Delhi Public School</div>
            <small class="text-muted">New Delhi, IN</small>
          </div>
        </div>
      </td>
      <td><code>dps.schoolsaas.test</code></td>
      <td class="text-center fw-semibold">1,240</td>
      <td class="text-center"><x-badge color="success" dot pulse variant="label" pill>Active</x-badge></td>
      <td class="text-end">
        <x-button variant="label-primary" size="sm" icon="eye" aria-label="View school" />
        <x-button variant="label-secondary" size="sm" icon="edit" aria-label="Edit school" />
      </td>
    </tr>
    <tr>
      <td>
        <div class="d-flex align-items-center gap-2">
          <x-avatar name="St. Xavier Academy" size="sm" color="info" />
          <div>
            <div class="fw-semibold text-heading">St. Xavier Academy</div>
            <small class="text-muted">Mumbai, IN</small>
          </div>
        </div>
      </td>
      <td><code>xavier.schoolsaas.test</code></td>
      <td class="text-center fw-semibold">890</td>
      <td class="text-center"><x-badge color="warning" variant="label" pill icon="clock">Trial</x-badge></td>
      <td class="text-end">
        <x-button variant="label-primary" size="sm" icon="eye" aria-label="View school" />
        <x-button variant="label-secondary" size="sm" icon="edit" aria-label="Edit school" />
      </td>
    </tr>

    <x-slot:pagination>
      <small class="text-muted">Showing 1–2 of 24 schools</small>
      <div class="d-flex gap-1">
        <x-button variant="label-secondary" size="sm" disabled>Previous</x-button>
        <x-button variant="label-primary" size="sm">Next</x-button>
      </div>
    </x-slot:pagination>
  </x-table>

  @slot('code')
@verbatim
<x-table hover>
    <x-slot:header>
        <tr>
            <th>School</th>
            <th>Domain</th>
            <th class="text-center">Students</th>
            <th class="text-center">Status</th>
            <th class="text-end">Actions</th>
        </tr>
    </x-slot:header>

    @foreach($schools as $school)
        <tr>
            <td class="fw-semibold">{{ $school->name }}</td>
            <td><code>{{ $school->domain }}</code></td>
            <td class="text-center">{{ $school->students_count }}</td>
            <td class="text-center"><x-badge color="success" dot pulse pill>Active</x-badge></td>
            <td class="text-end"><x-button variant="label-primary" size="sm" icon="eye" /></td>
        </tr>
    @endforeach

    <x-slot:pagination>
        {{ $schools->links() }}
    </x-slot:pagination>
</x-table>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'table-variants',
    'title' => 'Striped, Bordered & Compact Table',
    'description' => 'Combine <code>striped</code>, <code>bordered</code>, and <code>small</code> for dense ledger or timetable views.',
    'canvas' => true,
])
  <x-table striped bordered small>
    <x-slot:header>
      <tr>
        <th>Invoice #</th>
        <th>Plan</th>
        <th>Amount</th>
        <th>Paid Date</th>
      </tr>
    </x-slot:header>
    <tr>
      <td><code>INV-2026-101</code></td>
      <td>Growth Annual</td>
      <td class="fw-semibold">₹48,000</td>
      <td>12 Nov 2026</td>
    </tr>
    <tr>
      <td><code>INV-2026-102</code></td>
      <td>Enterprise</td>
      <td class="fw-semibold">₹96,000</td>
      <td>18 Nov 2026</td>
    </tr>
    <tr>
      <td><code>INV-2026-103</code></td>
      <td>Starter Monthly</td>
      <td class="fw-semibold">₹6,500</td>
      <td>25 Nov 2026</td>
    </tr>
  </x-table>

  @slot('code')
@verbatim
<x-table striped bordered small>
    <x-slot:header>
        <tr>
            <th>Invoice #</th>
            <th>Plan</th>
            <th>Amount</th>
            <th>Paid Date</th>
        </tr>
    </x-slot:header>
    ...
</x-table>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'table-empty',
    'title' => 'Table with Integrated Empty State',
    'description' => 'Pair <code>@forelse</code> with <code>&lt;x-empty-state&gt;</code> when queries return zero rows.',
    'canvas' => true,
])
  <x-table>
    <x-slot:header>
      <tr>
        <th>Student</th>
        <th>Class</th>
        <th>Fee Status</th>
      </tr>
    </x-slot:header>
    <tr>
      <td colspan="3">
        <x-empty-state icon="users-off" color="secondary" compact title="No matching students" description="Adjust your search filter or enroll a new student." />
      </td>
    </tr>
  </x-table>

  @slot('code')
@verbatim
<x-table>
    <x-slot:header>...</x-slot:header>
    @forelse($students as $student)
        ...
    @empty
        <tr>
            <td colspan="3">
                <x-empty-state icon="users-off" color="secondary" compact title="No matching students" />
            </td>
        </tr>
    @endforelse
</x-table>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'table-props',
    'title' => 'Props & Slots Reference',
    'rows' => [
        ['name' => 'striped', 'type' => 'bool', 'default' => 'false', 'description' => 'Alternating row backgrounds'],
        ['name' => 'hover', 'type' => 'bool', 'default' => 'true', 'description' => 'Row hover highlight'],
        ['name' => 'bordered', 'type' => 'bool', 'default' => 'false', 'description' => 'Full cell borders'],
        ['name' => 'small', 'type' => 'bool', 'default' => 'false', 'description' => 'Compact table padding'],
        ['name' => 'responsive', 'type' => 'bool', 'default' => 'true', 'description' => 'Wraps table in <code>.table-responsive</code>'],
    ],
    'slots' => [
        ['name' => 'header', 'usage' => '&lt;x-slot:header&gt;', 'description' => 'Table <code>&lt;thead&gt;</code> rows'],
        ['name' => 'default', 'usage' => 'Table rows', 'description' => 'Rendered inside <code>&lt;tbody&gt;</code>'],
        ['name' => 'pagination', 'usage' => '&lt;x-slot:pagination&gt;', 'description' => 'Footer pagination bar'],
    ],
])
