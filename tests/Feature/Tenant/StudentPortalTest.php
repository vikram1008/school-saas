<?php

use App\Http\Controllers\Tenant\StudentDashboardController;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\LibraryBook;
use App\Models\LibraryMember;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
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

    $this->tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Springdale Public School',
        'email' => 'admin@springdale.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $this->tenant);

    $this->academicYear = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $this->class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 8,
        'academic_year_id' => $this->academicYear->id,
    ]);

    $this->section = Section::create([
        'name' => 'A',
        'class_id' => $this->class->id,
    ]);

    $this->studentUser = TenantUser::create([
        'name' => 'Aarav Gupta',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $this->studentProfile = StudentProfile::create([
        'user_id' => $this->studentUser->id,
        'first_name' => 'Aarav',
        'last_name' => 'Gupta',
        'admission_number' => 'ADM-2026-001',
        'sr_number' => 'SR-1001',
        'admission_date' => '2026-04-05',
        'date_of_birth' => '2012-05-15',
        'gender' => 'male',
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'academic_year_id' => $this->academicYear->id,
        'status' => 'active',
    ]);
});

test('student can access student dashboard with identity header, stats, and library books', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $member = LibraryMember::create([
        'member_type' => 'student',
        'profile_id' => $this->studentProfile->id,
        'user_id' => $this->studentUser->id,
        'member_number' => 'LIB-2026-001',
        'membership_start' => now()->toDateString(),
        'max_books_allowed' => 3,
        'is_active' => true,
    ]);

    $book = LibraryBook::create([
        'accession_number' => 'ACC-001',
        'title' => 'Wings of Fire',
        'author' => 'A.P.J. Abdul Kalam',
        'total_copies' => 5,
        'available_copies' => 4,
        'is_active' => true,
    ]);

    BookIssue::create([
        'issue_number' => 'ISS-2026-001',
        'book_id' => $book->id,
        'member_id' => $member->id,
        'issued_by' => $this->studentUser->id,
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
        'status' => 'issued',
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();

    expect($response->getName())->toBe('tenant.students.dashboard')
        ->and($response->getData()['student']->id)->toBe($this->studentProfile->id)
        ->and($response->getData()['activeBooks']->count())->toBe(1)
        ->and($response->getData()['activeBooks']->first()->book->title)->toBe('Wings of Fire');

    $html = $response->render();
    expect($html)->toContain('Aarav Gupta')
        ->and($html)->toContain('ADM-2026-001')
        ->and($html)->toContain('Class 8')
        ->and($html)->toContain('Overview')
        ->and($html)->toContain('Monthly Attendance')
        ->and($html)->toContain('Fee Balance Due')
        ->and($html)->toContain('Wings of Fire');
});

test('student without linked profile sees friendly no-profile message', function () {
    $unlinkedUser = TenantUser::create([
        'name' => 'Unlinked Student',
        'email' => 'unlinked@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($unlinkedUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();

    expect($response->getName())->toBe('tenant.students.no-profile');

    $html = $response->render();
    expect($html)->toContain('Student Profile Not Linked')
        ->and($html)->toContain('What should I do?');
});

test('student can view attendance page with calendar and summary', function () {
    Auth::guard('tenant')->login($this->studentUser);

    StudentAttendance::create([
        'student_profile_id' => $this->studentProfile->id,
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'attendance_type' => 'class_wise',
        'date' => now()->toDateString(),
        'status' => 'present',
        'remarks' => 'On time',
        'marked_by' => $this->studentUser->id,
    ]);

    $controller = app(StudentDashboardController::class);
    $request = Request::create('/student-portal/attendance', 'GET');
    $response = $controller->attendance($request);

    expect($response->getName())->toBe('tenant.students.attendance')
        ->and($response->getData()['totalDays'])->toBe(1)
        ->and($response->getData()['presentDays'])->toBe(1);

    $html = $response->render();
    expect($html)->toContain('Attendance')
        ->and($html)->toContain('Present Days')
        ->and($html)->toContain('Visual Calendar')
        ->and($html)->toContain('Detailed Log');
});

test('student can view fees and invoices page', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->fees();

    expect($response->getName())->toBe('tenant.students.fees')
        ->and($response->getData()['totalDue'])->toBe(0)
        ->and($response->getData()['totalBalance'])->toBe(0);

    $html = $response->render();
    expect($html)->toContain('Fees &amp; Dues')
        ->and($html)->toContain('Total Invoiced')
        ->and($html)->toContain('Payment Receipts');
});

test('student can view timetable page', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $slot = TimetableSlot::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '08:30:00',
        'end_time' => '09:15:00',
    ]);

    TimetableEntry::create([
        'academic_year_id' => $this->academicYear->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'period_number' => 1,
        'subject_name' => 'Mathematics',
        'day_of_week' => 'monday',
        'room_number' => 'Room 101',
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->timetable();

    expect($response->getName())->toBe('tenant.students.timetable');

    $html = $response->render();
    expect($html)->toContain('Class Timetable & Schedule')
        ->and($html)->toContain('Monday')
        ->and($html)->toContain('Period 1');
});

test('student can view results page', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->results();

    expect($response->getName())->toBe('tenant.students.results');

    $html = $response->render();
    expect($html)->toContain('Exam Results');
});

