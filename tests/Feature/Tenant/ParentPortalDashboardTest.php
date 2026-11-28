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

uses(RefreshDatabase::class);

beforeEach(function () {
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
