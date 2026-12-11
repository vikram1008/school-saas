<?php

use App\Http\Controllers\Tenant\ExamController;
use App\Http\Controllers\Tenant\StudentController;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\AttendancePeriod;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\StaffAttendance;
use App\Models\StaffDocument;
use App\Models\StaffProfile;
use App\Models\StudentAddress;
use App\Models\StudentAttendance;
use App\Models\StudentBankDetail;
use App\Models\StudentFamilyDetail;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Services\StaffAccessScope;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createGovTenant(array $overrides = [], ?int $attendanceLockDays = 2): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $overrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'erpgov-'.uniqid(),
        'school_name' => 'Governance Model School',
        'email' => 'gov-'.uniqid().'@school.test',
        'per_student_rate' => 50,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
        'attendance_lock_days' => $attendanceLockDays,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createGovUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createGovStaff(TenantUser $user, string $type = 'teaching', array $extra = []): StaffProfile
{
    return StaffProfile::create(array_merge([
        'user_id' => $user->id,
        'staff_type' => $type,
        'employee_code' => 'EMP-'.strtoupper(substr(uniqid(), -5)),
        'first_name' => explode(' ', $user->name)[0] ?? 'Staff',
        'last_name' => explode(' ', $user->name)[1] ?? 'User',
        'gender' => 'female',
        'phone' => '98'.random_int(10000000, 99999999),
        'joining_date' => '2025-04-01',
        'employment_type' => 'full_time',
        'status' => 'active',
    ], $extra));
}

function createGovStudent(AcademicYear $year, SchoolClass $class, ?Section $section, string $first, string $last): StudentProfile
{
    $stuUser = createGovUser('student', strtolower($first));

    return StudentProfile::create([
        'user_id' => $stuUser->id,
        'admission_number' => 'ADM-'.strtoupper(substr(uniqid(), -6)),
        'first_name' => $first,
        'last_name' => $last,
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section?->id,
        'status' => 'active',
    ]);
}

test('teachers only view students in assigned classes and sections unless granted coordinator access, and bank tab is protected', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class5 = SchoolClass::create(['name' => 'Class 5', 'order' => 1, 'academic_year_id' => $year->id]);
    $sec5A = Section::create(['class_id' => $class5->id, 'name' => 'A', 'order' => 1]);
    $sec5B = Section::create(['class_id' => $class5->id, 'name' => 'B', 'order' => 2]);

    $teacher = createGovUser('teacher', 'seema');
    createGovStaff($teacher);
    $sec5A->update(['class_teacher_id' => $teacher->id]);

    $ownStudent = createGovStudent($year, $class5, $sec5A, 'Aarav', 'Singh');
    StudentBankDetail::create([
        'student_profile_id' => $ownStudent->id,
        'bank_name' => 'SBI',
        'account_number' => '123456789012',
        'ifsc_code' => 'SBIN0001234',
    ]);

    $otherSectionStudent = createGovStudent($year, $class5, $sec5B, 'Vikram', 'Patel');

    // Teacher default: sees Aarav (5-A), cannot see Vikram (5-B), and Bank tab is hidden
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertSee('Aarav Singh')
        ->assertDontSee('Vikram Patel');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students?class_id={$class5->id}&section_id={$sec5B->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students/{$otherSectionStudent->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students/{$ownStudent->id}")
        ->assertOk()
        ->assertSee('Aarav Singh')
        ->assertDontSee('123456789012');

    // Coordinator toggle (can_view_all_classes) unlocks school-wide students
    $teacher->resolvedPermissions()->update(['can_view_all_classes' => true]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students/{$otherSectionStudent->id}")
        ->assertOk()
        ->assertSee('Vikram Patel');

    // Accountant & Librarian no longer have can_view_students enabled by default
    $accountant = createGovUser('accountant', 'acc');
    $librarian = createGovUser('librarian', 'lib');

    expect($accountant->hasPermission('can_view_students'))->toBeFalse()
        ->and($librarian->hasPermission('can_view_students'))->toBeFalse();

    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/students")->assertForbidden();
    $this->actingAs($librarian, 'tenant')->get("http://{$domain}/students")->assertForbidden();
});

test('student attendance scopes class-wise to class teacher, subject-wise to assigned periods, and enforces lock window', function () {
    $tenant = createGovTenant([], attendanceLockDays: 2);
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'admin');
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class6 = SchoolClass::create(['name' => 'Class 6', 'order' => 1, 'academic_year_id' => $year->id]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A', 'order' => 1]);
    $sec6B = Section::create(['class_id' => $class6->id, 'name' => 'B', 'order' => 2]);

    $teacher = createGovUser('teacher', 'ct6a');
    createGovStaff($teacher);
    $sec6A->update(['class_teacher_id' => $teacher->id]);

    $stu6A = createGovStudent($year, $class6, $sec6A, 'Riya', 'Verma');
    $stu6B = createGovStudent($year, $class6, $sec6B, 'Kabir', 'Nair');

    $today = now()->toDateString();

    // Cannot open or submit class-wise attendance for Sec 6-B
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/students?class_id={$class6->id}&section_id={$sec6B->id}&date={$today}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $today,
            'class_id' => $class6->id,
            'section_id' => $sec6B->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [$stu6B->id => ['status' => 'present']],
        ])
        ->assertForbidden();

    // Cannot tamper by injecting Sec 6-B student into Sec 6-A submission
    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $today,
            'class_id' => $class6->id,
            'section_id' => $sec6A->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [
                $stu6A->id => ['status' => 'present'],
                $stu6B->id => ['status' => 'present'],
            ],
        ])
        ->assertForbidden();

    // Own section today succeeds and logs ActivityLog
    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $today,
            'class_id' => $class6->id,
            'section_id' => $sec6A->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [$stu6A->id => ['status' => 'present']],
        ])
        ->assertRedirect();

    expect(StudentAttendance::where('student_profile_id', $stu6A->id)->whereDate('date', $today)->value('status'))
        ->toBe('present');
    expect(ActivityLog::where('action', 'student_attendance_saved')->exists())->toBeTrue();

    // Past date older than 2 days & future date are locked for staff
    $lockedDate = now()->subDays(5)->toDateString();
    $futureDate = now()->addDay()->toDateString();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/students?class_id={$class6->id}&section_id={$sec6A->id}&date={$lockedDate}")
        ->assertOk()
        ->assertSee('Attendance Locked');

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $lockedDate,
            'class_id' => $class6->id,
            'section_id' => $sec6A->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [$stu6A->id => ['status' => 'absent']],
        ])
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $futureDate,
            'class_id' => $class6->id,
            'section_id' => $sec6A->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [$stu6A->id => ['status' => 'present']],
        ])
        ->assertForbidden();

    // Admin can still override locked dates
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $lockedDate,
            'class_id' => $class6->id,
            'section_id' => $sec6A->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [$stu6A->id => ['status' => 'late']],
        ])
        ->assertRedirect();

    expect(StudentAttendance::where('student_profile_id', $stu6A->id)->whereDate('date', $lockedDate)->value('status'))
        ->toBe('late');

    // Subject-wise teacher (not class teacher of 6B) can mark only their assigned period in 6B
    $subjectTeacher = createGovUser('teacher', 'sci6b');
    createGovStaff($subjectTeacher);

    $assignedPeriod = AttendancePeriod::create([
        'class_id' => $class6->id,
        'section_id' => $sec6B->id,
        'period_number' => 1,
        'subject_name' => 'Science',
        'teacher_id' => $subjectTeacher->id,
        'is_active' => true,
    ]);

    $otherTeacher = createGovUser('teacher', 'eng');
    $unassignedPeriod = AttendancePeriod::create([
        'class_id' => $class6->id,
        'section_id' => $sec6B->id,
        'period_number' => 2,
        'subject_name' => 'English',
        'teacher_id' => $otherTeacher->id,
        'is_active' => true,
    ]);

    $this->actingAs($subjectTeacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $today,
            'class_id' => $class6->id,
            'section_id' => $sec6B->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'subject_wise',
            'period_id' => $unassignedPeriod->id,
            'attendance' => [$stu6B->id => ['status' => 'present']],
        ])
        ->assertForbidden();

    $this->actingAs($subjectTeacher, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => $today,
            'class_id' => $class6->id,
            'section_id' => $sec6B->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'subject_wise',
            'period_id' => $assignedPeriod->id,
            'attendance' => [$stu6B->id => ['status' => 'present']],
        ])
        ->assertRedirect();
});

