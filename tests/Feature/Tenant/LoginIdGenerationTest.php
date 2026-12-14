<?php

use App\Exports\StudentsExport;
use App\Http\Controllers\Tenant\ParentController;
use App\Http\Controllers\Tenant\StudentController;
use App\Imports\StudentsImport;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\LoginCredentialService;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

function createLoginIdTenant(): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'loginid-'.uniqid(),
        'school_name' => 'Sunrise Model School',
        'email' => 'info@sunrise-'.uniqid().'.test',
        'per_student_rate' => 100,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return $tenant;
}

test('student admission generates unique Login IDs, contact email only, and structured default password', function () {
    $tenant = createLoginIdTenant();

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@sunrise.test',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'tenant');

    // Admit two students with identical names, same DOB, and same parent mobile
    $response1 = $this->post("/school/{$tenant->id}/students", [
        'admission_number' => 'ADM-2026-101',
        'first_name' => 'Rahul',
        'last_name' => 'Sharma',
        'gender' => 'male',
        'date_of_birth' => '2012-08-15',
        'email' => 'family@example.com',
        'father_name' => 'Suresh Sharma',
        'father_mobile' => '9876543210',
    ]);

    $response2 = $this->post("/school/{$tenant->id}/students", [
        'admission_number' => 'ADM-2026-102',
        'first_name' => 'Rahul',
        'last_name' => 'Sharma',
        'gender' => 'male',
        'date_of_birth' => '2012-08-15',
        'email' => 'family@example.com',
        'father_name' => 'Suresh Sharma',
        'father_mobile' => '9876543210',
    ]);

    $response1->assertRedirect();
    $response2->assertRedirect();

    $s1 = StudentProfile::with('user', 'parents.user')->where('admission_number', 'ADM-2026-101')->firstOrFail();
    $s2 = StudentProfile::with('user', 'parents.user')->where('admission_number', 'ADM-2026-102')->firstOrFail();

    $expectedYear = substr((string) now()->year, -2);
    $expectedStudentPwd = 'Rahu@15082012';
    $expectedParentPwd = 'Sure@3210'.$expectedYear;

    // Unique Login IDs, no synthetic emails, shared Contact Email allowed
    expect($s1->user->login_id)->toMatch("/^ST-RS{$expectedYear}-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/")
        ->and($s2->user->login_id)->toMatch("/^ST-RS{$expectedYear}-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/")
        ->and($s1->user->login_id)->not->toBe($s2->user->login_id)
        ->and($s1->user->email)->toBeNull()
        ->and($s2->user->email)->toBeNull()
        ->and($s1->email)->toBe('family@example.com')
        ->and($s2->email)->toBe('family@example.com')
        ->and(Hash::check($expectedStudentPwd, $s1->user->password))->toBeTrue()
        ->and(Hash::check($expectedStudentPwd, $s2->user->password))->toBeTrue();

    // Parent account auto-created once with PR- Login ID and shared across siblings
    $parent1 = $s1->parents->first();
    $parent2 = $s2->parents->first();

    expect($parent1)->not->toBeNull()
        ->and($parent1->id)->toBe($parent2->id)
        ->and($parent1->user->login_id)->toMatch("/^PR-SS{$expectedYear}-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/")
        ->and($parent1->user->email)->toBeNull()
        ->and(Hash::check($expectedParentPwd, $parent1->user->password))->toBeTrue();
});

