<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function createSuperAdminForPasswordTest(string $password = 'OldSuperPass123'): User
{
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $user = User::factory()->create([
        'name' => 'Master Admin',
        'email' => 'hq-'.uniqid().'@saas.test',
        'password' => Hash::make($password),
        'remember_token' => 'initial-remember-token',
    ]);
    $user->assignRole($role);

    return $user;
}

test('guests and non-super-admin users cannot access superadmin change password routes', function () {
    $this->get(route('superadmin.account.password.edit'))
        ->assertRedirect(route('superadmin.login'));

    $this->put(route('superadmin.account.password.update'), [
        'current_password' => 'OldSuperPass123',
        'password' => 'NewSuperPass456',
        'password_confirmation' => 'NewSuperPass456',
    ])->assertRedirect(route('superadmin.login'));

    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->get(route('superadmin.account.password.edit'))
        ->assertForbidden();

    $this->actingAs($regularUser)
        ->put(route('superadmin.account.password.update'), [
            'current_password' => 'password',
            'password' => 'NewSuperPass456',
            'password_confirmation' => 'NewSuperPass456',
        ])
        ->assertForbidden();
});

test('superadmin navbar renders initials avatar and working menu links without broken image or dead links', function () {
    $superAdmin = createSuperAdminForPasswordTest();

    $response = $this->actingAs($superAdmin)
        ->get(route('superadmin.account.password.edit'));

    $response->assertSuccessful()
        ->assertSee('Change Password')
        ->assertSee($superAdmin->email)
        ->assertSee(route('superadmin.account.password.update'))
        ->assertSee(route('superadmin.subscriptions.index'))
        ->assertSee(route('superadmin.settings.index'))
        ->assertSee(route('superadmin.logout'))
        ->assertDontSee('src=""', false)
        ->assertDontSee('My Profile')
        ->assertDontSee('bx-power-off');
});

test('superadmin can change password, rotates remember token, and can login with new password', function () {
    $superAdmin = createSuperAdminForPasswordTest('OldSuperPass123');

    $this->actingAs($superAdmin)
        ->put(route('superadmin.account.password.update'), [
            'current_password' => 'OldSuperPass123',
            'password' => 'NewSuperPass456',
            'password_confirmation' => 'NewSuperPass456',
        ])
        ->assertRedirect(route('superadmin.account.password.edit'))
        ->assertSessionHas('success', 'Your password has been updated successfully.');

    $superAdmin->refresh();

    expect(Hash::check('NewSuperPass456', $superAdmin->password))->toBeTrue()
        ->and(Hash::check('OldSuperPass123', $superAdmin->password))->toBeFalse()
        ->and($superAdmin->remember_token)->not->toBe('initial-remember-token');

    $this->post(route('superadmin.logout'))->assertRedirect(route('superadmin.login'));

    $this->post(route('superadmin.login.submit'), [
        'email' => $superAdmin->email,
        'password' => 'OldSuperPass123',
    ])->assertSessionHasErrors('email');

    $this->post(route('superadmin.login.submit'), [
        'email' => $superAdmin->email,
        'password' => 'NewSuperPass456',
    ])->assertRedirect(route('superadmin.dashboard'));
});

test('superadmin change password validates current password, confirmation, length, and uniqueness', function (array $payload, string $errorField) {
    $superAdmin = createSuperAdminForPasswordTest('CurrentPass123');

    $this->actingAs($superAdmin)
        ->put(route('superadmin.account.password.update'), $payload)
        ->assertSessionHasErrors($errorField);

    $superAdmin->refresh();
    expect(Hash::check('CurrentPass123', $superAdmin->password))->toBeTrue();
})->with([
    'wrong current password' => [
        [
            'current_password' => 'WrongPass123',
            'password' => 'BrandNewPass123',
            'password_confirmation' => 'BrandNewPass123',
        ],
        'current_password',
    ],
    'mismatched confirmation' => [
        [
            'current_password' => 'CurrentPass123',
            'password' => 'BrandNewPass123',
            'password_confirmation' => 'DifferentPass123',
        ],
        'password',
    ],
    'too short' => [
        [
            'current_password' => 'CurrentPass123',
            'password' => 'short7',
            'password_confirmation' => 'short7',
        ],
        'password',
    ],
    'same as current password' => [
        [
            'current_password' => 'CurrentPass123',
            'password' => 'CurrentPass123',
            'password_confirmation' => 'CurrentPass123',
        ],
        'password',
    ],
]);
