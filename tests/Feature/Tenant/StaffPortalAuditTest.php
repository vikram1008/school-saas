<?php

use App\Http\Controllers\Tenant\ExamController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Notifications\LeaveStatusChanged;
use App\Notifications\NoticePublished;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

function createAuditTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'staffaudit-'.uniqid(),
        'school_name' => 'Audit Model School',
        'email' => 'audit-'.uniqid().'@school.test',
        'per_student_rate' => 50,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createAuditUser(string $role, string $prefix = 'staff'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createAuditStaffProfile(TenantUser $user, string $staffType = 'teaching', ?string $code = null): StaffProfile
{
    return StaffProfile::create([
        'user_id' => $user->id,
        'staff_type' => $staffType,
        'employee_code' => $code ?? 'EMP-'.strtoupper(Str::random(5)),
        'first_name' => explode(' ', $user->name)[0] ?? 'Staff',
        'last_name' => explode(' ', $user->name)[1] ?? 'Member',
        'gender' => 'female',
        'phone' => '98'.random_int(10000000, 99999999),
        'joining_date' => '2025-04-01',
        'employment_type' => 'full_time',
        'status' => 'active',
    ]);
}

test('staff dashboard renders portal badge and scopes widgets and quick actions by permission', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $teacher = createAuditUser('teacher', 'kavita');
    createAuditStaffProfile($teacher, 'teaching', 'TCH-101');

    // Grant extra quick-action permissions including timetable view + manage + reports + staff attendance
    $teacher->resolvedPermissions()->update([
        'can_view_timetable' => true,
        'can_manage_timetable' => true,
        'can_mark_staff_attendance' => true,
        'can_view_attendance_reports' => true,
        'can_view_report_cards' => true,
        'can_view_students' => false,
        'can_manage_students' => false,
        'can_view_notices' => false,
        'can_post_notices' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertOk()
        ->assertSee('Staff Portal / स्टाफ पोर्टल')
        ->assertSee('Manage Timetable')
        ->assertSee('My Timetable')
        ->assertSee('Staff Attendance')
        ->assertSee('Attendance Reports')
        ->assertSee('Report Cards')
        ->assertSee('Leave Management')
        ->assertDontSee('No notices published yet.')
        ->assertDontSee(route('tenant.students.index'));

    // Disabling student leave approval switches quick action label to "My Leave"
    $teacher->resolvedPermissions()->update(['can_approve_student_leave' => false]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertOk()
        ->assertSee('My Leave');

    // Revoking accountant's fee permissions hides fee stats and collection widgets
    $accountant = createAuditUser('accountant', 'mohan');
    createAuditStaffProfile($accountant, 'non_teaching', 'ACC-101');

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertOk()
        ->assertSee('Collected Today')
        ->assertSee('Recent Collections')
        ->assertSee('Collect Fee');

    $accountant->resolvedPermissions()->update([
        'can_collect_fees' => false,
        'can_view_fee_reports' => false,
    ]);
    $accountant->unsetRelation('staffPermission');
    $accountant->refresh();

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertOk()
        ->assertDontSee('Collected Today')
        ->assertDontSee('Recent Collections')
        ->assertDontSee('Collect Fee');
});

test('notices page filters visibility and provides read modal without write actions for view-only staff', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createAuditUser('school_admin', 'principal');
    $teacher = createAuditUser('teacher', 'viewer');
    $teacher->resolvedPermissions()->update([
        'can_view_notices' => true,
        'can_post_notices' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $staffNotice = Notice::create([
        'title' => 'Staff Meeting Notice',
        'content' => 'All teaching staff should attend the briefing at 2 PM.',
        'visible_to' => 'staff',
        'published_by' => $admin->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    Notice::create([
        'title' => 'Parent PTA Notice Only',
        'content' => 'Parents are invited on Saturday.',
        'visible_to' => 'parents',
        'published_by' => $admin->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    Notice::create([
        'title' => 'Unpublished Admin Draft',
        'content' => 'Draft content not yet approved.',
        'visible_to' => 'all',
        'published_by' => $admin->id,
        'is_published' => false,
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/notices")
        ->assertOk()
        ->assertSee('Staff Meeting Notice')
        ->assertSee("viewNoticeModal{$staffNotice->id}")
        ->assertDontSee('Parent PTA Notice Only')
        ->assertDontSee('Unpublished Admin Draft')
        ->assertDontSee('Add Notice')
        ->assertDontSee("editNoticeModal{$staffNotice->id}")
        ->assertDontSee("notices/{$staffNotice->id}");

    // Staff lacking both view and post notice permissions cannot open notices page
    $teacher->resolvedPermissions()->update(['can_view_notices' => false]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/notices")
        ->assertForbidden();
});

test('notification read redirects respect staff permissions and path tenancy', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createAuditUser('school_admin', 'admin');
    $teacher = createAuditUser('teacher', 'rohit');
    $teacherProfile = createAuditStaffProfile($teacher, 'teaching', 'TCH-202');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create(['name' => 'Class 7', 'order' => 1, 'academic_year_id' => $year->id]);
    $studentUser = createAuditUser('student', 'neha');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-301',
        'first_name' => 'Neha',
        'last_name' => 'Verma',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => 'RCP-2026-301',
        'student_profile_id' => $student->id,
        'collected_by' => $admin->id,
        'payment_mode' => 'cash',
        'total_amount' => 1200,
        'collection_date' => now()->toDateString(),
    ]);

    $notice = Notice::create([
        'title' => 'School Assembly Alert',
        'content' => 'Morning assembly moves indoors.',
        'visible_to' => 'all',
        'published_by' => $admin->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    $leaveType = LeaveType::create([
        'name' => 'Casual Leave',
        'max_days_per_year' => 10,
        'requires_document' => false,
        'applicable_to_students' => false,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $leave = LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $teacherProfile->id,
        'user_id' => $teacher->id,
        'leave_type_id' => $leaveType->id,
        'from_date' => now()->toDateString(),
        'to_date' => now()->toDateString(),
        'total_days' => 1,
        'reason' => 'Family work',
        'status' => 'approved',
    ]);

    // Revoke fee + notice permissions
    $teacher->resolvedPermissions()->update([
        'can_collect_fees' => false,
        'can_view_fee_reports' => false,
        'can_view_notices' => false,
        'can_post_notices' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    // Seed fee_payment, notice, and leave notifications on the teacher user
    $teacher->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\FeePaymentReceived',
        'data' => [
            'type' => 'fee_payment',
            'collection_id' => $collection->id,
            'url' => "http://{$domain}/fees/collections/receipt/{$collection->id}",
            'title' => 'Fee Receipt',
            'message' => 'Fee received',
        ],
    ]);

    $teacher->notify(new NoticePublished($notice));
    $teacher->notify(new LeaveStatusChanged($leave, 'approved'));

    $feeNotification = $teacher->notifications()->where('data->type', 'fee_payment')->firstOrFail();
    $noticeNotification = $teacher->notifications()->where('data->type', 'notice')->firstOrFail();
    $leaveNotification = $teacher->notifications()->where('data->type', 'leave_approved')->firstOrFail();

    // Unauthorized staff gets graceful fallback to notifications index (never 403)
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/notifications/{$feeNotification->id}/read")
        ->assertRedirect("http://{$domain}/notifications");

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/notifications/{$noticeNotification->id}/read")
        ->assertRedirect("http://{$domain}/notifications");

    // Leave notification works seamlessly in path tenancy mode too
    $this->actingAs($teacher, 'tenant')
        ->get("/school/{$tenant->id}/notifications/{$leaveNotification->id}/read")
        ->assertRedirect("/school/{$tenant->id}/leave/{$leave->id}");

    // Grant notice permission and confirm path tenancy anchor URL
    $teacher->resolvedPermissions()->update(['can_view_notices' => true]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("/school/{$tenant->id}/notifications/{$noticeNotification->id}/read")
        ->assertRedirect("/school/{$tenant->id}/notices#notice-{$notice->id}");
});

test('student profile and index hide edit, credentials, fee balance, and create controls from view-only staff', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $teacher = createAuditUser('teacher', 'observer');
    $teacher->resolvedPermissions()->update([
        'can_view_students' => true,
        'can_manage_students' => false,
        'can_view_fee_reports' => false,
        'can_collect_fees' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    // Empty students index hides "Add First Student" for view-only staff
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertDontSee('Add First Student');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['name' => 'Class 6', 'order' => 1, 'academic_year_id' => $year->id, 'class_teacher_id' => $teacher->id]);
    $studentUser = createAuditUser('student', 'arjun');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-601',
        'first_name' => 'Arjun',
        'last_name' => 'Rao',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $head = FeeHead::create(['name' => 'Tuition Fee', 'code' => 'TUI-6', 'is_active' => true]);
    FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $head->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 3000,
        'amount_paid' => 0,
        'balance' => 3000,
        'status' => 'pending',
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students/{$student->id}")
        ->assertOk()
        ->assertSee('Arjun Rao')
        ->assertDontSee('FEE DUE')
        ->assertDontSee('Edit Student Record')
        ->assertDontSee('Change Enrollment Status')
        ->assertDontSee('Login & Access')
        ->assertDontSee('Reset Student Password')
        ->assertDontSee('Create Student Login Account');
});

test('staff leave filters staff leave types, rejects student-only types, and exposes cancel button', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $teacher = createAuditUser('teacher', 'anita');
    $staffProfile = createAuditStaffProfile($teacher, 'teaching', 'TCH-401');

    $staffType = LeaveType::create([
        'name' => 'Staff Earned Leave',
        'max_days_per_year' => 15,
        'requires_document' => false,
        'applicable_to_students' => false,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $studentOnlyType = LeaveType::create([
        'name' => 'Student Exam Preparation Leave',
        'max_days_per_year' => 5,
        'requires_document' => false,
        'applicable_to_students' => true,
        'applicable_to_staff' => false,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/leave/apply")
        ->assertOk()
        ->assertSee('Staff Earned Leave')
        ->assertDontSee('Student Exam Preparation Leave');

    // Submitting a student-only leave type is rejected by validation
    $this->actingAs($teacher, 'tenant')
        ->from("http://{$domain}/leave/apply")
        ->post("http://{$domain}/leave", [
            'leave_type_id' => $studentOnlyType->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->toDateString(),
            'reason' => 'Attempting wrong leave type',
        ])
        ->assertSessionHasErrors('leave_type_id');

    $pendingLeave = LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $staffProfile->id,
        'user_id' => $teacher->id,
        'leave_type_id' => $staffType->id,
        'from_date' => now()->addDays(2)->toDateString(),
        'to_date' => now()->addDays(2)->toDateString(),
        'total_days' => 1,
        'reason' => 'Medical checkup',
        'status' => 'pending',
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/leave")
        ->assertOk()
        ->assertSee("/leave/{$pendingLeave->id}/cancel");

    $this->actingAs($teacher, 'tenant')
        ->post("http://{$domain}/leave/{$pendingLeave->id}/cancel")
        ->assertRedirect();

    expect($pendingLeave->fresh()->status)->toBe('cancelled');
});

test('tc student search works without fee setup permission and path tenancy renders named JS endpoints', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createAuditUser('school_admin', 'boss');
    $clerk = createAuditUser('receptionist', 'tcclerk');
    $clerk->resolvedPermissions()->update([
        'can_manage_transfer_certificates' => true,
        'can_manage_fee_setup' => false,
        'can_manage_students' => true,
        'can_manage_timetable' => true,
        'can_manage_library' => true,
    ]);
    $clerk->unsetRelation('staffPermission');
    $clerk->refresh();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['name' => 'Class 10', 'order' => 1, 'academic_year_id' => $year->id]);
    $section = Section::create(['class_id' => $class->id, 'name' => 'A', 'order' => 1]);
    $studentUser = createAuditUser('student', 'kiran');
    StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'TC-STU-101',
        'first_name' => 'Kiran',
        'last_name' => 'Malhotra',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    // Clerk with TC permission searches students cleanly without fee setup permission
    $this->actingAs($clerk, 'tenant')
        ->get("http://{$domain}/students/tc/search-students?q=Kiran")
        ->assertOk()
        ->assertJsonFragment(['text' => 'Kiran Malhotra [TC-STU-101] (Class 10-A)']);

    // Also verify path tenancy search endpoint & rendered named JS URLs on key pages
    $this->actingAs($clerk, 'tenant')
        ->get("/school/{$tenant->id}/students/tc/search-students?q=Kiran")
        ->assertOk()
        ->assertJsonFragment(['text' => 'Kiran Malhotra [TC-STU-101] (Class 10-A)']);

    $this->actingAs($clerk, 'tenant')
        ->get("/school/{$tenant->id}/students/tc/create")
        ->assertOk()
        ->assertSee("/school/{$tenant->id}/students/tc/search-students")
        ->assertDontSee('overrides/search-students');

    $this->actingAs($clerk, 'tenant')
        ->get("/school/{$tenant->id}/students")
        ->assertOk()
        ->assertSee("/school/{$tenant->id}/classes/__CLASS__/sections", false)
        ->assertDontSee('`/classes/${classId}/sections`', false);

    $this->actingAs($clerk, 'tenant')
        ->get("/school/{$tenant->id}/timetable")
        ->assertOk()
        ->assertSee("/school/{$tenant->id}/timetable/teacher-free-slots", false)
        ->assertSee("/school/{$tenant->id}/timetable/entries/__ENTRY__", false)
        ->assertDontSee('`/timetable/teacher-free-slots', false)
        ->assertDontSee('`/timetable/entries/', false);

    $this->actingAs($clerk, 'tenant')
        ->get("/school/{$tenant->id}/library/issues")
        ->assertOk()
        ->assertSee("/school/{$tenant->id}/library/search/books", false)
        ->assertSee("/school/{$tenant->id}/library/search/members", false)
        ->assertDontSee('`/library/search/books', false)
        ->assertDontSee('`/library/search/members', false);

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/staff/create")
        ->assertOk()
        ->assertSee("/school/{$tenant->id}/classes/__CLASS__/sections", false)
        ->assertSee("/school/{$tenant->id}/api/classes/__CLASS__/subjects", false)
        ->assertDontSee('`/api/classes/${classId}/subjects`', false);
});

test('teacher timetable auto-selects own schedule, print back url respects view-only staff, and exam managers can export marks', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $teacher = createAuditUser('teacher', 'suman');
    $teacherProfile = createAuditStaffProfile($teacher, 'teaching', 'TCH-501');
    $teacher->resolvedPermissions()->update([
        'can_view_timetable' => true,
        'can_manage_timetable' => false,
        'can_manage_exams' => true,
        'can_view_exams' => false,
        'can_enter_marks' => false,
        'can_view_report_cards' => false,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['name' => 'Class 9', 'order' => 1, 'academic_year_id' => $year->id]);
    $section = Section::create(['class_id' => $class->id, 'name' => 'B', 'order' => 1]);

    TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '08:30',
        'end_time' => '09:15',
        'is_break' => false,
        'is_active' => true,
    ]);

    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'teacher_id' => $teacherProfile->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'subject_name' => 'Physics',
        'room_number' => 'Lab-1',
    ]);

    // Opening /timetable/teacher without ?teacher_id auto-loads the teacher's own periods & hides Class Timetable button
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/teacher")
        ->assertOk()
        ->assertSee('Physics')
        ->assertSee('Class 9')
        ->assertDontSee('Class Timetable');

    // Print timetable fallback points back to teacher timetable rather than admin dashboard
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/print?class_id={$class->id}&section_id={$section->id}")
        ->assertOk()
        ->assertSee(route('tenant.timetable.teacher'));

    // Exam manager (without separate can_view_exams) sees Export Marks and can call exportMarks
    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Unit Test 1',
        'exam_type' => 'unit_test',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'is_published' => false,
    ]);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/results/exams")
        ->assertOk()
        ->assertSee('Export Marks');

    Excel::fake();
    Auth::guard('tenant')->login($teacher);
    $exportRequest = Request::create("/results/exams/{$exam->id}/export-marks", 'GET');
    $exportResponse = app(ExamController::class)->exportMarks($exportRequest, $exam);
    expect($exportResponse->getStatusCode())->toBe(200);
});

test('fee ledger and attendance views gate write and report links for view-only staff', function () {
    $tenant = createAuditTenant();
    $domain = $tenant->domains()->first()->domain;

    $accountant = createAuditUser('accountant', 'readonly');
    $accountant->resolvedPermissions()->update([
        'can_view_fee_reports' => true,
        'can_collect_fees' => false,
        'can_mark_student_attendance' => true,
        'can_view_attendance_reports' => false,
        'can_view_staff_attendance_reports' => false,
    ]);
    $accountant->unsetRelation('staffPermission');
    $accountant->refresh();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['name' => 'Class 5', 'order' => 1, 'academic_year_id' => $year->id]);
    $studentUser = createAuditUser('student', 'meena');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'FEE-501',
        'first_name' => 'Meena',
        'last_name' => 'Joshi',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $head = FeeHead::create(['name' => 'Annual Fee', 'code' => 'ANN-5', 'is_active' => true]);
    $demand = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $head->id,
        'academic_year_id' => $year->id,
        'period_label' => '2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2027-03-31',
        'due_date' => '2026-04-15',
        'amount_due' => 5000,
        'amount_paid' => 1000,
        'balance' => 4000,
        'status' => 'partial',
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => 'RCP-2026-501',
        'student_profile_id' => $student->id,
        'collected_by' => $accountant->id,
        'payment_mode' => 'cash',
        'total_amount' => 1000,
        'collection_date' => now()->toDateString(),
    ]);

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/fees/collections/ledger?student_id={$student->id}")
        ->assertOk()
        ->assertDontSee("waiveModal{$demand->id}");

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/fees/collections/receipt/{$collection->id}")
        ->assertOk()
        ->assertDontSee('Collect More');

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/attendance/students")
        ->assertOk()
        ->assertDontSee('Daily Summary')
        ->assertDontSee('Monthly Report');

    // Toggle to report-only without attendance marking permission
    $accountant->resolvedPermissions()->update([
        'can_mark_student_attendance' => false,
        'can_view_attendance_reports' => true,
    ]);
    $accountant->unsetRelation('staffPermission');
    $accountant->refresh();

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/attendance/reports/students/monthly")
        ->assertOk()
        ->assertDontSee('Daily Attendance');
});
