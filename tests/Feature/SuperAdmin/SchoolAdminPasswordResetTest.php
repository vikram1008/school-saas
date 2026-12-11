<?php

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

function createSuperAdminAccount(): User
{
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function createTargetSchoolTenant(): Tenant
{
    return Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'sa-reset-'.uniqid(),
        'school_name' => 'Oakwood International',
        'email' => 'oakwood-'.uniqid().'@school.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
    ]));
}

test('guests and non-super-admin users cannot reset school admin password', function () {
    $school = createTargetSchoolTenant();

    $this->post(route('superadmin.schools.reset-admin-password', $school), [
        'password' => 'NewAdminPass123',
        'password_confirmation' => 'NewAdminPass123',
    ])->assertRedirect(route('superadmin.login'));

    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->post(route('superadmin.schools.reset-admin-password', $school), [
            'password' => 'NewAdminPass123',
            'password_confirmation' => 'NewAdminPass123',
        ])->assertForbidden();
});

test('super admin can view reset admin password modal and reset school admin password', function () {
    $superAdmin = createSuperAdminAccount();
    $school = createTargetSchoolTenant();

    $schoolAdmin = TenantUser::create([
        'name' => 'Principal Admin',
        'email' => 'principal@oakwood.test',
        'password' => Hash::make('OldAdminPass123'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.schools.show', $school))
        ->assertOk()
        ->assertSee('Reset Admin Password')
        ->assertSee('principal@oakwood.test')
        ->assertSee('resetSchoolAdminPasswordModal');

    $this->actingAs($superAdmin)
        ->post(route('superadmin.schools.reset-admin-password', $school), [
            'password' => 'FreshAdminPass99',
            'password_confirmation' => 'FreshAdminPass99',
        ])
        ->assertRedirect(route('superadmin.schools.show', $school))
        ->assertSessionHas('success', 'School Admin password updated successfully for principal@oakwood.test.');

    $schoolAdmin->refresh();

    expect(Hash::check('FreshAdminPass99', $schoolAdmin->password))->toBeTrue()
        ->and(Hash::check('OldAdminPass123', $schoolAdmin->password))->toBeFalse();
});

test('super admin reset admin password validates password strength and confirmation', function () {
    $superAdmin = createSuperAdminAccount();
    $school = createTargetSchoolTenant();

    $schoolAdmin = TenantUser::create([
        'name' => 'Principal Admin',
        'email' => 'principal@oakwood.test',
        'password' => Hash::make('OldAdminPass123'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin)
        ->post(route('superadmin.schools.reset-admin-password', $school), [
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])
        ->assertSessionHasErrors('password');

    $schoolAdmin->refresh();
    expect(Hash::check('OldAdminPass123', $schoolAdmin->password))->toBeTrue();
});

test('super admin sees an error when school has no school admin account', function () {
    $superAdmin = createSuperAdminAccount();
    $school = createTargetSchoolTenant();

    $this->actingAs($superAdmin)
        ->post(route('superadmin.schools.reset-admin-password', $school), [
            'password' => 'FreshAdminPass99',
            'password_confirmation' => 'FreshAdminPass99',
        ])
        ->assertRedirect(route('superadmin.schools.show', $school))
        ->assertSessionHas('error', 'No School Admin login account was found for this school.');
});
