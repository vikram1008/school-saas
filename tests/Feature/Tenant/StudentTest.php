<?php

use App\Http\Controllers\Tenant\StudentController;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StudentAddress;
use App\Models\StudentFamilyDetail;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Stancl\Tenancy\Contracts\Tenant;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('student profile can be created and linked to tenant user', function () {
    $user = TenantUser::create([
        'name' => 'Rahul Sharma',
        'email' => 'rahul@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-2026-001',
        'first_name' => 'Rahul',
        'last_name' => 'Sharma',
        'first_name_hi' => 'राहुल',
        'last_name_hi' => 'शर्मा',
        'gender' => 'male',
        'status' => 'active',
    ]);

    expect($student->admission_number)->toBe('ADM-2026-001')
        ->and($student->user_id)->toBe($user->id)
        ->and($user->studentProfile->id)->toBe($student->id);
});

test('student localized fields use Hindi for Hindi locales and fall back to English when blank', function () {
    $originalLocale = app()->getLocale();

    try {
        $student = StudentProfile::make([
            'first_name' => 'Aarav',
            'first_name_hi' => 'आरव',
            'last_name' => 'Sharma',
            'last_name_hi' => '   ',
            'dob_in_words' => 'Fifteenth March Two Thousand Ten',
            'dob_in_words_hi' => null,
        ]);
        $family = StudentFamilyDetail::make([
            'father_name' => 'Ramesh Sharma',
            'father_name_hi' => 'रमेश शर्मा',
        ]);

        app()->setLocale('hi');

        expect($student->localized_full_name)->toBe('आरव Sharma')
            ->and($student->localized('dob_in_words'))->toBe('Fifteenth March Two Thousand Ten')
            ->and($family->localized('father_name'))->toBe('रमेश शर्मा');

        app()->setLocale('hinglish');

        expect($student->localized_full_name)->toBe('आरव Sharma')
            ->and($family->localized('father_name'))->toBe('रमेश शर्मा');

        app()->setLocale('en');

        expect($student->localized_full_name)->toBe('Aarav Sharma')
            ->and($family->localized('father_name'))->toBe('Ramesh Sharma');
    } finally {
        app()->setLocale($originalLocale);
    }
});

test('student promotion properly updates academic year and class', function () {
    $user = TenantUser::create([
        'name' => 'Aarav Patel',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $year2025 = AcademicYear::create([
        'name' => '2025-2026',
        'start_date' => '2025-04-01',
        'end_date' => '2026-03-31',
        'is_active' => false,
    ]);

    $year2026 = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 9, 'academic_year_id' => $year2025->id]);
    $class10 = SchoolClass::create(['name' => 'Class 10', 'order' => 10, 'academic_year_id' => $year2026->id]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-2025-099',
        'first_name' => 'Aarav',
        'last_name' => 'Patel',
        'academic_year_id' => $year2025->id,
        'class_id' => $class9->id,
        'status' => 'active',
    ]);

    // Perform promotion to Class 10 in 2026-2027
    $student->update([
        'academic_year_id' => $year2026->id,
        'class_id' => $class10->id,
    ]);

    $student->refresh();

    expect($student->academic_year_id)->toBe($year2026->id)
        ->and($student->class_id)->toBe($class10->id)
        ->and($student->status)->toBe('active');
});

test('student details page renders with login info and wrapping tabs', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Kavya Verma',
        'email' => 'kavya@wishcraft.student',
        'password' => Hash::make('ADM-2026-003'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft',
        'school_name' => 'Wishcraft Academy',
        'email' => 'info@wishcraft.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-003',
        'sr_number' => 'SR-303',
        'first_name' => 'Kavya',
        'last_name' => 'Verma',
        'first_name_hi' => 'काव्या',
        'last_name_hi' => 'वर्मा',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $controller = app(StudentController::class);
    $response = $controller->show($student);

    expect($response->getName())->toBe('tenant.students.show')
        ->and($response->getData()['student']->id)->toBe($student->id);

    $html = $response->render();
    expect($html)->toContain('Kavya Verma')
        ->and($html)->toContain('ADM-2026-003')
        ->and($html)->toContain('Portal Login Info')
        ->and($html)->toContain('kavya@wishcraft.student')
        ->and($html)->toContain('Documents')
        ->and(html_entity_decode($html))->toContain('Login & Access');
});

