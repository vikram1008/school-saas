<?php

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ParentProfile;
use App\Models\PortalBanner;
use App\Models\PortalBannerSetting;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\PortalBannerService;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

function createBannerTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'bnr-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'school_name_hi' => 'सनराइज पब्लिक स्कूल',
        'email' => 'info@sunrise-'.uniqid().'.test',
        'phone' => '+91 98765 43210',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'timezone' => 'Asia/Kolkata',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createBannerUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function seedBannerAcademicYear(): AcademicYear
{
    return AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
        'description' => 'Academic Session 2026-27',
    ]);
}

test('portal_banners module is registered in config and ModuleRegistry with staff permissions', function () {
    expect(ModuleRegistry::keys())->toContain('portal_banners')
        ->and(ModuleRegistry::meta('portal_banners')['label'])->toBe('Portal Banners & Greetings')
        ->and(ModuleRegistry::modulesForStaffAbility('can_manage_banners'))->toBe(['portal_banners'])
        ->and(StaffPermission::defaultsForRole('teacher')['can_manage_banners'])->toBeFalse();
});

test('disabling portal_banners module blocks admin banner routes and hides portal banners', function () {
    $tenant = createBannerTenant(['portal_banners' => false]);
    $domain = $tenant->domains()->first()->domain;

    $admin = createBannerUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/banners")
        ->assertForbidden()
        ->assertSee('Portal Banners & Greetings is Not Enabled');
});

test('admin and permitted staff can create, update, toggle publish, upload image, and delete portal banners', function () {
    Storage::fake('public');

    $tenant = createBannerTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedBannerAcademicYear();
    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 6]);

    $admin = createBannerUser('school_admin', 'admin');
    $teacher = createBannerUser('teacher', 'teacher');

    // Unauthorized teacher is blocked
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/banners")
        ->assertForbidden();

    // Grant permission to teacher
    StaffPermission::updateOrCreate(
        ['user_id' => $teacher->id],
        array_merge(StaffPermission::defaultsForRole('teacher'), ['can_manage_banners' => true])
    );
    $teacher->unsetRelation('staffPermission');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/banners")
        ->assertSuccessful()
        ->assertSee('Portal Banners & Greetings')
        ->assertSee('birthdayLivePreview');

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/banners/create")
        ->assertSuccessful()
        ->assertSee('Create Portal Banner')
        ->assertSee('bannerLivePreview')
        ->assertSee('bnr-swatch-grid');

    // Create banner with class targeting & expiry date + end time
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/banners", [
            'category' => PortalBanner::CATEGORY_OCCASION,
            'title' => 'Happy Independence Day',
            'title_hi' => 'स्वतंत्रता दिवस की शुभकामनाएँ',
            'message' => 'Flag hoisting at 8:00 AM.',
            'message_hi' => 'सुबह 8 बजे ध्वजारोहण।',
            'display_mode' => PortalBanner::DISPLAY_IMAGE,
            'theme_preset' => 'tricolor',
            'icon' => 'tabler-flag',
            'banner_image' => UploadedFile::fake()->image('independence.png', 1200, 320),
            'portal_audiences' => ['student', 'parent'],
            'target_scope' => PortalBanner::SCOPE_CLASSES,
            'target_class_ids' => [$class6->id],
            'priority' => 25,
            'is_published' => 1,
            'is_dismissible' => 1,
            'start_date' => '2026-08-15',
            'start_time' => '06:00',
            'end_date' => '2026-08-15',
            'end_time' => '20:30',
        ])
        ->assertRedirect(route('tenant.banners.index'));

    $banner = PortalBanner::firstOrFail();
    expect($banner->title)->toBe('Happy Independence Day')
        ->and($banner->portal_audiences)->toBe(['student', 'parent'])
        ->and($banner->target_scope)->toBe(PortalBanner::SCOPE_CLASSES)
        ->and($banner->targetIdsFor('class'))->toBe([$class6->id])
        ->and($banner->image_path)->not->toBeNull();

    Storage::disk('public')->assertExists($banner->image_path);
    expect(ActivityLog::where('action', 'portal_banner_created')->exists())->toBeTrue();

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/banners/{$banner->id}/edit")
        ->assertSuccessful()
        ->assertSee('Edit Portal Banner')
        ->assertSee('Happy Independence Day');

    // Update to permanent and uncheck is_dismissible
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/banners/{$banner->id}", [
            'category' => PortalBanner::CATEGORY_PERMANENT,
            'title' => 'School Helpline & Motto',
            'title_hi' => 'स्कूल हेल्पलाइन',
            'display_mode' => PortalBanner::DISPLAY_THEME,
            'theme_preset' => 'soft_primary',
            'portal_audiences' => ['student', 'parent', 'staff'],
            'target_scope' => PortalBanner::SCOPE_ALL,
            'priority' => 15,
            'is_published' => 1,
            'is_permanent' => 1,
        ])
        ->assertRedirect(route('tenant.banners.index'));

    $banner->refresh();
    expect($banner->category)->toBe(PortalBanner::CATEGORY_PERMANENT)
        ->and($banner->expires_at)->toBeNull()
        ->and($banner->is_dismissible)->toBeFalse()
        ->and($banner->theme_preset)->toBe('soft_primary');

    // Toggle publish
    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/banners/{$banner->id}/toggle-publish")
        ->assertRedirect(route('tenant.banners.index'));
    expect($banner->fresh()->is_published)->toBeFalse();

    // Delete
    $this->actingAs($admin, 'tenant')
        ->delete("http://{$domain}/banners/{$banner->id}")
        ->assertRedirect(route('tenant.banners.index'));
    expect(PortalBanner::withTrashed()->find($banner->id)?->trashed())->toBeTrue();
});

