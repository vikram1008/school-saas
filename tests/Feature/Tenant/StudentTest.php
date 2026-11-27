<?php

use App\Http\Controllers\Tenant\StudentController;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentFamilyDetail;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Stancl\Tenancy\Contracts\Tenant;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('student profile can be created and linked to tenant user', function () {
    $user = TenantUser::create([
        'name' => 'Rahul Sharma',
        'email' => 'rahul@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-2026-001',
        'first_name' => 'Rahul',
        'last_name' => 'Sharma',
        'first_name_hi' => 'राहुल',
        'last_name_hi' => 'शर्मा',
        'gender' => 'male',
        'status' => 'active',
    ]);

    expect($student->admission_number)->toBe('ADM-2026-001')
        ->and($student->user_id)->toBe($user->id)
        ->and($user->studentProfile->id)->toBe($student->id);
});

test('student promotion properly updates academic year and class', function () {
    $user = TenantUser::create([
        'name' => 'Aarav Patel',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $year2025 = AcademicYear::create([
        'name' => '2025-2026',
        'start_date' => '2025-04-01',
        'end_date' => '2026-03-31',
        'is_active' => false,
    ]);

    $year2026 = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 9, 'academic_year_id' => $year2025->id]);
    $class10 = SchoolClass::create(['name' => 'Class 10', 'order' => 10, 'academic_year_id' => $year2026->id]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-2025-099',
        'first_name' => 'Aarav',
        'last_name' => 'Patel',
        'academic_year_id' => $year2025->id,
        'class_id' => $class9->id,
        'status' => 'active',
    ]);

    // Perform promotion to Class 10 in 2026-2027
    $student->update([
        'academic_year_id' => $year2026->id,
        'class_id' => $class10->id,
    ]);

    $student->refresh();

    expect($student->academic_year_id)->toBe($year2026->id)
        ->and($student->class_id)->toBe($class10->id)
        ->and($student->status)->toBe('active');
});

test('student details page renders with login info and wrapping tabs', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Kavya Verma',
        'email' => 'kavya@wishcraft.student',
        'password' => Hash::make('ADM-2026-003'),
        'role' => 'student',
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

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-003',
        'sr_number' => 'SR-303',
        'first_name' => 'Kavya',
        'last_name' => 'Verma',
        'first_name_hi' => 'काव्या',
        'last_name_hi' => 'वर्मा',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $controller = app(StudentController::class);
    $response = $controller->show($student);

    expect($response->getName())->toBe('tenant.students.show')
        ->and($response->getData()['student']->id)->toBe($student->id);

    $html = $response->render();
    expect($html)->toContain('Kavya Verma')
        ->and($html)->toContain('ADM-2026-003')
        ->and($html)->toContain('Portal Login Info')
        ->and($html)->toContain('kavya@wishcraft.student')
        ->and($html)->toContain('Documents')
        ->and($html)->toContain('Login & Access');
});

test('student show page renders string and pre-formatted annual incomes safely', function () {
    $admin = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin2@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Patel',
        'email' => 'aarav@wishcraft.student',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft-2',
        'school_name' => 'Wishcraft Academy',
        'email' => 'info2@wishcraft.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-004',
        'sr_number' => 'SR-304',
        'first_name' => 'Aarav',
        'last_name' => 'Patel',
        'gender' => 'male',
        'status' => 'active',
    ]);

    StudentFamilyDetail::create([
        'student_profile_id' => $student->id,
        'father_name' => 'Ramesh Patel',
        'father_annual_income' => '₹ 800000',
        'mother_name' => 'Sunita Patel',
        'mother_annual_income' => '5 LPA',
    ]);

    $html = app(StudentController::class)->show($student)->render();

    expect($html)->toContain('₹800,000')
        ->and($html)->toContain('5 LPA');
});
