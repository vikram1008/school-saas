@component('storybook.partials.example', [
    'id' => 'input-basic',
    'title' => 'Text, Email & Icon Adornments',
    'description' => 'Attach leading or trailing Tabler icons using <code>icon</code> and <code>iconPosition</code> (<code>start</code> / <code>end</code>).',
])
  <div class="row">
    <div class="col-md-6">
      <x-input name="doc_school_name" label="School Name" placeholder="e.g. Springfield International" icon="building" required />
    </div>
    <div class="col-md-6">
      <x-input name="doc_email" label="Official Email" type="email" placeholder="principal@school.com" icon="mail" helper="Invoices and notices will be sent here." required />
    </div>
    <div class="col-md-6">
      <x-input name="doc_domain" label="Subdomain" placeholder="springfield" icon="world" iconPosition="end" helper="Used for tenant URL routing." />
    </div>
    <div class="col-md-6">
      <x-input name="doc_capacity" label="Max Students" type="number" value="1200" icon="users" />
    </div>
  </div>

  @slot('code')
@verbatim
<x-input
    name="school_name"
    label="School Name"
    placeholder="e.g. Springfield International"
    icon="building"
    required
/>

<x-input
    name="contact_email"
    label="Official Email"
    type="email"
    placeholder="principal@school.com"
    icon="mail"
    helper="Invoices and notices will be sent here."
    required
/>

<x-input name="subdomain" label="Subdomain" icon="world" iconPosition="end" />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'input-states',
    'title' => 'Readonly, Disabled & Validation Feedback',
    'description' => 'Components automatically read Laravel <code>$errors</code> and apply <code>.is-invalid</code> styling.',
])
  <div class="row">
    <div class="col-md-6">
      <x-input name="doc_tenant_code" label="Tenant Code (Readonly)" value="SCH-2026-041" icon="hash" readonly />
    </div>
    <div class="col-md-6">
      <x-input name="doc_locked_plan" label="Billing Plan (Disabled)" value="Enterprise Annual" icon="lock" disabled />
    </div>
    <div class="col-md-6">
      <div class="mb-3">
        <label for="doc_invalid_demo" class="form-label app-form-label">
          Validation Error Demo <span class="required-mark">*</span>
        </label>
        <div class="app-input-icon-wrap">
          <span class="app-input-icon app-input-icon-start">
            <i class="ti tabler-alert-circle text-danger"></i>
          </span>
          <input type="email" id="doc_invalid_demo" name="doc_invalid_demo" value="invalid-email" class="form-control app-has-icon-start is-invalid" />
        </div>
        <div class="invalid-feedback d-block">Please enter a valid email address.</div>
      </div>
    </div>
    <div class="col-md-6">
      <x-input name="doc_password" label="Admin Password" type="password" value="secret1234" icon="key" />
    </div>
  </div>

  @slot('code')
@verbatim
<x-input name="tenant_code" label="Tenant Code" value="SCH-2026-041" icon="hash" readonly />
<x-input name="billing_plan" label="Billing Plan" value="Enterprise" icon="lock" disabled />
<x-input name="password" label="Admin Password" type="password" icon="key" />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'input-textarea',
    'title' => 'Textarea & Custom Form Group',
    'description' => 'Use <code>&lt;x-textarea&gt;</code> for multi-line inputs and <code>&lt;x-form-group&gt;</code> to wrap custom input groups or date pickers with consistent labels and errors.',
])
  <div class="row">
    <div class="col-md-7">
      <x-textarea name="doc_address" label="Campus Address" rows="3" placeholder="Enter street address, city, and postal code..." helper="Printed on fee receipts and transfer certificates." required />
    </div>
    <div class="col-md-5">
      <x-form-group name="doc_fee_amount" label="Monthly Tuition Fee" required helper="Wrapped via <x-form-group>">
        <div class="input-group">
          <span class="input-group-text">₹</span>
          <input type="number" id="doc_fee_amount" name="doc_fee_amount" class="form-control" value="4500" />
          <span class="input-group-text">.00</span>
        </div>
      </x-form-group>
    </div>
  </div>

  @slot('code')
@verbatim
<x-textarea
    name="address"
    label="Campus Address"
    rows="3"
    placeholder="Enter street address..."
    helper="Printed on fee receipts and transfer certificates."
    required
/>

<x-form-group name="fee_amount" label="Monthly Tuition Fee" required>
    <div class="input-group">
        <span class="input-group-text">₹</span>
        <input type="number" id="fee_amount" name="fee_amount" class="form-control" value="4500" />
        <span class="input-group-text">.00</span>
    </div>
</x-form-group>
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'input-props',
    'title' => 'Props Reference (x-input & x-textarea)',
    'rows' => [
        ['name' => 'name', 'type' => 'string', 'default' => 'Required', 'description' => 'Input name; drives <code>old()</code> and <code>&#64;error($name)</code>'],
        ['name' => 'label', 'type' => 'string|null', 'default' => 'null', 'description' => 'Uppercase label rendered above field'],
        ['name' => 'type', 'type' => 'string', 'default' => "'text'", 'description' => 'HTML input type (<code>&lt;x-input&gt;</code> only)'],
        ['name' => 'value', 'type' => 'mixed', 'default' => 'null', 'description' => 'Default value (overridden by <code>old($name)</code>)'],
        ['name' => 'icon', 'type' => 'string|null', 'default' => 'null', 'description' => 'Tabler icon inside input (<code>&lt;x-input&gt;</code> only)'],
        ['name' => 'iconPosition', 'type' => 'string', 'default' => "'start'", 'description' => '<code>start</code> or <code>end</code>'],
        ['name' => 'rows', 'type' => 'int', 'default' => '3', 'description' => 'Row count (<code>&lt;x-textarea&gt;</code> only)'],
        ['name' => 'required / disabled / readonly', 'type' => 'bool', 'default' => 'false', 'description' => 'Standard HTML boolean flags'],
        ['name' => 'helper', 'type' => 'string|null', 'default' => 'null', 'description' => 'Muted help caption hidden when validation fails'],
    ],
])
