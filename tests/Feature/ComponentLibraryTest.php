<?php

use Illuminate\Support\Facades\Blade;

test('button component renders correctly with variants and href', function () {
    $renderedButton = Blade::render('<x-button variant="primary" icon="plus">Add Item</x-button>');
    expect($renderedButton)->toContain('btn-primary')
        ->toContain('tabler-plus')
        ->toContain('Add Item');

    $renderedLink = Blade::render('<x-button href="https://example.com" variant="outline-danger">Delete</x-button>');
    expect($renderedLink)->toContain('<a href="https://example.com"')
        ->toContain('btn-outline-danger')
        ->toContain('Delete');
});

test('card component renders title, subtitle, and slots', function () {
    $view = Blade::render(
        '<x-card title="Test Card" subtitle="Card Subtitle" hoverable>
            <x-slot:actions><button>Action</button></x-slot:actions>
            Card Body Content
            <x-slot:footer>Footer Content</x-slot:footer>
        </x-card>'
    );

    expect($view)->toContain('Test Card')
        ->toContain('Card Subtitle')
        ->toContain('app-card-hover')
        ->toContain('Action')
        ->toContain('Card Body Content')
        ->toContain('Footer Content');
});

test('stat-card component renders value, title, and trends', function () {
    $view = Blade::render(
        '<x-stat-card title="Total Revenue" value="₹50,000" icon="currency-rupee" color="success" badge="Monthly" trend="up" trendValue="+15%" />'
    );

    expect($view)->toContain('Total Revenue')
        ->toContain('₹50,000')
        ->toContain('tabler-currency-rupee')
        ->toContain('bg-label-success')
        ->toContain('Monthly')
        ->toContain('+15%');
});

test('hero-banner component renders badge, title, and stats slot', function () {
    $view = Blade::render(
        '<x-hero-banner badge="Admin Portal" badgeIcon="shield" title="Welcome Hero" subtitle="Hero Subtitle">
            <x-slot:stats><div>Metric Stat</div></x-slot:stats>
        </x-hero-banner>'
    );

    expect($view)->toContain('Admin Portal')
        ->toContain('tabler-shield')
        ->toContain('Welcome Hero')
        ->toContain('Hero Subtitle')
        ->toContain('Metric Stat');
});

test('page-header component renders title, breadcrumbs, and actions', function () {
    $breadcrumbs = [
        ['label' => 'Home', 'url' => '/home'],
        ['label' => 'Current'],
    ];

    $view = Blade::render(
        '<x-page-header title="Page Title" subtitle="Page Subtitle" :breadcrumbs="$crumbs">
            <x-slot:actions><button>Create</button></x-slot:actions>
        </x-page-header>',
        ['crumbs' => $breadcrumbs]
    );

    expect($view)->toContain('Page Title')
        ->toContain('Page Subtitle')
        ->toContain('Home')
        ->toContain('Current')
        ->toContain('Create');
});

test('badge component renders colors, variants, and dot pulse', function () {
    $view = Blade::render('<x-badge color="success" dot pulse variant="label">Active</x-badge>');
    expect($view)->toContain('bg-label-success')
        ->toContain('app-badge-dot')
        ->toContain('app-badge-dot-pulse')
        ->toContain('Active');
});

test('alert component renders title, icon, and dismissible button', function () {
    $view = Blade::render('<x-alert color="danger" title="Error Occurred">Something went wrong.</x-alert>');
    expect($view)->toContain('alert-danger')
        ->toContain('Error Occurred')
        ->toContain('Something went wrong.')
        ->toContain('btn-close');
});

test('avatar component renders image or initials fallback', function () {
    $viewInitials = Blade::render('<x-avatar name="John Doe" color="primary" />');
    expect($viewInitials)->toContain('JD')
        ->toContain('bg-label-primary');

    $viewImage = Blade::render('<x-avatar src="/path/to/img.jpg" name="Jane" />');
    expect($viewImage)->toContain('src="/path/to/img.jpg"');
});

test('empty-state component renders icon, title, and action', function () {
    $view = Blade::render(
        '<x-empty-state icon="folder-off" title="No Data Found" description="Please try another filter">
            <x-slot:action><button>Reset</button></x-slot:action>
        </x-empty-state>'
    );

    expect($view)->toContain('tabler-folder-off')
        ->toContain('No Data Found')
        ->toContain('Please try another filter')
        ->toContain('Reset');
});

test('modal component renders dialog structure and trigger', function () {
    $view = Blade::render(
        '<x-modal id="sampleModal" title="Sample Title" size="lg">
            <x-slot:trigger><button>Open</button></x-slot:trigger>
            Modal Body Text
            <x-slot:footer><button>Save</button></x-slot:footer>
        </x-modal>'
    );

    expect($view)->toContain('id="sampleModal"')
        ->toContain('modal-lg')
        ->toContain('Sample Title')
        ->toContain('Modal Body Text')
        ->toContain('Save');
});

