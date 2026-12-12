<?php

use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Support\LoginRateLimiter;
use App\Support\ModuleRegistry;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

function makeLoginSecurityTenant(string $prefix = 'sec'): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => $prefix.'-'.uniqid(),
        'school_name' => 'Security Test Academy',
        'email' => $prefix.'-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

test('superadmin login throttles after repeated failed attempts and fires Lockout event', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create([
        'email' => 'hq-ratelimit@saas.test',
        'password' => Hash::make('CorrectPass123'),
    ]);
    $superAdmin->assignRole($role);

    Event::fake([Lockout::class]);

    for ($i = 0; $i < LoginRateLimiter::MAX_ATTEMPTS; $i++) {
        $this->from(route('superadmin.login'))
            ->post(route('superadmin.login.submit'), [
                'email' => $superAdmin->email,
                'password' => 'WrongPass123',
            ])
            ->assertRedirect(route('superadmin.login'))
            ->assertSessionHasErrors('email');

        expect(session('errors')->first('email'))->toBe('Invalid HQ credentials.');
    }

    // 6th attempt is blocked even with the correct password
    $this->from(route('superadmin.login'))
        ->post(route('superadmin.login.submit'), [
            'email' => $superAdmin->email,
            'password' => 'CorrectPass123',
        ])
        ->assertRedirect(route('superadmin.login'))
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Too many login attempts')
        ->and(auth()->check())->toBeFalse();

    Event::assertDispatched(Lockout::class);
});

