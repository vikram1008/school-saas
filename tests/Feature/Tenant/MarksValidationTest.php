<?php

use App\Http\Controllers\Tenant\MarksController;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\SchoolClass;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('marks_obtained cannot exceed max_marks or be negative', function () {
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

    $exam = Exam::create([
        'name' => 'Mid Term 2026',
        'academic_year_id' => $year->id,
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-15',
        'status' => 'scheduled',
    ]);

    $subject = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'subject_name' => 'Mathematics',
        'max_marks' => 100,
        'pass_marks' => 33,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Rahul Sharma',
        'email' => 'rahul@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Rahul',
        'last_name' => 'Sharma',
        'admission_number' => 'ADM-M-001',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    view()->share('errors', new ViewErrorBag);

    $controller = new MarksController;

    // 1. Test marks exceeding max_marks
    $invalidRequest = Request::create('/results/marks', 'POST', [
        'exam_id' => $exam->id,
        'exam_subject_id' => $subject->id,
        'marks' => [
            $student->id => [
                'marks_obtained' => 120, // Max is 100
                'is_absent' => '0',
            ],
        ],
    ]);

    try {
        $controller->store($invalidRequest);
        $this->fail('Expected ValidationException was not thrown for marks exceeding max_marks');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey("marks.{$student->id}.marks_obtained");
    }

    // 2. Test negative marks
    $negativeRequest = Request::create('/results/marks', 'POST', [
        'exam_id' => $exam->id,
        'exam_subject_id' => $subject->id,
        'marks' => [
            $student->id => [
                'marks_obtained' => -5,
                'is_absent' => '0',
            ],
        ],
    ]);

    try {
        $controller->store($negativeRequest);
        $this->fail('Expected ValidationException was not thrown for negative marks');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey("marks.{$student->id}.marks_obtained");
    }

    // 3. Test valid marks save and ActivityLog recording
    $validRequest = Request::create('/results/marks', 'POST', [
        'exam_id' => $exam->id,
        'exam_subject_id' => $subject->id,
        'marks' => [
            $student->id => [
                'marks_obtained' => 95.5,
                'is_absent' => '0',
                'remarks' => 'Excellent performance',
            ],
        ],
    ]);

    $response = $controller->store($validRequest);
    expect($response->isRedirect())->toBeTrue();

    $savedMark = StudentMark::where('student_profile_id', $student->id)
        ->where('exam_subject_id', $subject->id)
        ->first();

    expect($savedMark)->not->toBeNull()
        ->and((float) $savedMark->marks_obtained)->toBe(95.5)
        ->and($savedMark->is_absent)->toBeFalse();

    $log = ActivityLog::where('action', 'marks_entered')->first();
    expect($log)->not->toBeNull()
        ->and($log->subject_id)->toBe($subject->id)
        ->and($log->properties['students_count'])->toBe(1);
});

test('enter marks view provides undo/reset controls and direct tab order across marks inputs', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-ui@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-ui-'.uniqid(),
        'school_name' => 'Test School UI Academy',
        'email' => 'contact-ui@school.test',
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

    $exam = Exam::create([
        'name' => 'Mid Term 2026',
        'academic_year_id' => $year->id,
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-15',
        'status' => 'scheduled',
    ]);

    $subject = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'subject_name' => 'Science',
        'max_marks' => 100,
        'pass_marks' => 33,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Verma',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Aarav',
        'last_name' => 'Verma',
        'admission_number' => 'ADM-M-002',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    view()->share('errors', new ViewErrorBag);

    $controller = new MarksController;
    $request = Request::create('/results/marks', 'GET', [
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'subject_id' => $subject->id,
    ]);

    $html = $controller->index($request)->render();

    expect($html)
        ->toContain('id="undoMarkAllAbsentBtn"')
        ->toContain('id="resetMarksBtn"')
        ->toContain('id="markAllAbsentBtn"')
        ->toContain('undoBulkAbsentAction()')
        ->toContain('resetMarksForm()')
        ->toContain("id=\"absent_{$student->id}\"")
        ->toContain("id=\"remarks_{$student->id}\"");

    // Verify Absent and Remarks inputs are excluded from sequential Tab order
    expect(preg_match('/id="absent_'.$student->id.'"[^>]*tabindex="-1"/s', $html))->toBe(1);
    expect(preg_match('/id="remarks_'.$student->id.'"[^>]*tabindex="-1"/s', $html))->toBe(1);
    // Verify Marks input does not have tabindex="-1"
    expect(preg_match('/id="marks_'.$student->id.'"[^>]*tabindex="-1"/s', $html))->toBe(0);
});
