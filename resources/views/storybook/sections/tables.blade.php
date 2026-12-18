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
    'id' => 'table-responsive-modal',
    'title' => 'Responsive Data Table with Expandable Modal',
    'description' => 'DataTables Responsive collapses extra columns on small screens and shows a <code>+</code> control. Clicking it opens a modal with the full row details, matching the Vuexy expandable pattern.',
    'canvas' => true,
])
  <div class="card-datatable">
    <table id="docResponsiveTable" class="datatables-basic table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th class="control"></th>
          <th>Student</th>
          <th>Class</th>
          <th>Section</th>
          <th>Fee Status</th>
          <th>Parent Contact</th>
          <th class="text-end">Monthly Fee</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <x-avatar name="Aarav Sharma" size="sm" color="primary" />
              <div>
                <div class="fw-semibold text-heading">Aarav Sharma</div>
                <small class="text-muted">Roll #0142</small>
              </div>
            </div>
          </td>
          <td>Class 10 - A</td>
          <td>Section A</td>
          <td><x-badge color="success" dot pill variant="label">Paid</x-badge></td>
          <td>+91 98765 43210</td>
          <td class="text-end fw-semibold">₹4,500</td>
        </tr>
        <tr>
          <td></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <x-avatar name="Mei Chen" size="sm" color="info" />
              <div>
                <div class="fw-semibold text-heading">Mei Chen</div>
                <small class="text-muted">Roll #0187</small>
              </div>
            </div>
          </td>
          <td>Class 10 - B</td>
          <td>Section B</td>
          <td><x-badge color="warning" icon="clock" pill variant="label">Pending</x-badge></td>
          <td>+91 98123 65432</td>
          <td class="text-end fw-semibold">₹4,500</td>
        </tr>
        <tr>
          <td></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <x-avatar name="Rohit Verma" size="sm" color="danger" />
              <div>
                <div class="fw-semibold text-heading">Rohit Verma</div>
                <small class="text-muted">Roll #0210</small>
              </div>
            </div>
          </td>
          <td>Class 11 - A</td>
          <td>Section C</td>
          <td><x-badge color="danger" pill variant="label">Overdue</x-badge></td>
          <td>+91 97000 11223</td>
          <td class="text-end fw-semibold">₹5,200</td>
        </tr>
        <tr>
          <td></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <x-avatar name="Sara Khan" size="sm" color="success" />
              <div>
                <div class="fw-semibold text-heading">Sara Khan</div>
                <small class="text-muted">Roll #0233</small>
              </div>
            </div>
          </td>
          <td>Class 11 - B</td>
          <td>Section A</td>
          <td><x-badge color="success" dot pill variant="label">Paid</x-badge></td>
          <td>+91 96555 88774</td>
          <td class="text-end fw-semibold">₹5,200</td>
        </tr>
      </tbody>
    </table>
  </div>

  @slot('code')
