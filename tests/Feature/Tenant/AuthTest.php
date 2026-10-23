<?php

use App\Http\Controllers\Tenant\AuthController;
use App\Models\TenantUser;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
