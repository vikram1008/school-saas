<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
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

function createEnhancementTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'enh-'.uniqid(),
        'school_name' => 'Enhancement Academy',
        'email' => 'enh-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createEnhancementUser(string $role, string $name = 'Test User'): TenantUser
{
    return TenantUser::create([
        'name' => $name,
        'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createSixPeriodsTwoBreaksSlots(AcademicYear $year, SchoolClass $class, ?int $sectionId = null): void
{
    $definitions = [
        ['number' => 1, 'name' => 'Period 1', 'start' => '09:00', 'end' => '09:45', 'is_break' => false],
        ['number' => 2, 'name' => 'Period 2', 'start' => '09:45', 'end' => '10:30', 'is_break' => false],
        ['number' => 3, 'name' => 'Period 3', 'start' => '10:30', 'end' => '11:15', 'is_break' => false],
        ['number' => 4, 'name' => 'Break', 'start' => '11:15', 'end' => '11:30', 'is_break' => true],
        ['number' => 5, 'name' => 'Period 4', 'start' => '11:30', 'end' => '12:15', 'is_break' => false],
        ['number' => 6, 'name' => 'Period 5', 'start' => '12:15', 'end' => '13:00', 'is_break' => false],
        ['number' => 7, 'name' => 'Lunch Break', 'start' => '13:00', 'end' => '13:30', 'is_break' => true],
        ['number' => 8, 'name' => 'Period 6', 'start' => '13:30', 'end' => '14:15', 'is_break' => false],
    ];

    foreach ($definitions as $slot) {
        TimetableSlot::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'section_id' => $sectionId,
            'period_number' => $slot['number'],
            'period_name' => $slot['name'],
            'start_time' => $slot['start'],
            'end_time' => $slot['end'],
            'is_break' => $slot['is_break'],
            'is_active' => true,
        ]);
    }
}

test('staff index renders default expandable datatable without custom css and shows attendance link when enabled', function () {
    $tenant = createEnhancementTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createEnhancementUser('school_admin', 'School Admin');

    $teacherUser = createEnhancementUser('teacher', 'Priya Verma');
    StaffProfile::create([
        'user_id' => $teacherUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-101',
        'first_name' => 'Priya',
        'last_name' => 'Verma',
        'gender' => 'female',
        'qualification' => 'M.Sc, B.Ed',
        'employment_type' => 'full_time',
        'experience_years' => 5,
        'status' => 'active',
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff")
        ->assertOk()
        ->assertSee('id="staffTable"', false)
        ->assertSee('class="datatables-basic table"', false)
        ->assertSee("className: 'control'", false)
        ->assertSee('<th class="none">Employee Code</th>', false)
        ->assertSee('Staff Attendance')
        ->assertSee(route('tenant.attendance.staff.index'), false)
        ->assertDontSee('<style>', false);

    expect($response->getContent())->toContain('datatables-bootstrap5');

    // When staff_attendance module is disabled, quick-access link is hidden
    $disabledTenant = createEnhancementTenant(['staff_attendance' => false]);
    $disabledDomain = $disabledTenant->domains()->first()->domain;
    $disabledAdmin = createEnhancementUser('school_admin', 'Disabled Module Admin');

    $this->actingAs($disabledAdmin, 'tenant')
        ->get("http://{$disabledDomain}/staff")
        ->assertOk()
        ->assertDontSee('Staff Attendance');
});

test('staff attendance quick link respects staff permissions on staff index', function () {
    $tenant = createEnhancementTenant();
    $domain = $tenant->domains()->first()->domain;

    $staffUser = createEnhancementUser('receptionist', 'Front Desk');
    $staffUser->resolvedPermissions()->update([
        'can_view_staff' => true,
        'can_mark_staff_attendance' => false,
        'can_view_staff_attendance_reports' => true,
    ]);
    $staffUser->unsetRelation('staffPermission');
    $staffUser->refresh();

    StaffProfile::create([
        'user_id' => $staffUser->id,
        'staff_type' => 'administrative',
        'employee_code' => 'EMP-102',
        'first_name' => 'Front',
        'last_name' => 'Desk',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->actingAs($staffUser, 'tenant')
        ->get("http://{$domain}/staff")
        ->assertOk()
        ->assertSee(route('tenant.attendance.reports.staff.monthly'), false)
        ->assertDontSee(route('tenant.attendance.staff.index'), false);
});

test('teacher timetable displays break rows, excludes breaks from free count, and provides cross remove button for managers', function () {
    $tenant = createEnhancementTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createEnhancementUser('school_admin', 'Principal Admin');
    $teacherUser = createEnhancementUser('teacher', 'Rohan Mehta');

    $staff = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'TCH-201',
        'first_name' => 'Rohan',
        'last_name' => 'Mehta',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $teacherUser->resolvedPermissions()->update([
        'can_view_timetable' => true,
        'can_manage_timetable' => false,
    ]);
    $teacherUser->unsetRelation('staffPermission');
    $teacherUser->refresh();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 1, 'has_sections' => true]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A', 'order' => 1]);
    $class7 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 7', 'order' => 2, 'has_sections' => true]);
    $sec7A = Section::create(['class_id' => $class7->id, 'name' => 'A', 'order' => 1]);

    createSixPeriodsTwoBreaksSlots($year, $class6);
    createSixPeriodsTwoBreaksSlots($year, $class7);

    // Assign teacher to slot #8 (which is Period 6 after 2 breaks) in both classes (conflict!)
    $entry1 = TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sec6A->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 1,
        'period_number' => 8,
        'subject_name' => 'Mathematics',
    ]);
    $entry2 = TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class7->id,
        'section_id' => $sec7A->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 1,
        'period_number' => 8,
        'subject_name' => 'Science',
    ]);

    // Admin sees Break rows, P6 (never P8), 35 Free Periods (6 teaching * 6 days - 1 busy), and cross (x) buttons
    $adminResponse = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/timetable/teacher?teacher_id={$staff->id}")
        ->assertOk()
        ->assertSee('Break')
        ->assertSee('Lunch Break')
        ->assertSee('P6')
        ->assertDontSee('>P8<', false)
        ->assertSee('35')
        ->assertSee('js-remove-teacher-entry', false)
        ->assertSee("removeTeacherTimetableEntry({$entry1->id}", false)
        ->assertSee("removeTeacherTimetableEntry({$entry2->id}", false);

    // View-only teacher sees Break rows and P6, but does NOT see cross (x) remove buttons
    $this->actingAs($teacherUser, 'tenant')
        ->get("http://{$domain}/timetable/teacher")
        ->assertOk()
        ->assertSee('Break')
        ->assertSee('Lunch Break')
        ->assertSee('P6')
        ->assertDontSee('js-remove-teacher-entry', false);

    // Admin removes one conflicting entry using the delete endpoint
    $this->actingAs($admin, 'tenant')
        ->deleteJson("http://{$domain}/timetable/entries/{$entry2->id}")
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(TimetableEntry::find($entry2->id))->toBeNull()
        ->and(TimetableEntry::find($entry1->id))->not->toBeNull();

    // Staff profile page also renders Break, Lunch Break, and P6 instead of P8
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staff->id}")
        ->assertOk()
        ->assertSee('Break')
        ->assertSee('Lunch Break')
        ->assertSee('P6')
        ->assertDontSee('>P8<', false);
});

