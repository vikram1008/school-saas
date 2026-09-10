<?php

use App\Http\Controllers\Tenant\FeeOverrideController;
use App\Models\AcademicYear;
use App\Models\FeeHead;
use App\Models\SchoolClass;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('fee overrides index page renders properly without column errors', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 10',
        'order' => 10,
        'academic_year_id' => $year->id,
    ]);

    $feeHead = FeeHead::create([
        'name' => 'Tuition Fee',
        'type' => 'preset',
        'frequency' => 'monthly',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Sunil Kumar',
        'email' => 'sunil@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-101',
        'first_name' => 'Sunil',
        'last_name' => 'Kumar',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $override = StudentFeeOverride::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $year->id,
        'amount' => 500.00,
        'reason' => 'Sibling discount',
    ]);

    $controller = new FeeOverrideController;
    $request = Request::create('/fees/overrides', 'GET');
    $response = $controller->index($request);

    expect($response->getName())->toBe('tenant.fees.overrides.index')
        ->and($response->getData()['overrides']->total())->toBe(1);

    view()->share('errors', new ViewErrorBag);
    $html = $response->render();
    expect($html)->toContain('Sunil Kumar')
        ->and($html)->toContain('Sibling discount')
        ->and($html)->toContain('500');
});
