<?php

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\ParentPortalController;
use App\Http\Controllers\Tenant\StaffPermissionsController;
use App\Http\Controllers\Tenant\StudentDashboardController;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\ResultService;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

function createTenantWithDomain(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'academy-'.uniqid(),
        'school_name' => 'Horizon Public School',
        'email' => 'info@horizon-'.uniqid().'.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createTenantUser(string $role, string $emailPrefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' User',
        'email' => $emailPrefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

test('tenant defaults to all configurable modules enabled when enabled_modules is null', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'legacy-'.uniqid(),
        'school_name' => 'Legacy Academy',
        'email' => 'legacy@school.test',
        'is_active' => true,
    ]));

    foreach (ModuleRegistry::keys() as $key) {
        expect($tenant->hasModule($key))->toBeTrue();
    }

    expect($tenant->hasModule('core_platform'))->toBeTrue();
});

test('disabling library blocks domain and path routes for admin and librarian and returns json 403 for ajax', function () {
    $tenant = createTenantWithDomain(['library' => false]);
    $domain = $tenant->domains()->first()->domain;

    $admin = createTenantUser('school_admin', 'admin');
    $librarian = createTenantUser('librarian', 'lib');

    // Domain-based route (School Admin)
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/library")
        ->assertForbidden()
        ->assertSee('Library Management is Not Enabled');

    // Path-based route (Librarian)
    $this->actingAs($librarian, 'tenant')
        ->get("/school/{$tenant->id}/library/books")
        ->assertForbidden()
        ->assertSee('Library Management is Not Enabled');

    // AJAX JSON request
    $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/library/search/books?q=math")
        ->assertForbidden()
        ->assertJson([
            'error' => 'Module disabled.',
            'modules' => ['library'],
        ]);
});

test('every configurable module route returns 403 when disabled and 200 when enabled', function (string $module, string $path) {
    $disabledTenant = createTenantWithDomain([$module => false]);
    $admin = createTenantUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$disabledTenant->id}{$path}")
        ->assertForbidden();

    $enabledTenant = createTenantWithDomain([$module => true]);

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$enabledTenant->id}{$path}")
        ->assertOk();
})->with([
    'fees' => ['fees', '/fees/collections'],
    'payroll' => ['payroll', '/payroll'],
    'student_attendance' => ['student_attendance', '/attendance/students'],
    'staff_attendance' => ['staff_attendance', '/attendance/staff'],
    'exams_results' => ['exams_results', '/results/exams'],
    'timetable' => ['timetable', '/timetable'],
    'library' => ['library', '/library'],
    'inventory' => ['inventory', '/inventory'],
    'transport' => ['transport', '/transport'],
    'notices' => ['notices', '/notices'],
    'leave' => ['leave', '/leave'],
    'student_promotion' => ['student_promotion', '/students/promotion'],
    'transfer_certificates' => ['transfer_certificates', '/students/tc'],
    'id_cards' => ['id_cards', '/id-cards'],
    'activity_logs' => ['activity_logs', '/activity-logs'],
]);

test('public_website disabled redirects tenant root to login and blocks contact submission', function () {
    $tenant = createTenantWithDomain(['public_website' => false]);

    $this->get("/school/{$tenant->id}")
        ->assertRedirect("/school/{$tenant->id}/login");

    $this->post("/school/{$tenant->id}/contact", [
        'name' => 'Parent',
        'phone' => '9999999999',
        'subject' => 'Admission',
        'message' => 'Details please',
    ])->assertForbidden();
});

