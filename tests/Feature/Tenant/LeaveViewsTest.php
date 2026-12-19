<?php

use App\Models\AcademicYear;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createLeaveViewTenant(): array
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'leaveui-'.uniqid(),
        'school_name' => 'Vidya Niketan School',
        'email' => 'leaveui-'.uniqid().'@school.test',
        'per_student_rate' => 100,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $domain = $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test'])->domain;
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return [$tenant, $domain];
}

function makeLeaveViewUser(string $role, string $name): TenantUser
{
    return TenantUser::create([
        'name' => $name,
        'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

test('admin sees enhanced apply leave page and can submit leave on behalf of student', function () {
    [, $domain] = createLeaveViewTenant();
    $admin = makeLeaveViewUser('school_admin', 'Principal Admin');
    $studentUser = makeLeaveViewUser('student', 'Aarav Verma');
    $staffUser = makeLeaveViewUser('teacher', 'Meera Joshi');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'order' => 6,
        'has_sections' => true,
    ]);

    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'A',
        'order' => 1,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-101',
        'first_name' => 'Aarav',
        'last_name' => 'Verma',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
    ]);

    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-101',
        'first_name' => 'Meera',
        'last_name' => 'Joshi',
        'designation' => 'TGT Science',
        'status' => 'active',
    ]);

    $studentLeaveType = LeaveType::create([
        'name' => 'Study Leave',
        'name_hi' => 'अध्ययन अवकाश',
        'max_days_per_year' => 15,
        'requires_document' => false,
        'applicable_to_students' => true,
        'applicable_to_staff' => false,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $staffLeaveType = LeaveType::create([
        'name' => 'Earned Leave',
        'max_days_per_year' => 20,
        'requires_document' => false,
        'applicable_to_students' => false,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/leave/apply?applicant_type=student&applicant_id={$student->id}")
        ->assertSuccessful()
        ->assertSee('Apply for Leave')
        ->assertSee('Application Summary')
        ->assertSee('Aarav Verma')
        ->assertSee('ADM-2026-101')
        ->assertSee('Meera Joshi')
        ->assertSee('EMP-101')
        ->assertSee('Study Leave')
        ->assertSee('Earned Leave');

    $response = $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/leave", [
            'applicant_type' => 'student',
            'applicant_id' => $student->id,
            'leave_type_id' => $studentLeaveType->id,
            'from_date' => now()->addDay()->toDateString(),
            'to_date' => now()->addDays(2)->toDateString(),
            'reason' => 'Preparing for national science olympiad.',
        ]);

    $leave = LeaveApplication::latest('id')->first();
    expect($leave)->not->toBeNull()
        ->and($leave->applicant_type)->toBe('student')
        ->and($leave->applicant_id)->toBe($student->id)
        ->and($leave->total_days)->toBe(2);

    $response->assertRedirect(route('tenant.leave.show', $leave));
});

