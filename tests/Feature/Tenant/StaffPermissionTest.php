<?php

use App\Http\Controllers\Tenant\ExamController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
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

function createStaffTestTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'staffperm-'.uniqid(),
        'school_name' => 'Permission Test School',
        'email' => 'perm-'.uniqid().'@school.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createStaffTestUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createActiveAcademicYear(): AcademicYear
{
    return AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
}

test('receptionist is managed in staff permissions and staff role mapping is case insensitive', function () {
    $tenant = createStaffTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createStaffTestUser('school_admin', 'admin');
    $receptionist = createStaffTestUser('receptionist', 'frontdesk');

    $permissionsIndexResponse = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff-permissions")
        ->assertOk()
        ->assertSee($receptionist->name)
        ->assertSee('Receptionist')
        ->assertSee('Add Student')
        ->assertSee('Add Staff');

    $sidebarHtml = $permissionsIndexResponse->getContent();
    expect($sidebarHtml)->toMatch('/<li class="menu-item ">\s*<a href="javascript:void\(0\);" class="menu-link menu-toggle">\s*<i[^>]*><\/i>\s*<div>Staff \/ स्टाफ<\/div>/')
        ->and($sidebarHtml)->toMatch('/<li class="menu-item ">\s*<a href="[^"]*\/staff"/')
        ->and($sidebarHtml)->toMatch('/<li class="menu-item active">\s*<a href="[^"]*\/staff-permissions"/');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff-permissions/{$receptionist->id}/edit")
        ->assertOk()
        ->assertSee('Manage Students')
        ->assertSee('Manage Transfer Certificates');

    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/staff-permissions/{$receptionist->id}", [
            'can_view_staff' => '1',
            'can_manage_students' => '1',
        ])
        ->assertRedirect();

    $perm = StaffPermission::where('user_id', $receptionist->id)->first();
    expect($perm)->not->toBeNull()
        ->and($perm->can_view_staff)->toBeTrue()
        ->and($perm->can_manage_students)->toBeTrue()
        ->and($perm->can_manage_fee_setup)->toBeFalse();

    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/staff-permissions/{$receptionist->id}/defaults")
        ->assertRedirect();

    $perm->refresh();
    expect($perm->can_view_students)->toBeTrue()
        ->and($perm->can_view_parents)->toBeTrue()
        ->and($perm->can_view_notices)->toBeTrue()
        ->and($perm->can_view_staff)->toBeTrue()
        ->and($perm->can_manage_students)->toBeFalse()
        ->and($perm->can_manage_parents)->toBeFalse();

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/staff", [
            'staff_type' => 'non_teaching',
            'employee_code' => 'EMP-101',
            'first_name' => 'Meera',
            'last_name' => 'Sharma',
            'gender' => 'female',
            'phone' => '9876543210',
            'email' => 'meera.librarian@school.test',
            'designation' => '  Librarian  ',
            'joining_date' => '2026-04-01',
            'employment_type' => 'full_time',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $createdUser = TenantUser::where('email', 'meera.librarian@school.test')->first();
    expect($createdUser)->not->toBeNull()
        ->and($createdUser->role)->toBe('librarian');

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/staff", [
            'staff_type' => 'non_teaching',
            'employee_code' => 'EMP-102',
            'first_name' => 'Kiran',
            'last_name' => 'Joshi',
            'gender' => 'female',
            'phone' => '9876543211',
            'email' => 'kiran.reception@school.test',
            'designation' => 'Receptionist',
            'joining_date' => '2026-04-01',
            'employment_type' => 'full_time',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $createdReceptionist = TenantUser::where('email', 'kiran.reception@school.test')->first();
    expect($createdReceptionist)->not->toBeNull()
        ->and($createdReceptionist->role)->toBe('receptionist');
});

test('students and parents are blocked from library and staff dashboard without creating staff permission rows', function () {
    $tenant = createStaffTestTenant();
    $domain = $tenant->domains()->first()->domain;

    $student = createStaffTestUser('student', 'stu');
    $parent = createStaffTestUser('parent', 'par');

    foreach ([$student, $parent] as $nonStaff) {
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/library")->assertForbidden();
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/library/books")->assertForbidden();
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/library/members")->assertForbidden();
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/library/search/members?q=test")->assertForbidden();
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/staff-dashboard")->assertForbidden();
    }

    expect(StaffPermission::whereIn('user_id', [$student->id, $parent->id])->count())->toBe(0);
});

