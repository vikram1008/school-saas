<?php

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\ParentController;
use App\Http\Controllers\Tenant\StaffController;
use App\Models\ParentProfile;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Stancl\Tenancy\Contracts\Tenant;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('role helpers return correct boolean flags on TenantUser', function () {
    $admin = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin@school.test',
        'password' => Hash::make('secret123'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    expect($admin->isSchoolAdmin())->toBeTrue()
        ->and($admin->isTeacher())->toBeFalse()
        ->and($admin->isStaff())->toBeFalse()
        ->and($admin->isStudent())->toBeFalse()
        ->and($admin->isParent())->toBeFalse();

    $teacher = TenantUser::create([
        'name' => 'Teacher User',
        'email' => 'teacher@school.test',
        'password' => Hash::make('secret123'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    expect($teacher->isTeacher())->toBeTrue()
        ->and($teacher->isStaff())->toBeTrue()
        ->and($teacher->isSchoolAdmin())->toBeFalse();
});

test('dashboard route resolution maps each role to the correct route', function () {
    $admin = new TenantUser(['role' => 'school_admin']);
    $teacher = new TenantUser(['role' => 'teacher']);
    $student = new TenantUser(['role' => 'student']);
    $parent = new TenantUser(['role' => 'parent']);

    expect($admin->getDashboardRoute())->toBe('tenant.dashboard')
        ->and($teacher->getDashboardRoute())->toBe('tenant.staff.dashboard')
        ->and($student->getDashboardRoute())->toBe('tenant.student.dashboard')
        ->and($parent->getDashboardRoute())->toBe('tenant.parent-portal.dashboard');
});

test('password reset token can be stored, verified, and expires after 60 minutes', function () {
    $email = 'teacher@school.test';
    $token = Str::random(64);

    DB::connection('tenant')->table('password_reset_tokens')->insert([
        'email' => $email,
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    $record = DB::connection('tenant')->table('password_reset_tokens')->where('email', $email)->first();

    expect($record)->not->toBeNull()
        ->and(Hash::check($token, $record->token))->toBeTrue()
        ->and(Carbon::parse($record->created_at)->addMinutes(60)->isPast())->toBeFalse();

    // Expired check
    $expiredRecord = (object) ['created_at' => now()->subMinutes(61)];
    expect(Carbon::parse($expiredRecord->created_at)->addMinutes(60)->isPast())->toBeTrue();
});

test('parent can login with 10-digit mobile number', function () {
    $parent = TenantUser::create([
        'name' => 'Suresh Sharma',
        'email' => '9812345678@parent.local',
        'password' => Hash::make('secret123'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $session = app('session.store');
    $request = Request::create('/login', 'POST', [
        'email' => '9812345678',
        'password' => 'secret123',
    ]);
    $request->setLaravelSession($session);

    $controller = new AuthController;
    $response = $controller->login($request);

    expect(auth('tenant')->check())->toBeTrue()
        ->and(auth('tenant')->user()->id)->toBe($parent->id)
        ->and($response->isRedirect())->toBeTrue();
});

test('staff can login with 10-digit phone number', function () {
    $staffUser = TenantUser::create([
        'name' => 'Ramesh Verma',
        'email' => 'ramesh@demo.staff',
        'password' => Hash::make('EMP001'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP001',
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'gender' => 'male',
        'phone' => '9876543210',
        'status' => 'active',
    ]);

    $session = app('session.store');
    $request = Request::create('/staff/login', 'POST', [
        'login' => '9876543210',
        'password' => 'EMP001',
    ]);
    $request->setLaravelSession($session);

    $controller = new AuthController;
    $response = $controller->staffLogin($request);

    expect(auth('tenant')->check())->toBeTrue()
        ->and(auth('tenant')->user()->id)->toBe($staffUser->id)
        ->and($response->isRedirect())->toBeTrue();
});

test('staff can login with 10-digit whatsapp number', function () {
    $staffUser = TenantUser::create([
        'name' => 'Anita Joshi',
        'email' => 'anita@demo.staff',
        'password' => Hash::make('EMP002'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP002',
        'first_name' => 'Anita',
        'last_name' => 'Joshi',
        'gender' => 'female',
        'phone' => '9876500001',
        'whatsapp' => '9876500002',
        'status' => 'active',
    ]);

    $session = app('session.store');
    $request = Request::create('/staff/login', 'POST', [
        'email' => '9876500002',
        'password' => 'EMP002',
    ]);
    $request->setLaravelSession($session);

    $controller = new AuthController;
    $response = $controller->staffLogin($request);

    expect(auth('tenant')->check())->toBeTrue()
        ->and(auth('tenant')->user()->id)->toBe($staffUser->id)
        ->and($response->isRedirect())->toBeTrue();
});

test('staff and parent show pages render login credentials modal cleanly', function () {
    $admin = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft',
        'school_name' => 'Wishcraft Academy',
        'email' => 'info@wishcraft.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $staffUser = TenantUser::create([
        'name' => 'Ramesh Verma',
        'email' => 'ramesh@wishcraft.staff',
        'password' => Hash::make('EMP001'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP001',
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'gender' => 'male',
        'phone' => '9876543210',
        'status' => 'active',
    ]);

    $staffHtml = app(StaffController::class)->show($staff)->render();

    expect($staffHtml)->toContain('data-bs-target="#loginCredentialsModal"')
        ->and($staffHtml)->toContain('Portal Login Info')
        ->and($staffHtml)->toContain('ramesh@wishcraft.staff')
        ->and($staffHtml)->toContain('showCopyToast')
        ->and($staffHtml)->toContain('printLoginSlip')
        ->and($staffHtml)->not->toContain('${esc(');

    $parentUser = TenantUser::create([
        'name' => 'Suresh Sharma',
        'email' => '9812345678@parent.local',
        'password' => Hash::make('ADM001'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Sharma',
        'mobile' => '9812345678',
        'is_active' => true,
    ]);

    $parentHtml = app(ParentController::class)->show($parent)->render();

    expect($parentHtml)->toContain('data-bs-target="#loginCredentialsModal"')
        ->and($parentHtml)->toContain('Portal Login Info')
        ->and($parentHtml)->toContain('9812345678@parent.local')
        ->and($parentHtml)->toContain('showCopyToast')
        ->and($parentHtml)->toContain('printLoginSlip')
        ->and($parentHtml)->not->toContain('${esc(');
});
