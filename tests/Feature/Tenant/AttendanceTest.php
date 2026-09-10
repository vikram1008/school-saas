<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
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

test('student attendance can be recorded and updated cleanly', function () {
    $user = TenantUser::create([
        'name' => 'Meera Singh',
        'email' => 'meera@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-ATT-001',
        'first_name' => 'Meera',
        'last_name' => 'Singh',
        'status' => 'active',
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 8,
        'is_active' => true,
        'academic_year_id' => $year->id,
    ]);

    // Record attendance
    $att = StudentAttendance::updateOrCreate(
        [
            'student_profile_id' => $student->id,
            'date' => '2026-09-05',
            'attendance_type' => 'class_wise',
            'period_id' => null,
        ],
        [
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'status' => 'present',
            'marked_by' => 1,
        ]
    );

    expect($att->status)->toBe('present')
        ->and(StudentAttendance::count())->toBe(1);

    // Update same day attendance to late
    $updated = StudentAttendance::updateOrCreate(
        [
            'student_profile_id' => $student->id,
            'date' => '2026-09-05',
            'attendance_type' => 'class_wise',
            'period_id' => null,
        ],
        [
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'status' => 'late',
            'remarks' => 'Bus was delayed',
            'marked_by' => 1,
        ]
    );

    expect(StudentAttendance::count())->toBe(1)
        ->and($updated->id)->toBe($att->id)
        ->and($updated->status)->toBe('late')
        ->and($updated->remarks)->toBe('Bus was delayed');
});