@verbatim
<div class="card-datatable">
  <table id="docResponsiveTable" class="datatables-basic table table-hover align-middle mb-0">
    <thead>
      <tr>
        <th class="control"></th>
        <th>Student</th>
        <th>Class</th>
        <th>Section</th>
        <th>Fee Status</th>
        <th>Parent Contact</th>
        <th class="text-end">Monthly Fee</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td></td>
        <td>...</td>
        <td>Class 10 - A</td>
        <td>Section A</td>
        <td><x-badge color="success" dot pill variant="label">Paid</x-badge></td>
        <td>+91 98765 43210</td>
        <td class="text-end fw-semibold">₹4,500</td>
      </tr>
    </tbody>
  </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const tableEl = document.getElementById('docResponsiveTable');
  if (!tableEl || typeof window.DataTable === 'undefined') return;

  const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#039;');

  new window.DataTable(tableEl, {
    pageLength: 5,
    lengthMenu: [5, 10, 25],
    columnDefs: [
      { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
      { targets: 1, responsivePriority: 2 },
      { targets: 2, responsivePriority: 3 },
      { targets: 3, responsivePriority: 4 },
      { targets: 4, responsivePriority: 5 },
      { targets: 5, responsivePriority: 6 },
      { targets: 6, responsivePriority: 7 }
    ],
    responsive: {
      details: {
        display: window.DataTable.Responsive.display.modal({
          header: function (row) {
            const html = row.data()?.[1] || '';
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nameEl = doc.querySelector('.fw-semibold.text-heading');
            const name = nameEl ? nameEl.textContent.trim() : '';
            return 'Details of ' + (name || 'Student');
          }
        }),
        type: 'column',
        renderer: function (_api, _rowIdx, columns) {
          const detailCols = columns.filter((col) => col.title !== '');
          if (!detailCols.length) return false;

          const rowsHtml = detailCols.map((col) => `
            <tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
              <td>${escapeHtml(col.title)}:</td>
              <td>${col.data}</td>
            </tr>
          `).join('');

          const wrapper = document.createElement('div');
          wrapper.classList.add('table-responsive');
          wrapper.style.paddingBottom = '1.25rem';
          const table = document.createElement('table');
          table.className = 'table datatables-basic';
          const tbody = document.createElement('tbody');
          tbody.innerHTML = rowsHtml;
          table.appendChild(tbody);
          wrapper.appendChild(table);
          return wrapper;
        }
      }
    },
    layout: {
      topStart: { pageLength: { menu: [5, 10, 25], text: 'Show _MENU_ entries' } },
      topEnd: { search: { placeholder: 'Search students...' } },
      bottomStart: { features: ['info'] },
      bottomEnd: 'paging'
    },
    language: {
      paginate: {
        next: '<i class="ti tabler-chevron-right icon-18px"></i>',
        previous: '<i class="ti tabler-chevron-left icon-18px"></i>'
      }
    }
  });
});
</script>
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
        <x-empty-state icon="user-off" color="secondary" compact title="No matching students" description="Adjust your search filter or enroll a new student." />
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
                <x-empty-state icon="user-off" color="secondary" compact title="No matching students" />
            </td>
        </tr>
    @endforelse
</x-table>
@endverbatim
  @endslot
@endcomponent

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const tableEl = document.getElementById('docResponsiveTable');
  if (!tableEl || typeof window.DataTable === 'undefined') return;

  const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#039;');

  new window.DataTable(tableEl, {
    pageLength: 5,
    lengthMenu: [5, 10, 25],
    columnDefs: [
      { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
      { targets: 1, responsivePriority: 2 },
      { targets: 2, responsivePriority: 3 },
      { targets: 3, responsivePriority: 4 },
      { targets: 4, responsivePriority: 5 },
      { targets: 5, responsivePriority: 6 },
      { targets: 6, responsivePriority: 7 }
    ],
    responsive: {
      details: {
        display: window.DataTable.Responsive.display.modal({
          header: function (row) {
            const html = row.data()?.[1] || '';
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nameEl = doc.querySelector('.fw-semibold.text-heading');
            const name = nameEl ? nameEl.textContent.trim() : '';
            return 'Details of ' + (name || 'Student');
          }
        }),
        type: 'column',
        renderer: function (_api, _rowIdx, columns) {
          const detailCols = columns.filter((col) => col.title !== '');
          if (!detailCols.length) return false;

          const rowsHtml = detailCols.map((col) => `
            <tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
              <td>${escapeHtml(col.title)}:</td>
              <td>${col.data}</td>
            </tr>
          `).join('');

          const wrapper = document.createElement('div');
          wrapper.classList.add('table-responsive');
          wrapper.style.paddingBottom = '1.25rem';
          const table = document.createElement('table');
          table.className = 'table datatables-basic';
          const tbody = document.createElement('tbody');
          tbody.innerHTML = rowsHtml;
          table.appendChild(tbody);
          wrapper.appendChild(table);
          return wrapper;
        }
      }
    },
    layout: {
      topStart: { pageLength: { menu: [5, 10, 25], text: 'Show _MENU_ entries' } },
      topEnd: { search: { placeholder: 'Search students...' } },
      bottomStart: { features: ['info'] },
      bottomEnd: 'paging'
    },
    language: {
      paginate: {
        next: '<i class="ti tabler-chevron-right icon-18px"></i>',
        previous: '<i class="ti tabler-chevron-left icon-18px"></i>'
      }
    }
  });
});
</script>
@endpush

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
