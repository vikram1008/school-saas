<?php

use App\Http\Controllers\Tenant\SchoolSettingsController;
use App\Models\ActivityLog;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
    view()->share('errors', new ViewErrorBag);
});

test('school settings view renders preferences tab correctly', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-pref-'.uniqid(),
        'school_name' => 'Bright Future Academy',
        'email' => 'admin@brightfuture.test',
        'timezone' => 'Asia/Kolkata',
        'date_format' => 'd/m/Y',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $controller = new SchoolSettingsController;
    $response = $controller->edit();

    expect($response->getName())->toBe('tenant.settings.school');

    $html = $response->render();
    expect($html)->toContain('Preferences')
        ->toContain('Asia/Kolkata')
        ->toContain('d/m/Y')
        ->toContain('Currency Symbol');
});

test('school settings update persists timezone, date format, currency preferences and logs activity', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-pref-'.uniqid(),
        'school_name' => 'Bright Future Academy',
        'email' => 'admin@brightfuture.test',
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $request = Request::create('/settings/school', 'PUT', [
        'school_name' => 'Bright Future Global Academy',
        'email' => 'contact@brightfuture.test',
        'timezone' => 'Asia/Dubai',
        'date_format' => 'd M Y',
        'currency_symbol' => 'AED',
        'currency_code' => 'AED',
    ]);

    $controller = new SchoolSettingsController;
    $response = $controller->update($request);

    expect($response->isRedirect(route('tenant.settings.school.edit')))->toBeTrue();

    // Verify tenant attributes updated
    $tenant->refresh();
    expect($tenant->school_name)->toBe('Bright Future Global Academy')
        ->and($tenant->timezone)->toBe('Asia/Dubai')
        ->and($tenant->date_format)->toBe('d M Y')
        ->and($tenant->currency_symbol)->toBe('AED')
        ->and($tenant->currency_code)->toBe('AED');

    // Verify Activity Log was recorded
    $log = ActivityLog::where('action', 'settings_updated')->first();
    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->properties['timezone'])->toBe('Asia/Dubai');
});

test('school settings validation rejects invalid timezone and date format', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-pref-'.uniqid(),
        'school_name' => 'Bright Future Academy',
        'email' => 'admin@brightfuture.test',
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $request = Request::create('/settings/school', 'PUT', [
        'school_name' => 'Bright Future Academy',
        'timezone' => 'Invalid/Universe_Timezone',
        'date_format' => 'invalid-format',
    ]);

    $controller = new SchoolSettingsController;

    expect(fn () => $controller->update($request))
        ->toThrow(ValidationException::class);
});