test('student and staff attendance reports are strictly separated and self-service My Attendance works', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class1 = SchoolClass::create(['name' => 'Class 1', 'order' => 1, 'academic_year_id' => $year->id]);
    $class2 = SchoolClass::create(['name' => 'Class 2', 'order' => 2, 'academic_year_id' => $year->id]);

    $teacher = createGovUser('teacher', 'rep');
    $teacherProfile = createGovStaff($teacher);
    $class1->update(['class_teacher_id' => $teacher->id]);
    $teacher->resolvedPermissions()->update([
        'can_view_attendance_reports' => true,
        'can_view_staff_attendance_reports' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    // Student report permission allows own class monthly + student daily summary, but blocks class 2 and staff monthly
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class1->id}")
        ->assertOk();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class2->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/staff/monthly")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily")
        ->assertOk()
        ->assertDontSee('Staff Attendance Overview')
        ->assertDontSee('Staff Monthly');

    // Accountant defaults: can view staff monthly & daily staff overview, NOT student monthly
    $accountant = createGovUser('accountant', 'payroll');
    createGovStaff($accountant, 'non_teaching');

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/attendance/reports/staff/monthly")
        ->assertOk()
        ->assertSee($teacherProfile->full_name);

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly")
        ->assertForbidden();

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily")
        ->assertOk()
        ->assertSee('Staff Attendance Overview')
        ->assertDontSee('Class-wise Student Summary');

    $admin = createGovUser('school_admin', 'boss');

    // Self-service My Attendance works for any staff showing only their own records
    $otherProfile = createGovStaff(createGovUser('teacher', 'colleague'));
    StaffAttendance::create([
        'staff_profile_id' => $teacherProfile->id,
        'date' => now()->toDateString(),
        'status' => 'present',
        'remarks' => 'On duty personal note',
        'marked_by' => $admin->id,
    ]);
    StaffAttendance::create([
        'staff_profile_id' => $otherProfile->id,
        'date' => now()->toDateString(),
        'status' => 'absent',
        'remarks' => 'Colleague private note',
        'marked_by' => $admin->id,
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/my-attendance")
        ->assertOk()
        ->assertSee('On duty personal note')
        ->assertDontSee('Colleague private note');
});

test('staff attendance marking protects self and admin accounts and enforces date lock', function () {
    $tenant = createGovTenant([], attendanceLockDays: 1);
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'principal');
    $adminProfile = createGovStaff($admin, 'administrative');

    $hrStaff = createGovUser('receptionist', 'hr');
    $hrProfile = createGovStaff($hrStaff, 'non_teaching');
    $hrStaff->resolvedPermissions()->update(['can_mark_staff_attendance' => true]);
    $hrStaff->unsetRelation('staffPermission');
    $hrStaff->refresh();

    $peerUser = createGovUser('teacher', 'peer');
    $peerProfile = createGovStaff($peerUser, 'teaching');

    // UI hides both self and school_admin from non-admin staff attendance form rows
    $this->actingAs($hrStaff, 'tenant')
        ->get("http://{$domain}/attendance/staff")
        ->assertOk()
        ->assertSee("attendance[{$peerProfile->id}]")
        ->assertDontSee("attendance[{$hrProfile->id}]")
        ->assertDontSee("attendance[{$adminProfile->id}]");

    $today = now()->toDateString();

    // Direct POST trying to modify self or admin is 403
    $this->actingAs($hrStaff, 'tenant')
        ->post("http://{$domain}/attendance/staff", [
            'date' => $today,
            'attendance' => [$hrProfile->id => ['status' => 'present']],
        ])
        ->assertForbidden();

    $this->actingAs($hrStaff, 'tenant')
        ->post("http://{$domain}/attendance/staff", [
            'date' => $today,
            'attendance' => [$adminProfile->id => ['status' => 'absent']],
        ])
        ->assertForbidden();

    // Locked date blocked for non-admin, today allowed for peer
    $this->actingAs($hrStaff, 'tenant')
        ->post("http://{$domain}/attendance/staff", [
            'date' => now()->subDays(4)->toDateString(),
            'attendance' => [$peerProfile->id => ['status' => 'present']],
        ])
        ->assertForbidden();

    $this->actingAs($hrStaff, 'tenant')
        ->post("http://{$domain}/attendance/staff", [
            'date' => $today,
            'attendance' => [$peerProfile->id => ['status' => 'present']],
        ])
        ->assertRedirect();

    expect(StaffAttendance::where('staff_profile_id', $peerProfile->id)->whereDate('date', $today)->value('status'))
        ->toBe('present');
});

test('marks entry, exam marks export, and report cards scope to assigned classes/subjects and lock on published exams', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class8 = SchoolClass::create(['name' => 'Class 8', 'order' => 1, 'academic_year_id' => $year->id]);
    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 2, 'academic_year_id' => $year->id]);

    $teacher = createGovUser('teacher', 'math');
    $teacherProfile = createGovStaff($teacher);

    $otherTeacher = createGovUser('teacher', 'eng');
    $otherProfile = createGovStaff($otherTeacher);

    ClassSubject::create(['class_id' => $class8->id, 'subject_name' => 'Mathematics', 'teacher_id' => $teacherProfile->id, 'is_active' => true]);
    ClassSubject::create(['class_id' => $class8->id, 'subject_name' => 'English', 'teacher_id' => $otherProfile->id, 'is_active' => true]);

    $stu8 = createGovStudent($year, $class8, null, 'Neha', 'Sharma');
    $stu9 = createGovStudent($year, $class9, null, 'Rohan', 'Das');

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Half Yearly 2026',
        'exam_type' => 'half_yearly',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(5)->toDateString(),
        'is_published' => false,
    ]);

    $math8 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class8->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);
    $eng8 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class8->id, 'subject_name' => 'English', 'max_marks' => 100, 'pass_marks' => 33]);
    $math9 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class9->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);

    // Blocked from Class 9 and from English in Class 8
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}&class_id={$class9->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}&class_id={$class8->id}&subject_id={$eng8->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $eng8->id,
            'marks' => [$stu8->id => ['marks_obtained' => 88]],
        ])
        ->assertForbidden();

    // Allowed for assigned Class 8 Mathematics while exam is unpublished
    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $math8->id,
            'marks' => [$stu8->id => ['marks_obtained' => 91]],
        ])
        ->assertRedirect();

    expect((float) StudentMark::where('exam_subject_id', $math8->id)->where('student_profile_id', $stu8->id)->value('marks_obtained'))
        ->toBe(91.0);

    // Report card class/student routes are restricted to Class Teacher (subject-only teachers get 403)
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam->id}&class_id={$class8->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards/{$stu8->id}/print?exam_id={$exam->id}")
        ->assertForbidden();

    $classTeacher8 = createGovUser('teacher', 'ct8');
    createGovStaff($classTeacher8);
    $class8->update(['class_teacher_id' => $classTeacher8->id]);

    $this->actingAs($classTeacher8, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam->id}&class_id={$class8->id}")
        ->assertOk()
        ->assertSee('Neha Sharma');

    $this->actingAs($classTeacher8, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam->id}&class_id={$class9->id}")
        ->assertForbidden();

    $this->actingAs($classTeacher8, 'tenant')
        ->get("http://{$domain}/results/report-cards/{$stu9->id}/print?exam_id={$exam->id}")
        ->assertForbidden();

    // Exam export blocks unassigned class_id and unassigned subject_id
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/exams/{$exam->id}/export-marks?class_id={$class9->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/exams/{$exam->id}/export-marks?class_id={$class8->id}&subject_id={$eng8->id}")
        ->assertForbidden();

    Excel::fake();
    Auth::guard('tenant')->login($teacher);
    $res = app(ExamController::class)->exportMarks(Request::create("/results/exams/{$exam->id}/export-marks?class_id={$class8->id}", 'GET', ['class_id' => $class8->id]), $exam);
    expect($res->getStatusCode())->toBe(200);

    // Publishing the exam locks further marks edits (even UI displays lock notice)
    $exam->update(['is_published' => true]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}&class_id={$class8->id}&subject_id={$math8->id}")
        ->assertOk()
        ->assertSee('Published Exam Lock');

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $math8->id,
            'marks' => [$stu8->id => ['marks_obtained' => 50]],
        ])
        ->assertSessionHasErrors('error');

    expect((float) StudentMark::where('exam_subject_id', $math8->id)->where('student_profile_id', $stu8->id)->value('marks_obtained'))
        ->toBe(91.0);
});