test('student show page renders string and pre-formatted annual incomes safely', function () {
    $admin = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin2@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Patel',
        'email' => 'aarav@wishcraft.student',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft-2',
        'school_name' => 'Wishcraft Academy',
        'email' => 'info2@wishcraft.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-004',
        'sr_number' => 'SR-304',
        'first_name' => 'Aarav',
        'last_name' => 'Patel',
        'gender' => 'male',
        'status' => 'active',
    ]);

    StudentFamilyDetail::create([
        'student_profile_id' => $student->id,
        'father_name' => 'Ramesh Patel',
        'father_annual_income' => '₹ 800000',
        'mother_name' => 'Sunita Patel',
        'mother_annual_income' => '5 LPA',
    ]);

    $html = app(StudentController::class)->show($student)->render();

    expect($html)->toContain('₹800,000')
        ->and($html)->toContain('5 LPA');
});

test('students index page renders responsive DataTable with expand control column', function () {
    config(['tenancy.bootstrappers' => []]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft-dt-'.uniqid(),
        'school_name' => 'Wishcraft Academy',
        'email' => 'dt@wishcraft.test',
        'per_student_rate' => 150.00,
        'is_active' => true,
    ]));

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-dt@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/students");

    $response->assertSuccessful()
        ->assertSee('id="studentsTable"', false)
        ->assertSee('id="filtersForm" data-no-loading="true"', false)
        ->assertSee('id="applyStudentsFilterBtn"', false)
        ->assertSee('datatables-basic', false)
        ->assertSee('datatables-bootstrap5', false)
        ->assertSee('responsive', false)
        ->assertSee('studentsEmptyStateTpl', false)
        ->assertSee("type: 'column'", false)
        ->assertDontSee('<div class="table-responsive">', false);
});

