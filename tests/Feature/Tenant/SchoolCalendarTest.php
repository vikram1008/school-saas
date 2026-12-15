<?php

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\SchoolCalendarService;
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

function createCalendarTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'cal-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'school_name_hi' => 'सनराइज पब्लिक स्कूल',
        'email' => 'info@sunrise-'.uniqid().'.test',
        'phone' => '+91 98765 43210',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createCalendarUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function seedCalendarAcademicYear(): AcademicYear
{
    return AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
        'description' => 'Academic Session 2026-27',
    ]);
}

test('school_calendar module is registered in config and ModuleRegistry with staff permissions', function () {
    expect(ModuleRegistry::keys())->toContain('school_calendar')
        ->and(ModuleRegistry::meta('school_calendar')['label'])->toBe('School Calendar')
        ->and(ModuleRegistry::modulesForStaffAbility('can_view_calendar'))->toBe(['school_calendar'])
        ->and(ModuleRegistry::modulesForStaffAbility('can_manage_calendar'))->toBe(['school_calendar'])
        ->and(StaffPermission::defaultsForRole('teacher')['can_view_calendar'])->toBeTrue()
        ->and(StaffPermission::defaultsForRole('teacher')['can_manage_calendar'])->toBeFalse();
});

test('disabling school_calendar module blocks admin and portal calendar routes', function () {
    $tenant = createCalendarTenant(['school_calendar' => false]);
    $domain = $tenant->domains()->first()->domain;

    $admin = createCalendarUser('school_admin', 'admin');
    $studentUser = createCalendarUser('student', 'student');
    $parentUser = createCalendarUser('parent', 'parent');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar")
        ->assertForbidden()
        ->assertSee('School Calendar is Not Enabled');

    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/calendar/events")
        ->assertForbidden()
        ->assertJsonPath('error', 'Module disabled.');

    $this->actingAs($studentUser, 'tenant')
        ->get("/school/{$tenant->id}/student-portal/calendar")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/calendar")
        ->assertForbidden();
});