test('scheduled publishing and automatic expiry with optional end time work accurately', function () {
    $tenant = createBannerTenant();
    tenancy()->initialize($tenant);

    $year = seedBannerAcademicYear();
    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 6]);
    $sectionA = Section::create(['class_id' => $class6->id, 'name' => 'A']);

    $studentUser = createBannerUser('student', 'stu');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-101',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sectionA->id,
        'status' => 'active',
    ]);

    $service = app(PortalBannerService::class);

    // Freeze at 2026-12-17 14:00:00 IST
    Carbon::setTestNow(Carbon::create(2026, 12, 17, 14, 0, 0, 'Asia/Kolkata')->utc());

    $scheduledBanner = PortalBanner::create([
        'category' => PortalBanner::CATEGORY_OCCASION,
        'title' => 'Future Republic Day',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'tricolor',
        'portal_audiences' => ['student'],
        'target_scope' => PortalBanner::SCOPE_ALL,
        'is_published' => true,
        'starts_at' => $service->parseLocalDateTime('2026-12-18', '08:00'),
        'expires_at' => $service->parseLocalDateTime('2026-12-18', '20:00', true),
    ]);

    $expiringBanner = PortalBanner::create([
        'category' => PortalBanner::CATEGORY_ANNOUNCEMENT,
        'title' => 'Valid Until 15:00 Today',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'indigo',
        'portal_audiences' => ['student'],
        'target_scope' => PortalBanner::SCOPE_ALL,
        'is_published' => true,
        'starts_at' => $service->parseLocalDateTime('2026-12-17', '09:00'),
        'expires_at' => $service->parseLocalDateTime('2026-12-17', '15:00', true),
    ]);

    $permanentBanner = PortalBanner::create([
        'category' => PortalBanner::CATEGORY_PERMANENT,
        'title' => 'Evergreen Portal Notice',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'sky',
        'portal_audiences' => ['student'],
        'target_scope' => PortalBanner::SCOPE_ALL,
        'is_published' => true,
        'starts_at' => null,
        'expires_at' => null,
    ]);

    $activeTitles = $service->getActiveBannersForStudent($student)->pluck('title')->all();
    expect($activeTitles)->toContain('Valid Until 15:00 Today')
        ->toContain('Evergreen Portal Notice')
        ->not->toContain('Future Republic Day');

    expect($scheduledBanner->lifecycleStatus())->toBe(PortalBanner::STATUS_SCHEDULED)
        ->and($expiringBanner->lifecycleStatus())->toBe(PortalBanner::STATUS_ACTIVE)
        ->and($permanentBanner->lifecycleStatus())->toBe(PortalBanner::STATUS_ACTIVE);

    // Advance past 15:00 expiry on 2026-12-17
    Carbon::setTestNow(Carbon::create(2026, 12, 17, 15, 1, 0, 'Asia/Kolkata')->utc());
    $afterExpiryTitles = $service->getActiveBannersForStudent($student)->pluck('title')->all();
    expect($afterExpiryTitles)->not->toContain('Valid Until 15:00 Today')
        ->toContain('Evergreen Portal Notice')
        ->and($expiringBanner->fresh()->lifecycleStatus())->toBe(PortalBanner::STATUS_EXPIRED);

    // Advance to 2026-12-18 09:00 -> scheduled banner becomes active
    Carbon::setTestNow(Carbon::create(2026, 12, 18, 9, 0, 0, 'Asia/Kolkata')->utc());
    $nextDayTitles = $service->getActiveBannersForStudent($student)->pluck('title')->all();
    expect($nextDayTitles)->toContain('Future Republic Day')
        ->toContain('Evergreen Portal Notice');

    Carbon::setTestNow();
});

