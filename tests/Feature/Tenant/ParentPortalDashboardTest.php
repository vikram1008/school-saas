<?php

use App\Http\Controllers\Tenant\ParentPortalController;
use App\Models\AcademicYear;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('parent portal dashboard renders centered icons, notice modals, and kpi indicators', function () {
    $parentUser = TenantUser::create([
        'name' => 'Suresh Patel',
        'email' => 'suresh@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Greenwood Public School',
        'email' => 'admin@greenwood.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($parentUser);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Grade 8',
        'order' => 8,
        'academic_year_id' => $year->id,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Patel',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-8801',
        'class_id' => $class->id,
        'first_name' => 'Aarav',
        'last_name' => 'Patel',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Patel',
        'relation' => 'father',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $notice = Notice::create([
        'title' => 'Annual Sports Day 2026',
        'title_hi' => 'वार्षिक खेल दिवस 2026',
        'content' => 'The Annual Sports Day will be held on December 15th on the school grounds.',
        'content_hi' => 'वार्षिक खेल दिवस 15 दिसंबर को विद्यालय प्रांगण में आयोजित होगा।',
        'visible_to' => 'parents',
        'published_by' => $parentUser->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    $controller = app(ParentPortalController::class);
    $view = $controller->dashboard();
    $html = $view->render();

    // Verify KPI headers have centered avatar-initial structure
    expect($html)->toContain('avatar-initial rounded-circle')
        ->and($html)->toContain('tabler-calendar-check')
        ->and($html)->toContain('tabler-currency-rupee')
        ->and($html)->toContain('tabler-award')
        // Verify Recent Notices section renders notice card and centered bell icon
        ->and($html)->toContain('Annual Sports Day 2026')
        ->and($html)->toContain('tabler-bell')
        ->and($html)->toContain('data-bs-target="#noticeModal'.$notice->id.'"')
        ->and($html)->toContain('View Full Notice / पूरा देखें')
        // Verify Notice Modal popup is rendered with full message and content
        ->and($html)->toContain('id="noticeModal'.$notice->id.'"')
        ->and($html)->toContain('The Annual Sports Day will be held on December 15th on the school grounds.')
        ->and($html)->toContain('वार्षिक खेल दिवस 15 दिसंबर को विद्यालय प्रांगण में आयोजित होगा।')
        ->and($html)->toContain('View in All Notices Page');
});

test('parent portal notices page renders notices list with anchors', function () {
    $parentUser = TenantUser::create([
        'name' => 'Suresh Patel',
        'email' => 'suresh2@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Greenwood Public School',
        'email' => 'admin2@greenwood.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($parentUser);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Patel',
        'relation' => 'father',
    ]);

    $notice = Notice::create([
        'title' => 'Winter Vacation Announcement',
        'content' => 'School will remain closed for winter vacation from Jan 1 to Jan 10.',
        'visible_to' => 'all',
        'published_by' => $parentUser->id,
        'published_at' => now(),
        'is_published' => true,
    ]);

    $controller = app(ParentPortalController::class);
    $view = $controller->notices();
    $html = $view->render();

    expect($html)->toContain('id="notice-'.$notice->id.'"')
        ->and($html)->toContain('Winter Vacation Announcement')
        ->and($html)->toContain('School will remain closed for winter vacation from Jan 1 to Jan 10.');
});

test('parent portal renders shared empty state component when empty', function () {
    $parentUser = TenantUser::create([
        'name' => 'Empty Parent',
        'email' => 'empty@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Greenwood Public School',
        'email' => 'admin3@greenwood.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($parentUser);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Empty',
        'last_name' => 'Parent',
        'relation' => 'father',
    ]);

    $controller = app(ParentPortalController::class);
    $dashboardHtml = $controller->dashboard()->render();
    $noticesHtml = $controller->notices()->render();

    expect($dashboardHtml)->toContain('app-empty-state')
        ->and($dashboardHtml)->toContain('No Children Linked')
        ->and($noticesHtml)->toContain('app-empty-state')
        ->and($noticesHtml)->toContain('No Active Notices');
});

test('multi-child dashboard collapses child details by default and provides expand controls and view details links', function () {
    $parentUser = TenantUser::create([
        'name' => 'Meera Nair',
        'email' => 'meera@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Greenwood Public School',
        'email' => 'admin4@greenwood.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($parentUser);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class5 = SchoolClass::create(['name' => 'Grade 5', 'order' => 5, 'academic_year_id' => $year->id]);
    $class8 = SchoolClass::create(['name' => 'Grade 8', 'order' => 8, 'academic_year_id' => $year->id]);

    $childOneUser = TenantUser::create([
        'name' => 'Diya Nair',
        'email' => 'diya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $childTwoUser = TenantUser::create([
        'name' => 'Kabir Nair',
        'email' => 'kabir@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $childOne = StudentProfile::create([
        'user_id' => $childOneUser->id,
        'admission_number' => 'ADM-501',
        'class_id' => $class5->id,
        'first_name' => 'Diya',
        'last_name' => 'Nair',
        'status' => 'active',
        'academic_year_id' => $year->id,
    ]);

    $childTwo = StudentProfile::create([
        'user_id' => $childTwoUser->id,
        'admission_number' => 'ADM-802',
        'class_id' => $class8->id,
        'first_name' => 'Kabir',
        'last_name' => 'Nair',
        'status' => 'active',
        'academic_year_id' => $year->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Meera',
        'last_name' => 'Nair',
        'relation' => 'mother',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $childOne->id,
        'relationship' => 'mother',
        'is_primary' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $childTwo->id,
        'relationship' => 'mother',
        'is_primary' => true,
    ]);

    $html = app(ParentPortalController::class)->dashboard()->render();

    expect($html)->toContain('2 Children')
        ->and($html)->toContain('id="ppToggleAllBtn"')
        ->and($html)->toContain('Expand All')
        ->and($html)->toContain('Quick View')
        ->and($html)->toContain('View Details')
        ->and($html)->toContain('id="childDetails'.$childOne->id.'"')
        ->and($html)->toContain('id="childDetails'.$childTwo->id.'"')
        ->and($html)->toContain('aria-expanded="false"')
        ->and($html)->not->toContain('pp-child-collapse show')
        ->and($html)->toContain(route('tenant.parent-portal.child', $childOne->id))
        ->and($html)->toContain(route('tenant.parent-portal.child', $childTwo->id));
});

test('parent can view dedicated child details page with sibling switcher and cannot view unlinked child', function () {
    $parentUser = TenantUser::create([
        'name' => 'Ramesh Kulkarni',
        'email' => 'ramesh@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'school-'.uniqid(),
        'school_name' => 'Greenwood Public School',
        'email' => 'admin5@greenwood.test',
        'per_student_rate' => 100.00,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($parentUser);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class6 = SchoolClass::create(['name' => 'Grade 6', 'order' => 6, 'academic_year_id' => $year->id]);
    $class9 = SchoolClass::create(['name' => 'Grade 9', 'order' => 9, 'academic_year_id' => $year->id]);

    $childOneUser = TenantUser::create([
        'name' => 'Riya Kulkarni',
        'email' => 'riya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $childTwoUser = TenantUser::create([
        'name' => 'Vivaan Kulkarni',
        'email' => 'vivaan@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $unlinkedUser = TenantUser::create([
        'name' => 'Stranger Student',
        'email' => 'stranger@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $childOne = StudentProfile::create([
        'user_id' => $childOneUser->id,
        'admission_number' => 'ADM-601',
        'sr_number' => 'SR-601',
        'class_id' => $class6->id,
        'first_name' => 'Riya',
        'last_name' => 'Kulkarni',
        'blood_group' => 'O+',
        'gender' => 'female',
        'status' => 'active',
        'academic_year_id' => $year->id,
    ]);

    $childTwo = StudentProfile::create([
        'user_id' => $childTwoUser->id,
        'admission_number' => 'ADM-901',
        'class_id' => $class9->id,
        'first_name' => 'Vivaan',
        'last_name' => 'Kulkarni',
        'status' => 'active',
        'academic_year_id' => $year->id,
    ]);

    $unlinkedChild = StudentProfile::create([
        'user_id' => $unlinkedUser->id,
        'admission_number' => 'ADM-999',
        'class_id' => $class9->id,
        'first_name' => 'Stranger',
        'last_name' => 'Student',
        'status' => 'active',
        'academic_year_id' => $year->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Ramesh',
        'last_name' => 'Kulkarni',
        'relation' => 'father',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $childOne->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $childTwo->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $controller = app(ParentPortalController::class);
    $view = $controller->childDetails($childOne->id);
    $html = $view->render();

    expect($view->name())->toBe('tenant.parent-portal.child-details')
        ->and($html)->toContain('Riya Kulkarni')
        ->and($html)->toContain('Select Child:')
        ->and($html)->toContain('Vivaan (Grade 9)')
        ->and($html)->toContain('SR-601')
        ->and($html)->toContain('O+')
        ->and($html)->toContain('Student Profile Details');

    expect(fn () => $controller->childDetails($unlinkedChild->id))
        ->toThrow(HttpException::class);

    // Path-based and domain-based routes both resolve cleanly
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$tenant->id}.school-saas.test/parent-portal/children/{$childOne->id}")
        ->assertSuccessful()
        ->assertSee('Riya Kulkarni');

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/children/{$childTwo->id}")
        ->assertSuccessful()
        ->assertSee('Vivaan Kulkarni');
});
