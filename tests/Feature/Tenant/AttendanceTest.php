<?php

use App\Http\Controllers\Tenant\AttendanceReportController;
use App\Http\Controllers\Tenant\StudentAttendanceController;
use App\Models\AcademicYear;
use App\Models\AttendancePeriod;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    View::share('errors', new ViewErrorBag);
});

function setupStudentAttendanceContext(): array
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'stu-att-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'admin@sunrise.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-'.uniqid().'@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($admin);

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

    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'A',
        'order' => 1,
        'is_active' => true,
    ]);

    return compact('tenant', 'admin', 'year', 'class', 'section');
}

function createStudentForAttendance(SchoolClass $class, ?Section $section = null, array $overrides = []): StudentProfile
{
    $first = $overrides['first_name'] ?? 'Aarav';
    $last = $overrides['last_name'] ?? 'Sharma';

    $user = TenantUser::create([
        'name' => "{$first} {$last}",
        'email' => 'stu-'.uniqid().'@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    return StudentProfile::create(array_merge([
        'user_id' => $user->id,
        'admission_number' => 'ADM-'.rand(1000, 9999),
        'first_name' => $first,
        'last_name' => $last,
        'academic_year_id' => $class->academic_year_id,
        'class_id' => $class->id,
        'section_id' => $section?->id,
        'status' => 'active',
    ], $overrides));
}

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

test('student attendance view renders with photo avatars, initials fallback, and approved leaves', function () {
    ['admin' => $admin, 'year' => $year, 'class' => $class, 'section' => $section] = setupStudentAttendanceContext();

    $photoStudent = createStudentForAttendance($class, $section, [
        'first_name' => 'Kavya',
        'last_name' => 'Patel',
        'admission_number' => 'ADM-201',
        'photo' => 'students/kavya.jpg',
    ]);

    $leaveStudent = createStudentForAttendance($class, $section, [
        'first_name' => 'Rohan',
        'last_name' => 'Verma',
        'admission_number' => 'ADM-202',
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Medical Leave',
        'max_days_per_year' => 10,
        'requires_document' => false,
        'applicable_to_students' => true,
        'applicable_to_staff' => false,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $date = '2026-10-12';

    LeaveApplication::create([
        'applicant_type' => 'student',
        'applicant_id' => $leaveStudent->id,
        'user_id' => $leaveStudent->user_id,
        'leave_type_id' => $leaveType->id,
        'from_date' => '2026-10-11',
        'to_date' => '2026-10-13',
        'total_days' => 3,
        'reason' => 'Fever',
        'status' => 'approved',
    ]);

    StudentAttendance::create([
        'student_profile_id' => $photoStudent->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'date' => $date,
        'status' => 'present',
        'attendance_type' => 'class_wise',
        'marked_by' => $admin->id,
    ]);

    $controller = new StudentAttendanceController;
    $view = $controller->index(Request::create('/attendance/students', 'GET', [
        'date' => $date,
        'class_id' => $class->id,
    ]));

    $data = $view->getData();
    expect($view->getName())->toBe('tenant.attendance.students.index')
        ->and($data['dailySummary']['present'])->toBe(1)
        ->and($data['dailySummary']['marked'])->toBe(1)
        ->and($data['dailySummary']['total'])->toBe(2)
        ->and($data['approvedLeaves']->has($leaveStudent->id))->toBeTrue();

    $html = $view->render();
    expect($html)->toContain('Kavya Patel')
        ->and($html)->toContain('students/kavya.jpg')
        ->and($html)->toContain('Rohan Verma')
        ->and($html)->toContain('On Approved Medical Leave')
        ->and($html)->toContain('Save Attendance');
});

test('subject wise attendance prompts for period when none selected and loads students once period selected', function () {
    ['class' => $class, 'section' => $section] = setupStudentAttendanceContext();

    createStudentForAttendance($class, $section, ['first_name' => 'Neha', 'last_name' => 'Joshi']);

    $period = AttendancePeriod::create([
        'class_id' => $class->id,
        'section_id' => $section->id,
        'period_number' => 1,
        'subject_name' => 'Mathematics',
        'start_time' => '08:30',
        'end_time' => '09:15',
        'is_active' => true,
    ]);

    $controller = new StudentAttendanceController;

    $promptView = $controller->index(Request::create('/attendance/students', 'GET', [
        'class_id' => $class->id,
        'type' => 'subject_wise',
    ]));

    expect($promptView->getData()['students'])->toHaveCount(0)
        ->and($promptView->render())->toContain('Select Period / Subject')
        ->and($promptView->render())->toContain('Mathematics');

    $loadedView = $controller->index(Request::create('/attendance/students', 'GET', [
        'class_id' => $class->id,
        'type' => 'subject_wise',
        'period_id' => $period->id,
    ]));

    expect($loadedView->getData()['students'])->toHaveCount(1)
        ->and($loadedView->render())->toContain('Neha Joshi')
        ->and($loadedView->render())->toContain('Period 1');
});

test('student attendance store validates statuses and resolves section when all sections selected', function () {
    ['admin' => $admin, 'year' => $year, 'class' => $class, 'section' => $section] = setupStudentAttendanceContext();

    $student = createStudentForAttendance($class, $section);
    $controller = new StudentAttendanceController;

    $invalidRequest = Request::create('/attendance/students', 'POST', [
        'date' => '2026-10-12',
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $student->id => ['status' => 'bogus'],
        ],
    ]);

    expect(fn () => $controller->store($invalidRequest))
        ->toThrow(ValidationException::class);

    $validRequest = Request::create('/attendance/students', 'POST', [
        'date' => '2026-10-12',
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $student->id => [
                'status' => 'late',
                'remarks' => 'Bus delay',
            ],
        ],
    ]);

    $response = $controller->store($validRequest);
    expect($response->isRedirect())->toBeTrue();

    $record = StudentAttendance::where('student_profile_id', $student->id)
        ->whereDate('date', '2026-10-12')
        ->first();

    expect($record)->not->toBeNull()
        ->and($record->status)->toBe('late')
        ->and($record->section_id)->toBe($section->id)
        ->and($record->remarks)->toBe('Bus delay')
        ->and($record->marked_by)->toBe($admin->id);
});

