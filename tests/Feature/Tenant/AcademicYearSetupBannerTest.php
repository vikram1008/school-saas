<?php

use App\Http\Controllers\Tenant\AcademicYearController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\StaffDashboardController;
use App\Models\AcademicYear;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
    view()->share('errors', new ViewErrorBag);
});

function setupTenantContext(string $role = 'school_admin'): Tenant
{
    $user = TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)),
        'email' => "{$role}@school.test",
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'banner-school-'.uniqid(),
        'school_name' => 'Banner Test Academy',
        'email' => 'contact@bannertest.test',
        'per_student_rate' => 20,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($user);

    return $tenant;
}

test('school admin sees create academic year banner when no academic years exist', function () {
    setupTenantContext('school_admin');

    $html = (new DashboardController)->index()->render();

    expect($html)
        ->toContain('Academic Year Setup Required')
        ->toContain('Create Academic Year')
        ->toContain(route('tenant.academic-years.index'));
});

test('school admin sees activate academic year banner when only inactive academic years exist', function () {
    setupTenantContext('school_admin');

    AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => false,
    ]);

    $html = (new DashboardController)->index()->render();

    expect($html)
        ->toContain('No Active Academic Year')
        ->toContain('Activate Academic Year')
        ->toContain(route('tenant.academic-years.index'))
        ->not->toContain('Academic Year Setup Required');
});

test('academic year setup banner disappears immediately after an academic year is activated', function () {
    setupTenantContext('school_admin');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => false,
    ]);

    $beforeHtml = (new DashboardController)->index()->render();
    expect($beforeHtml)->toContain('No Active Academic Year');

    $year->activate();

    $afterHtml = (new DashboardController)->index()->render();
    expect($afterHtml)
        ->not->toContain('Academic Year Setup Required')
        ->not->toContain('No Active Academic Year');
});

test('non-admin staff do not see the academic year setup banner', function () {
    setupTenantContext('teacher');

    $html = (new StaffDashboardController)->index()->render();

    expect($html)
        ->not->toContain('Academic Year Setup Required')
        ->not->toContain('No Active Academic Year');
});

test('academic year setup banner is hidden on the academic years page itself', function () {
    setupTenantContext('school_admin');

    $request = Request::create('/academic-years', 'GET');
    $route = Route::getRoutes()->getByName('tenant.academic-years.index');
    $request->setRouteResolver(fn () => $route);
    app()->instance('request', $request);

    $html = (new AcademicYearController)->index()->render();

    expect($html)
        ->not->toContain('Academic Year Setup Required')
        ->not->toContain('Create Academic Year')
        ->toContain('No active academic year set.');
});