test('school admin and authorized staff can create, update, move, and delete calendar events', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedCalendarAcademicYear();

    $class10 = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 10',
        'order' => 1,
    ]);

    $admin = createCalendarUser('school_admin', 'admin');
    $calendarStaff = createCalendarUser('receptionist', 'calstaff');
    StaffPermission::create(array_merge(
        StaffPermission::defaultsForRole('receptionist'),
        ['user_id' => $calendarStaff->id, 'can_view_calendar' => true, 'can_manage_calendar' => true]
    ));

    $readOnlyTeacher = createCalendarUser('teacher', 'teacher');
    StaffPermission::create(array_merge(
        StaffPermission::defaultsForRole('teacher'),
        ['user_id' => $readOnlyTeacher->id, 'can_view_calendar' => true, 'can_manage_calendar' => false]
    ));

    // Read-only teacher cannot create events
    $this->actingAs($readOnlyTeacher, 'tenant')
        ->postJson("http://{$domain}/calendar/events", [
            'title' => 'Unauthorized Event',
            'category' => 'school_event',
            'start_date' => '2026-12-18',
            'audience_type' => 'all',
        ])
        ->assertForbidden();

    // Authorized staff creates a class-targeted timed PTM event
    $createResponse = $this->actingAs($calendarStaff, 'tenant')
        ->postJson("http://{$domain}/calendar/events", [
            'title' => 'Class 10 Parent Teacher Meeting',
            'title_hi' => 'कक्षा 10 अभिभावक शिक्षक बैठक',
            'category' => 'meeting_ptm',
            'start_date' => '2026-12-19',
            'end_date' => '2026-12-19',
            'all_day' => false,
            'start_time' => '09:30',
            'end_time' => '12:30',
            'audience_type' => 'classes',
            'target_class_ids' => [$class10->id],
            'color' => 'info',
            'location' => 'Main Hall',
            'description' => 'Term 1 progress review.',
            'is_holiday' => false,
            'is_published' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('event.extendedProps.category', 'meeting_ptm')
        ->assertJsonPath('event.extendedProps.audienceType', 'classes')
        ->assertJsonPath('event.extendedProps.color', 'info');

    $eventId = (int) $createResponse->json('event.extendedProps.eventId');
    $event = SchoolEvent::with('targetClasses')->findOrFail($eventId);

    expect($event->targetClasses->pluck('id')->all())->toBe([$class10->id])
        ->and($event->all_day)->toBeFalse()
        ->and($event->start_time)->toBe('09:30')
        ->and(ActivityLog::where('action', 'school_event_created')->exists())->toBeTrue();

    // Drag/drop move via PATCH
    $this->actingAs($admin, 'tenant')
        ->patchJson("http://{$domain}/calendar/events/{$event->id}/move", [
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-22',
            'all_day' => true,
        ])
        ->assertOk()
        ->assertJsonPath('event.start', '2026-12-21')
        ->assertJsonPath('event.end', '2026-12-23'); // FullCalendar exclusive end

    $event->refresh();
    expect($event->start_date->toDateString())->toBe('2026-12-21')
        ->and($event->end_date->toDateString())->toBe('2026-12-22')
        ->and($event->all_day)->toBeTrue();

    // Update event to Holiday
    $this->actingAs($admin, 'tenant')
        ->putJson("http://{$domain}/calendar/events/{$event->id}", [
            'title' => 'Winter Break Begins',
            'category' => 'vacation',
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-31',
            'all_day' => true,
            'audience_type' => 'all',
            'color' => 'secondary',
            'is_holiday' => true,
            'is_published' => true,
        ])
        ->assertOk()
        ->assertJsonPath('event.extendedProps.isHoliday', true);

    // Delete event
    $this->actingAs($admin, 'tenant')
        ->deleteJson("http://{$domain}/calendar/events/{$event->id}")
        ->assertOk();

    expect(SchoolEvent::find($event->id))->toBeNull();
});

test('validation requires target classes when audience_type is classes', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createCalendarUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->postJson("http://{$domain}/calendar/events", [
            'title' => 'Class Picnic',
            'category' => 'activity',
            'start_date' => '2026-12-22',
            'audience_type' => 'classes',
            'target_class_ids' => [],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['target_class_ids']);
});