test('superadmin login blocks IP burst spraying and avoids role enumeration', function () {
    $regularUser = User::factory()->create([
        'email' => 'teacher-user@saas.test',
        'password' => Hash::make('ValidUserPass123'),
    ]);

    // Valid non-Super Admin user receives the same generic error as unknown user
    $this->from(route('superadmin.login'))
        ->post(route('superadmin.login.submit'), [
            'email' => $regularUser->email,
            'password' => 'ValidUserPass123',
        ])
        ->assertRedirect(route('superadmin.login'))
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe('Invalid HQ credentials.')
        ->and(auth()->check())->toBeFalse();

    // Remaining attempts across distinct emails hit the IP burst cap (20 total)
    for ($i = 1; $i < LoginRateLimiter::MAX_IP_ATTEMPTS; $i++) {
        $this->post(route('superadmin.login.submit'), [
            'email' => "spray-{$i}@saas.test",
            'password' => 'GuessPass123',
        ])->assertSessionHasErrors('email');
    }

    // Next attempt with a brand-new email from same IP is rate-limited
    $this->post(route('superadmin.login.submit'), [
        'email' => 'brand-new-target@saas.test',
        'password' => 'GuessPass123',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Too many login attempts');
});

test('superadmin login disables remember me in UI and ignores remember input on submit', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create([
        'email' => 'hq-noremember@saas.test',
        'password' => Hash::make('CorrectPass123'),
        'remember_token' => null,
    ]);
    $superAdmin->assignRole($role);

    $this->get(route('superadmin.login'))
        ->assertSuccessful()
        ->assertDontSee('Remember Me')
        ->assertDontSee('name="remember"', false);

    $response = $this->post(route('superadmin.login.submit'), [
        'email' => $superAdmin->email,
        'password' => 'CorrectPass123',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('superadmin.dashboard'))
        ->assertCookieMissing(auth()->getRecallerName());

    $superAdmin->refresh();

    expect(auth()->check())->toBeTrue()
        ->and($superAdmin->remember_token)->toBeNull();
});

test('school login rate limits repeated failures and scopes limits per tenant', function () {
    $tenantA = makeLoginSecurityTenant('school-a');
    $tenantB = makeLoginSecurityTenant('school-b');

    $user = TenantUser::create([
        'name' => 'Staff User',
        'email' => 'staff@school.test',
        'password' => Hash::make('StaffSecret123'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    for ($i = 0; $i < LoginRateLimiter::MAX_ATTEMPTS; $i++) {
        $this->from("/school/{$tenantA->id}/login")
            ->post("/school/{$tenantA->id}/login", [
                'portal' => 'staff',
                'login' => $user->email,
                'password' => 'WrongPass123',
            ])
            ->assertRedirect("/school/{$tenantA->id}/login")
            ->assertSessionHasErrors('login');
    }

    // Blocked on tenant A
    $this->from("/school/{$tenantA->id}/login")
        ->post("/school/{$tenantA->id}/login", [
            'portal' => 'staff',
            'login' => $user->email,
            'password' => 'StaffSecret123',
        ])
        ->assertSessionHasErrors('login');

    expect(session('errors')->first('login'))->toContain('Too many login attempts')
        ->and(auth('tenant')->check())->toBeFalse();

    // Tenant B has its own rate limit scope and is not locked out
    $this->post("/school/{$tenantB->id}/login", [
        'portal' => 'staff',
        'login' => $user->email,
        'password' => 'StaffSecret123',
    ])->assertRedirect("/school/{$tenantB->id}/staff-dashboard");

    expect(auth('tenant')->id())->toBe($user->id);
});

test('security headers middleware adds hardening headers to web responses', function () {
    $response = $this->get(route('superadmin.login'));

    $response->assertSuccessful()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

test('school admin can still reset student and staff passwords after public reset route removal', function () {
    $tenant = makeLoginSecurityTenant('admin-reset');

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('AdminSecret123'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Student',
        'email' => 'aarav@school.test',
        'password' => Hash::make('OldStudentPass'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-1001',
        'first_name' => 'Aarav',
        'last_name' => 'Student',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $staffUser = TenantUser::create([
        'name' => 'Riya Teacher',
        'email' => 'riya@school.test',
        'password' => Hash::make('OldStaffPass'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-501',
        'first_name' => 'Riya',
        'last_name' => 'Teacher',
        'gender' => 'female',
        'phone' => '9876543210',
        'status' => 'active',
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("/school/{$tenant->id}/students/{$student->id}/reset-password", [
            'password' => 'NewStudentPass123',
        ])
        ->assertRedirect();

    $this->actingAs($admin, 'tenant')
        ->post("/school/{$tenant->id}/staff/{$staff->id}/reset-password", [
            'password' => 'NewStaffPass123',
        ])
        ->assertRedirect();

    $studentUser->refresh();
    $staffUser->refresh();

    expect(Hash::check('NewStudentPass123', $studentUser->password))->toBeTrue()
        ->and(Hash::check('NewStaffPass123', $staffUser->password))->toBeTrue();
});

test('database cache rate limiter uses central connection even when default connection is switched to tenant without cache table', function () {
    $tenant = makeLoginSecurityTenant('db-cache');

    $originalDefaults = [
        'tenancy.database.central_connection' => config('tenancy.database.central_connection'),
        'cache.default' => config('cache.default'),
        'cache.limiter' => config('cache.limiter'),
        'cache.stores.database.connection' => config('cache.stores.database.connection'),
        'database.default' => config('database.default'),
    ];

    try {
        // Simulate production/local setup: CACHE_STORE=database with no DB_CACHE_CONNECTION,
        // and default connection switched to `tenant` (which has no `cache` table).
        config([
            'tenancy.database.central_connection' => 'sqlite',
            'cache.default' => 'database',
            'cache.limiter' => null,
            'cache.stores.database.connection' => null,
            'database.default' => 'tenant',
        ]);

        $request = Request::create("/school/{$tenant->id}/login", 'POST', [
            'login' => 'nonexistent@school.test',
            'password' => 'wrong',
        ]);

        for ($i = 0; $i < LoginRateLimiter::MAX_ATTEMPTS; $i++) {
            LoginRateLimiter::ensureIsNotRateLimited($request, "tenant:{$tenant->id}", 'nonexistent@school.test', 'login');
            LoginRateLimiter::hit($request, "tenant:{$tenant->id}", 'nonexistent@school.test');
        }

        expect(fn () => LoginRateLimiter::ensureIsNotRateLimited($request, "tenant:{$tenant->id}", 'nonexistent@school.test', 'login'))
            ->toThrow(ValidationException::class);
    } finally {
        config($originalDefaults);
    }
});
