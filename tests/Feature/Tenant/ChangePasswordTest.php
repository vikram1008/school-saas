<?php

use App\Models\ActivityLog;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

function createPasswordTestTenant(): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'pwd-'.uniqid(),
        'school_name' => 'Greenfield Public School',
        'email' => 'pwd-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

test('guests are redirected when accessing tenant change password routes', function () {
    $tenant = createPasswordTestTenant();

    $this->get("/school/{$tenant->id}/account/password")
        ->assertRedirect();

    $this->put("/school/{$tenant->id}/account/password", [
        'current_password' => 'old-password',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertRedirect();
});

test('all tenant roles can view and change their own password', function (string $role) {
    $tenant = createPasswordTestTenant();

    $user = TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' User',
        'email' => "{$role}@school.test",
        'password' => Hash::make('OldPassword123'),
        'role' => $role,
        'is_active' => true,
    ]);

    $this->actingAs($user, 'tenant')
        ->get("/school/{$tenant->id}/account/password")
        ->assertOk()
        ->assertSee('Change Password')
        ->assertSee($user->email)
        ->assertSee("/school/{$tenant->id}/account/password");

    $this->actingAs($user, 'tenant')
        ->put("/school/{$tenant->id}/account/password", [
            'current_password' => 'OldPassword123',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])
        ->assertRedirect("/school/{$tenant->id}/account/password")
        ->assertSessionHas('success', 'Your password has been updated successfully.');

    $user->refresh();

    expect(Hash::check('NewPassword456', $user->password))->toBeTrue()
        ->and(Hash::check('OldPassword123', $user->password))->toBeFalse();

    $log = ActivityLog::where('user_id', $user->id)
        ->where('action', 'password_changed')
        ->first();

    expect($log)->not->toBeNull();
})->with([
    'school_admin',
    'teacher',
    'accountant',
    'librarian',
    'receptionist',
    'student',
    'parent',
]);

test('change password rejects wrong current password, mismatched confirmation, short password, and identical password', function () {
    $tenant = createPasswordTestTenant();

    $user = TenantUser::create([
        'name' => 'Staff Member',
        'email' => 'staff@school.test',
        'password' => Hash::make('CurrentPass123'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    // Wrong current password
    $this->actingAs($user, 'tenant')
        ->put("/school/{$tenant->id}/account/password", [
            'current_password' => 'WrongPass123',
            'password' => 'BrandNewPass123',
            'password_confirmation' => 'BrandNewPass123',
        ])
        ->assertSessionHasErrors('current_password');

    // Mismatched confirmation
    $this->actingAs($user, 'tenant')
        ->put("/school/{$tenant->id}/account/password", [
            'current_password' => 'CurrentPass123',
            'password' => 'BrandNewPass123',
            'password_confirmation' => 'DifferentPass123',
        ])
        ->assertSessionHasErrors('password');

    // Too short (< 8 characters)
    $this->actingAs($user, 'tenant')
        ->put("/school/{$tenant->id}/account/password", [
            'current_password' => 'CurrentPass123',
            'password' => 'short7',
            'password_confirmation' => 'short7',
        ])
        ->assertSessionHasErrors('password');

    // Same as current password
    $this->actingAs($user, 'tenant')
        ->put("/school/{$tenant->id}/account/password", [
            'current_password' => 'CurrentPass123',
            'password' => 'CurrentPass123',
            'password_confirmation' => 'CurrentPass123',
        ])
        ->assertSessionHasErrors('password');

    $user->refresh();
    expect(Hash::check('CurrentPass123', $user->password))->toBeTrue();
});

test('user can log in with the new password after changing it', function () {
    $tenant = createPasswordTestTenant();

    $user = TenantUser::create([
        'name' => 'Student User',
        'email' => 'student@school.test',
        'password' => Hash::make('InitialPass123'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $this->actingAs($user, 'tenant')
        ->put("/school/{$tenant->id}/account/password", [
            'current_password' => 'InitialPass123',
            'password' => 'UpdatedPass789',
            'password_confirmation' => 'UpdatedPass789',
        ])
        ->assertRedirect("/school/{$tenant->id}/account/password");

    $this->post("/school/{$tenant->id}/logout")->assertRedirect();

    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'student',
        'login' => 'student@school.test',
        'password' => 'InitialPass123',
    ])->assertSessionHasErrors('login');

    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'student',
        'login' => 'student@school.test',
        'password' => 'UpdatedPass789',
    ])->assertRedirect("/school/{$tenant->id}/student-portal/dashboard");
});
