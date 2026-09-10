<?php

use App\Http\Controllers\Tenant\LeaveController;
use App\Models\AcademicYear;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('parent can apply leave for their linked child and view it in parent index', function () {
    $parentUser = TenantUser::create([
        'name' => 'Ramesh Sharma',
        'email' => 'ramesh@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($parentUser);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 5',
        'order' => 5,
        'academic_year_id' => $year->id,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Rohan Sharma',
        'email' => 'rohan@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-555',
        'first_name' => 'Rohan',
        'last_name' => 'Sharma',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Ramesh',
        'last_name' => 'Sharma',
        'relation' => 'father',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Medical Leave',
        'max_days_per_year' => 10,
        'applicable_to_students' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $controller = new LeaveController;

    // 1. Parent applies leave for child
    $request = Request::create('/leave', 'POST', [
        'leave_type_id' => $leaveType->id,
        'from_date' => '2026-07-10',
        'to_date' => '2026-07-12',
        'reason' => 'Viral fever doctor advised rest',
        'applicant_id' => $student->id,
    ]);

    $response = $controller->store($request);
    expect($response->isRedirect())->toBeTrue();

    // Verify leave application was recorded with student profile
    $application = LeaveApplication::where('applicant_id', $student->id)->first();
    expect($application)->not->toBeNull()
        ->and($application->applicant_id)->toBe($student->id)
        ->and($application->studentProfile->id)->toBe($student->id)
        ->and($application->applied_by_parent)->toBeTrue()
        ->and($application->total_days)->toBe(3);

    // 2. Parent index retrieves the leave
    $indexRequest = Request::create('/leave', 'GET');
    $indexResponse = $controller->index($indexRequest);
    expect($indexResponse->getName())->toBe('tenant.leave.index')
        ->and($indexResponse->getData()['leaves']->count())->toBe(1);
});