test('portal calendars filter events by audience and class and overlay read-only exams and milestones', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedCalendarAcademicYear();

    $class5 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 1]);
    $class8 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 8', 'order' => 2]);

    $teacherUser = createCalendarUser('teacher', 'teacher');
    StaffPermission::create(array_merge(
        StaffPermission::defaultsForRole('teacher'),
        ['user_id' => $teacherUser->id, 'can_view_calendar' => true, 'can_manage_calendar' => false]
    ));

    $studentUser = createCalendarUser('student', 'stu5');
    $student5 = StudentProfile::create([
        'user_id' => $studentUser->id,
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'admission_number' => 'ADM-101',
        'status' => 'active',
    ]);

    $parentUser = createCalendarUser('parent', 'par8');
    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Meera',
        'last_name' => 'Verma',
        'is_active' => true,
    ]);
    $student8User = createCalendarUser('student', 'stu8');
    $student8 = StudentProfile::create([
        'user_id' => $student8User->id,
        'academic_year_id' => $year->id,
        'class_id' => $class8->id,
        'first_name' => 'Riya',
        'last_name' => 'Verma',
        'admission_number' => 'ADM-102',
        'status' => 'active',
    ]);
    $parentProfile->students()->attach($student8->id, ['relationship' => 'mother', 'is_primary' => true]);

    // Seed audience-specific events in Dec 2026
    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Christmas Holiday',
        'category' => 'holiday',
        'start_date' => '2026-12-25',
        'end_date' => '2026-12-25',
        'audience_type' => 'all',
        'is_holiday' => true,
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Staff Appraisal Workshop',
        'category' => 'meeting_ptm',
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-10',
        'audience_type' => 'staff',
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Student Science Fair',
        'category' => 'activity',
        'start_date' => '2026-12-12',
        'end_date' => '2026-12-12',
        'audience_type' => 'students',
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Parents Orientation Meet',
        'category' => 'meeting_ptm',
        'start_date' => '2026-12-14',
        'end_date' => '2026-12-14',
        'audience_type' => 'parents',
        'is_published' => true,
    ]);

    $class5Event = SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Class 5 Museum Trip',
        'category' => 'activity',
        'start_date' => '2026-12-16',
        'end_date' => '2026-12-16',
        'audience_type' => 'classes',
        'is_published' => true,
    ]);
    $class5Event->targetClasses()->sync([$class5->id]);

    $class8Event = SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Class 8 Debate Competition',
        'category' => 'activity',
        'start_date' => '2026-12-17',
        'end_date' => '2026-12-17',
        'audience_type' => 'classes',
        'is_published' => true,
    ]);
    $class8Event->targetClasses()->sync([$class8->id]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Draft Secret Event',
        'category' => 'school_event',
        'start_date' => '2026-12-20',
        'end_date' => '2026-12-20',
        'audience_type' => 'all',
        'is_published' => false,
    ]);

    // Linked Exam in Dec 2026
    Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Half Yearly Examination',
        'exam_type' => 'half_yearly',
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-08',
        'is_published' => false,
    ]);

    // Staff read-only view & feed
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/calendar")
        ->assertOk()
        ->assertSee('Read-Only Calendar View');

    $staffFeed = collect(
        $this->actingAs($teacherUser, 'tenant')
            ->getJson("http://{$domain}/calendar/events?start=2026-12-01&end=2026-12-31")
            ->assertOk()
            ->json()
    );
    $staffTitles = $staffFeed->pluck('title')->all();
    expect($staffTitles)->toContain('Christmas Holiday')
        ->toContain('Staff Appraisal Workshop')
        ->toContain('Exam: Half Yearly Examination')
        ->not->toContain('Student Science Fair')
        ->not->toContain('Parents Orientation Meet')
        ->not->toContain('Draft Secret Event');

    // Exam overlay must be read-only
    $examItem = $staffFeed->firstWhere('id', 'exam-'.Exam::first()->id);
    expect($examItem['editable'])->toBeFalse()
        ->and($examItem['extendedProps']['readonly'])->toBeTrue()
        ->and($examItem['extendedProps']['source'])->toBe('exam');

    // Student (Class 5) view & feed
    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/calendar")
        ->assertOk();

    $studentTitles = collect(
        $this->actingAs($studentUser, 'tenant')
            ->getJson("http://{$domain}/student-portal/calendar/events?start=2026-12-01&end=2026-12-31")
            ->assertOk()
            ->json()
    )->pluck('title')->all();

    expect($studentTitles)->toContain('Christmas Holiday')
        ->toContain('Student Science Fair')
        ->toContain('Class 5 Museum Trip')
        ->toContain('Exam: Half Yearly Examination')
        ->not->toContain('Staff Appraisal Workshop')
        ->not->toContain('Parents Orientation Meet')
        ->not->toContain('Class 8 Debate Competition')
        ->not->toContain('Draft Secret Event');

    // Parent (linked child in Class 8) view & feed
    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/calendar")
        ->assertOk();

    $parentTitles = collect(
        $this->actingAs($parentUser, 'tenant')
            ->getJson("http://{$domain}/parent-portal/calendar/events?start=2026-12-01&end=2026-12-31")
            ->assertOk()
            ->json()
    )->pluck('title')->all();

    expect($parentTitles)->toContain('Christmas Holiday')
        ->toContain('Parents Orientation Meet')
        ->toContain('Class 8 Debate Competition')
        ->toContain('Exam: Half Yearly Examination')
        ->not->toContain('Staff Appraisal Workshop')
        ->not->toContain('Student Science Fair')
        ->not->toContain('Class 5 Museum Trip')
        ->not->toContain('Draft Secret Event');

    // Academic year milestone overlay in April 2026
    $aprilFeed = collect(
        $this->actingAs($studentUser, 'tenant')
            ->getJson("http://{$domain}/student-portal/calendar/events?start=2026-04-01&end=2026-04-30")
            ->assertOk()
            ->json()
    );
    expect($aprilFeed->pluck('title')->all())->toContain('Session Starts: 2026-27');
});