test('view conflicts and save conflict message calculate teaching period excluding breaks', function () {
    $tenant = createEnhancementTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createEnhancementUser('school_admin', 'Principal Admin');
    $teacherUser = createEnhancementUser('teacher', 'Amit Joshi');

    $staff = StaffProfile::create([
        'user_id' => $teacherUser->id,
        'staff_type' => 'teaching',
        'employee_code' => 'TCH-301',
        'first_name' => 'Amit',
        'last_name' => 'Joshi',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 1, 'has_sections' => true]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A', 'order' => 1]);
    $class7 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 7', 'order' => 2, 'has_sections' => true]);
    $sec7A = Section::create(['class_id' => $class7->id, 'name' => 'A', 'order' => 1]);
    $class8 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 8', 'order' => 3, 'has_sections' => true]);
    $sec8A = Section::create(['class_id' => $class8->id, 'name' => 'A', 'order' => 1]);

    createSixPeriodsTwoBreaksSlots($year, $class6);
    createSixPeriodsTwoBreaksSlots($year, $class7);
    createSixPeriodsTwoBreaksSlots($year, $class8);

    // Slot #8 is Period 6 (6 periods + 2 breaks)
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sec6A->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 1,
        'period_number' => 8,
        'subject_name' => 'English',
    ]);
    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class7->id,
        'section_id' => $sec7A->id,
        'teacher_id' => $staff->id,
        'day_of_week' => 1,
        'period_number' => 8,
        'subject_name' => 'English',
    ]);

    // View Conflicts displays "Monday · P6", not "Monday · P8"
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/timetable?class_id={$class6->id}&section_id={$sec6A->id}")
        ->assertOk()
        ->assertSee('View Conflicts (1)')
        ->assertSee('Monday · P6')
        ->assertDontSee('Monday · P8')
        ->assertSee('data-period-label="Period 6"', false);

    // Attempting to save Class 8-A at slot #8 reports conflict in "Period 6", not "Period 8"
    $this->actingAs($admin, 'tenant')
        ->postJson("http://{$domain}/timetable/entries", [
            'academic_year_id' => $year->id,
            'class_id' => $class8->id,
            'section_id' => $sec8A->id,
            'day_of_week' => 1,
            'period_number' => 8,
            'subject_name' => 'History',
            'teacher_id' => $staff->id,
        ])
        ->assertStatus(422)
        ->assertJson([
            'conflict' => true,
            'message' => 'Teacher already assigned to Class 6 A on Monday, Period 6.',
        ]);
});