test('students and parents can log in with Login ID case-insensitively', function () {
    $tenant = createLoginIdTenant();

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@sunrise.test',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("/school/{$tenant->id}/students", [
            'admission_number' => 'ADM-2026-201',
            'first_name' => 'Priya',
            'last_name' => 'Mehta',
            'gender' => 'female',
            'date_of_birth' => '2013-03-09',
            'father_name' => 'Rajesh Mehta',
            'father_mobile' => '9123456780',
        ])
        ->assertRedirect();

    $student = StudentProfile::with('user', 'parents.user')->where('admission_number', 'ADM-2026-201')->firstOrFail();
    $parent = $student->parents->firstOrFail();
    $studentLoginId = $student->user->login_id;
    $parentLoginId = $parent->user->login_id;
    $expectedYear = substr((string) now()->year, -2);

    Auth::guard('tenant')->logout();

    // Student login with lowercase Login ID
    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'student',
        'login' => strtolower($studentLoginId),
        'password' => 'Priy@09032013',
    ])->assertRedirect("/school/{$tenant->id}/student-portal/dashboard");

    expect(Auth::guard('tenant')->id())->toBe($student->user_id);

    $this->post("/school/{$tenant->id}/logout");

    // Parent login with lowercase Login ID
    $this->post("/school/{$tenant->id}/login", [
        'portal' => 'parent',
        'login' => strtolower($parentLoginId),
        'password' => 'Raje@6780'.$expectedYear,
    ])->assertRedirect("/school/{$tenant->id}/parent-portal/dashboard");

    expect(Auth::guard('tenant')->id())->toBe($parent->user_id);

    // Login page shows Login ID labels instead of Admission No. / Email
    $this->post("/school/{$tenant->id}/logout");
    $this->get("/school/{$tenant->id}/login?portal=student")
        ->assertOk()
        ->assertSee('Login ID')
        ->assertDontSee('Admission No. or Email');
});

test('student and parent password resets fall back to generated default passwords and pages show Login ID', function () {
    $tenant = createLoginIdTenant();

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@sunrise.test',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("/school/{$tenant->id}/students", [
            'admission_number' => 'ADM-2026-301',
            'first_name' => 'Kavya',
            'last_name' => 'Joshi',
            'gender' => 'female',
            'date_of_birth' => null,
            'father_name' => 'Deepak Joshi',
            'father_mobile' => '9988776655',
        ])
        ->assertRedirect();

    $student = StudentProfile::with('user', 'parents.user')->where('admission_number', 'ADM-2026-301')->firstOrFail();
    $parent = $student->parents->firstOrFail();

    // Change passwords away from defaults first
    $student->user->update(['password' => Hash::make('custom-pass-1')]);
    $parent->user->update(['password' => Hash::make('custom-pass-2')]);

    // Blank reset restores generated defaults
    app(StudentController::class)->resetPassword(Request::create('/reset', 'POST'), $student->fresh());
    app(ParentController::class)->resetPassword(Request::create('/reset', 'POST'), $parent->fresh());

    $service = app(LoginCredentialService::class);
    $expectedStudentDefault = $service->defaultStudentPassword($student->fresh());
    $expectedParentDefault = $service->defaultParentPassword($parent->fresh(), $student->fresh());

    expect(Hash::check($expectedStudentDefault, $student->user->fresh()->password))->toBeTrue()
        ->and(Hash::check($expectedParentDefault, $parent->user->fresh()->password))->toBeTrue();

    // Show pages render Login ID and generated default passwords
    $studentHtml = app(StudentController::class)->show($student->fresh())->render();
    $parentHtml = app(ParentController::class)->show($parent->fresh())->render();

    expect($studentHtml)->toContain($student->user->login_id)
        ->and($studentHtml)->toContain($expectedStudentDefault)
        ->and($studentHtml)->toContain('Contact Email')
        ->and($parentHtml)->toContain($parent->user->login_id)
        ->and($parentHtml)->toContain($expectedParentDefault);
});

test('students import and export handle Login ID and Contact Email cleanly', function () {
    createLoginIdTenant();

    $import = new StudentsImport;
    $import->collection(collect([
        [
            'admission_number' => 'IMP-2026-01',
            'first_name' => 'Arjun',
            'last_name' => 'Nair',
            'gender' => 'male',
            'date_of_birth' => '12/04/2014',
            'contact_email' => 'arjun.contact@example.com',
            'father_name' => 'Vikram Nair',
            'father_mobile' => '9876501122',
        ],
    ]));

    expect($import->errors)->toBeEmpty()
        ->and($import->imported)->toHaveCount(1);

    $student = StudentProfile::with('user')->where('admission_number', 'IMP-2026-01')->firstOrFail();

    expect($student->user->login_id)->toStartWith('ST-AN')
        ->and($student->user->email)->toBeNull()
        ->and($student->email)->toBe('arjun.contact@example.com')
        ->and(Hash::check('Arju@12042014', $student->user->password))->toBeTrue();

    $export = new StudentsExport;
    $headings = $export->headings();
    $mapped = $export->map($student);

    expect($headings)->toContain('Login ID')
        ->and($headings)->toContain('Contact Email')
        ->and($mapped)->toContain($student->user->login_id)
        ->and($mapped)->toContain('arjun.contact@example.com');
});