test('SchoolCalendarService calculates holidays, working days, and integrates with attendance holiday guard', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedCalendarAcademicYear();
    $class1 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 1', 'order' => 1]);
    $sectionA = Section::create(['class_id' => $class1->id, 'name' => 'A', 'order' => 1]);
    $stuUser = createCalendarUser('student', 'stu201');
    $student = StudentProfile::create([
        'user_id' => $stuUser->id,
        'academic_year_id' => $year->id,
        'class_id' => $class1->id,
        'section_id' => $sectionA->id,
        'first_name' => 'Kabir',
        'last_name' => 'Singh',
        'admission_number' => 'ADM-201',
        'status' => 'active',
    ]);
    $admin = createCalendarUser('school_admin', 'admin');

    // December 2026: 31 days; Sundays are 6, 13, 20, 27 (4 Sundays) -> 27 weekdays.
    // Add 1 single-day holiday on Dec 25 (Fri) and a vacation range Dec 29-31 (Tue-Thu, 3 days) => 4 weekday holidays.
    // Add an activity on Dec 15 (non-holiday) -> must NOT reduce working days.
    // Add a draft holiday on Dec 10 (unpublished) -> must NOT count.
    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Christmas Day',
        'category' => 'holiday',
        'start_date' => '2026-12-25',
        'end_date' => '2026-12-25',
        'audience_type' => 'all',
        'is_holiday' => true,
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Year-End Break',
        'category' => 'vacation',
        'start_date' => '2026-12-29',
        'end_date' => '2026-12-31',
        'audience_type' => 'all',
        'is_holiday' => true,
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Sports Practice',
        'category' => 'activity',
        'start_date' => '2026-12-15',
        'end_date' => '2026-12-15',
        'audience_type' => 'all',
        'is_holiday' => false,
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Unpublished Holiday',
        'category' => 'holiday',
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-10',
        'audience_type' => 'all',
        'is_holiday' => true,
        'is_published' => false,
    ]);

    /** @var SchoolCalendarService $service */
    $service = app(SchoolCalendarService::class);

    expect($service->isHoliday('2026-12-25'))->toBeTrue()
        ->and($service->isHoliday('2026-12-30'))->toBeTrue()
        ->and($service->isHoliday('2026-12-15'))->toBeFalse()
        ->and($service->isHoliday('2026-12-10'))->toBeFalse()
        ->and($service->isHoliday('2026-12-13'))->toBeFalse() // Sunday without weekly-off flag
        ->and($service->isHoliday('2026-12-13', includeWeeklyOff: true))->toBeTrue()
        ->and($service->isWorkingDay('2026-12-25'))->toBeFalse()
        ->and($service->isWorkingDay('2026-12-13'))->toBeFalse()
        ->and($service->isWorkingDay('2026-12-15'))->toBeTrue()
        ->and($service->getWorkingDays('2026-12-01', '2026-12-31'))->toBe(23)
        ->and($service->getHolidayDatesInRange('2026-12-01', '2026-12-31'))->toBe([
            '2026-12-25',
            '2026-12-29',
            '2026-12-30',
            '2026-12-31',
        ]);

    $summary = $service->getMonthSummary(2026, 12);
    expect($summary['total_days'])->toBe(31)
        ->and($summary['sundays'])->toBe(4)
        ->and($summary['holiday_days'])->toBe(4)
        ->and($summary['working_days'])->toBe(23);

    // Attendance integration: submitting student attendance on a calendar holiday requires confirmation
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/attendance/students", [
            'date' => '2026-12-25',
            'class_id' => $class1->id,
            'section_id' => $sectionA->id,
            'academic_year_id' => $year->id,
            'attendance_type' => 'class_wise',
            'attendance' => [
                $student->id => ['status' => 'present'],
            ],
        ])
        ->assertSessionHasErrors(['date']);

    // Submitting staff attendance on a calendar holiday also requires confirmation
    $staffUser = createCalendarUser('teacher', 'st');
    $staffProfile = StaffProfile::create([
        'user_id' => $staffUser->id,
        'first_name' => 'Rohan',
        'last_name' => 'Patel',
        'employee_code' => 'EMP-501',
        'staff_type' => 'teaching',
        'status' => 'active',
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/attendance/staff", [
            'date' => '2026-12-25',
            'attendance' => [
                $staffProfile->id => ['status' => 'present'],
            ],
        ])
        ->assertSessionHasErrors(['date']);
});