test('mixed class-teacher and subject-teacher section roles enforce per-subject section scoping on marks', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class8 = SchoolClass::create(['name' => 'Class 8', 'order' => 1, 'academic_year_id' => $year->id]);

    $teacher = createGovUser('teacher', 'mixedteacher');
    createGovStaff($teacher);
    $otherTeacher = createGovUser('teacher', 'otherteacher');
    createGovStaff($otherTeacher);

    $secA = Section::create(['class_id' => $class8->id, 'name' => 'A', 'class_teacher_id' => $teacher->id]);
    $secB = Section::create(['class_id' => $class8->id, 'name' => 'B', 'class_teacher_id' => $otherTeacher->id]);

    // Teacher is Class Teacher of 8A, and teaches Mathematics only in 8B
    SectionSubjectTeacher::create([
        'class_id' => $class8->id,
        'section_id' => $secB->id,
        'user_id' => $teacher->id,
        'subject_name' => 'Mathematics',
    ]);

    $stu8A = createGovStudent($year, $class8, $secA, 'Aarav', 'Verma');
    $stu8B = createGovStudent($year, $class8, $secB, 'Priya', 'Nair');

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Unit Test 1',
        'exam_type' => 'unit_test',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'is_published' => false,
    ]);

    $eng8 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class8->id, 'subject_name' => 'English', 'max_marks' => 100, 'pass_marks' => 33]);
    $math8 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class8->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);

    // Without section filter on English: sees 8A (class teacher) and does NOT see 8B
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}&class_id={$class8->id}&subject_id={$eng8->id}")
        ->assertOk()
        ->assertSee('Aarav Verma')
        ->assertDontSee('Priya Nair');

    // Explicit filter on 8B + English is forbidden
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}&class_id={$class8->id}&section_id={$secB->id}&subject_id={$eng8->id}")
        ->assertForbidden();

    // Submitting 8B student marks under English is forbidden
    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $eng8->id,
            'marks' => [$stu8B->id => ['marks_obtained' => 75]],
        ])
        ->assertForbidden();

    // Submitting 8A student marks under English is allowed (Class Teacher of 8A)
    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $eng8->id,
            'marks' => [$stu8A->id => ['marks_obtained' => 84]],
        ])
        ->assertRedirect();

    expect((float) StudentMark::where('exam_subject_id', $eng8->id)->where('student_profile_id', $stu8A->id)->value('marks_obtained'))
        ->toBe(84.0);

    // Submitting Mathematics marks for both 8A (Class Teacher) and 8B (Math teacher) is allowed
    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $math8->id,
            'marks' => [
                $stu8A->id => ['marks_obtained' => 90],
                $stu8B->id => ['marks_obtained' => 86],
            ],
        ])
        ->assertRedirect();

    expect((float) StudentMark::where('exam_subject_id', $math8->id)->where('student_profile_id', $stu8B->id)->value('marks_obtained'))
        ->toBe(86.0);
});

test('switching exam, class, or section with stale child query params in marks, report cards, attendance, and students clears child filters without 403', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class8 = SchoolClass::create(['name' => 'Class 8', 'order' => 1, 'academic_year_id' => $year->id]);
    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 2, 'academic_year_id' => $year->id]);

    $teacher = createGovUser('teacher', 'switcher');
    $teacherProfile = createGovStaff($teacher);
    $otherTeacher = createGovUser('teacher', 'peer');
    $otherProfile = createGovStaff($otherTeacher);

    $teacher->resolvedPermissions()->update([
        'can_view_students' => true,
        'can_view_report_cards' => true,
        'can_view_attendance_reports' => true,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $sec8A = Section::create(['class_id' => $class8->id, 'name' => 'A']);
    $sec9A = Section::create(['class_id' => $class9->id, 'name' => 'A']);
    $sec9B = Section::create(['class_id' => $class9->id, 'name' => 'B', 'class_teacher_id' => $otherTeacher->id]);

    // Teacher teaches Math in 8A and Science in 9A (NOT assigned to 9B or English in 9A)
    SectionSubjectTeacher::create(['class_id' => $class8->id, 'section_id' => $sec8A->id, 'user_id' => $teacher->id, 'subject_name' => 'Mathematics']);
    SectionSubjectTeacher::create(['class_id' => $class9->id, 'section_id' => $sec9A->id, 'user_id' => $teacher->id, 'subject_name' => 'Science']);
    SectionSubjectTeacher::create(['class_id' => $class9->id, 'section_id' => $sec9A->id, 'user_id' => $otherTeacher->id, 'subject_name' => 'English']);

    $exam1 = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Term 1',
        'exam_type' => 'half_yearly',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(3)->toDateString(),
        'is_published' => false,
    ]);
    $exam2 = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Term 2',
        'exam_type' => 'annual',
        'start_date' => now()->addMonth()->toDateString(),
        'end_date' => now()->addMonth()->addDays(3)->toDateString(),
        'is_published' => false,
    ]);

    $math8 = ExamSubject::create(['exam_id' => $exam1->id, 'class_id' => $class8->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);
    $sci9 = ExamSubject::create(['exam_id' => $exam1->id, 'class_id' => $class9->id, 'subject_name' => 'Science', 'max_marks' => 100, 'pass_marks' => 33]);
    $eng9 = ExamSubject::create(['exam_id' => $exam1->id, 'class_id' => $class9->id, 'subject_name' => 'English', 'max_marks' => 100, 'pass_marks' => 33]);
    ExamSubject::create(['exam_id' => $exam2->id, 'class_id' => $class8->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);

    $period8 = AttendancePeriod::create([
        'class_id' => $class8->id,
        'section_id' => $sec8A->id,
        'period_number' => 1,
        'subject_name' => 'Mathematics',
        'teacher_id' => $teacher->id,
        'is_active' => true,
    ]);

    // 1. Marks: changing class from 8 to 9 with stale section_id=8A & subject_id=math8 loads cleanly
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam1->id}&class_id={$class9->id}&section_id={$sec8A->id}&subject_id={$math8->id}")
        ->assertOk()
        ->assertSee('Science')
        ->assertDontSee('English')
        ->assertSee("submitMarksFilter('class')", false)
        ->assertSee("submitMarksFilter('exam')", false);

    // Marks: changing exam from exam1 to exam2 with stale subject_id from exam1 loads cleanly
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam2->id}&class_id={$class8->id}&subject_id={$math8->id}")
        ->assertOk()
        ->assertSee('Mathematics');

    // Marks: actual unauthorized requests (9B section or English in 9A) remain forbidden
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam1->id}&class_id={$class9->id}&section_id={$sec9B->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam1->id}&class_id={$class9->id}&subject_id={$eng9->id}")
        ->assertForbidden();

    // 2. Report cards (class teacher) & monthly attendance report: stale section_id=8A when viewing Class 9 loads cleanly, while 9B is 403
    $classTeacher = createGovUser('teacher', 'ctswitcher');
    createGovStaff($classTeacher);
    $classTeacher->resolvedPermissions()->update([
        'can_view_report_cards' => true,
        'can_view_attendance_reports' => true,
    ]);
    $classTeacher->unsetRelation('staffPermission');
    $classTeacher->refresh();
    $sec8A->update(['class_teacher_id' => $classTeacher->id]);
    $sec9A->update(['class_teacher_id' => $classTeacher->id]);

    $this->actingAs($classTeacher, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam1->id}&class_id={$class9->id}&section_id={$sec8A->id}")
        ->assertOk();

    $this->actingAs($classTeacher, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam1->id}&class_id={$class9->id}&section_id={$sec9B->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam1->id}&class_id={$class9->id}")
        ->assertForbidden();

    // 3. Student attendance: switching to Class 9 with stale section_id=8A & period_id=period8 loads cleanly
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/students?class_id={$class9->id}&section_id={$sec8A->id}&type=subject_wise&period_id={$period8->id}")
        ->assertOk();

    // 4. Monthly attendance report (class teacher) & students directory (subject teacher): stale section_id=8A when viewing Class 9 loads cleanly
    $this->actingAs($classTeacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class9->id}&section_id={$sec8A->id}")
        ->assertOk();

    $this->actingAs($classTeacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class9->id}&section_id={$sec9B->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students?class_id={$class9->id}&section_id={$sec8A->id}")
        ->assertOk();
});