test('banners target portals, classes, sections, individual students, and staff class-reminders accurately', function () {
    $tenant = createBannerTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedBannerAcademicYear();

    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 6]);
    $class7 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 7', 'order' => 7]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A']);
    $sec6B = Section::create(['class_id' => $class6->id, 'name' => 'B']);

    $stu6AUser = createBannerUser('student', 's6a');
    $stu6A = StudentProfile::create([
        'user_id' => $stu6AUser->id,
        'admission_number' => 'ADM-6A',
        'first_name' => 'Riya',
        'last_name' => 'Verma',
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sec6A->id,
        'status' => 'active',
    ]);

    $stu6BUser = createBannerUser('student', 's6b');
    $stu6B = StudentProfile::create([
        'user_id' => $stu6BUser->id,
        'admission_number' => 'ADM-6B',
        'first_name' => 'Kabir',
        'last_name' => 'Mehta',
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sec6B->id,
        'status' => 'active',
    ]);

    $parentUser = createBannerUser('parent', 'par');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajesh',
        'last_name' => 'Verma',
        'phone' => '9876543210',
        'is_active' => true,
    ]);
    $parent->students()->attach($stu6A->id, ['relationship' => 'father', 'is_primary' => true]);

    $teacher6User = createBannerUser('teacher', 't6');
    StaffProfile::create([
        'user_id' => $teacher6User->id,
        'first_name' => 'Meena',
        'last_name' => 'Joshi',
        'employee_code' => 'EMP-01',
        'status' => 'active',
    ]);
    $class6->update(['class_teacher_id' => $teacher6User->id]);

    $teacher7User = createBannerUser('teacher', 't7');
    StaffProfile::create([
        'user_id' => $teacher7User->id,
        'first_name' => 'Suresh',
        'last_name' => 'Patel',
        'employee_code' => 'EMP-02',
        'status' => 'active',
    ]);
    $class7->update(['class_teacher_id' => $teacher7User->id]);

    // Section 6A only banner (student + parent)
    $secBanner = PortalBanner::create([
        'category' => PortalBanner::CATEGORY_ANNOUNCEMENT,
        'title' => 'Class 6-A Science Fair',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'indigo',
        'portal_audiences' => ['student', 'parent'],
        'target_scope' => PortalBanner::SCOPE_SECTIONS,
        'is_published' => true,
    ]);
    $secBanner->targets()->create(['target_type' => 'section', 'target_id' => $sec6A->id]);

    // Individual student banner
    $stuBanner = PortalBanner::create([
        'category' => PortalBanner::CATEGORY_ANNOUNCEMENT,
        'title' => 'Olympiad Gold Medalist Riya',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'gold',
        'portal_audiences' => ['student'],
        'target_scope' => PortalBanner::SCOPE_STUDENTS,
        'is_published' => true,
    ]);
    $stuBanner->targets()->create(['target_type' => 'student', 'target_id' => $stu6A->id]);

    // Staff Class 6 marks submission reminder
    $staffReminder = PortalBanner::create([
        'category' => PortalBanner::CATEGORY_EMERGENCY,
        'title' => 'Submit Class 6 marks today by EOD. If already submitted ignore it.',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'crimson',
        'portal_audiences' => ['staff'],
        'target_scope' => PortalBanner::SCOPE_CLASSES,
        'is_published' => true,
    ]);
    $staffReminder->targets()->create(['target_type' => 'class', 'target_id' => $class6->id]);

    // Verify rendered portal dashboards
    $this->actingAs($stu6AUser, 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('Class 6-A Science Fair')
        ->assertSee('Olympiad Gold Medalist Riya')
        ->assertDontSee('Submit Class 6 marks today by EOD');

    $this->actingAs($stu6BUser, 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful()
        ->assertDontSee('Class 6-A Science Fair')
        ->assertDontSee('Olympiad Gold Medalist Riya');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('Class 6-A Science Fair')
        ->assertDontSee('Olympiad Gold Medalist Riya');

    $this->actingAs($teacher6User, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertSuccessful()
        ->assertSee('Submit Class 6 marks today by EOD');

    $this->actingAs($teacher7User, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertSuccessful()
        ->assertDontSee('Submit Class 6 marks today by EOD');
});

test('automated birthday greetings display for students, parents, and staff on birthday and support Hindi/Hinglish localization', function () {
    $tenant = createBannerTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedBannerAcademicYear();
    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 6]);

    Carbon::setTestNow(Carbon::create(2026, 12, 17, 10, 0, 0, 'Asia/Kolkata')->utc());

    $studentUser = createBannerUser('student', 'bdaystu');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-BDAY',
        'first_name' => 'Ananya',
        'first_name_hi' => 'अनन्या',
        'last_name' => 'Singh',
        'last_name_hi' => 'सिंह',
        'date_of_birth' => '2014-12-17',
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'status' => 'active',
    ]);

    $parentUser = createBannerUser('parent', 'bdaypar');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Vikram',
        'last_name' => 'Singh',
        'phone' => '9811111111',
        'is_active' => true,
    ]);
    $parent->students()->attach($student->id, ['relationship' => 'father', 'is_primary' => true]);

    $staffUser = createBannerUser('teacher', 'bdaystf');
    $staff = StaffProfile::create([
        'user_id' => $staffUser->id,
        'first_name' => 'Priya',
        'first_name_hi' => 'प्रिया',
        'last_name' => 'Kapoor',
        'employee_code' => 'EMP-BDAY',
        'date_of_birth' => '1992-12-17',
        'status' => 'active',
    ]);

    // Festive localized banner
    PortalBanner::create([
        'category' => PortalBanner::CATEGORY_OCCASION,
        'title' => 'Winter Fest 2026',
        'title_hi' => 'विंटर फेस्ट 2026',
        'message' => 'Join us for cultural celebrations.',
        'message_hi' => 'सांस्कृतिक उत्सव में शामिल हों।',
        'display_mode' => PortalBanner::DISPLAY_THEME,
        'theme_preset' => 'saffron',
        'portal_audiences' => ['student', 'parent', 'staff'],
        'target_scope' => PortalBanner::SCOPE_ALL,
        'is_published' => true,
    ]);

    // Student sees birthday greeting + banner
    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('Happy Birthday, Ananya!')
        ->assertSee('Winter Fest 2026');

    // Parent sees child's birthday wish + banner
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('Happy Birthday to Ananya Singh!')
        ->assertSee('Winter Fest 2026');

    // Staff sees own birthday wish + banner
    $this->actingAs($staffUser, 'tenant')
        ->get("http://{$domain}/staff-dashboard")
        ->assertSuccessful()
        ->assertSee('Happy Birthday, Priya!')
        ->assertSee('Winter Fest 2026');

    // Devanagari Hinglish locale resolution
    App::setLocale('hinglish');
    $service = app(PortalBannerService::class);
    $hinglishCards = $service->getActiveBannersForStudent($student);
    expect($hinglishCards->pluck('title')->all())
        ->toContain('विंटर फेस्ट 2026')
        ->toContain('जन्मदिन मुबारक, अनन्या!');

    // Admin disables birthday settings
    App::setLocale('en');
    $admin = createBannerUser('school_admin', 'admin');
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/banners/birthday-settings", [
            'student_birthday_enabled' => 0,
            'parent_child_birthday_enabled' => 0,
            'staff_birthday_enabled' => 0,
            'birthday_theme' => 'gold',
        ])
        ->assertRedirect(route('tenant.banners.index'));

    $settings = PortalBannerSetting::current();
    expect($settings->student_birthday_enabled)->toBeFalse()
        ->and($settings->staff_birthday_enabled)->toBeFalse();

    expect($service->getActiveBannersForStudent($student)->pluck('title')->all())
        ->not->toContain('Happy Birthday, Ananya!');

    Carbon::setTestNow();
});