test('printable wall monthly calendar renders for admin, staff, student, and parent portals', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedCalendarAcademicYear();

    $class1 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 1', 'order' => 1]);
    $admin = createCalendarUser('school_admin', 'admin');

    $studentUser = createCalendarUser('student', 'stu');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'academic_year_id' => $year->id,
        'class_id' => $class1->id,
        'first_name' => 'Ananya',
        'last_name' => 'Gupta',
        'admission_number' => 'ADM-301',
        'status' => 'active',
    ]);

    $parentUser = createCalendarUser('parent', 'par');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Gupta',
        'is_active' => true,
    ]);
    $parent->students()->attach($student->id, ['relationship' => 'father', 'is_primary' => true]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Founder Day Celebration',
        'category' => 'school_event',
        'start_date' => '2026-12-18',
        'end_date' => '2026-12-18',
        'audience_type' => 'all',
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Confidential Staff Meet',
        'category' => 'meeting_ptm',
        'start_date' => '2026-12-19',
        'end_date' => '2026-12-19',
        'audience_type' => 'staff',
        'is_published' => true,
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar/print?month=12&year=2026")
        ->assertOk()
        ->assertSee('Sunrise Public School')
        ->assertSee('DECEMBER 2026')
        ->assertSee('Founder Day Celebration')
        ->assertSee('Confidential Staff Meet');

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/calendar/print?month=12&year=2026")
        ->assertOk()
        ->assertSee('DECEMBER 2026')
        ->assertSee('Founder Day Celebration')
        ->assertDontSee('Confidential Staff Meet');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/calendar/print?month=12&year=2026")
        ->assertOk()
        ->assertSee('DECEMBER 2026')
        ->assertSee('Founder Day Celebration')
        ->assertDontSee('Confidential Staff Meet');
});

test('full year interactive and printable calendar views work across portals with audience filtering', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedCalendarAcademicYear();

    $class1 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 1', 'order' => 1]);
    $admin = createCalendarUser('school_admin', 'admin');

    $studentUser = createCalendarUser('student', 'stu');
    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'academic_year_id' => $year->id,
        'class_id' => $class1->id,
        'first_name' => 'Dev',
        'last_name' => 'Mehta',
        'admission_number' => 'ADM-401',
        'status' => 'active',
    ]);

    $parentUser = createCalendarUser('parent', 'par');
    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Kiran',
        'last_name' => 'Mehta',
        'is_active' => true,
    ]);
    $parent->students()->attach($student->id, ['relationship' => 'mother', 'is_primary' => true]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Independence Day Holiday',
        'category' => 'holiday',
        'start_date' => '2026-08-15',
        'end_date' => '2026-08-15',
        'audience_type' => 'all',
        'is_holiday' => true,
        'is_published' => true,
    ]);

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Staff Annual Retreat',
        'category' => 'meeting_ptm',
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-10',
        'audience_type' => 'staff',
        'is_published' => true,
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar/year?year=2026")
        ->assertOk()
        ->assertSee('Full Year School Calendar — 2026')
        ->assertSee('January 2026')
        ->assertSee('December 2026')
        ->assertSee('Independence Day Holiday')
        ->assertSee('Staff Annual Retreat');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar/print-year?year=2026")
        ->assertOk()
        ->assertSee('Sunrise Public School')
        ->assertSee('2026')
        ->assertSee('Independence Day Holiday')
        ->assertSee('Staff Annual Retreat');

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/calendar/year?year=2026")
        ->assertOk()
        ->assertSee('Independence Day Holiday')
        ->assertDontSee('Staff Annual Retreat');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/calendar/print-year?year=2026")
        ->assertOk()
        ->assertSee('Independence Day Holiday')
        ->assertDontSee('Staff Annual Retreat');
});

