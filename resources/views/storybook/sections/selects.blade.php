@component('storybook.partials.example', [
    'id' => 'select-basic',
    'title' => 'Standard Select with Associative Options',
    'description' => 'Pass an associative <code>options</code> array and optional <code>placeholder</code> or <code>selected</code> value.',
])
  <div class="row">
    <div class="col-md-6">
      <x-select
        name="doc_academic_year"
        label="Academic Year"
        placeholder="-- Select Year --"
        :options="['2025' => '2025-2026', '2026' => '2026-2027', '2027' => '2027-2028']"
        selected="2026"
        helper="Active academic calendar for attendance & exams."
        required
      />
    </div>
    <div class="col-md-6">
      <x-select
        name="doc_class_grade"
        label="Class / Grade"
        placeholder="Choose a class..."
        :options="['1' => 'Grade 1 - Section A', '2' => 'Grade 2 - Section A', '3' => 'Grade 3 - Section B']"
      />
    </div>
  </div>

  @slot('code')
@verbatim
<x-select
    name="academic_year_id"
    label="Academic Year"
    placeholder="-- Select Year --"
    :options="['2025' => '2025-2026', '2026' => '2026-2027']"
    selected="2026"
    helper="Active academic calendar for attendance & exams."
    required
/>
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'select-states',
    'title' => 'Custom Option Slot & Disabled State',
    'description' => 'Use the default slot for <code>&lt;optgroup&gt;</code> tags or custom option rendering, or apply <code>disabled</code>.',
])
  <div class="row">
    <div class="col-md-6">
      <x-select name="doc_department" label="Grouped Departments (Slot)">
        <optgroup label="Academics">
          <option value="sci" selected>Science &amp; Labs</option>
          <option value="math">Mathematics</option>
        </optgroup>
        <optgroup label="Administration">
          <option value="acc">Accounts &amp; Fees</option>
          <option value="lib">Library</option>
        </optgroup>
      </x-select>
    </div>
    <div class="col-md-6">
      <x-select
        name="doc_currency"
        label="School Currency (Disabled)"
        :options="['INR' => 'INR (₹) - Indian Rupee', 'USD' => 'USD ($) - US Dollar']"
        selected="INR"
        disabled
      />
    </div>
  </div>

  @slot('code')
@verbatim
<x-select name="department" label="Grouped Departments">
    <optgroup label="Academics">
        <option value="sci" selected>Science & Labs</option>
        <option value="math">Mathematics</option>
    </optgroup>
    <optgroup label="Administration">
        <option value="acc">Accounts & Fees</option>
    </optgroup>
</x-select>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'select-props',
    'rows' => [
        ['name' => 'name', 'type' => 'string', 'default' => 'Required', 'description' => 'Field name for submission &amp; error binding'],
        ['name' => 'label', 'type' => 'string|null', 'default' => 'null', 'description' => 'Field label'],
        ['name' => 'options', 'type' => 'array', 'default' => '[]', 'description' => 'Associative array <code>[\'value\' => \'Label\']</code>'],
        ['name' => 'selected', 'type' => 'mixed', 'default' => 'null', 'description' => 'Pre-selected value (overridden by <code>old()</code>)'],
        ['name' => 'placeholder', 'type' => 'string|null', 'default' => 'null', 'description' => 'Empty option rendered at top'],
        ['name' => 'required / disabled', 'type' => 'bool', 'default' => 'false', 'description' => 'Standard HTML flags'],
        ['name' => 'helper', 'type' => 'string|null', 'default' => 'null', 'description' => 'Help caption below select'],
    ],
])