test('students DataTable endpoint supports pagination, filtering, quick search, sorting, and permission scoping', function () {
    config(['tenancy.bootstrappers' => []]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft-api-'.uniqid(),
        'school_name' => 'Wishcraft Academy',
        'email' => 'api@wishcraft.test',
        'per_student_rate' => 150.00,
        'is_active' => true,
    ]));

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-api@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class10 = SchoolClass::create(['name' => 'Class 10', 'order' => 10, 'academic_year_id' => $year->id]);
    $class9 = SchoolClass::create(['name' => 'Class 9', 'order' => 9, 'academic_year_id' => $year->id]);
    $secA = Section::create(['class_id' => $class10->id, 'name' => 'A', 'order' => 1]);
    $secB = Section::create(['class_id' => $class9->id, 'name' => 'B', 'order' => 1]);

    for ($i = 1; $i <= 12; $i++) {
        $u = TenantUser::create([
            'name' => "Student {$i}",
            'email' => "student{$i}@wishcraft.test",
            'password' => Hash::make('password'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $profile = StudentProfile::create([
            'user_id' => $u->id,
            'admission_number' => sprintf('ADM-%03d', $i),
            'sr_number' => sprintf('SR-%03d', $i),
            'first_name' => sprintf('Student%02d', $i),
            'last_name' => 'Kumar',
            'academic_year_id' => $year->id,
            'class_id' => $i <= 10 ? $class10->id : $class9->id,
            'section_id' => $i <= 10 ? $secA->id : $secB->id,
            'phone' => '98765432'.sprintf('%02d', $i),
            'status' => $i === 12 ? 'inactive' : 'active',
        ]);

        StudentFamilyDetail::create([
            'student_profile_id' => $profile->id,
            'father_name' => $i === 5 ? 'Mahesh Verma' : "Father {$i}",
            'father_mobile' => '90000000'.sprintf('%02d', $i),
        ]);
    }

    // Page 1 (10 per page)
    $page1 = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/students?draw=1&start=0&length=10&order[0][column]=2&order[0][dir]=asc");

    $page1->assertSuccessful()
        ->assertJson([
            'draw' => 1,
            'recordsTotal' => 12,
            'recordsFiltered' => 12,
        ]);
    expect($page1->json('data'))->toHaveCount(10)
        ->and($page1->json('data.0.full_name'))->toBe('Student01 Kumar')
        ->and($page1->json('data.0.edit_url'))->not->toBeNull()
        ->and($page1->json('data.0.destroy_url'))->not->toBeNull();

    // Page 2 (remaining 2)
    $page2 = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/students?draw=2&start=10&length=10&order[0][column]=2&order[0][dir]=asc");

    $page2->assertSuccessful()
        ->assertJson([
            'draw' => 2,
            'recordsTotal' => 12,
            'recordsFiltered' => 12,
        ]);
    expect($page2->json('data'))->toHaveCount(2);

    // Filter card + DataTable search[value] (father name search)
    $filtered = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/students?draw=3&start=0&length=10&class_id={$class10->id}&section_id={$secA->id}&status=active&search[value]=Mahesh");

    $filtered->assertSuccessful()
        ->assertJson([
            'draw' => 3,
            'recordsTotal' => 12,
            'recordsFiltered' => 1,
        ]);
    expect($filtered->json('data.0.full_name'))->toBe('Student05 Kumar')
        ->and($filtered->json('data.0.father_name'))->toBe('Mahesh Verma');

    // Sort by name descending
    $sortedDesc = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/students?draw=4&start=0&length=1&order[0][column]=2&order[0][dir]=desc");

    $sortedDesc->assertSuccessful();
    expect($sortedDesc->json('data.0.full_name'))->toBe('Student12 Kumar');

    // View-only teacher scoped to class 9 does not get edit/destroy URLs or class 10 students
    $teacher = TenantUser::create([
        'name' => 'Scoped Teacher',
        'email' => 'teacher-api@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);
    StaffPermission::create([
        'user_id' => $teacher->id,
        'can_view_students' => true,
        'can_manage_students' => false,
        'can_collect_fees' => false,
        'can_view_fee_reports' => false,
    ]);
    $class9->update(['class_teacher_id' => $teacher->id]);

    $teacherResponse = $this->actingAs($teacher, 'tenant')
        ->getJson("/school/{$tenant->id}/students?draw=5&start=0&length=10");

    $teacherResponse->assertSuccessful()
        ->assertJson([
            'draw' => 5,
            'recordsTotal' => 2,
            'recordsFiltered' => 2,
        ]);
    expect($teacherResponse->json('data.0.edit_url'))->toBeNull()
        ->and($teacherResponse->json('data.0.destroy_url'))->toBeNull();
});

test('student edit page renders safely when legacy address column is a string', function () {
    config(['tenancy.bootstrappers' => []]);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-edit@wishcraft.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Rohan Meena',
        'email' => 'rohan@wishcraft.student',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $tenant = App\Models\Tenant::withoutEvents(fn () => App\Models\Tenant::create([
        'id' => 'wishcraft-edit-'.uniqid(),
        'school_name' => 'Wishcraft Academy',
        'email' => 'edit@wishcraft.test',
        'per_student_rate' => 150.00,
        'is_active' => true,
    ]));

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-099',
        'first_name' => 'Rohan',
        'last_name' => 'Meena',
        'gender' => 'male',
        'status' => 'active',
        'address' => '12 Station Road',
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/students/{$student->id}/edit")
        ->assertSuccessful()
        ->assertSee('Rohan Meena');

    StudentAddress::create([
        'student_profile_id' => $student->id,
        'perm_house_no' => 'B-42',
        'perm_street' => 'Station Road',
        'perm_village_city' => 'Jaipur',
        'perm_pincode' => '302001',
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/students/{$student->id}/edit")
        ->assertSuccessful()
        ->assertSee('B-42')
        ->assertSee('Station Road')
        ->assertSee('302001');
});
