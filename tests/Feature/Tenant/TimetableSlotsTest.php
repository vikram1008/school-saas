<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\TenantUser;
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

function createTimetableSlotsTenant(): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'ttslots-'.uniqid(),
        'school_name' => 'Timetable Slots Academy',
        'email' => 'tt-'.uniqid().'@school.test',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createTimetableSlotsUser(string $role = 'school_admin'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' User',
        'email' => $role.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createTimetableSlotsAcademicYear(): AcademicYear
{
    return AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
}

test('timetable slots page renders smart defaults and enhanced add period slot studio', function () {
    $tenant = createTimetableSlotsTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTimetableSlotsUser('school_admin');
    $year = createTimetableSlotsAcademicYear();

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'has_sections' => true,
        'order' => 1,
    ]);

    TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '09:00',
        'end_time' => '09:45',
        'is_break' => false,
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/timetable/slots")
        ->assertOk()
        ->assertSee('Select a Class to Configure Period Slots')
        ->assertSee('Class 6');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/timetable/slots?class_id={$class->id}")
        ->assertOk()
        ->assertSee('Add Period Slot')
        ->assertSee('Next: #2')
        ->assertSee('value="Period 2"', false)
        ->assertSee('value="09:45"', false)
        ->assertSee('value="10:30"', false)
        ->assertSee('Teaching Period')
        ->assertSee('Break / Assembly')
        ->assertSee('Quick Bell Templates')
        ->assertSee('09:00 AM – 09:45 AM');
});

test('timetable slots validates end time after start time and stores new slot', function () {
    $tenant = createTimetableSlotsTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTimetableSlotsUser('school_admin');
    $year = createTimetableSlotsAcademicYear();
    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 5',
        'has_sections' => false,
        'order' => 1,
    ]);

    $this->actingAs($admin, 'tenant')
        ->from("http://{$domain}/timetable/slots?class_id={$class->id}")
        ->post("http://{$domain}/timetable/slots", [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'period_number' => 1,
            'period_name' => 'Period 1',
            'start_time' => '10:00',
            'end_time' => '09:30',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['end_time']);

    expect(TimetableSlot::count())->toBe(0);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/timetable/slots", [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'period_number' => 1,
            'period_name' => 'Morning Assembly',
            'start_time' => '08:30',
            'end_time' => '08:50',
            'is_break' => '1',
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class->id}")
        ->assertSessionHas('success');

    $slot = TimetableSlot::firstOrFail();
    expect($slot->period_name)->toBe('Morning Assembly')
        ->and($slot->start_time)->toBe('08:30')
        ->and($slot->end_time)->toBe('08:50')
        ->and($slot->is_break)->toBeTrue();
});

test('existing slot can be updated and prevents duplicate period collision', function () {
    $tenant = createTimetableSlotsTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTimetableSlotsUser('school_admin');
    $year = createTimetableSlotsAcademicYear();
    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 7',
        'has_sections' => false,
        'order' => 1,
    ]);

    $slot1 = TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '09:00',
        'end_time' => '09:45',
        'is_break' => false,
        'is_active' => true,
    ]);

    $slot2 = TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'period_number' => 2,
        'period_name' => 'Period 2',
        'start_time' => '09:45',
        'end_time' => '10:30',
        'is_break' => false,
        'is_active' => true,
    ]);

    // Updating slot2 to period_number=1 with same day_of_week=null collides with slot1
    $this->actingAs($admin, 'tenant')
        ->from("http://{$domain}/timetable/slots?class_id={$class->id}")
        ->put("http://{$domain}/timetable/slots/{$slot2->id}", [
            'period_number' => 1,
            'period_name' => 'Collision',
            'start_time' => '09:45',
            'end_time' => '10:30',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['period_number']);

    // Updating slot2 cleanly to a break on Saturday succeeds
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/timetable/slots/{$slot2->id}", [
            'period_number' => 2,
            'period_name' => 'Saturday Activity',
            'start_time' => '09:45',
            'end_time' => '10:15',
            'day_of_week' => 6,
            'is_break' => '1',
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class->id}")
        ->assertSessionHas('success');

    $slot2->refresh();
    expect($slot2->period_name)->toBe('Saturday Activity')
        ->and($slot2->day_of_week)->toBe(6)
        ->and($slot2->is_break)->toBeTrue();
});

