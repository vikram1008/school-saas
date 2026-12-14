<?php

use App\Http\Controllers\Tenant\StudentAttendanceController;
use App\Models\AcademicYear;
use App\Models\AttendanceDateUnlock;
use App\Models\AttendanceUnlockRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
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
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    View::share('errors', new ViewErrorBag);
});

function setupUnlockAttendanceContext(): array
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'stu-unlock-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'admin@sunrise.test',
        'per_student_rate' => 150.00,
        'attendance_lock_days' => 2,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-'.uniqid().'@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $teacherUser = TenantUser::create([
        'name' => 'Riya Teacher',
        'email' => 'teacher-'.uniqid().'@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $teacherProfile = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-'.rand(100, 999),
        'first_name' => 'Riya',
        'last_name' => 'Teacher',
        'status' => 'active',
    ]);

    StaffPermission::create([
        'user_id' => $teacherUser->id,
        'can_mark_student_attendance' => true,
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

    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'A',
        'order' => 1,
        'is_active' => true,
        'class_teacher_id' => $teacherUser->id,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'stu-'.uniqid().'@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-'.rand(1000, 9999),
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    return compact('tenant', 'admin', 'teacherUser', 'teacherProfile', 'year', 'class', 'section', 'student');
}

test('teacher cannot save locked past attendance without an unlock, but can after admin approves unlock request', function () {
    $ctx = setupUnlockAttendanceContext();
    $candidate = now()->subDays(5);
    $lockedDate = ($candidate->isSunday() ? $candidate->copy()->subDay() : $candidate)->toDateString();
    $controller = new StudentAttendanceController;

    Auth::guard('tenant')->login($ctx['teacherUser']);

    // 1. Blocked initially
    expect(fn () => $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'academic_year_id' => $ctx['year']->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $ctx['student']->id => ['status' => 'present'],
        ],
    ])))->toThrow(HttpException::class);

    // 2. Teacher submits unlock request
    $controller->requestUnlock(Request::create('/attendance/students/unlock-requests', 'POST', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'attendance_type' => 'class_wise',
        'reason' => 'Internet was down during morning assembly.',
    ]));

    $unlockRequest = AttendanceUnlockRequest::first();
    expect($unlockRequest)->not->toBeNull()
        ->and($unlockRequest->status)->toBe('pending');

    // 3. Admin approves for 24 hours
    Auth::guard('tenant')->login($ctx['admin']);
    $controller->reviewUnlockRequest(Request::create('/attendance/students/unlock-requests/'.$unlockRequest->id.'/review', 'POST', [
        'action' => 'approve',
        'duration_hours' => 24,
        'admin_remarks' => 'Approved for today.',
    ]), $unlockRequest);

    $unlockRequest->refresh();
    expect($unlockRequest->status)->toBe('approved')
        ->and($unlockRequest->expires_at)->not->toBeNull();

    // 4. Teacher can now save attendance for that locked date
    Auth::guard('tenant')->login($ctx['teacherUser']);
    $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'academic_year_id' => $ctx['year']->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $ctx['student']->id => ['status' => 'present'],
        ],
    ]));

    expect(StudentAttendance::where('student_profile_id', $ctx['student']->id)
        ->whereDate('date', $lockedDate)
        ->value('status'))->toBe('present');

    // 5. Once expired, teacher is blocked again
    $unlockRequest->update(['expires_at' => now()->subMinute()]);

    expect(fn () => $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'academic_year_id' => $ctx['year']->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $ctx['student']->id => ['status' => 'absent'],
        ],
    ])))->toThrow(HttpException::class);
});

test('admin direct date unlock allows staff to log locked attendance until revoked', function () {
    $ctx = setupUnlockAttendanceContext();
    $candidate = now()->subDays(6);
    $lockedDate = ($candidate->isSunday() ? $candidate->copy()->subDay() : $candidate)->toDateString();
    $controller = new StudentAttendanceController;

    // 1. Admin unlocks the date for all classes
    Auth::guard('tenant')->login($ctx['admin']);
    $controller->unlockDate(Request::create('/attendance/students/date-unlocks', 'POST', [
        'date' => $lockedDate,
        'duration_hours' => 24,
        'reason' => 'School-wide power outage',
    ]));

    $dateUnlock = AttendanceDateUnlock::first();
    expect($dateUnlock)->not->toBeNull()
        ->and($dateUnlock->revoked_at)->toBeNull();

    // 2. Teacher can log attendance for that date
    Auth::guard('tenant')->login($ctx['teacherUser']);
    $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'academic_year_id' => $ctx['year']->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $ctx['student']->id => ['status' => 'late'],
        ],
    ]));

    expect(StudentAttendance::where('student_profile_id', $ctx['student']->id)
        ->whereDate('date', $lockedDate)
        ->value('status'))->toBe('late');

    // 3. Admin revokes the date unlock -> teacher is blocked again
    Auth::guard('tenant')->login($ctx['admin']);
    $controller->revokeDateUnlock($dateUnlock);

    Auth::guard('tenant')->login($ctx['teacherUser']);
    expect(fn () => $controller->store(Request::create('/attendance/students', 'POST', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'academic_year_id' => $ctx['year']->id,
        'attendance_type' => 'class_wise',
        'attendance' => [
            $ctx['student']->id => ['status' => 'present'],
        ],
    ])))->toThrow(HttpException::class);
});