test('fee receipt, timetable free slots, and exam export enforce corrected staff permissions', function () {
    Excel::fake();

    $tenant = createStaffTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = createActiveAcademicYear();
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 1', 'order' => 1]);

    $studentUser = createStaffTestUser('student', 'fee-stu');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-001',
        'admission_date' => '2026-04-01',
        'first_name' => 'Aarav',
        'last_name' => 'Verma',
        'date_of_birth' => '2016-05-01',
        'gender' => 'male',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'admission_year' => 2026,
        'status' => 'active',
    ]);

    $accountant = createStaffTestUser('accountant', 'acc');
    $collection = FeeCollection::create([
        'receipt_number' => 'RCPT-1001',
        'student_profile_id' => $student->id,
        'collected_by' => $accountant->id,
        'payment_mode' => 'cash',
        'total_amount' => 500.00,
        'collection_date' => '2026-06-01',
    ]);

    $librarian = createStaffTestUser('librarian', 'lib');
    $this->actingAs($librarian, 'tenant')
        ->get("http://{$domain}/fees/collections/receipt/{$collection->id}")
        ->assertForbidden();

    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/fees/collections/receipt/{$collection->id}")
        ->assertOk();

    $teacher = createStaffTestUser('teacher', 'tch');
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/teacher-free-slots?day=monday")
        ->assertForbidden();

    $teacher->resolvedPermissions()->update(['can_manage_timetable' => true]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/timetable/teacher-free-slots?day=monday")
        ->assertOk();

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Mid Term',
        'exam_type' => 'half_yearly',
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-10',
    ]);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    // Teacher with can_enter_marks / can_view_exams can export marks (fixes can_view_exam_results typo)
    Auth::guard('tenant')->login($teacher);
    $controller = app(ExamController::class);
    $controller->exportMarks(Request::create("/results/exams/{$exam->id}/export-marks", 'GET'), $exam);
    Excel::assertDownloaded('marks_mid_term_'.now()->format('Ymd').'.xlsx');

    // Staff without any exam view/marks/report card permission is blocked on export
    Auth::guard('tenant')->login($librarian);
    $this->actingAs($librarian, 'tenant')
        ->get("http://{$domain}/results/exams/{$exam->id}/export-marks")
        ->assertForbidden();
});

test('can_view_staff grants read-only staff directory access while keeping writes admin-only and preserving staff/create', function () {
    $tenant = createStaffTestTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createStaffTestUser('school_admin', 'admin');
    $receptionist = createStaffTestUser('receptionist', 'rec');
    $staffUser = createStaffTestUser('teacher', 'dir-tch');

    $staffProfile = StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-001',
        'first_name' => 'Rohan',
        'last_name' => 'Gupta',
        'gender' => 'male',
        'phone' => '9988776655',
        'designation' => 'Teacher',
        'joining_date' => '2026-04-01',
        'employment_type' => 'full_time',
        'status' => 'active',
    ]);

    // Default: teacher cannot view staff directory; receptionist can (default true) unless revoked
    $this->actingAs($staffUser, 'tenant')->get("http://{$domain}/staff")->assertForbidden();
    $this->actingAs($staffUser, 'tenant')->get("http://{$domain}/staff/{$staffProfile->id}")->assertForbidden();

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/staff")
        ->assertOk()
        ->assertSee('Rohan Gupta')
        ->assertDontSee('Add Staff');

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/staff/{$staffProfile->id}")
        ->assertOk()
        ->assertSee('Rohan Gupta')
        ->assertDontSee('Change Status')
        ->assertDontSee('Reset Password');

    // Revoke can_view_staff from receptionist
    $receptionist->resolvedPermissions()->update(['can_view_staff' => false]);
    $receptionist->unsetRelation('staffPermission');
    $receptionist->refresh();

    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/staff")->assertForbidden();
    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/staff/{$staffProfile->id}")->assertForbidden();

    // Writes remain School Admin Only
    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/staff/create")->assertForbidden();
    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/staff/{$staffProfile->id}/edit")->assertForbidden();
    $this->actingAs($receptionist, 'tenant')->delete("http://{$domain}/staff/{$staffProfile->id}")->assertForbidden();

    // Ensure /staff/{staff} constraint does not shadow /staff/create for school_admin
    $this->actingAs($admin, 'tenant')->get("http://{$domain}/staff/create")->assertOk();
});

