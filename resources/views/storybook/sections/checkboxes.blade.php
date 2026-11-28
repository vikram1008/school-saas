@component('storybook.partials.example', [
    'id' => 'checkbox-standard',
    'title' => 'Standard Checkboxes',
    'description' => 'Classic checkboxes with optional <code>checked</code>, <code>disabled</code>, and <code>helper</code> text.',
])
  <div class="row">
    <div class="col-md-6">
      <x-checkbox name="doc_send_sms" label="Send SMS Receipt to Parents" checked helper="Dispatches an instant SMS upon fee settlement." />
      <x-checkbox name="doc_email_copy" label="Attach PDF Invoice to Email" />
    </div>
    <div class="col-md-6">
      <x-checkbox name="doc_terms" label="Require Guardian Signature" checked disabled helper="Locked by school policy." />
    </div>
  </div>

  @slot('code')
@verbatim
<x-checkbox
    name="send_sms"
    label="Send SMS Receipt to Parents"
    checked
    helper="Dispatches an instant SMS upon fee settlement."
/>
<x-checkbox name="email_copy" label="Attach PDF Invoice to Email" />
@endverbatim
  @endslot
@endcomponent

@component('storybook.partials.example', [
    'id' => 'checkbox-switches',
    'title' => 'Toggle Switches (isSwitch)',
    'description' => 'Pass <code>isSwitch</code> to render a sleek Bootstrap toggle switch.',
])
  <div class="row">
    <div class="col-md-6">
      <x-checkbox name="doc_active_switch" label="Active School Portal" isSwitch checked helper="Students and parents can sign in when enabled." />
      <x-checkbox name="doc_maintenance_switch" label="Maintenance Mode" isSwitch helper="Temporarily restricts tenant logins." />
    </div>
    <div class="col-md-6">
      <x-checkbox name="doc_auto_backup" label="Nightly Automated Backups" isSwitch checked disabled helper="Managed at platform level." />
    </div>
  </div>

  @slot('code')
@verbatim
<x-checkbox
    name="is_active"
    label="Active School Portal"
    isSwitch
    checked
    helper="Students and parents can sign in when enabled."
/>
<x-checkbox name="maintenance_mode" label="Maintenance Mode" isSwitch />
@endverbatim
  @endslot
@endcomponent

@include('storybook.partials.props-table', [
    'id' => 'checkbox-props',
    'rows' => [
        ['name' => 'name', 'type' => 'string', 'default' => 'Required', 'description' => 'Input name'],
        ['name' => 'label', 'type' => 'string', 'default' => 'Required', 'description' => 'Clickable label beside the control'],
        ['name' => 'value', 'type' => 'string', 'default' => "'1'", 'description' => 'Submitted checkbox value'],
        ['name' => 'checked', 'type' => 'bool', 'default' => 'false', 'description' => 'Initial checked state'],
        ['name' => 'isSwitch', 'type' => 'bool', 'default' => 'false', 'description' => 'Renders as toggle switch (<code>.form-switch</code>)'],
        ['name' => 'disabled', 'type' => 'bool', 'default' => 'false', 'description' => 'Disables user interaction'],
        ['name' => 'helper', 'type' => 'string|null', 'default' => 'null', 'description' => 'Optional description beneath control'],
    ],
])