test('staff sensitive HR info, parent scope, and fee waiver permission are strictly enforced', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'admin');
    $receptionist = createGovUser('receptionist', 'rec');

    $targetUser = createGovUser('teacher', 'sanjay');
    $targetProfile = createGovStaff($targetUser, 'teaching', [
        'salary' => 55000,
        'aadhaar_number' => '987654321098',
        'pan_number' => 'PQRST6789K',
        'emergency_contact_name' => 'Kiran Patel',
        'emergency_contact_phone' => '9988112233',
    ]);
    StaffDocument::create([
        'staff_profile_id' => $targetProfile->id,
        'document_type' => 'pan_card',
        'file_path' => 'staff/documents/sanjay-pan.pdf',
        'original_name' => 'sanjay-pan-secret.pdf',
        'is_verified' => true,
    ]);

    // 1. Receptionist with can_view_staff (without can_view_staff_sensitive_info) sees work info, NOT payroll/KYC/docs
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/staff/{$targetProfile->id}")
        ->assertOk()
        ->assertSee($targetProfile->full_name)
        ->assertDontSee('55,000')
        ->assertDontSee('PQRST6789K')
        ->assertDontSee('987654321098')
        ->assertDontSee('Kiran Patel')
        ->assertDontSee('sanjay-pan-secret.pdf');

    // Granting can_view_staff_sensitive_info exposes full HR details
    $receptionist->resolvedPermissions()->update(['can_view_staff_sensitive_info' => true]);
    $receptionist->unsetRelation('staffPermission');
    $receptionist->refresh();

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/staff/{$targetProfile->id}")
        ->assertOk()
        ->assertSee('PQRST6789K')
        ->assertSee('sanjay-pan-secret.pdf');

    // 2. Scoped teacher with can_view_parents only sees parents of their own students
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $classA = SchoolClass::create(['name' => 'Class 3', 'order' => 1, 'academic_year_id' => $year->id]);
    $classB = SchoolClass::create(['name' => 'Class 4', 'order' => 2, 'academic_year_id' => $year->id]);

    $teacher = createGovUser('teacher', 'pview');
    $classA->update(['class_teacher_id' => $teacher->id]);
    $teacher->resolvedPermissions()->update(['can_view_parents' => true, 'can_view_all_classes' => false]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $stuA = createGovStudent($year, $classA, null, 'Diya', 'Kapoor');
    $stuB = createGovStudent($year, $classB, null, 'Kunal', 'Rana');

    $parentUserA = createGovUser('parent', 'sunita');
    $parentA = ParentProfile::create(['user_id' => $parentUserA->id, 'first_name' => 'Sunita', 'last_name' => 'Kapoor', 'mobile' => '9111111111', 'is_active' => true]);
    $parentA->students()->attach($stuA->id, ['relationship' => 'mother']);

    $parentUserB = createGovUser('parent', 'rajesh');
    $parentB = ParentProfile::create(['user_id' => $parentUserB->id, 'first_name' => 'Rajesh', 'last_name' => 'Rana', 'mobile' => '9222222222', 'is_active' => true]);
    $parentB->students()->attach($stuB->id, ['relationship' => 'father']);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/parents")
        ->assertOk()
        ->assertSee('Sunita Kapoor')
        ->assertDontSee('Rajesh Rana');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/parents/{$parentB->id}")
        ->assertForbidden();

    // 3. Fee waive permission separation (can_collect_fees alone is NOT enough to waive demands)
    $accountant = createGovUser('accountant', 'cashier');
    $head = FeeHead::create(['name' => 'Tuition', 'code' => 'TUI-99', 'is_active' => true]);
    $demand = FeeDemand::create([
        'student_profile_id' => $stuA->id,
        'fee_head_id' => $head->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 2500,
        'amount_paid' => 0,
        'balance' => 2500,
        'status' => 'pending',
    ]);

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/fees/collections/ledger?student_id={$stuA->id}")
        ->assertOk()
        ->assertDontSee("waiveModal{$demand->id}");

    $this->actingAs($accountant, 'tenant')
        ->patch("http://{$domain}/fees/collections/demands/{$demand->id}/waive", [
            'waive_reason' => 'Unauthorized cashier waiver',
        ])
        ->assertForbidden();

    $accountant->resolvedPermissions()->update(['can_waive_fees' => true]);
    $accountant->unsetRelation('staffPermission');
    $accountant->refresh();

    $this->actingAs($accountant, 'tenant')
        ->patch("http://{$domain}/fees/collections/demands/{$demand->id}/waive", [
            'waive_reason' => 'Principal approved scholarship',
        ])
        ->assertRedirect();

    expect($demand->fresh()->status)->toBe('waived');

    // 4. School Settings persists attendance_lock_days cleanly
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/settings/school", [
            'school_name' => $tenant->school_name,
            'attendance_lock_days' => 0,
        ])
        ->assertRedirect();

    expect($tenant->fresh()->attendance_lock_days)->toBe(0);
});