test('new fine-grained permissions default to false and control students, parents, promotions, tc, exams, and fee setup', function () {
    $tenant = createStaffTestTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = createActiveAcademicYear();
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 2', 'order' => 2]);

    $studentUser = createStaffTestUser('student', 'stu2');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-002',
        'admission_date' => '2026-04-01',
        'first_name' => 'Diya',
        'last_name' => 'Patel',
        'date_of_birth' => '2015-08-12',
        'gender' => 'female',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'admission_year' => 2026,
        'status' => 'active',
    ]);

    $parentUser = createStaffTestUser('parent', 'par2');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajesh',
        'last_name' => 'Patel',
        'relation' => 'father',
        'phone' => '9123456780',
        'is_active' => true,
    ]);

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Unit Test 1',
        'exam_type' => 'unit_test',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-05',
    ]);

    $teacher = createStaffTestUser('teacher', 'tch-fine');
    $receptionist = createStaffTestUser('receptionist', 'rec-fine');
    $accountant = createStaffTestUser('accountant', 'acc-fine');

    // 1. Students & Promotions & TC & Exams for Teacher
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/students")
        ->assertOk()
        ->assertDontSee('Add Student')
        ->assertDontSee('Import Students');
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/create")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/{$student->id}/edit")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/promotion")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/tc")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/results/grade-scales")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->post("http://{$domain}/results/exams/{$exam->id}/toggle-publish")->assertForbidden();

    // Grant new student, promotion, TC, and exam management permissions
    $teacher->resolvedPermissions()->update([
        'can_manage_students' => true,
        'can_promote_students' => true,
        'can_manage_transfer_certificates' => true,
        'can_manage_exams' => true,
        'can_view_staff' => true,
        'can_manage_fee_setup' => true,
        'can_manage_timetable' => true,
        'can_manage_parents' => true,
        'can_view_attendance_reports' => true,
        'can_view_staff_attendance_reports' => true,
        'can_view_all_classes' => true,
    ]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertOk()
        ->assertSee('Add Student')
        ->assertDontSee('Add Staff')
        ->assertSee('Transfer Certificates')
        ->assertSee('Promotions')
        ->assertSee('Daily Summary')
        ->assertSee('Student Monthly')
        ->assertSee('Staff Monthly')
        ->assertSee('Leave Management');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/attendance/reports/daily")
        ->assertOk()
        ->assertSee('Student Monthly')
        ->assertSee('Staff Monthly');

    $this->actingAs($receptionist, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertOk()
        ->assertSee('My Leave')
        ->assertDontSee('Add Student');
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/create")->assertOk();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/{$student->id}/edit")->assertOk();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/promotion")->assertOk();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/students/tc")->assertOk();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/results/grade-scales")->assertOk();
    $this->actingAs($teacher, 'tenant')->post("http://{$domain}/results/exams/{$exam->id}/toggle-publish")->assertRedirect();
    expect($exam->fresh()->is_published)->toBeTrue();

    // 2. Parents for Receptionist
    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/parents")->assertOk();
    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/parents/{$parent->id}/edit")->assertForbidden();

    $receptionist->resolvedPermissions()->update(['can_manage_parents' => true]);
    $receptionist->unsetRelation('staffPermission');
    $receptionist->refresh();

    $this->actingAs($receptionist, 'tenant')->get("http://{$domain}/parents/{$parent->id}/edit")->assertOk();

    // 3. Fee setup for Accountant (fee collection alone must not unlock heads/structures/overrides)
    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/fees/heads")->assertForbidden();
    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/fees/structures")->assertForbidden();
    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/fees/overrides")->assertForbidden();

    $accountant->resolvedPermissions()->update(['can_manage_fee_setup' => true]);
    $accountant->unsetRelation('staffPermission');
    $accountant->refresh();

    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/fees/heads")->assertOk();
    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/fees/structures")->assertOk();
    $this->actingAs($accountant, 'tenant')->get("http://{$domain}/fees/overrides")->assertOk();
});

test('disabling school module hides those permissions from staff permission ui, overrides granted access, and preserves admin-only setup', function () {
    $tenant = createStaffTestTenant([
        'exams_results' => false,
        'student_promotion' => false,
    ]);
    $domain = $tenant->domains()->first()->domain;

    $admin = createStaffTestUser('school_admin', 'admin');
    $teacher = createStaffTestUser('teacher', 'mod-tch');

    $teacher->resolvedPermissions()->update(['can_manage_exams' => true]);
    $teacher->unsetRelation('staffPermission');
    $teacher->refresh();

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    expect($teacher->hasPermission('can_manage_exams'))->toBeFalse();

    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/results/exams")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/results/grade-scales")->assertForbidden();

    // Index counts only permissions for modules delivered to the school (total - 4 exams_results - 1 student_promotion)
    $expectedAvailableCount = count(StaffPermission::permissionMeta()) - 5;
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff-permissions")
        ->assertOk()
        ->assertSee('/'.$expectedAvailableCount);

    // Edit page completely hides disabled module group ("Exams & Results") and disabled item ("Promote Students")
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff-permissions/{$teacher->id}/edit")
        ->assertOk()
        ->assertDontSee('Exams & Results')
        ->assertDontSee('Enter Marks')
        ->assertDontSee('Manage Exams')
        ->assertDontSee('Promote Students')
        ->assertDontSee('Disabled by Super Admin')
        ->assertSee('Manage Students')
        ->assertSee('Mark Student Attendance');

    // Core setup routes remain strictly School Admin Only for staff
    foreach ([
        '/staff-permissions',
        '/settings/school',
        '/academic-years',
        '/classes',
        '/subjects',
        '/activity-logs',
    ] as $adminOnlyPath) {
        $this->actingAs($teacher, 'tenant')->get("http://{$domain}{$adminOnlyPath}")->assertForbidden();
    }
});