test('non-admin staff cannot review requests or directly unlock dates', function () {
    $ctx = setupUnlockAttendanceContext();
    $lockedDate = now()->subDays(4)->toDateString();
    $controller = new StudentAttendanceController;

    $unlockRequest = AttendanceUnlockRequest::create([
        'tenant_user_id' => $ctx['teacherUser']->id,
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
        'attendance_type' => 'class_wise',
        'reason' => 'Missed entry',
        'status' => 'pending',
    ]);

    Auth::guard('tenant')->login($ctx['teacherUser']);

    expect(fn () => $controller->reviewUnlockRequest(Request::create('/review', 'POST', [
        'action' => 'approve',
        'duration_hours' => 24,
    ]), $unlockRequest))->toThrow(HttpException::class);

    expect(fn () => $controller->unlockDate(Request::create('/unlock', 'POST', [
        'date' => $lockedDate,
        'duration_hours' => 24,
    ])))->toThrow(HttpException::class);

    expect(fn () => $controller->unlockRequests(Request::create('/unlock-requests', 'GET')))
        ->toThrow(HttpException::class);

    expect(fn () => $controller->bulkReviewUnlockRequests(Request::create('/bulk-review', 'POST', [
        'request_ids' => [$unlockRequest->id],
        'action' => 'approve',
    ])))->toThrow(HttpException::class);
});

test('admin can filter paginated unlock requests and bulk approve them', function () {
    $ctx = setupUnlockAttendanceContext();
    $controller = new StudentAttendanceController;

    $requests = [];
    for ($i = 1; $i <= 3; $i++) {
        $requests[] = AttendanceUnlockRequest::create([
            'tenant_user_id' => $ctx['teacherUser']->id,
            'date' => now()->subDays(3 + $i)->toDateString(),
            'class_id' => $ctx['class']->id,
            'section_id' => $ctx['section']->id,
            'attendance_type' => 'class_wise',
            'reason' => "Missed entry #{$i}",
            'status' => 'pending',
        ]);
    }

    Auth::guard('tenant')->login($ctx['admin']);

    $view = $controller->unlockRequests(Request::create('/attendance/students/unlock-requests', 'GET', [
        'status' => 'pending',
        'search' => 'Missed entry #2',
    ]));

    expect($view->getName())->toBe('tenant.attendance.students.unlock-requests')
        ->and($view->getData()['unlockRequests']->total())->toBe(1)
        ->and($view->getData()['stats']['pending'])->toBe(3);

    $controller->bulkReviewUnlockRequests(Request::create('/attendance/students/unlock-requests/bulk-review', 'POST', [
        'request_ids' => [$requests[0]->id, $requests[1]->id],
        'action' => 'approve',
        'duration_hours' => 48,
    ]));

    expect(AttendanceUnlockRequest::where('status', 'approved')->count())->toBe(2)
        ->and(AttendanceUnlockRequest::where('status', 'pending')->count())->toBe(1);
});

test('locked student attendance view disables form controls and visually locks the sheet', function () {
    $ctx = setupUnlockAttendanceContext();
    $candidate = now()->subDays(5);
    $lockedDate = ($candidate->isSunday() ? $candidate->copy()->subDay() : $candidate)->toDateString();
    $controller = new StudentAttendanceController;

    Auth::guard('tenant')->login($ctx['teacherUser']);

    $lockedHtml = $controller->index(Request::create('/attendance/students', 'GET', [
        'date' => $lockedDate,
        'class_id' => $ctx['class']->id,
        'section_id' => $ctx['section']->id,
    ]))->render();

    expect($lockedHtml)->toContain('att-form-locked')
        ->and($lockedHtml)->toContain('Locked (Read-Only)')
        ->and($lockedHtml)->toContain('Record Locked · Read-Only')
        ->and($lockedHtml)->toContain('Attendance Locked')
        ->and($lockedHtml)->toMatch('/class="status-radio att-radio visually-hidden"[^>]*disabled/')
        ->and($lockedHtml)->toMatch('/class="form-control stu-remark-input"[^>]*disabled/');
});
