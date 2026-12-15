<?php

use App\Http\Controllers\Tenant\SchoolSettingsController;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Events\TenantCreated;

uses(RefreshDatabase::class);

function makeSuperAdminUser(): User
{
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function makeSchoolTenant(array $overrides = []): Tenant
{
    return Tenant::withoutEvents(fn () => Tenant::create(array_merge([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Springfield Academy',
        'email' => 'admin@springfield-'.uniqid().'.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
    ], $overrides)));
}

test('guests and non-super-admin users cannot access school module management', function () {
    $school = makeSchoolTenant();

    $this->get(route('superadmin.schools.modules.edit', $school))
        ->assertRedirect(route('superadmin.login'));

    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->put(route('superadmin.schools.modules.update', $school), ['modules' => ['library' => '1']])
        ->assertForbidden();
});

test('super admin can view school module permissions page', function () {
    $admin = makeSuperAdminUser();
    $school = makeSchoolTenant([
        'enabled_modules' => array_merge(ModuleRegistry::defaults(), ['library' => false]),
    ]);

    $totalModules = count(ModuleRegistry::keys());
    $enabledModules = $totalModules - 1;

    $this->actingAs($admin)
        ->get(route('superadmin.schools.modules.edit', $school))
        ->assertOk()
        ->assertSee('School Module Permissions')
        ->assertSee('Library Management')
        ->assertSee('Always On · Core')
        ->assertSee("{$enabledModules} / {$totalModules} Enabled");
});

test('super admin can disable and re-enable specific modules for a school', function () {
    $admin = makeSuperAdminUser();
    $school = makeSchoolTenant();

    $submitted = ModuleRegistry::defaults();
    unset($submitted['library'], $submitted['notices']);

    $this->actingAs($admin)
        ->put(route('superadmin.schools.modules.update', $school), [
            'modules_configured' => '1',
            'modules' => array_map(static fn () => '1', $submitted),
        ])
        ->assertRedirect(route('superadmin.schools.modules.edit', $school));

    $school->refresh();

    expect($school->hasModule('library'))->toBeFalse()
        ->and($school->hasModule('notices'))->toBeFalse()
        ->and($school->hasModule('fees'))->toBeTrue()
        ->and($school->hasModule('student_attendance'))->toBeTrue();

    // Re-enable all modules
    $allEnabled = array_map(static fn () => '1', ModuleRegistry::defaults());
    $this->actingAs($admin)
        ->put(route('superadmin.schools.modules.update', $school), [
            'modules_configured' => '1',
            'modules' => $allEnabled,
        ])
        ->assertRedirect(route('superadmin.schools.modules.edit', $school));

    $school->refresh();

    expect($school->hasModule('library'))->toBeTrue()
        ->and($school->hasModule('notices'))->toBeTrue();
});

test('super admin can configure modules while provisioning a new school', function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    Event::fake([TenantCreated::class]);

    $admin = makeSuperAdminUser();

    $this->actingAs($admin)
        ->get(route('superadmin.schools.create'))
        ->assertOk()
        ->assertSee('Module Access Control')
        ->assertSee('Library Management');

    $modules = ModuleRegistry::defaults();
    unset($modules['library'], $modules['timetable']);

    $this->actingAs($admin)
        ->post(route('superadmin.schools.store'), [
            'school_name' => 'Modularity Public School',
            'email' => 'contact@modularity.test',
            'per_student_rate' => 20,
            'billing_cycle' => 'monthly',
            'admin_name' => 'Priya Sharma',
            'admin_email' => 'priya@modularity.test',
            'admin_password' => 'Password123!',
            'subdomain' => 'modularity-'.uniqid(),
            'modules_configured' => '1',
            'modules' => array_map(static fn () => '1', $modules),
        ])
        ->assertRedirect();

    $created = Tenant::where('email', 'contact@modularity.test')->firstOrFail();

    expect($created->hasModule('library'))->toBeFalse()
        ->and($created->hasModule('timetable'))->toBeFalse()
        ->and($created->hasModule('fees'))->toBeTrue();

    $totalModules = count(ModuleRegistry::keys());
    $enabledModules = $totalModules - 2;

    $this->actingAs($admin)
        ->get(route('superadmin.schools.show', $created))
        ->assertOk()
        ->assertSee("{$enabledModules} of {$totalModules} configurable modules enabled");

    $this->actingAs($admin)
        ->get(route('superadmin.schools.edit', $created))
        ->assertOk()
        ->assertSee('Module Access Control');
});

test('school admin cannot modify enabled_modules via school settings update', function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    $school = makeSchoolTenant([
        'enabled_modules' => array_merge(ModuleRegistry::defaults(), ['library' => false]),
    ]);

    $schoolAdmin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $school);
    Auth::guard('tenant')->login($schoolAdmin);

    $request = Request::create('/settings/school', 'PUT', [
        'school_name' => 'Updated School Name',
        'enabled_modules' => ['library' => true],
    ]);

    (new SchoolSettingsController)->update($request);

    $school->refresh();

    expect($school->school_name)->toBe('Updated School Name')
        ->and($school->hasModule('library'))->toBeFalse();
});