test('subject teachers do not see non-class-teacher classes or 403 Mark links in daily and monthly attendance reports', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class1 = SchoolClass::create(['name' => 'Class 1', 'order' => 1, 'academic_year_id' => $year->id]);
    $sec1A = Section::create(['class_id' => $class1->id, 'name' => 'A', 'order' => 1]);
    $sec1B = Section::create(['class_id' => $class1->id, 'name' => 'B', 'order' => 2]);
    $class2 = SchoolClass::create(['name' => 'Class 2', 'order' => 2, 'academic_year_id' => $year->id]);

    $teacher = createGovUser('teacher', 'mathall');
    $teacherProfile = createGovStaff($teacher);
    $teacher->resolvedPermissions()->update([
        'can_mark_student_attendance' => true,
        'can_view_attendance_reports' => true,
        'can_view_all_classes' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    // Teacher is Class Teacher ONLY for Class 1 - Section A, but teaches Mathematics in Class 1 & Class 2
    $sec1A->update(['class_teacher_id' => $teacher->id]);
    ClassSubject::create(['class_id' => $class1->id, 'subject_name' => 'Mathematics', 'teacher_id' => $teacherProfile->id, 'is_active' => true]);
    ClassSubject::create(['class_id' => $class2->id, 'subject_name' => 'Mathematics', 'teacher_id' => $teacherProfile->id, 'is_active' => true]);
    SectionSubjectTeacher::create(['class_id' => $class1->id, 'section_id' => $sec1B->id, 'user_id' => $teacher->id, 'subject_name' => 'Mathematics']);

    $stu1A = createGovStudent($year, $class1, $sec1A, 'Riya', 'Sharma');
    $stu1B = createGovStudent($year, $class1, $sec1B, 'Karan', 'Mehta');
    $stu2 = createGovStudent($year, $class2, null, 'Sohan', 'Gupta');

    $today = now()->toDateString();

    // Daily summary: shows ONLY Class 1 (count = 1 student from 1A, NOT Class 2), and Mark URL includes section_id=sec1A
    $dailyMarkPath = route('tenant.attendance.students.index', [
        'class_id' => $class1->id,
        'section_id' => $sec1A->id,
        'date' => $today,
    ], absolute: false);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily?date={$today}")
        ->assertOk()
        ->assertSee('Class 1')
        ->assertDontSee('Class 2')
        ->assertSee($dailyMarkPath);

    // Following the Mark action link on Daily Summary succeeds (never 403)
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}{$dailyMarkPath}")
        ->assertOk()
        ->assertSee('Riya Sharma')
        ->assertDontSee('Karan Mehta');

    // Monthly report: dropdown shows only Class 1; Class 1 report shows only Sec 1A student; Class 2 & Sec 1B are 403
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly")
        ->assertOk()
        ->assertSee('Class 1')
        ->assertDontSee('Class 2');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class1->id}")
        ->assertOk()
        ->assertSee('Riya Sharma')
        ->assertDontSee('Karan Mehta')
        ->assertDontSee('Sohan Gupta');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class2->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class1->id}&section_id={$sec1B->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily/export?date={$today}&class_id={$class2->id}")
        ->assertForbidden();

    // Pure subject-only teacher (not class teacher anywhere) sees no class rows / Mark links on Daily Summary
    $subjectOnly = createGovUser('teacher', 'subonly');
    $subjectOnlyProfile = createGovStaff($subjectOnly);
    $subjectOnly->resolvedPermissions()->update([
        'can_mark_student_attendance' => true,
        'can_view_attendance_reports' => true,
        'can_view_all_classes' => false,
    ]);
    $subjectOnly->unsetRelation('staffPermission');
    $subjectOnly->refresh();
    ClassSubject::create(['class_id' => $class2->id, 'subject_name' => 'Science', 'teacher_id' => $subjectOnlyProfile->id, 'is_active' => true]);

    $this->actingAs($subjectOnly, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily?date={$today}")
        ->assertOk()
        ->assertSee('No classes found.')
        ->assertDontSee('Class 2');

    $this->actingAs($subjectOnly, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class2->id}")
        ->assertForbidden();

    // Enabling can_view_all_classes unlocks all classes on daily & monthly reports
    $teacher->resolvedPermissions()->update(['can_view_all_classes' => true]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily?date={$today}")
        ->assertOk()
        ->assertSee('Class 1')
        ->assertSee('Class 2');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly?class_id={$class2->id}")
        ->assertOk()
        ->assertSee('Sohan Gupta');
});

test('exam subjects, timetable views, and sectionless class teacher leaves enforce staff scoping', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $classA = SchoolClass::create(['name' => 'Class 4', 'order' => 1, 'academic_year_id' => $year->id, 'has_sections' => false]);
    $classB = SchoolClass::create(['name' => 'Class 5', 'order' => 2, 'academic_year_id' => $year->id, 'has_sections' => false]);

    $teacher = createGovUser('teacher', 'ct4');
    $teacherProfile = createGovStaff($teacher);
    $otherTeacher = createGovUser('teacher', 'ct5');
    $otherProfile = createGovStaff($otherTeacher);

    $classA->update(['class_teacher_id' => $teacher->id]);
    $classB->update(['class_teacher_id' => $otherTeacher->id]);

    $teacher->resolvedPermissions()->update([
        'can_view_exams' => true,
        'can_manage_exams' => false,
        'can_view_timetable' => true,
        'can_manage_timetable' => false,
        'can_approve_student_leave' => true,
        'can_view_all_classes' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    // 1. Exam subjects scopes class list & blocks unassigned class
    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Unit Test 2',
        'exam_type' => 'unit_test',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'is_published' => false,
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/exams/{$exam->id}/subjects")
        ->assertOk()
        ->assertSee('Class 4')
        ->assertDontSee('Class 5');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/exams/{$exam->id}/subjects?class_id={$classB->id}")
        ->assertForbidden();

    // 2. Teacher timetable without manage/coordinator access blocks viewing other teachers & printing unassigned classes
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/teacher?teacher_id={$otherProfile->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/teacher")
        ->assertOk()
        ->assertSee($teacherProfile->full_name)
        ->assertDontSee($otherProfile->full_name);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/print?class_id={$classA->id}")
        ->assertOk();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/print?class_id={$classB->id}")
        ->assertForbidden();

    // 3. Class teacher of a sectionless class (has_sections = false) sees and approves student leaves
    $stu4 = createGovStudent($year, $classA, null, 'Ananya', 'Verma');
    $stu5 = createGovStudent($year, $classB, null, 'Mohit', 'Jain');

    $leaveType = LeaveType::create([
        'name' => 'Sick Leave',
        'max_days_per_year' => 10,
        'requires_document' => false,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $leave4 = LeaveApplication::create([
        'applicant_type' => 'student',
        'applicant_id' => $stu4->id,
        'user_id' => $stu4->user_id,
        'leave_type_id' => $leaveType->id,
        'from_date' => now()->toDateString(),
        'to_date' => now()->toDateString(),
        'total_days' => 1,
        'reason' => 'Fever',
        'status' => 'pending',
    ]);

    $leave5 = LeaveApplication::create([
        'applicant_type' => 'student',
        'applicant_id' => $stu5->id,
        'user_id' => $stu5->user_id,
        'leave_type_id' => $leaveType->id,
        'from_date' => now()->toDateString(),
        'to_date' => now()->toDateString(),
        'total_days' => 1,
        'reason' => 'Travel',
        'status' => 'pending',
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/leave")
        ->assertOk()
        ->assertSee('Ananya Verma')
        ->assertDontSee('Mohit Jain');

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/leave/{$leave5->id}/approve")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/leave/{$leave4->id}/approve")
        ->assertRedirect();

    expect($leave4->fresh()->status)->toBe('approved');
});

test('report cards, marks dropdown, marks export, and profile tabs enforce strict teacher scoping', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class6 = SchoolClass::create(['name' => 'Class 6', 'order' => 1, 'academic_year_id' => $year->id]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A', 'order' => 1]);
    $sec6B = Section::create(['class_id' => $class6->id, 'name' => 'B', 'order' => 2]);
    $class7 = SchoolClass::create(['name' => 'Class 7', 'order' => 2, 'academic_year_id' => $year->id]);
    $sec7A = Section::create(['class_id' => $class7->id, 'name' => 'A', 'order' => 1]);

    // Teacher is Class Teacher ONLY of 6-A, and teaches English in 6-B and 7-A (and Math overridden to otherTeacher in 6-B)
    $teacher = createGovUser('teacher', 'engscope');
    $teacherProfile = createGovStaff($teacher);
    $otherTeacher = createGovUser('teacher', 'math6b');
    $otherProfile = createGovStaff($otherTeacher);

    $sec6A->update(['class_teacher_id' => $teacher->id]);
    $sec6B->update(['class_teacher_id' => $otherTeacher->id]);

    ClassSubject::create(['class_id' => $class6->id, 'subject_name' => 'Mathematics', 'teacher_id' => $teacherProfile->id, 'is_active' => true]);
    SectionSubjectTeacher::create(['class_id' => $class6->id, 'section_id' => $sec6A->id, 'user_id' => $teacher->id, 'subject_name' => 'Mathematics']);
    SectionSubjectTeacher::create(['class_id' => $class6->id, 'section_id' => $sec6B->id, 'user_id' => $otherTeacher->id, 'subject_name' => 'Mathematics']);

    SectionSubjectTeacher::create(['class_id' => $class6->id, 'section_id' => $sec6B->id, 'user_id' => $teacher->id, 'subject_name' => 'English']);
    SectionSubjectTeacher::create(['class_id' => $class7->id, 'section_id' => $sec7A->id, 'user_id' => $teacher->id, 'subject_name' => 'English']);

    $stu6A = createGovStudent($year, $class6, $sec6A, 'Aarav', 'Joshi');
    $stu6B = createGovStudent($year, $class6, $sec6B, 'Diya', 'Kapoor');
    $stu7A = createGovStudent($year, $class7, $sec7A, 'Kabir', 'Mehta');

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Mid Term',
        'exam_type' => 'half_yearly',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'is_published' => false,
    ]);

    $math6 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class6->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);
    $eng6 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class6->id, 'subject_name' => 'English', 'max_marks' => 100, 'pass_marks' => 33]);
    $math7 = ExamSubject::create(['exam_id' => $exam->id, 'class_id' => $class7->id, 'subject_name' => 'Mathematics', 'max_marks' => 100, 'pass_marks' => 33]);

    // 1. Report cards: sees only Class 6 (6-A), NOT Class 7 and NOT 6-B
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards")
        ->assertOk()
        ->assertSee('Class 6')
        ->assertDontSee('Class 7');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam->id}&class_id={$class6->id}")
        ->assertOk()
        ->assertSee('Aarav Joshi')
        ->assertDontSee('Diya Kapoor');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards?exam_id={$exam->id}&class_id={$class7->id}")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/report-cards/{$stu6B->id}/print?exam_id={$exam->id}")
        ->assertForbidden();

    // 2. Marks dropdown: for this exam, Class 7 only has Mathematics (not English), so Class 7 is omitted from the Class dropdown
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}")
        ->assertOk()
        ->assertSee('Class 6')
        ->assertDontSee('Class 7');

    // SectionSubjectTeacher override: teacher cannot enter Math marks in 6-B even though ClassSubject.teacher_id points to teacher
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/marks?exam_id={$exam->id}&class_id={$class6->id}&subject_id={$math6->id}")
        ->assertOk()
        ->assertSee('Aarav Joshi')
        ->assertDontSee('Diya Kapoor');

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/results/marks", [
            'exam_id' => $exam->id,
            'exam_subject_id' => $math6->id,
            'marks' => [$stu6B->id => ['marks_obtained' => 70]],
        ])
        ->assertForbidden();

    // 3. ExamMarksExport restricts rows strictly to teacher's allowed subjects/sections
    StudentMark::create(['exam_id' => $exam->id, 'exam_subject_id' => $math6->id, 'student_profile_id' => $stu6A->id, 'marks_obtained' => 88]);
    StudentMark::create(['exam_id' => $exam->id, 'exam_subject_id' => $math6->id, 'student_profile_id' => $stu6B->id, 'marks_obtained' => 77]);
    StudentMark::create(['exam_id' => $exam->id, 'exam_subject_id' => $eng6->id, 'student_profile_id' => $stu6B->id, 'marks_obtained' => 92]);
    StudentMark::create(['exam_id' => $exam->id, 'exam_subject_id' => $math7->id, 'student_profile_id' => $stu7A->id, 'marks_obtained' => 65]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/exams/{$exam->id}/export-marks?class_id={$class7->id}&subject_id={$math7->id}")
        ->assertForbidden();

    Excel::fake();
    Auth::guard('tenant')->login($teacher);
    app(ExamController::class)->exportMarks(Request::create("/results/exams/{$exam->id}/export-marks", 'GET'), $exam);

    Excel::assertDownloaded('marks_mid_term_'.now()->format('Ymd').'.xlsx', function ($export) use ($stu6A, $stu6B, $math6, $eng6) {
        $rows = $export->query()->get();
        $pairs = $rows->map(fn ($r) => $r->student_profile_id.':'.$r->exam_subject_id)->sort()->values()->all();

        return $pairs === collect([
            $stu6A->id.':'.$math6->id,
            $stu6B->id.':'.$eng6->id,
        ])->sort()->values()->all();
    });

    // 4. Student profile hides class-teacher-only attendance/report-card action links for subject-taught student 7-A
    $teacher->resolvedPermissions()->update([
        'can_view_students' => true,
        'can_view_parents' => true,
        'can_view_attendance_reports' => true,
        'can_mark_student_attendance' => true,
        'can_view_report_cards' => true,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students/{$stu7A->id}")
        ->assertOk()
        ->assertSee('Kabir Mehta')
        ->assertDontSee('Mark Attendance')
        ->assertDontSee('Monthly Report')
        ->assertDontSee('Class Results');

    // 5. Parent profile with children in accessible (7-A) and inaccessible (unassigned Class 8) classes hides inaccessible child's profile link
    $class8 = SchoolClass::create(['name' => 'Class 8', 'order' => 3, 'academic_year_id' => $year->id]);
    $stu8 = createGovStudent($year, $class8, null, 'Rohan', 'Verma');

    $parentUser = createGovUser('parent', 'multi');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Mahesh',
        'last_name' => 'Mehta',
        'mobile' => '9123456780',
        'is_active' => true,
    ]);
    $parent->students()->attach($stu7A->id, ['relationship' => 'father']);
    $parent->students()->attach($stu8->id, ['relationship' => 'father']);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/parents/{$parent->id}")
        ->assertOk()
        ->assertSee(route('tenant.students.show', $stu7A))
        ->assertDontSee(route('tenant.students.show', $stu8));
});