test('table component renders striped and responsive structure', function () {
    $view = Blade::render(
        '<x-table hover striped>
            <x-slot:header><tr><th>Header</th></tr></x-slot:header>
            <tr><td>Cell</td></tr>
        </x-table>'
    );

    expect($view)->toContain('app-table-wrapper')
        ->toContain('table-hover')
        ->toContain('table-striped')
        ->toContain('Header')
        ->toContain('Cell');
});

test('form inputs render labels, placeholders, and error integration', function () {
    $viewInput = Blade::render('<x-input name="email" label="Email Address" placeholder="user@example.com" required icon="mail" />');
    expect($viewInput)->toContain('Email Address')
        ->toContain('name="email"')
        ->toContain('user@example.com')
        ->toContain('required')
        ->toContain('tabler-mail');

    $viewSelect = Blade::render('<x-select name="role" label="User Role" :options="[\'admin\' => \'Administrator\', \'guest\' => \'Guest\']" selected="admin" />');
    expect($viewSelect)->toContain('User Role')
        ->toContain('name="role"')
        ->toContain('Administrator')
        ->toContain('selected');

    $viewTextarea = Blade::render('<x-textarea name="bio" label="Biography" rows="5">Sample Bio</x-textarea>');
    expect($viewTextarea)->toContain('name="bio"')
        ->toContain('rows="5"')
        ->toContain('Biography')
        ->toContain('Sample Bio');

    $viewSwitch = Blade::render('<x-checkbox name="notify" label="Enable Notifications" isSwitch checked />');
    expect($viewSwitch)->toContain('form-switch')
        ->toContain('checked')
        ->toContain('Enable Notifications');
});

test('storybook component explorer page is accessible and renders previews and copy buttons', function () {
    $response = $this->get('/components');

    $response->assertStatus(200);
    $response->assertSee('UI Component Docs');
    $response->assertSee('Copy');
    $response->assertSee('x-button');
    $response->assertSee('Basic Buttons');
    $response->assertSee('On this page');
    $response->assertSee('data-bs-theme-value="light"', false);
    $response->assertSee('data-bs-theme-value="dark"', false);
});

test('all storybook documentation sections render cleanly without errors', function (string $section, string $expectedHeading) {
    $response = $this->get('/components?section='.$section);

    $response->assertStatus(200);
    $response->assertSee($expectedHeading);
    $response->assertSee('On this page');
})->with([
    'tokens' => ['tokens', 'Design Tokens & Theme Surfaces'],
    'background-colors' => ['background-colors', 'Semantic Backgrounds'],
    'buttons' => ['buttons', 'Basic Buttons'],
    'cards' => ['cards', 'Student Enrollment Statistics'],
    'stat-cards' => ['stat-cards', 'KPI Color Grid'],
    'hero-banners' => ['hero-banners', 'Gradient Themes'],
    'page-headers' => ['page-headers', 'Page Header with Breadcrumbs'],
    'badges' => ['badges', 'Live Pulsing Dots'],
    'alerts' => ['alerts', 'Semantic Alerts'],
    'avatars' => ['avatars', 'Presence Status Indicators'],
    'inputs' => ['inputs', 'Textarea & Custom Form Group'],
    'selects' => ['selects', 'Standard Select with Associative Options'],
    'checkboxes' => ['checkboxes', 'Toggle Switches'],
    'tables' => ['tables', 'Standard Data Table'],
    'modals' => ['modals', 'Modal Sizes & Trigger Slot'],
    'empty-states' => ['empty-states', 'Compact Dashboard Widget Mode'],
    'dropdowns' => ['dropdowns', 'Custom Trigger Slot'],
]);

test('background colors section includes body utilities and working Tabler icons', function () {
    $response = $this->get('/components?section=background-colors');

    $response->assertStatus(200);
    $response->assertSee('bg-body-tertiary');
    $response->assertSee('bg-body-secondary');
    $response->assertSee('tabler-alert-circle');
    $response->assertDontSee('ti ti-alert-circle');
});

test('storybook falls back safely to buttons when unknown section is requested', function () {
    $response = $this->get('/components?section=non-existent-widget');

    $response->assertStatus(200);
    $response->assertSee('Basic Buttons');
});

test('component light and dark mode polish classes render accurately', function () {
    $iconOnlyBtn = Blade::render('<x-button variant="label-info" icon="download" />');
    expect($iconOnlyBtn)->toContain('app-btn-icon-only');

    $solidDotBadge = Blade::render('<x-badge color="primary" variant="solid" dot pulse>Live</x-badge>');
    expect($solidDotBadge)->toContain('app-badge-dot')
        ->toContain('bg-white');

    $compactEmpty = Blade::render('<x-empty-state color="primary" compact title="Nothing here" />');
    expect($compactEmpty)->toContain('app-empty-state-compact')
        ->toContain('bg-label-primary');

    $infoHero = Blade::render('<x-hero-banner gradient="info" title="Notice" subtitle="Details" />');
    expect($infoHero)->toContain('app-hero-gradient-info')
        ->toContain('app-hero-subtitle');
});
