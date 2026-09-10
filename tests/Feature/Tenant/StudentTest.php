<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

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