test('parent and student portals are blocked at login and routes when their portal modules are disabled', function () {
    $tenant = createTenantWithDomain([
        'parent_portal' => false,
        'student_portal' => false,
    ]);

    $parent = createTenantUser('parent', 'parent');
    $student = createTenantUser('student', 'student');

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    // Parent login denied
    $parentLoginReq = Request::create('/login', 'POST', [
        'email' => $parent->email,
        'password' => 'password',
    ]);
    $parentLoginReq->setLaravelSession(app('session.store'));
    $parentResp = (new AuthController)->login($parentLoginReq);
    expect($parentResp->isRedirect())->toBeTrue()
        ->and(Auth::guard('tenant')->check())->toBeFalse();

    // Student login denied
    $studentLoginReq = Request::create('/login', 'POST', [
        'email' => $student->email,
        'password' => 'password',
    ]);
    $studentLoginReq->setLaravelSession(app('session.store'));
    $studentResp = (new AuthController)->login($studentLoginReq);
    expect($studentResp->isRedirect())->toBeTrue()
        ->and(Auth::guard('tenant')->check())->toBeFalse();

    // Direct portal routes return 403
    $this->actingAs($parent, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/dashboard")
        ->assertForbidden();

    $this->actingAs($student, 'tenant')
        ->get("/school/{$tenant->id}/student-portal/dashboard")
        ->assertForbidden();
});

test('disabling school module suppresses staff permission while preserving saved DB setting', function () {
    $tenant = createTenantWithDomain(['library' => false]);
    $librarian = createTenantUser('librarian', 'librarian');
    StaffPermission::create(array_merge(
        ['user_id' => $librarian->id],
        StaffPermission::defaultsForRole('librarian')
    ));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    // Suppressed when school module is disabled
    expect($librarian->hasPermission('can_manage_library'))->toBeFalse();

    // StaffPermissionsController::update preserves existing can_manage_library = true while library is disabled
    $updateReq = Request::create("/staff-permissions/{$librarian->id}", 'PUT', [
        'can_view_students' => '1',
    ]);
    (new StaffPermissionsController)->update($updateReq, $librarian->id);

    $saved = StaffPermission::where('user_id', $librarian->id)->firstOrFail();
    expect($saved->can_manage_library)->toBeTrue();

    // Re-enabling library at school level restores staff permission automatically
    $tenant->update(['enabled_modules' => array_merge($tenant->resolvedModules(), ['library' => true])]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant->fresh());

    expect($librarian->hasPermission('can_manage_library'))->toBeTrue();
});

test('disabling timetable or library module blocks parent portal timetable/library routes and hides dashboard cards', function () {
    $tenant = createTenantWithDomain([
        'timetable' => false,
        'library' => false,
    ]);

    $parentUser = createTenantUser('parent', 'parent-mod');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Kiran',
        'last_name' => 'Desai',
    ]);

    $studentUser = createTenantUser('student', 'student-mod');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-MOD-01',
        'first_name' => 'Riya',
        'last_name' => 'Desai',
        'status' => 'active',
    ]);
    $parent->students()->attach($student->id);

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/timetable/{$student->id}")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/timetable/{$student->id}/print")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/library/{$student->id}")
        ->assertForbidden();

    $this->actingAs($studentUser, 'tenant')
        ->get("/school/{$tenant->id}/student-portal/timetable")
        ->assertForbidden();

    $this->actingAs($studentUser, 'tenant')
        ->get("/school/{$tenant->id}/student-portal/timetable/print")
        ->assertForbidden();

    $this->actingAs($studentUser, 'tenant')
        ->get("/school/{$tenant->id}/student-portal/library")
        ->assertForbidden();
});

test('disabled modules are hidden from school admin, student, and parent dashboards and sidebars', function () {
    $tenant = createTenantWithDomain([
        'library' => false,
        'timetable' => false,
        'fees' => false,
        'notices' => false,
        'leave' => false,
    ]);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    // 1. School Admin dashboard + sidebar
    $admin = createTenantUser('school_admin', 'admin');
    Auth::guard('tenant')->login($admin);

    $adminHtml = (new DashboardController)->index()->render();
    expect($adminHtml)
        ->not->toContain('Library / पुस्तकालय')
        ->not->toContain('Fee Collection / शुल्क संग्रह')
        ->not->toContain('Recent Notices')
        ->not->toContain('Leave Management / अवकाश');

    // 2. Student dashboard + sidebar + portal header
    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['name' => 'Class 7', 'order' => 7, 'academic_year_id' => $year->id]);
    $section = Section::create(['name' => 'A', 'class_id' => $class->id]);

    $studentUser = createTenantUser('student', 'student');
    $studentProfile = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-101',
        'first_name' => 'Aarav',
        'last_name' => 'Verma',
        'class_id' => $class->id,
        'section_id' => $section->id,
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    Auth::guard('tenant')->login($studentUser);
    $studentHtml = (new StudentDashboardController(app(ResultService::class)))->index()->render();

    expect($studentHtml)
        ->not->toContain('Issued Books')
        ->not->toContain('Fee Balance Due')
        ->not->toContain('Announcements')
        ->not->toContain('Apply Leave');

    // 3. Parent dashboard + sidebar
    $parentUser = createTenantUser('parent', 'parent');
    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'mobile' => '9876543210',
    ]);
    $parentProfile->students()->attach($studentProfile->id);

    Auth::guard('tenant')->login($parentUser);
    $parentHtml = (new ParentPortalController(app(ResultService::class)))->dashboard()->render();

    expect($parentHtml)
        ->not->toContain('Fee Status')
        ->not->toContain('Apply for Leave')
        ->not->toContain('Notices / सूचनाएं')
        ->not->toContain('View Weekly Timetable')
        ->not->toContain('View Issued Books');
});