test('school calendar renders localized hindi and devanagari hinglish labels', function () {
    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createCalendarUser('school_admin', 'admin');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie('app_locale', 'hi')
        ->get("http://{$domain}/calendar")
        ->assertOk()
        ->assertSee('विद्यालय कैलेंडर')
        ->assertSee('कार्यक्रम / अवकाश जोड़ें')
        ->assertSee('पूर्ण वार्षिक कैलेंडर');

    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie('app_locale', 'hinglish')
        ->get("http://{$domain}/calendar")
        ->assertOk()
        ->assertSee('स्कूल कैलेंडर')
        ->assertSee('इवेंट / हॉलिडे जोड़ें')
        ->assertSee('फुल ईयर कैलेंडर');
});

test('event modal uses flatpickr inputs and cross-month holiday date ranges format both months', function () {
    expect(SchoolCalendarService::formatDateRangeLabel('2026-05-15', '2026-05-15'))->toBe('15 May')
        ->and(SchoolCalendarService::formatDateRangeLabel('2026-05-15', '2026-05-18'))->toBe('15–18 May')
        ->and(SchoolCalendarService::formatDateRangeLabel('2026-05-15', '2026-06-30'))->toBe('15 May – 30 Jun')
        ->and(SchoolCalendarService::formatDateRangeLabel('2026-12-25', '2027-01-05', true))->toBe('25 Dec 2026 – 05 Jan 2027');

    $tenant = createCalendarTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = seedCalendarAcademicYear();
    $admin = createCalendarUser('school_admin', 'admin');

    SchoolEvent::create([
        'academic_year_id' => $year->id,
        'title' => 'Summer Holidays',
        'category' => 'vacation',
        'start_date' => '2026-05-15',
        'end_date' => '2026-06-30',
        'audience_type' => 'all',
        'is_holiday' => true,
        'is_published' => true,
    ]);

    // Interactive calendar uses flatpickr inputs instead of native date/time inputs
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar")
        ->assertOk()
        ->assertSee('class="form-control flatpickr-input" id="calInputStartDate"', false)
        ->assertSee('class="form-control flatpickr-input" id="calInputEndDate"', false)
        ->assertSee('class="form-control flatpickr-input" id="calInputStartTime"', false)
        ->assertSee('class="form-control flatpickr-input" id="calInputEndTime"', false)
        ->assertDontSee('type="date" class="form-control" id="calInputStartDate"', false);

    // Annual print & monthly print both show "15 May – 30 Jun" instead of "15–30 Jun"
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar/print-year?year=2026")
        ->assertOk()
        ->assertSee('15 May – 30 Jun:')
        ->assertSee('Summer Holidays')
        ->assertDontSee('15–30 Jun:');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/calendar/print?month=5&year=2026")
        ->assertOk()
        ->assertSee('15 May – 30 Jun:')
        ->assertSee('Summer Holidays')
        ->assertDontSee('15–30 Jun:');
});