test('attendance report views render daily summary, student monthly, and staff monthly reports cleanly', function () {
    ['admin' => $admin, 'year' => $year, 'class' => $class, 'section' => $section] = setupStudentAttendanceContext();

    $student = createStudentForAttendance($class, $section, [
        'first_name' => 'Isha',
        'last_name' => 'Mehta',
    ]);

    $staffUser = TenantUser::create([
        'name' => 'Priya Nair',
        'email' => 'priya@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-501',
        'first_name' => 'Priya',
        'last_name' => 'Nair',
        'status' => 'active',
    ]);

    $date = '2026-10-12';

    StudentAttendance::create([
        'student_profile_id' => $student->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'date' => $date,
        'status' => 'absent',
        'attendance_type' => 'class_wise',
        'marked_by' => $admin->id,
    ]);

    StaffAttendance::create([
        'staff_profile_id' => $staff->id,
        'date' => $date,
        'status' => 'present',
        'marked_by' => $admin->id,
    ]);

    $controller = new AttendanceReportController;

    $dailyView = $controller->dailySummary(Request::create('/attendance/reports/daily', 'GET', ['date' => $date]));
    expect($dailyView->getName())->toBe('tenant.attendance.reports.daily-summary')
        ->and($dailyView->getData()['schoolTotals']['absent'])->toBe(1)
        ->and($dailyView->getData()['staffSummary']['present'])->toBe(1)
        ->and($dailyView->render())->toContain('Staff Attendance Overview')
        ->and($dailyView->render())->toContain('Class 8');

    $stuMonthlyView = $controller->studentMonthly(Request::create('/attendance/reports/students/monthly', 'GET', [
        'month' => 10,
        'year' => 2026,
        'class_id' => $class->id,
    ]));
    expect($stuMonthlyView->getName())->toBe('tenant.attendance.reports.student-monthly')
        ->and($stuMonthlyView->getData()['reportSummary']['defaulters'])->toBe(1)
        ->and($stuMonthlyView->render())->toContain('Isha Mehta')
        ->and($stuMonthlyView->render())->toContain('Defaulters');

    $staffMonthlyView = $controller->staffMonthly(Request::create('/attendance/reports/staff/monthly', 'GET', [
        'month' => 10,
        'year' => 2026,
        'staff_type' => 'teaching',
    ]));
    expect($staffMonthlyView->getName())->toBe('tenant.attendance.reports.staff-monthly')
        ->and($staffMonthlyView->getData()['reportSummary']['average_percentage'])->toBe(100.0)
        ->and($staffMonthlyView->render())->toContain('Priya Nair');
});