test('quick templates, copy from class, clear all, and destroy work across domain and path routes', function () {
    $tenant = createTimetableSlotsTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTimetableSlotsUser('school_admin');
    $year = createTimetableSlotsAcademicYear();

    $class1 = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 1',
        'has_sections' => true,
        'order' => 1,
    ]);
    $class2 = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 2',
        'has_sections' => true,
        'order' => 2,
    ]);
    $sectionA = Section::create([
        'class_id' => $class2->id,
        'name' => 'A',
        'order' => 1,
    ]);

    // Apply primary template (7 slots)
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/timetable/slots/apply-template", [
            'academic_year_id' => $year->id,
            'class_id' => $class1->id,
            'template' => 'primary',
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class1->id}")
        ->assertSessionHas('success');

    expect(TimetableSlot::where('class_id', $class1->id)->count())->toBe(7);

    // Replace with standard template (10 slots)
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/timetable/slots/apply-template", [
            'academic_year_id' => $year->id,
            'class_id' => $class1->id,
            'template' => 'standard',
            'replace_existing' => '1',
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class1->id}");

    expect(TimetableSlot::where('class_id', $class1->id)->count())->toBe(10);

    // Copy slots from Class 1 to Class 2 Section A
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/timetable/slots/copy", [
            'academic_year_id' => $year->id,
            'source_class_id' => $class1->id,
            'target_class_id' => $class2->id,
            'target_section_id' => $sectionA->id,
            'replace_existing' => '1',
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class2->id}&section_id={$sectionA->id}")
        ->assertSessionHas('success');

    expect(TimetableSlot::where('class_id', $class2->id)->where('section_id', $sectionA->id)->count())->toBe(10);

    // Delete single slot via domain route
    $firstSlot = TimetableSlot::where('class_id', $class2->id)->firstOrFail();
    $this->actingAs($admin, 'tenant')
        ->delete("http://{$domain}/timetable/slots/{$firstSlot->id}", [
            'class_id' => $class2->id,
            'section_id' => $sectionA->id,
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class2->id}&section_id={$sectionA->id}");

    expect(TimetableSlot::where('class_id', $class2->id)->where('section_id', $sectionA->id)->count())->toBe(9);

    // Clear all remaining slots for Class 2 Section A
    $this->actingAs($admin, 'tenant')
        ->delete("http://{$domain}/timetable/slots/clear", [
            'academic_year_id' => $year->id,
            'class_id' => $class2->id,
            'section_id' => $sectionA->id,
        ])
        ->assertRedirect("http://{$domain}/timetable/slots?class_id={$class2->id}&section_id={$sectionA->id}");

    expect(TimetableSlot::where('class_id', $class2->id)->where('section_id', $sectionA->id)->count())->toBe(0);
    // Class 1 remains untouched
    expect(TimetableSlot::where('class_id', $class1->id)->count())->toBe(10);
});

test('path-based tenant routing works for timetable slots page and mutations', function () {
    $tenant = createTimetableSlotsTenant();
    $admin = createTimetableSlotsUser('school_admin');
    $year = createTimetableSlotsAcademicYear();

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 4',
        'has_sections' => false,
        'order' => 1,
    ]);

    $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/timetable/slots?class_id={$class->id}")
        ->assertOk()
        ->assertSee('Add Period Slot');

    $this->actingAs($admin, 'tenant')
        ->post("/school/{$tenant->id}/timetable/slots/apply-template", [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'template' => 'morning',
        ])
        ->assertRedirect("/school/{$tenant->id}/timetable/slots?class_id={$class->id}");

    expect(TimetableSlot::where('class_id', $class->id)->count())->toBe(9);

    $slot = TimetableSlot::where('class_id', $class->id)->firstOrFail();
    $this->actingAs($admin, 'tenant')
        ->delete("/school/{$tenant->id}/timetable/slots/{$slot->id}", [
            'class_id' => $class->id,
        ])
        ->assertRedirect("/school/{$tenant->id}/timetable/slots?class_id={$class->id}");

    expect(TimetableSlot::where('class_id', $class->id)->count())->toBe(8);
});

test('staff without can_manage_timetable cannot access or mutate slot endpoints', function () {
    $tenant = createTimetableSlotsTenant();
    $domain = $tenant->domains()->first()->domain;
    $year = createTimetableSlotsAcademicYear();
    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 3',
        'has_sections' => false,
        'order' => 1,
    ]);
    $slot = TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '09:00',
        'end_time' => '09:45',
        'is_break' => false,
        'is_active' => true,
    ]);

    $teacher = createTimetableSlotsUser('teacher');

    $this->actingAs($teacher, 'tenant')->get("http://{$domain}/timetable/slots")->assertForbidden();
    $this->actingAs($teacher, 'tenant')->post("http://{$domain}/timetable/slots/apply-template", [
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'template' => 'primary',
    ])->assertForbidden();
    $this->actingAs($teacher, 'tenant')->put("http://{$domain}/timetable/slots/{$slot->id}", [
        'period_number' => 1,
        'period_name' => 'Updated',
        'start_time' => '09:00',
        'end_time' => '09:45',
    ])->assertForbidden();
    $this->actingAs($teacher, 'tenant')->delete("http://{$domain}/timetable/slots/clear", [
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ])->assertForbidden();
});