test('migration backfill assigns Login IDs to legacy synthetic student and parent emails', function () {
    createLoginIdTenant();

    // Rollback only our login_id migration on tenant connection to simulate legacy pre-migration records
    $this->artisan('migrate:rollback', [
        '--path' => 'database/migrations/tenant/2026_12_14_000001_add_login_id_to_users_table.php',
        '--database' => 'tenant',
        '--step' => 1,
    ]);

    $staffId = DB::connection('tenant')->table('users')->insertGetId([
        'name' => 'Teacher One',
        'email' => 'teacher@school.test',
        'password' => Hash::make('secret'),
        'role' => 'teacher',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $legacyStudentUserId = DB::connection('tenant')->table('users')->insertGetId([
        'name' => 'Meera Iyer',
        'email' => 'meera@demo.student',
        'password' => Hash::make('ADM-OLD-1'),
        'role' => 'student',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('tenant')->table('student_profiles')->insert([
        'user_id' => $legacyStudentUserId,
        'admission_number' => 'ADM-OLD-1',
        'first_name' => 'Meera',
        'last_name' => 'Iyer',
        'gender' => 'female',
        'admission_year' => 2025,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $legacyParentUserId = DB::connection('tenant')->table('users')->insertGetId([
        'name' => 'Karan Iyer',
        'email' => '9876543219@parent.local',
        'password' => Hash::make('ADM-OLD-1'),
        'role' => 'parent',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('tenant')->table('parent_profiles')->insert([
        'user_id' => $legacyParentUserId,
        'first_name' => 'Karan',
        'last_name' => 'Iyer',
        'mobile' => '9876543219',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Re-run migration on tenant connection
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant/2026_12_14_000001_add_login_id_to_users_table.php',
        '--database' => 'tenant',
    ]);

    $staff = TenantUser::findOrFail($staffId);
    $studentUser = TenantUser::findOrFail($legacyStudentUserId);
    $parentUser = TenantUser::findOrFail($legacyParentUserId);

    expect($staff->login_id)->toBeNull()
        ->and($staff->email)->toBe('teacher@school.test')
        ->and($studentUser->login_id)->toStartWith('ST-MI25-')
        ->and($studentUser->email)->toBeNull()
        ->and($parentUser->login_id)->toStartWith('PR-KI')
        ->and($parentUser->email)->toBeNull();
});

test('non-ASCII and single-word names still generate valid Login IDs and >= 6 char default passwords', function () {
    $service = app(LoginCredentialService::class);

    $loginId1 = $service->generateStudentLoginId('राहुल', 'शर्मा', 2026);
    $loginId2 = $service->generateParentLoginId('Om', '', 2026);
    $loginId3 = $service->generateStudentLoginId('123', '456', 2026);

    $pwdStudent = $service->defaultStudentPasswordFromDetails('राहुल', null, 2026, '12');
    $pwdFallback = $service->defaultStudentPasswordFromDetails('123', null, 2026, '12');
    $pwdParent = $service->defaultParentPasswordFromDetails('Om', '98', 2026);

    expect($loginId1)->toMatch('/^ST-RS26-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/')
        ->and($loginId2)->toMatch('/^PR-OM26-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/')
        ->and($loginId3)->toMatch('/^ST-ST26-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/')
        ->and(strlen($pwdStudent))->toBeGreaterThanOrEqual(6)
        ->and(strlen($pwdFallback))->toBeGreaterThanOrEqual(6)
        ->and(strlen($pwdParent))->toBeGreaterThanOrEqual(6);
});