test('non-teacher staff respect limited class access and student/parent contact info is masked to last 4 digits unless permitted', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'admin');
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class1 = SchoolClass::create(['name' => 'Class 1', 'order' => 1, 'academic_year_id' => $year->id]);
    $class2 = SchoolClass::create(['name' => 'Class 2', 'order' => 2, 'academic_year_id' => $year->id]);

    $stu1 = createGovStudent($year, $class1, null, 'Ananya', 'Sharma');
    $stu1->update([
        'gender' => 'female',
        'phone' => '9876543210',
        'whatsapp' => '9876543211',
        'email' => 'ananya.sharma@student.test',
        'aadhaar_number' => '123456789012',
        'jan_aadhaar_number' => '9988776655',
    ]);
    StudentFamilyDetail::create([
        'student_profile_id' => $stu1->id,
        'father_name' => 'Rajeev Sharma',
        'father_mobile' => '9811223344',
        'mother_name' => 'Kavita Sharma',
        'mother_mobile' => '9822334455',
        'guardian_name' => 'Suresh Sharma',
        'guardian_mobile' => '9833445566',
    ]);
    StudentAddress::create([
        'student_profile_id' => $stu1->id,
        'perm_house_no' => '42-B',
        'perm_street' => 'Rose Garden Lane',
        'perm_village_city' => 'Jaipur',
        'perm_district' => 'Jaipur',
        'perm_state' => 'Rajasthan',
        'perm_pincode' => '302001',
        'same_as_permanent' => true,
    ]);

    $stu2 = createGovStudent($year, $class2, null, 'Priya', 'Verma');
    $stu2->update(['gender' => 'female', 'phone' => '9111222333']);

    $parentUser1 = createGovUser('parent', 'rajeev');
    $parent1 = ParentProfile::create([
        'user_id' => $parentUser1->id,
        'first_name' => 'Rajeev',
        'last_name' => 'Sharma',
        'mobile' => '9811223344',
        'is_active' => true,
    ]);
    $parent1->students()->attach($stu1->id, ['relationship' => 'father']);

    $parentUser2 = createGovUser('parent', 'vijay');
    $parent2 = ParentProfile::create([
        'user_id' => $parentUser2->id,
        'first_name' => 'Vijay',
        'last_name' => 'Verma',
        'mobile' => '9111222333',
        'is_active' => true,
    ]);
    $parent2->students()->attach($stu2->id, ['relationship' => 'father']);

    // 1. Receptionist by default has can_view_all_classes = false and can_view_student_contact_info = false
    $receptionist = createGovUser('receptionist', 'desk');
    expect($receptionist->hasPermission('can_view_all_classes'))->toBeFalse()
        ->and($receptionist->hasPermission('can_view_student_contact_info'))->toBeFalse();

    // Without assigned classes, receptionist sees 0 students & 0 parents
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertDontSee('Ananya Sharma')
        ->assertDontSee('Priya Verma');

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/students/{$stu1->id}")
        ->assertForbidden();

    // 2. School Admin assigns ONLY Class 1 to the receptionist via Staff Permissions UI
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/staff-permissions/{$receptionist->id}", [
            'can_view_students' => '1',
            'can_view_parents' => '1',
            'can_view_fee_reports' => '1',
            'can_view_all_classes' => '0',
            'can_view_student_contact_info' => '0',
            'allowed_class_ids' => [$class1->id],
        ])
        ->assertRedirect();

    $receptionist->unsetRelation('staffPermission');
    $receptionist->refresh();

    // Sees Class 1 student & parent ONLY, blocked from Class 2
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertSee('Ananya Sharma')
        ->assertSee('XXXXXX3210')
        ->assertDontSee('9876543210')
        ->assertDontSee('Priya Verma');

    // DataTables JSON also masks mobile number
    $dtResp = $this->actingAs($receptionist, 'tenant')
        ->getJson("http://{$domain}/students?draw=1&start=0&length=10");
    $dtResp->assertOk()
        ->assertJson([
            'recordsTotal' => 1,
            'recordsFiltered' => 1,
        ]);
    expect($dtResp->json('data.0.mobile'))->toBe('XXXXXX3210');

    // Cannot enumerate full mobile number via search when contact info is masked
    $enumSearch = $this->actingAs($receptionist, 'tenant')
        ->getJson("http://{$domain}/students?draw=2&start=0&length=10&filter_search=9876543210");
    $enumSearch->assertOk()
        ->assertJson(['recordsFiltered' => 0]);

    // Blocked from Class 2 student & parent
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/students/{$stu2->id}")
        ->assertForbidden();
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/parents/{$parent2->id}")
        ->assertForbidden();

    // Student profile masks all numbers, removes tel:/wa.me links, and hides address
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/students/{$stu1->id}")
        ->assertOk()
        ->assertSee('XXXXXX3210')
        ->assertSee('XXXXXX3211')
        ->assertSee('XXXXXX3344')
        ->assertSee('XXXXXX4455')
        ->assertSee('XXXXXX5566')
        ->assertSee('XXXXXX6655')
        ->assertSee('an***@student.test')
        ->assertDontSee('9876543210')
        ->assertDontSee('tel:9876543210')
        ->assertDontSee('wa.me/9876543211')
        ->assertDontSee('9811223344')
        ->assertDontSee('9822334455')
        ->assertDontSee('9833445566')
        ->assertDontSee('9988776655')
        ->assertDontSee('Rose Garden Lane');

    // Parent index & show mask mobile/email and omit Login Details modal for view-only staff
    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/parents")
        ->assertOk()
        ->assertSee('Rajeev Sharma')
        ->assertSee('XXXXXX3344')
        ->assertDontSee('9811223344')
        ->assertDontSee('Vijay Verma');

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/parents?search=9811223344")
        ->assertOk()
        ->assertDontSee('Rajeev Sharma');

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/parents/{$parent1->id}")
        ->assertOk()
        ->assertSee('XXXXXX3344')
        ->assertDontSee('9811223344')
        ->assertDontSee('loginCredentialsModal');

    // Fee receipt also masks father_mobile for staff without contact permission, while parent sees full number
    $collection = FeeCollection::create([
        'receipt_number' => 'RCP-MASK-01',
        'student_profile_id' => $stu1->id,
        'collected_by' => $admin->id,
        'payment_mode' => 'cash',
        'total_amount' => 1000,
        'collection_date' => now()->toDateString(),
    ]);

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/fees/collections/receipt/{$collection->id}")
        ->assertOk()
        ->assertSee('XXXXXX3344')
        ->assertDontSee('9811223344');

    $this->actingAs($parentUser1, 'tenant')
        ->get("http://{$domain}/parent-portal/fees/{$stu1->id}/receipt/{$collection->id}")
        ->assertOk()
        ->assertSee('9811223344');

    // Export masks contacts & Aadhaar and writes an ActivityLog entry
    Excel::fake();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($receptionist);
    app(StudentController::class)->export(Request::create('/students/export', 'GET'));

    Excel::assertDownloaded('students-'.now()->format('Y-m-d').'.xlsx', function ($export) {
        $rows = $export->query()->get();
        if ($rows->count() !== 1) {
            return false;
        }
        $mapped = $export->map($rows->first());

        return $mapped[10] === 'XXXXXX3210'
            && $mapped[11] === 'an***@student.test'
            && $mapped[18] === 'XXXXXX3344'
            && $mapped[20] === 'XXXXXX4455'
            && $mapped[21] === 'XXXX XXXX 9012';
    });

    expect(ActivityLog::where('action', 'student.exported')->exists())->toBeTrue();

    // 3. Granting can_view_student_contact_info unlocks full contact info & phone search
    $receptionist->resolvedPermissions()->update(['can_view_student_contact_info' => true]);
    $receptionist->unsetRelation('staffPermission');
    $receptionist->refresh();

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/students/{$stu1->id}")
        ->assertOk()
        ->assertSee('9876543210')
        ->assertSee('9811223344')
        ->assertSee('Rose Garden Lane');

    $unmaskedSearch = $this->actingAs($receptionist, 'tenant')
        ->getJson("http://{$domain}/students?draw=3&start=0&length=10&filter_search=9876543210");
    $unmaskedSearch->assertOk()
        ->assertJson(['recordsFiltered' => 1]);
    expect($unmaskedSearch->json('data.0.mobile'))->toBe('9876543210');

    // School Admin always sees full contact info and all classes
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertSee('Ananya Sharma')
        ->assertSee('Priya Verma')
        ->assertSee('9876543210');

    // 4. Teacher who teaches a subject across multiple classes (e.g. PE) is strictly limited
    //    to allowed_class_ids in the student directory when allowed_class_ids is configured
    $peTeacher = createGovUser('teacher', 'pe');
    $peProfile = createGovStaff($peTeacher);
    ClassSubject::create(['class_id' => $class1->id, 'subject_name' => 'Physical Education', 'teacher_id' => $peProfile->id, 'is_active' => true]);
    ClassSubject::create(['class_id' => $class2->id, 'subject_name' => 'Physical Education', 'teacher_id' => $peProfile->id, 'is_active' => true]);

    $peTeacher->resolvedPermissions()->update([
        'can_view_students' => true,
        'can_view_all_classes' => false,
        'allowed_class_ids' => [$class2->id],
    ]);
    $peTeacher->unsetRelation('staffPermission');
    $peTeacher->refresh();

    $this->actingAs($peTeacher, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertSee('Priya Verma')
        ->assertDontSee('Ananya Sharma');

    $this->actingAs($peTeacher, 'tenant')
        ->get("http://{$domain}/students/{$stu1->id}")
        ->assertForbidden();
});

