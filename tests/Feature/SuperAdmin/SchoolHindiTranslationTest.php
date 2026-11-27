<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeSuperAdmin(): User
{
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('guests cannot access superadmin translate endpoint', function () {
    $this->get(route('superadmin.translate', ['q' => 'Springfield High School', 'to' => 'hi']))
        ->assertRedirect(route('superadmin.login'));
});

test('superadmin translate endpoint returns translated hindi text', function () {
    Http::fake([
        'translate.googleapis.com/*' => Http::response([
            [
                ['स्प्रिंगफील्ड हाई स्कूल', 'Springfield High School', null, null, 1],
            ],
            null,
            'en',
        ], 200),
    ]);

    $admin = makeSuperAdmin();

    $this->actingAs($admin)
        ->getJson(route('superadmin.translate', ['q' => 'Springfield High School', 'to' => 'hi']))
        ->assertOk()
        ->assertExactJson(['text' => 'स्प्रिंगफील्ड हाई स्कूल']);
});

test('schools create page includes hindi autofill target, translate meta url, and script', function () {
    $admin = makeSuperAdmin();

    $response = $this->actingAs($admin)
        ->get(route('superadmin.schools.create'));

    $response->assertOk()
        ->assertSee('data-hindi-target="[name=\'school_name_hi\']"', false)
        ->assertSee('<meta name="translate-url" content="'.route('superadmin.translate').'">', false)
        ->assertSee('hindi-autofill', false)
        ->assertSee('id="provisionForm" novalidate', false)
        ->assertSee('const fieldValidators =', false);
});

test('schools edit page includes hindi autofill target, translate meta url, and script', function () {
    $admin = makeSuperAdmin();

    $school = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'springfield-'.uniqid(),
        'school_name' => 'Springfield High School',
        'email' => 'admin@springfield.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'is_active' => true,
    ]));

    $response = $this->actingAs($admin)
        ->get(route('superadmin.schools.edit', $school));

    $response->assertOk()
        ->assertSee('data-hindi-target="[name=\'school_name_hi\']"', false)
        ->assertSee('<meta name="translate-url" content="'.route('superadmin.translate').'">', false)
        ->assertSee('hindi-autofill', false);
});