test('student and parent see role-specific apply leave view with yearly usage balance', function () {
    [, $domain] = createLeaveViewTenant();
    $studentUser = makeLeaveViewUser('student', 'Kavya Nair');
    $parentUser = makeLeaveViewUser('parent', 'Suresh Nair');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 7',
        'order' => 7,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-202',
        'first_name' => 'Kavya',
        'last_name' => 'Nair',
        'gender' => 'female',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Nair',
        'relation' => 'father',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $medicalType = LeaveType::create([
        'name' => 'Medical Leave',
        'max_days_per_year' => 12,
        'requires_document' => true,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    LeaveType::create([
        'name' => 'Maternity Leave',
        'max_days_per_year' => 180,
        'requires_document' => true,
        'applicable_to_students' => false,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    LeaveApplication::create([
        'applicant_type' => 'student',
        'applicant_id' => $student->id,
        'user_id' => $studentUser->id,
        'leave_type_id' => $medicalType->id,
        'from_date' => now()->startOfYear()->addDays(5)->toDateString(),
        'to_date' => now()->startOfYear()->addDays(7)->toDateString(),
        'total_days' => 3,
        'reason' => 'Earlier fever recovery',
        'status' => 'approved',
    ]);

    // Student portal view
    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/leave/apply")
        ->assertSuccessful()
        ->assertSee('stu-portal')
        ->assertSee('Medical Leave')
        ->assertSee('9 / 12d left')
        ->assertDontSee('Maternity Leave');

    // Parent view
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/leave/apply")
        ->assertSuccessful()
        ->assertSee('Kavya Nair')
        ->assertSee('ADM-2026-202')
        ->assertSee('3 days')
        ->assertSee('9 / 12d left');
});

test('leave details page displays timeline, annual usage, and enforces review controls by scope', function () {
    [, $domain] = createLeaveViewTenant();
    $admin = makeLeaveViewUser('school_admin', 'Principal Admin');
    $classTeacherUser = makeLeaveViewUser('teacher', 'Class Teacher');
    $otherTeacherUser = makeLeaveViewUser('teacher', 'Other Teacher');
    $studentUser = makeLeaveViewUser('student', 'Riya Gupta');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $classA = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 9',
        'order' => 9,
        'has_sections' => true,
    ]);

    $sectionA = Section::create([
        'class_id' => $classA->id,
        'name' => 'A',
        'class_teacher_id' => $classTeacherUser->id,
        'order' => 1,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-303',
        'first_name' => 'Riya',
        'last_name' => 'Gupta',
        'gender' => 'female',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $classA->id,
        'section_id' => $sectionA->id,
    ]);

    $sickType = LeaveType::create([
        'name' => 'Sick Leave',
        'name_hi' => 'बीमारी की छुट्टी',
        'max_days_per_year' => 10,
        'requires_document' => false,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    // Prior approved leave to populate usage bar
    LeaveApplication::create([
        'applicant_type' => 'student',
        'applicant_id' => $student->id,
        'user_id' => $studentUser->id,
        'leave_type_id' => $sickType->id,
        'from_date' => now()->startOfYear()->addDays(10)->toDateString(),
        'to_date' => now()->startOfYear()->addDays(11)->toDateString(),
        'total_days' => 2,
        'reason' => 'Mild cold',
        'status' => 'approved',
        'reviewed_by' => $admin->id,
        'reviewed_at' => now()->subDays(5),
    ]);

    $pendingLeave = LeaveApplication::create([
        'applicant_type' => 'student',
        'applicant_id' => $student->id,
        'user_id' => $studentUser->id,
        'leave_type_id' => $sickType->id,
        'from_date' => now()->addDay()->toDateString(),
        'to_date' => now()->addDays(3)->toDateString(),
        'total_days' => 3,
        'reason' => 'High fever and rest advised.',
        'status' => 'pending',
    ]);

    // Admin sees review controls, timeline, annual usage, and profile link
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/leave/{$pendingLeave->id}")
        ->assertSuccessful()
        ->assertSee('Riya Gupta')
        ->assertSee('ADM-2026-303')
        ->assertSee('Pending Review')
        ->assertSee('High fever and rest advised.')
        ->assertSee('Status Timeline')
        ->assertSee('2 / 10d')
        ->assertSee('Approve Leave')
        ->assertSee('Reject Leave')
        ->assertSee('View Profile');

    // Authorized class teacher sees review controls
    $this->actingAs($classTeacherUser, 'tenant')
        ->get("http://{$domain}/leave/{$pendingLeave->id}")
        ->assertSuccessful()
        ->assertSee('Approve Leave')
        ->assertSee('Reject Leave');

    // Unrelated teacher cannot view this student's leave
    $this->actingAs($otherTeacherUser, 'tenant')
        ->get("http://{$domain}/leave/{$pendingLeave->id}")
        ->assertForbidden();

    // Student sees their own leave in student portal with Cancel button and no Approve/Reject buttons
    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/leave/{$pendingLeave->id}")
        ->assertSuccessful()
        ->assertSee('stu-portal')
        ->assertSee('Cancel Application')
        ->assertDontSee('Approve Leave');

    // Admin rejects the leave and rejection reason is prominently shown
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/leave/{$pendingLeave->id}/reject", [
            'rejection_reason' => 'Unit tests are scheduled on these dates.',
        ])
        ->assertRedirect();

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/leave/{$pendingLeave->id}")
        ->assertSuccessful()
        ->assertSee('Application Rejected')
        ->assertSee('Unit tests are scheduled on these dates.')
        ->assertDontSee('Cancel Application');
});

test('leave module localizes its interface and resolves Hindi leave type names with English fallback', function () {
    [, $domain] = createLeaveViewTenant();
    $admin = makeLeaveViewUser('school_admin', 'Principal Admin');

    $hindiLeaveType = LeaveType::create([
        'name' => 'Sick Leave',
        'name_hi' => 'बीमारी का अवकाश',
        'max_days_per_year' => 10,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
    ]);

    $fallbackLeaveType = LeaveType::create([
        'name' => 'Personal Leave',
        'name_hi' => '',
        'max_days_per_year' => 5,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
    ]);

    LeaveType::create([
        'name' => 'Family Leave',
        'name_hi' => null,
        'max_days_per_year' => 5,
        'applicable_to_students' => true,
        'applicable_to_staff' => true,
        'is_active' => true,
    ]);

    $leave = LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $admin->id,
        'user_id' => $admin->id,
        'leave_type_id' => $hindiLeaveType->id,
        'from_date' => now()->addDay()->toDateString(),
        'to_date' => now()->addDay()->toDateString(),
        'total_days' => 1,
        'reason' => 'Medical rest',
        'status' => 'pending',
    ]);

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/leave")
        ->assertSuccessful()
        ->assertSee('अवकाश प्रबंधन')
        ->assertSee('बीमारी का अवकाश')
        ->assertSee('लंबित')
        ->assertSee('Personal Leave')
        ->assertSee('Family Leave');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/leave/{$leave->id}")
        ->assertSuccessful()
        ->assertSee('अवकाश आवेदन #')
        ->assertSee('समीक्षा लंबित')
        ->assertSee('बीमारी का अवकाश');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/leave/apply")
        ->assertSuccessful()
        ->assertSee('विस्तृत कारण')
        ->assertSee('बीमारी का अवकाश')
        ->assertSee('सहायक दस्तावेज़');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("http://{$domain}/leave")
        ->assertSuccessful()
        ->assertSee('अवकाश मैनेजमेंट')
        ->assertSee('बीमारी का अवकाश')
        ->assertSee('बाकी')
        ->assertSee('Personal Leave')
        ->assertSee('Family Leave');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'en')
        ->get("http://{$domain}/leave")
        ->assertSuccessful()
        ->assertSee('Leave Management')
        ->assertSee('Sick Leave')
        ->assertSee('Pending')
        ->assertSee('Personal Leave')
        ->assertSee('Family Leave')
        ->assertDontSee('बीमारी का अवकाश');
});
