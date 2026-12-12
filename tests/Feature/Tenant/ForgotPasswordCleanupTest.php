<?php

use App\Models\Tenant;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

function createForgotPasswordTestTenant(): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'fp-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'office-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

test('forgot password notice page renders and self-service reset endpoints are removed', function () {
    $tenant = createForgotPasswordTestTenant();

    $this->get("/school/{$tenant->id}/forgot-password")
        ->assertSuccessful()
        ->assertSee('Self-service password reset is disabled for this portal.')
        ->assertSee('Please contact your school to reset your password.');

    $this->post("/school/{$tenant->id}/forgot-password", [
        'email' => 'user@school.test',
    ])->assertMethodNotAllowed();

    $this->get("/school/{$tenant->id}/reset-password/fake-token")
        ->assertNotFound();

    $this->post("/school/{$tenant->id}/reset-password", [
        'token' => 'fake-token',
        'email' => 'user@school.test',
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertNotFound();

    expect(Route::has('tenant.password.request'))->toBeTrue()
        ->and(Route::has('path.tenant.password.request'))->toBeTrue()
        ->and(Route::has('tenant.password.email'))->toBeFalse()
        ->and(Route::has('tenant.password.reset'))->toBeFalse()
        ->and(Route::has('tenant.password.update'))->toBeFalse()
        ->and(Route::has('path.tenant.password.email'))->toBeFalse()
        ->and(Route::has('path.tenant.password.reset'))->toBeFalse()
        ->and(Route::has('path.tenant.password.update'))->toBeFalse();
});