test('staff profile and teacher timetable render identical entries and flag clashes when multiple classes occupy one slot', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'admin');
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class8 = SchoolClass::create(['name' => 'Class 8', 'order' => 1, 'academic_year_id' => $year->id]);
    $sec8B = Section::create(['class_id' => $class8->id, 'name' => 'B', 'order' => 1]);
    $class10 = SchoolClass::create(['name' => 'Class 10', 'order' => 2, 'academic_year_id' => $year->id]);
    $sec10B = Section::create(['class_id' => $class10->id, 'name' => 'B', 'order' => 1]);

    $teacher = createGovUser('teacher', 'balwinder');
    $staff = createGovStaff($teacher);

    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class8->id,
        'section_id' => $sec8B->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 5,
        'period_number' => 1,
        'subject_name' => 'Physical Education',
        'room_number' => 'Room 82',
    ]);
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class10->id,
        'section_id' => $sec10B->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 5,
        'period_number' => 1,
        'subject_name' => 'Physical Education',
        'room_number' => 'Room 102',
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staff->id}")
        ->assertOk()
        ->assertSee('Clash (2)')
        ->assertSee('Class 8 - B')
        ->assertSee('Rm Room 82')
        ->assertSee('Class 10 - B')
        ->assertSee('Rm Room 102');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/timetable/teacher?teacher_id={$staff->id}")
        ->assertOk()
        ->assertSee('Schedule conflict detected')
        ->assertSee('Clash (2)')
        ->assertSee('Class 8')
        ->assertSee('Room: Room 82')
        ->assertSee('Class 10')
        ->assertSee('Room: Room 102');
});

