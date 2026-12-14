<?php

use App\Http\Controllers\Tenant\ParentController;
use App\Http\Controllers\Tenant\StaffController;
use App\Http\Controllers\Tenant\StudentController;
use App\Models\ParentProfile;
use App\Models\StaffProfile;
use App\Models\StudentFamilyDetail;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\ParentService;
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

function createSwitchTestTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'switch-'.uniqid(),
        'school_name' => 'Sunrise Model School',
        'email' => 'info@sunrise-'.uniqid().'.test',
        'per_student_rate' => 100,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createStaffWithProfile(string $mobile = '9876543210', string $empCode = 'EMP001', string $password = 'staffpass'): array
{
    $user = TenantUser::create([
        'name' => 'Ramesh Verma',
        'email' => strtolower($empCode).'@sunrise.staff',
        'password' => Hash::make($password),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $profile = StaffProfile::create([
        'user_id' => $user->id,
        'staff_type' => 'teaching',
        'employee_code' => $empCode,
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'gender' => 'male',
        'phone' => $mobile,
        'status' => 'active',
    ]);

    return [$user, $profile];
}

test('login page renders 2-way family portal switch and staff login renders dedicated staff page', function () {
    $enabledTenant = createSwitchTestTenant();

    $this->get("/school/{$enabledTenant->id}/login?portal=parent")
        ->assertOk()
        ->assertDontSee('School / Staff')
        ->assertSee('Parent')
        ->assertSee('Student')
        ->assertSee('id="loginPortalInput" value="parent"', false);

    $this->get("/school/{$enabledTenant->id}/staff/login")
        ->assertOk()
        ->assertSee('School / Staff')
        ->assertSee('id="loginPortalInput" value="staff"', false)
        ->assertDontSee('id="portalSwitcher"', false);

    $disabledTenant = createSwitchTestTenant([
        'parent_portal' => false,
        'student_portal' => true,
    ]);

    $response = $this->get("/school/{$disabledTenant->id}/login?portal=parent")
        ->assertOk()
        ->assertSee('id="loginPortalInput" value="student"', false)
        ->assertSee('Parent Portal is disabled for this school');

    expect($response->getContent())->toContain('id="portal-tab-parent"');
});

test('same mobile number works independently for staff and parent via portal switch', function () {
    $tenant = createSwitchTestTenant();
    [$staffUser] = createStaffWithProfile('9876543210', 'EMP001', 'EMP001');

    $parentUser = TenantUser::create([
        'name' => 'Ramesh Verma',
        'email' => '9876543210@parent.local',
        'password' => Hash::make('ADM-2026-01'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'linked_staff_user_id' => $staffUser->id,
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'mobile' => '9876543210',
        'is_active' => true,
    ]);

    // 1. Staff login page with shared mobile + staff password -> staff dashboard
    $this->post("/school/{$tenant->id}/staff/login", [
        'login' => '9876543210',
        'password' => 'EMP001',
    ])->assertRedirect("/school/{$tenant->id}/staff-dashboard");

    expect(Auth::guard('tenant')->id())->toBe($staffUser->id);

    $this->post("/school/{$tenant->id}/logout")
        ->assertRedirect("/school/{$tenant->id}/staff/login");

    // 2. Parent portal login with shared mobile + parent password -> parent dashboard
    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'parent',
        'login' => '9876543210',
        'password' => 'ADM-2026-01',
    ])->assertRedirect("/school/{$tenant->id}/parent-portal/dashboard");

    expect(Auth::guard('tenant')->id())->toBe($parentUser->id);

    $this->post("/school/{$tenant->id}/logout")
        ->assertRedirect("/school/{$tenant->id}/login");

    // 3. Parent credentials on staff login page return generic error without leaking portal/role
    $this->from("/school/{$tenant->id}/staff/login")
        ->post("/school/{$tenant->id}/staff/login", [
            'login' => '9876543210',
            'password' => 'ADM-2026-01',
        ])
        ->assertRedirect("/school/{$tenant->id}/staff/login")
        ->assertSessionHasErrors('login');

    expect(session('errors')->first('login'))->toBe('These credentials do not match our records.')
        ->and(Auth::guard('tenant')->check())->toBeFalse();

    // 4. Staff credentials on parent tab also return generic error without leaking portal/role
    $this->from("/school/{$tenant->id}/login")
        ->post("/school/{$tenant->id}/login", [
            'portal' => 'parent',
            'login' => '9876543210',
            'password' => 'EMP001',
        ])
        ->assertRedirect("/school/{$tenant->id}/login")
        ->assertSessionHasErrors('login');

    expect(session('errors')->first('login'))->toBe('These credentials do not match our records.')
        ->and(Auth::guard('tenant')->check())->toBeFalse();

    // 5. Deactivated account with valid password also returns generic error
    $staffUser->update(['is_active' => false]);
    $this->from("/school/{$tenant->id}/staff/login")
        ->post("/school/{$tenant->id}/staff/login", [
            'login' => '9876543210',
            'password' => 'EMP001',
        ])
        ->assertRedirect("/school/{$tenant->id}/staff/login")
        ->assertSessionHasErrors('login');

    expect(session('errors')->first('login'))->toBe('These credentials do not match our records.')
        ->and(Auth::guard('tenant')->check())->toBeFalse();

    // 6. Wrong password gives generic error without leaking role
    $this->from("/school/{$tenant->id}/staff/login")
        ->post("/school/{$tenant->id}/staff/login", [
            'login' => '9876543210',
            'password' => 'completely-wrong',
        ])
        ->assertRedirect("/school/{$tenant->id}/staff/login")
        ->assertSessionHasErrors('login');

    expect(session('errors')->first('login'))->toBe('These credentials do not match our records.');
});

test('staff can login with employee code and student can login with admission number under scoped portals', function () {
    $tenant = createSwitchTestTenant();
    [$staffUser] = createStaffWithProfile('9811111111', 'EMP-404', 'secret-staff');

    $studentUser = TenantUser::create([
        'name' => 'Aarav Verma',
        'email' => 'aarav@sunrise.student',
        'password' => Hash::make('ADM-2026-009'),
        'role' => 'student',
        'is_active' => true,
    ]);

    StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-009',
        'first_name' => 'Aarav',
        'last_name' => 'Verma',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->post("/school/{$tenant->id}/staff/login", [
        'login' => 'EMP-404',
        'password' => 'secret-staff',
    ])->assertRedirect("/school/{$tenant->id}/staff-dashboard");

    expect(Auth::guard('tenant')->id())->toBe($staffUser->id);

    $this->post("/school/{$tenant->id}/logout");

    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'student',
        'login' => 'ADM-2026-009',
        'password' => 'ADM-2026-009',
    ])->assertRedirect("/school/{$tenant->id}/student-portal/dashboard");

    expect(Auth::guard('tenant')->id())->toBe($studentUser->id);
});

