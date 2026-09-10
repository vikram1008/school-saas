<?php

use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Middleware\EnsureNotParent;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('tenant dashboard renders successfully with all required variables', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    // Create central tenant model without triggering external db creation events
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $controller = new DashboardController;
    $response = $controller->index();

    expect($response->getName())->toBe('tenant.dashboard')
        ->and($response->getData()['monthlyBill'])->toBe(0.0)
        ->and($response->getData()['user']->id)->toBe($admin->id)
        ->and($response->getData()['totalStudents'])->toBe(0)
        ->and($response->getData()['activeStudents'])->toBe(0);

    // Also verify view compiles/renders into HTML string without runtime errors
    $html = $response->render();
    expect($html)->toContain('Test School Academy');
});

test('student accessing school admin dashboard is redirected to student portal', function () {
    $student = TenantUser::create([
        'name' => 'Kavya Student',
        'email' => 'kavya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($student);

    $controller = new DashboardController;
    $response = $controller->index();

    expect($response->isRedirect())->toBeTrue()
        ->and($response->getTargetUrl())->toBe(route('tenant.student.dashboard'));
});

test('EnsureNotParent middleware strictly blocks student with 403', function () {
    $student = TenantUser::create([
        'name' => 'Kavya Student',
        'email' => 'kavya2@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($student);

    $middleware = new EnsureNotParent;
    $request = Request::create('/students', 'GET');

    expect(fn () => $middleware->handle($request, fn () => response('OK')))
        ->toThrow(HttpException::class);
});