test('subject assignments stay synchronized across staff edit, staff show, subjects assign, and access scope', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'admin');
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 1, 'academic_year_id' => $year->id, 'has_sections' => true]);
    $sec9A = Section::create(['class_id' => $class9->id, 'name' => 'A', 'order' => 1]);
    $sec9B = Section::create(['class_id' => $class9->id, 'name' => 'B', 'order' => 2]);

    $teacherA = createGovUser('teacher', 'teachera');
    $staffA = createGovStaff($teacherA);
    $teacherB = createGovUser('teacher', 'teacherb');
    $staffB = createGovStaff($teacherB);

    // 1. Seeded/legacy ClassSubject + SectionSubjectTeacher entries prefill on staff/{id}/edit
    $classSubject = ClassSubject::create([
        'class_id' => $class9->id,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
        'teacher_id' => $staffA->id,
        'periods_per_week' => 6,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    SectionSubjectTeacher::create([
        'class_id' => $class9->id,
        'section_id' => $sec9A->id,
        'user_id' => $teacherA->id,
        'subject_name' => 'Mathematics',
    ]);
    SectionSubjectTeacher::create([
        'class_id' => $class9->id,
        'section_id' => $sec9B->id,
        'user_id' => $teacherA->id,
        'subject_name' => 'Mathematics',
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staffA->id}/edit")
        ->assertOk()
        ->assertSee('data-selected="Mathematics"', false);

    // 2. Reassigning class-wide teacher via Subjects -> Assign (PUT /subjects/{id})
    //    clears stale SectionSubjectTeacher overrides and updates StaffSubjectAssignment + edit prefill
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/subjects/{$classSubject->id}", [
            'subject_name' => 'Mathematics',
            'subject_name_hi' => 'गणित',
            'periods_per_week' => 6,
            'is_active' => '1',
            'teacher_id' => $staffB->id,
        ])
        ->assertRedirect();

    expect($classSubject->fresh()->teacher_id)->toBe($staffB->id)
        ->and(SectionSubjectTeacher::where('class_id', $class9->id)->where('subject_name', 'Mathematics')->count())->toBe(0);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staffA->id}/edit")
        ->assertOk()
        ->assertDontSee('data-selected="Mathematics"', false);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staffB->id}/edit")
        ->assertOk()
        ->assertSee('data-selected="Mathematics"', false);

    // Teacher A no longer has teaching access to Class 9; Teacher B now does
    $scope = app(StaffAccessScope::class);
    expect($scope->teachesSubject($teacherA, $class9->id, $sec9A->id, 'Mathematics', $year->id))->toBeFalse()
        ->and($scope->teachesSubject($teacherB, $class9->id, $sec9A->id, 'Mathematics', $year->id))->toBeTrue();

    // 3. Updating assignments from Staff Edit (PUT /staff/{id}) syncs back to ClassSubject & SectionSubjectTeacher
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/staff/{$staffB->id}", [
            'first_name' => $staffB->first_name,
            'last_name' => $staffB->last_name,
            'gender' => $staffB->gender,
            'sync_assignments' => '1',
            'assignments' => [
                [
                    'class_id' => $class9->id,
                    'section_id' => $sec9A->id,
                    'subject_name' => 'Mathematics',
                    'subject_name_hi' => 'गणित',
                ],
            ],
        ])
        ->assertRedirect();

    expect($classSubject->fresh()->teacher_id)->toBeNull()
        ->and(SectionSubjectTeacher::where('class_id', $class9->id)->where('section_id', $sec9A->id)->where('user_id', $teacherB->id)->exists())->toBeTrue()
        ->and($scope->teachesSubject($teacherB, $class9->id, $sec9A->id, 'Mathematics', $year->id))->toBeTrue()
        ->and($scope->teachesSubject($teacherB, $class9->id, $sec9B->id, 'Mathematics', $year->id))->toBeFalse();
});

test('class timetable index shows teacher conflicts, falls back to class-wide slots, and blocks conflicting saves', function () {
    $tenant = createGovTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createGovUser('school_admin', 'admin');
    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class6 = SchoolClass::create(['name' => 'Class 6', 'order' => 1, 'academic_year_id' => $year->id, 'has_sections' => true]);
    $sec6B = Section::create(['class_id' => $class6->id, 'name' => 'B', 'order' => 1]);
    $class7 = SchoolClass::create(['name' => 'Class 7', 'order' => 2, 'academic_year_id' => $year->id, 'has_sections' => true]);
    $sec7A = Section::create(['class_id' => $class7->id, 'name' => 'A', 'order' => 1]);
    $sec7B = Section::create(['class_id' => $class7->id, 'name' => 'B', 'order' => 2]);

    // Class-wide period slot (section_id = null)
    TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class7->id,
        'section_id' => null,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '08:30',
        'end_time' => '09:15',
        'is_break' => false,
        'is_active' => true,
    ]);

    $teacher = createGovUser('teacher', 'clash');
    $staff = createGovStaff($teacher);

    // Same teacher booked in Class 6-B and Class 7-A & 7-B at Friday Period 1
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sec6B->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 5,
        'period_number' => 1,
        'subject_name' => 'Physical Education',
    ]);
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class7->id,
        'section_id' => $sec7A->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 5,
        'period_number' => 1,
        'subject_name' => 'Physical Education',
    ]);
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class7->id,
        'section_id' => $sec7B->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 5,
        'period_number' => 1,
        'subject_name' => 'Physical Education',
    ]);

    // Opening /timetable?class_id=class7 auto-selects section A, loads class-wide slots,
    // shows conflict details for Section A and reports additional conflict in Section B
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/timetable?class_id={$class7->id}")
        ->assertOk()
        ->assertSee('Teacher Timetable Conflicts Detected')
        ->assertSee('View Conflicts (1)')
        ->assertSee('1 additional conflict(s) exist in other sections of this class')
        ->assertSee('Clash: Class 6 - B +1');

    // Saving a new entry with an already-booked teacher returns 422 conflict
    $this->actingAs($admin, 'tenant')
        ->postJson("http://{$domain}/timetable/entries", [
            'academic_year_id' => $year->id,
            'class_id' => $class7->id,
            'section_id' => null,
            'day_of_week' => 5,
            'period_number' => 1,
            'subject_name' => 'Sports',
            'teacher_id' => $staff->id,
        ])
        ->assertStatus(422)
        ->assertJson(['conflict' => true]);
});