test('disabling parent portal still allows staff with shared mobile to log into staff portal', function () {
    $tenant = createSwitchTestTenant(['parent_portal' => false]);
    [$staffUser] = createStaffWithProfile('9876500099', 'EMP-77', 'EMP-77');

    $parentUser = TenantUser::create([
        'name' => 'Staff Parent',
        'email' => '9876500099@parent.local',
        'password' => Hash::make('ADM-77'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'linked_staff_user_id' => $staffUser->id,
        'first_name' => 'Staff',
        'last_name' => 'Parent',
        'mobile' => '9876500099',
        'is_active' => true,
    ]);

    // Parent portal tab is denied
    $this->from("/school/{$tenant->id}/login")
        ->post("/school/{$tenant->id}/login", [
            'portal' => 'parent',
            'login' => '9876500099',
            'password' => 'ADM-77',
        ])
        ->assertSessionHasErrors('login');

    expect(Auth::guard('tenant')->check())->toBeFalse();

    // Staff login page still works cleanly with the same mobile
    $this->post("/school/{$tenant->id}/staff/login", [
        'login' => '9876500099',
        'password' => 'EMP-77',
    ])->assertRedirect("/school/{$tenant->id}/staff-dashboard");

    expect(Auth::guard('tenant')->id())->toBe($staffUser->id);
});

test('staff child admission auto-links parent profile and enables in-app navbar portal switching', function () {
    $tenant = createSwitchTestTenant();
    [$staffUser] = createStaffWithProfile('9988776655', 'EMP-900', 'EMP-900');

    $studentUser = TenantUser::create([
        'name' => 'Riya Verma',
        'email' => 'riya@sunrise.student',
        'password' => Hash::make('ADM-900'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-900',
        'first_name' => 'Riya',
        'last_name' => 'Verma',
        'gender' => 'female',
        'status' => 'active',
    ]);

    StudentFamilyDetail::create([
        'student_profile_id' => $student->id,
        'father_name' => 'Ramesh Verma',
        'father_mobile' => '9988776655',
    ]);

    $parentProfile = app(ParentService::class)->createFromStudent($student);

    expect($parentProfile)->not->toBeNull()
        ->and($parentProfile->linked_staff_user_id)->toBe($staffUser->id);

    // 1. Logged in as staff -> sees Switch to Parent Portal button
    $this->actingAs($staffUser, 'tenant')
        ->get("/school/{$tenant->id}/staff-dashboard")
        ->assertOk()
        ->assertSee('Switch to Parent Portal');

    // 2. Switch to Parent Portal via POST
    $this->actingAs($staffUser, 'tenant')
        ->post("/school/{$tenant->id}/portal-switch/parent")
        ->assertRedirect("/school/{$tenant->id}/parent-portal/dashboard");

    expect(Auth::guard('tenant')->id())->toBe($parentProfile->user_id);

    // 3. Inside Parent Portal -> sees Back to Staff Portal button
    $this->get("/school/{$tenant->id}/parent-portal/dashboard")
        ->assertOk()
        ->assertSee('Back to Staff Portal');

    // 4. Switch back to Staff Portal via POST
    $this->post("/school/{$tenant->id}/portal-switch/staff")
        ->assertRedirect("/school/{$tenant->id}/staff-dashboard");

    expect(Auth::guard('tenant')->id())->toBe($staffUser->id);
});

test('direct parent login cannot switch to staff portal without staff-origin session', function () {
    $tenant = createSwitchTestTenant();
    [$staffUser] = createStaffWithProfile('9123456789', 'EMP-123', 'EMP-123');

    $parentUser = TenantUser::create([
        'name' => 'Ramesh Verma',
        'email' => '9123456789@parent.local',
        'password' => Hash::make('ADM-123'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'linked_staff_user_id' => $staffUser->id,
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'mobile' => '9123456789',
        'is_active' => true,
    ]);

    // Direct login as parent
    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'parent',
        'login' => '9123456789',
        'password' => 'ADM-123',
    ])->assertRedirect("/school/{$tenant->id}/parent-portal/dashboard");

    // Must not see Back to Staff Portal or access switchToStaff
    $this->get("/school/{$tenant->id}/parent-portal/dashboard")
        ->assertOk()
        ->assertDontSee('Back to Staff Portal');

    $this->post("/school/{$tenant->id}/portal-switch/staff")
        ->assertForbidden();

    expect(Auth::guard('tenant')->id())->toBe($parentUser->id);
});

test('disabling parent portal blocks in-app portal switching for linked staff', function () {
    $tenant = createSwitchTestTenant(['parent_portal' => false]);
    [$staffUser] = createStaffWithProfile('9000011111', 'EMP-500', 'EMP-500');

    $parentUser = TenantUser::create([
        'name' => 'Ramesh Verma',
        'email' => '9000011111@parent.local',
        'password' => Hash::make('ADM-500'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'linked_staff_user_id' => $staffUser->id,
        'first_name' => 'Ramesh',
        'last_name' => 'Verma',
        'mobile' => '9000011111',
        'is_active' => true,
    ]);

    $this->actingAs($staffUser, 'tenant')
        ->get("/school/{$tenant->id}/staff-dashboard")
        ->assertOk()
        ->assertDontSee('Switch to Parent Portal');

    $this->actingAs($staffUser, 'tenant')
        ->post("/school/{$tenant->id}/portal-switch/parent")
        ->assertForbidden();
});

test('new staff hiring auto-links existing parent profile and admin can manually update link', function () {
    $tenant = createSwitchTestTenant();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'Principal Admin',
        'email' => 'principal@sunrise.test',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Sunita Devi',
        'email' => '9777766666@parent.local',
        'password' => Hash::make('ADM-301'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Sunita',
        'last_name' => 'Devi',
        'mobile' => '9777766666',
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($admin);

    // Create staff member matching existing parent mobile
    $staffReq = Request::create('/staff', 'POST', [
        'employee_code' => 'EMP-301',
        'first_name' => 'Sunita',
        'last_name' => 'Devi',
        'gender' => 'female',
        'staff_type' => 'teaching',
        'phone' => '9777766666',
    ]);
    app(StaffController::class)->store($staffReq);

    $staffProfile = StaffProfile::where('employee_code', 'EMP-301')->firstOrFail();
    expect($parent->fresh()->linked_staff_user_id)->toBe($staffProfile->user_id);

    // Admin unlinks via ParentController::update
    $updateReq = Request::create("/parents/{$parent->id}", 'PUT', [
        'first_name' => 'Sunita',
        'last_name' => 'Devi',
        'mobile' => '9777766666',
        'is_active' => '1',
        'linked_staff_user_id' => '',
    ]);
    app(ParentController::class)->update($updateReq, $parent->fresh());

    expect($parent->fresh()->linked_staff_user_id)->toBeNull();
});

test('student admission stores optional contact email without requiring unique user email and deduplicates generated Login IDs', function () {
    $tenant = createSwitchTestTenant();
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@sunrise.test',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    [$staffUser] = createStaffWithProfile('9666655555', 'EMP-88', 'EMP-88');

    // 1. Submitting staff/parent email as Contact Email succeeds and stores it only on student_profiles.email
    $this->actingAs($admin, 'tenant')
        ->post("/school/{$tenant->id}/students", [
            'admission_number' => 'ADM-CONTACT-1',
            'first_name' => 'Kabir',
            'last_name' => 'Verma',
            'gender' => 'male',
            'email' => $staffUser->email,
        ])
        ->assertRedirect();

    $kabir = StudentProfile::where('admission_number', 'ADM-CONTACT-1')->firstOrFail();
    expect($kabir->email)->toBe($staffUser->email)
        ->and($kabir->user->email)->toBeNull()
        ->and($kabir->user->login_id)->toStartWith('ST-KV');

    // 2. Two students with identical names, DOB, and blank email both succeed with unique Login IDs
    $req1 = Request::create('/students', 'POST', [
        'admission_number' => 'ADM-SAME-1',
        'first_name' => 'Ananya',
        'last_name' => 'Sharma',
        'gender' => 'female',
        'date_of_birth' => '2012-05-14',
    ]);
    Auth::guard('tenant')->login($admin);
    app(StudentController::class)->store($req1);

    $req2 = Request::create('/students', 'POST', [
        'admission_number' => 'ADM-SAME-2',
        'first_name' => 'Ananya',
        'last_name' => 'Sharma',
        'gender' => 'female',
        'date_of_birth' => '2012-05-14',
    ]);
    app(StudentController::class)->store($req2);

    $s1 = StudentProfile::where('admission_number', 'ADM-SAME-1')->firstOrFail();
    $s2 = StudentProfile::where('admission_number', 'ADM-SAME-2')->firstOrFail();

    expect($s1->user->login_id)->not->toBe($s2->user->login_id)
        ->and($s1->user->login_id)->toStartWith('ST-AS')
        ->and($s2->user->login_id)->toStartWith('ST-AS')
        ->and($s1->user->email)->toBeNull()
        ->and($s2->user->email)->toBeNull();
});

test('forgot password page shows contact your school message and school helpdesk details', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'forgot-'.uniqid(),
        'school_name' => 'Vidya Niketan Public School',
        'email' => 'office@vidyaniketan.test',
        'phone' => '9876501234',
        'address_line1' => '12 Station Road',
        'city' => 'Jaipur',
        'per_student_rate' => 100,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    $this->get("/school/{$tenant->id}/forgot-password")
        ->assertOk()
        ->assertSee('Vidya Niketan Public School')
        ->assertSee('Please contact your school to reset your password.')
        ->assertSee('9876501234')
        ->assertSee('office@vidyaniketan.test')
        ->assertSee('12 Station Road, Jaipur')
        ->assertSee('Back to Sign In')
        ->assertDontSee('Parents &amp; Students', false)
        ->assertDontSee('Admission Number')
        ->assertDontSee('Send Reset Link');

    $minimalTenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'forgot-min-'.uniqid(),
        'school_name' => 'Minimal Academy',
        'email' => '',
        'per_student_rate' => 100,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
    ]));

    $minimalTenant->domains()->create(['domain' => $minimalTenant->id.'.school-saas.test']);

    $this->get("/school/{$minimalTenant->id}/forgot-password")
        ->assertOk()
        ->assertSee('Minimal Academy')
        ->assertSee('Please contact your school to reset your password.')
        ->assertSee('Visit or call your school office')
        ->assertDontSee('Parents &amp; Students', false);
});

test('login pages omit password hint info and show forgot password link across family and staff portals', function () {
    $tenant = createSwitchTestTenant();

    $urls = [
        "/school/{$tenant->id}/staff/login",
        "/school/{$tenant->id}/login?portal=parent",
        "/school/{$tenant->id}/login?portal=student",
    ];

    foreach ($urls as $url) {
        $response = $this->get($url)
            ->assertOk()
            ->assertSee('Forgot Password?')
            ->assertSee('id="forgotPasswordLink"', false)
            ->assertDontSee('id="portalHintBox"', false)
            ->assertDontSee('First-time password is your')
            ->assertDontSee('Sign in with your staff email');

        expect($response->getContent())->not->toContain('small text-decoration-none d-none');
    }
});