test('student attendance warns on sundays and holidays and requires confirmation to submit', function () {
    ['admin' => $admin, 'year' => $year, 'class' => $class, 'section' => $section] = setupStudentAttendanceContext();

    $student = createStudentForAttendance($class, $section);
    $controller = new StudentAttendanceController;
    $sundayDate = '2026-12-13'; // Sunday

    $sundayView = $controller->index(Request::create('/attendance/students', 'GET', [
        'date' => $sundayDate,
        'class_id' => $class->id,
    ]));

    expect($sundayView->getData()['isSunday'])->toBeTrue();
    $sundayHtml = $sundayView->render();
    expect($sundayHtml)->toContain('Sunday / Weekly Holiday Alert:')
        ->and($sundayHtml)->toContain('confirm_holiday_attendance');

    // Submitting on Sunday without confirmation is rejected
    expect(fn () => $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $sundayDate,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $student->id => ['status' => 'present'],
        ],
    ])))->toThrow(ValidationException::class);

    // Submitting on Sunday with confirmation succeeds
    $response = $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $sundayDate,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'attendance_type' => 'class_wise',
        'confirm_holiday_attendance' => '1',
        'attendance' => [
            $student->id => ['status' => 'present'],
        ],
    ]));

    expect($response->isRedirect())->toBeTrue()
        ->and(StudentAttendance::where('student_profile_id', $student->id)->whereDate('date', $sundayDate)->exists())->toBeTrue();

    // Weekday marked as holiday in staff attendance also requires confirmation
    $holidayWeekday = '2026-10-02'; // Friday
    $staffUser = TenantUser::create([
        'name' => 'Holiday Staff',
        'email' => 'holiday-staff@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);
    $staffProfile = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-901',
        'first_name' => 'Holiday',
        'last_name' => 'Staff',
        'status' => 'active',
    ]);
    StaffAttendance::create([
        'staff_profile_id' => $staffProfile->id,
        'date' => $holidayWeekday,
        'status' => 'holiday',
        'marked_by' => $admin->id,
    ]);

    expect(fn () => $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $holidayWeekday,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $student->id => ['status' => 'present'],
        ],
    ])))->toThrow(ValidationException::class);
});

test('student monthly report validates missing class on submit and renders print-friendly report', function () {
    ['admin' => $admin, 'year' => $year, 'class' => $class, 'section' => $section] = setupStudentAttendanceContext();

    $student = createStudentForAttendance($class, $section, [
        'first_name' => 'Anika',
        'last_name' => 'Rao',
        'admission_number' => 'ADM-301',
    ]);

    StudentAttendance::create([
        'student_profile_id' => $student->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'date' => '2026-10-12',
        'status' => 'present',
        'attendance_type' => 'class_wise',
        'marked_by' => $admin->id,
    ]);

    $controller = new AttendanceReportController;

    // Initial visit has no validation error
    $initialView = $controller->studentMonthly(Request::create('/attendance/reports/students/monthly', 'GET'));
    expect($initialView->getData()['classValidationError'])->toBeNull();

    // Explicit form submit without class shows validation message
    $missingClassView = $controller->studentMonthly(Request::create('/attendance/reports/students/monthly', 'GET', [
        'month' => 10,
        'year' => 2026,
        'submitted' => '1',
    ]));
    expect($missingClassView->getData()['classValidationError'])->not->toBeNull()
        ->and($missingClassView->getData()['reportData'])->toHaveCount(0)
        ->and($missingClassView->render())->toContain('Please select a class before generating the monthly attendance report.');

    // Print route without class redirects back with error
    $redirectPrint = $controller->studentMonthlyPrint(Request::create('/attendance/reports/students/monthly/print', 'GET', [
        'month' => 10,
        'year' => 2026,
    ]));
    expect($redirectPrint->isRedirect())->toBeTrue();

    // Print route with class renders dedicated print layout
    $printView = $controller->studentMonthlyPrint(Request::create('/attendance/reports/students/monthly/print', 'GET', [
        'month' => 10,
        'year' => 2026,
        'class_id' => $class->id,
    ]));
    $printHtml = $printView->render();

    expect($printView->getName())->toBe('tenant.attendance.reports.student-monthly-print')
        ->and($printHtml)->toContain('Sunrise Public School')
        ->and($printHtml)->toContain('Monthly Attendance Report')
        ->and($printHtml)->toContain('Anika Rao')
        ->and($printHtml)->toContain('ADM-301')
        ->and($printHtml)->toContain('Class Teacher');
});
