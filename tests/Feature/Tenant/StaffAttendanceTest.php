<?php

use App\Http\Controllers\Tenant\StaffAttendanceController;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\StaffAttendance;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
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

    $this->tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'staff-att-'.uniqid(),
        'school_name' => 'Horizon Academy',
        'email' => 'admin@horizon.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $this->tenant);

    $this->admin = TenantUser::create([
        'name' => 'Principal Admin',
        'email' => 'principal@horizon.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($this->admin);
});

function createStaffMember(array $overrides = []): StaffProfile
{
    $user = TenantUser::create([
        'name' => ($overrides['first_name'] ?? 'Rohan').' '.($overrides['last_name'] ?? 'Verma'),
        'email' => 'staff-'.uniqid().'@horizon.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    return StaffProfile::create(array_merge([
        'user_id' => $user->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-'.rand(100, 999),
        'first_name' => 'Rohan',
        'last_name' => 'Verma',
        'designation' => 'TGT',
        'department' => 'Mathematics',
        'status' => 'active',
    ], $overrides));
}

test('staff attendance view renders with mark attendance controls, departments, and approved leaves', function () {
    $teacher = createStaffMember([
        'first_name' => 'Ananya',
        'last_name' => 'Sharma',
        'employee_code' => 'EMP-101',
        'department' => 'Science',
    ]);

    $clerk = createStaffMember([
        'first_name' => 'Vikash',
        'last_name' => 'Gupta',
        'staff_type' => 'non_teaching',
        'employee_code' => 'EMP-102',
        'designation' => 'Clerk',
        'department' => 'Accounts',
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Casual Leave',
        'max_days_per_year' => 12,
        'requires_document' => false,
        'applicable_to_students' => false,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $date = '2026-11-27';

    LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $clerk->id,
        'user_id' => $clerk->user_id,
        'leave_type_id' => $leaveType->id,
        'from_date' => '2026-11-26',
        'to_date' => '2026-11-28',
        'total_days' => 3,
        'reason' => 'Family event',
        'status' => 'approved',
    ]);

    StaffAttendance::create([
        'staff_profile_id' => $teacher->id,
        'date' => $date,
        'status' => 'present',
        'in_time' => '08:30',
        'out_time' => '14:30',
        'marked_by' => $this->admin->id,
    ]);

    $controller = new StaffAttendanceController;
    $view = $controller->index(Request::create('/attendance/staff', 'GET', ['date' => $date]));

    $data = $view->getData();
    expect($view->getName())->toBe('tenant.attendance.staff.index')
        ->and($data['summary']['present'])->toBe(1)
        ->and($data['summary']['marked'])->toBe(1)
        ->and($data['summary']['total'])->toBe(2)
        ->and($data['departments']->all())->toBe(['Accounts', 'Science'])
        ->and($data['approvedLeaves']->has($clerk->id))->toBeTrue();

    $html = $view->render();
    expect($html)->toContain('Mark Attendance')
        ->and($html)->toContain('Ananya Sharma')
        ->and($html)->toContain('Vikash Gupta')
        ->and($html)->toContain('On Approved Casual Leave')
        ->and($html)->toContain('Set Times')
        ->and($html)->toContain('Save Attendance');
});

test('staff attendance summary respects staff_type filter', function () {
    $teacher = createStaffMember(['staff_type' => 'teaching']);
    $clerk = createStaffMember(['staff_type' => 'non_teaching']);
    $date = '2026-11-27';

    StaffAttendance::create([
        'staff_profile_id' => $teacher->id,
        'date' => $date,
        'status' => 'present',
        'marked_by' => $this->admin->id,
    ]);
    StaffAttendance::create([
        'staff_profile_id' => $clerk->id,
        'date' => $date,
        'status' => 'absent',
        'marked_by' => $this->admin->id,
    ]);

    $controller = new StaffAttendanceController;
    $view = $controller->index(Request::create('/attendance/staff', 'GET', [
        'date' => $date,
        'staff_type' => 'teaching',
    ]));

    $summary = $view->getData()['summary'];
    expect($summary['total'])->toBe(1)
        ->and($summary['marked'])->toBe(1)
        ->and($summary['present'])->toBe(1)
        ->and($summary['absent'])->toBe(0);
});