test('student results page displays subject names and hindi names for published exams', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $exam = Exam::create([
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Annual Examination',
        'exam_type' => 'annual',
        'start_date' => '2027-02-10',
        'end_date' => '2027-02-20',
        'is_published' => true,
    ]);

    $science = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'subject_name' => 'Science',
        'subject_name_hi' => 'विज्ञान',
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 1,
    ]);

    $social = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $this->class->id,
        'section_id' => null,
        'subject_name' => 'Social Studies',
        'subject_name_hi' => null,
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 2,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $science->id,
        'marks_obtained' => 91,
        'is_absent' => false,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $social->id,
        'marks_obtained' => 84,
        'is_absent' => false,
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->results();
    $html = $response->render();

    expect($response->getName())->toBe('tenant.students.results')
        ->and($html)->toContain('Annual Examination')
        ->and($html)->toContain('Science')
        ->and($html)->toContain('विज्ञान')
        ->and($html)->toContain('Social Studies')
        ->and($html)->toContain('91')
        ->and($html)->toContain('84');
});

test('student dashboard displays recent marks with subject names for published exams', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $exam = Exam::create([
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Unit Test 1',
        'exam_type' => 'unit_test',
        'start_date' => '2026-07-10',
        'end_date' => '2026-07-12',
        'is_published' => true,
    ]);

    $science = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $this->class->id,
        'section_id' => $this->section->id,
        'subject_name' => 'Science',
        'max_marks' => 50,
        'pass_marks' => 17,
        'sort_order' => 1,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $this->studentProfile->id,
        'exam_subject_id' => $science->id,
        'marks_obtained' => 45,
        'is_absent' => false,
    ]);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();
    $html = $response->render();

    expect($response->getName())->toBe('tenant.students.dashboard')
        ->and($html)->toContain('Science')
        ->and($html)->toContain('Unit Test 1')
        ->and($html)->toContain('45');
});

test('sidebar does not show duplicate dashboard items for students', function () {
    Auth::guard('tenant')->login($this->studentUser);

    $controller = app(StudentDashboardController::class);
    $response = $controller->index();
    $html = $response->render();

    // Student should see "My Dashboard" under Student Portal
    expect($html)->toContain('My Dashboard')
        ->and($html)->toContain(route('tenant.student.dashboard'))
        // Student should NOT see the school admin "Dashboard" link
        ->and($html)->not->toContain('href="'.route('tenant.dashboard').'"');
});

test('sidebar shows admin dashboard link for school admin', function () {
    $adminUser = TenantUser::create([
        'name' => 'Principal Sharma',
        'email' => 'principal@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($adminUser);

    $view = view('layouts.tenant', ['pageConfigs' => []])->render();

    expect($view)->toContain('href="'.route('tenant.dashboard').'"')
        ->and($view)->not->toContain('Student Portal')
        ->and($view)->not->toContain('Parent Portal');
});