test('staff attendance can be stored and updated with times and remarks', function () {
    $staff = createStaffMember();
    $date = '2026-11-27';

    $controller = new StaffAttendanceController;
    $request = Request::create('/attendance/staff', 'POST', [
        'date' => $date,
        'attendance' => [
            $staff->id => [
                'status' => 'late',
                'in_time' => '09:20',
                'out_time' => '16:30',
                'remarks' => 'Traffic delay',
            ],
        ],
    ]);

    $response = $controller->store($request);

    expect($response->isRedirect())->toBeTrue();

    $record = StaffAttendance::where('staff_profile_id', $staff->id)
        ->whereDate('date', $date)
        ->first();

    expect($record)->not->toBeNull()
        ->and($record->status)->toBe('late')
        ->and($record->in_time)->toBe('09:20')
        ->and($record->out_time)->toBe('16:30')
        ->and($record->remarks)->toBe('Traffic delay')
        ->and($record->marked_by)->toBe($this->admin->id);
});

test('staff attendance store validates allowed status values', function () {
    $staff = createStaffMember();

    $controller = new StaffAttendanceController;
    $request = Request::create('/attendance/staff', 'POST', [
        'date' => '2026-11-27',
        'attendance' => [
            $staff->id => [
                'status' => 'invalid_status',
            ],
        ],
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);
});

test('staff attendance warns on sundays, allows holiday status, and requires confirmation for working statuses', function () {
    $staff = createStaffMember();
    $sundayDate = '2026-12-13';
    $controller = new StaffAttendanceController;

    $view = $controller->index(Request::create('/attendance/staff', 'GET', ['date' => $sundayDate]));
    expect($view->getData()['isSunday'])->toBeTrue()
        ->and($view->render())->toContain('Sunday / Weekly Holiday Alert:');

    // Present status on Sunday without confirmation throws ValidationException
    expect(fn () => $controller->store(Request::create('/attendance/staff', 'POST', [
        'date' => $sundayDate,
        'attendance' => [
            $staff->id => ['status' => 'present'],
        ],
    ])))->toThrow(ValidationException::class);

    // Holiday status on Sunday succeeds without extra confirmation
    $holidayResponse = $controller->store(Request::create('/attendance/staff', 'POST', [
        'date' => $sundayDate,
        'attendance' => [
            $staff->id => ['status' => 'holiday'],
        ],
    ]));
    expect($holidayResponse->isRedirect())->toBeTrue()
        ->and(StaffAttendance::where('staff_profile_id', $staff->id)->whereDate('date', $sundayDate)->value('status'))->toBe('holiday');

    // Working status on Sunday succeeds when confirmed
    $confirmedResponse = $controller->store(Request::create('/attendance/staff', 'POST', [
        'date' => $sundayDate,
        'confirm_holiday_attendance' => '1',
        'attendance' => [
            $staff->id => ['status' => 'present'],
        ],
    ]));
    expect($confirmedResponse->isRedirect())->toBeTrue()
        ->and(StaffAttendance::where('staff_profile_id', $staff->id)->whereDate('date', $sundayDate)->value('status'))->toBe('present');
});

test('locked staff attendance view disables controls for non-admin staff', function () {
    $this->tenant->update(['attendance_lock_days' => 2]);
    createStaffMember(['first_name' => 'Meera', 'last_name' => 'Joshi']);

    $operator = TenantUser::create([
        'name' => 'Attendance Clerk',
        'email' => 'clerk@horizon.test',
        'password' => Hash::make('password'),
        'role' => 'receptionist',
        'is_active' => true,
    ]);
    StaffPermission::create([
        'user_id' => $operator->id,
        'can_mark_staff_attendance' => true,
    ]);

    Auth::guard('tenant')->login($operator);

    $candidate = now()->subDays(5);
    $lockedDate = ($candidate->isSunday() ? $candidate->copy()->subDay() : $candidate)->toDateString();

    $controller = new StaffAttendanceController;
    $html = $controller->index(Request::create('/attendance/staff', 'GET', ['date' => $lockedDate]))->render();

    expect($html)->toContain('sa-form-locked')
        ->and($html)->toContain('Locked (Read-Only)')
        ->and($html)->toContain('Record Locked · Read-Only')
        ->and($html)->toMatch('/class="staff-radio visually-hidden"[^>]*disabled/')
        ->and($html)->toMatch('/class="form-control sa-remark-input"[^>]*disabled/');
});
