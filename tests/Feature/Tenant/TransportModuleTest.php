<?php

use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\StudentFamilyDetail;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TransportAllocation;
use App\Models\TransportFuelLog;
use App\Models\TransportMaintenanceLog;
use App\Models\TransportRoute;
use App\Models\TransportStaff;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use App\Support\ModuleRegistry;
use Database\Seeders\PlanSeeder;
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

function createTransportTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'trn-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'info@sunrise-'.uniqid().'.test',
        'phone' => '+91 98765 11111',
        'city' => 'Lucknow',
        'state' => 'Uttar Pradesh',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    return $tenant;
}

function createTransportUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createTransportStaff(string $role = 'teacher', array $permissionOverrides = [], string $prefix = 'staff'): array
{
    $user = createTransportUser($role, $prefix);

    $profile = StaffProfile::create([
        'user_id' => $user->id,
        'staff_type' => $role === 'teacher' ? 'teaching' : 'non_teaching',
        'employee_code' => 'EMP-'.uniqid(),
        'first_name' => ucfirst($prefix),
        'last_name' => 'Staff',
        'status' => 'active',
    ]);

    StaffPermission::create(array_merge(
        ['user_id' => $user->id],
        StaffPermission::defaultsForRole($role),
        $permissionOverrides
    ));

    return [$user, $profile];
}

function createTransportStudent(AcademicYear $year, SchoolClass $class, ?Section $section = null, string $prefix = 'stu'): array
{
    $user = createTransportUser('student', $prefix);

    $profile = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-'.uniqid(),
        'first_name' => ucfirst($prefix),
        'last_name' => 'Student',
        'gender' => 'male',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section?->id,
        'status' => 'active',
    ]);

    return [$user, $profile];
}

function createTransportParent(StudentProfile $student, string $prefix = 'par'): array
{
    $user = createTransportUser('parent', $prefix);

    $profile = ParentProfile::create([
        'user_id' => $user->id,
        'first_name' => ucfirst($prefix),
        'last_name' => 'Parent',
        'relation' => 'father',
        'is_active' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $profile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    return [$user, $profile];
}

it('registers transport module metadata, staff permissions, and plan entitlements', function () {
    (new PlanSeeder)->run();

    $growth = Plan::where('slug', 'growth')->firstOrFail();
    $advanced = Plan::where('slug', 'advanced')->firstOrFail();
    $essential = Plan::where('slug', 'essential')->firstOrFail();

    expect(ModuleRegistry::keys())->toContain('transport')
        ->and(ModuleRegistry::meta('transport')['label'])->toBe('Transport Management')
        ->and(ModuleRegistry::modulesForStaffAbility('can_view_transport'))->toBe(['transport'])
        ->and(ModuleRegistry::modulesForStaffAbility('can_manage_transport'))->toBe(['transport'])
        ->and(StaffPermission::permissionMeta())->toHaveKeys(['can_view_transport', 'can_manage_transport'])
        ->and(StaffPermission::defaultsForRole('teacher')['can_view_transport'])->toBeFalse()
        ->and($essential->includesModule('transport'))->toBeFalse()
        ->and($growth->includesModule('transport'))->toBeTrue()
        ->and($advanced->includesModule('transport'))->toBeTrue();
});

it('blocks admin, staff, student, and parent transport routes when transport module is disabled', function () {
    $tenant = createTransportTenant(['transport' => false]);
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 1, 'has_sections' => false]);

    $admin = createTransportUser('school_admin', 'admin');
    [$studentUser, $student] = createTransportStudent($year, $class);
    [$parentUser] = createTransportParent($student);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport")
        ->assertForbidden()
        ->assertSee('Transport Management is Not Enabled', false);

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/transport")
        ->assertForbidden();

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/transport/{$student->id}")
        ->assertForbidden();
});

it('enforces transport view and manage staff permissions across domain and path routes', function () {
    $tenant = createTransportTenant();
    $domain = $tenant->domains()->first()->domain;

    [$noPermStaff] = createTransportStaff('teacher', [], 'noperm');
    [$viewerStaff] = createTransportStaff('accountant', [
        'can_view_transport' => true,
        'can_manage_transport' => false,
    ], 'viewer');
    [$managerStaff] = createTransportStaff('receptionist', [
        'can_view_transport' => true,
        'can_manage_transport' => true,
    ], 'manager');

    $this->actingAs($noPermStaff, 'tenant')
        ->get("http://{$domain}/transport")
        ->assertForbidden();

    $this->actingAs($viewerStaff, 'tenant')
        ->get("http://{$domain}/transport")
        ->assertSuccessful()
        ->assertSee('Transport Management');

    $this->actingAs($viewerStaff, 'tenant')
        ->get("/school/{$tenant->id}/transport/reports")
        ->assertSuccessful();

    $vehiclePayload = [
        'vehicle_code' => 'BUS-01',
        'registration_number' => 'UP32AB1234',
        'name' => 'Ashok Leyland Sunshine',
        'vehicle_type' => TransportVehicle::TYPE_BUS,
        'seating_capacity' => 40,
        'fuel_type' => 'diesel',
        'status' => TransportVehicle::STATUS_ACTIVE,
    ];

    $this->actingAs($viewerStaff, 'tenant')
        ->post("http://{$domain}/transport/vehicles", $vehiclePayload)
        ->assertForbidden();

    $this->actingAs($managerStaff, 'tenant')
        ->post("http://{$domain}/transport/vehicles", $vehiclePayload)
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(TransportVehicle::where('vehicle_code', 'BUS-01')->exists())->toBeTrue();
});

it('manages vehicles, compliance alerts, linked crew, routes, stops, capacity enforcement, and commuter passes', function () {
    $tenant = createTransportTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTransportUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 8', 'order' => 1, 'has_sections' => true]);
    $section = Section::create(['class_id' => $class->id, 'name' => 'A']);

    [$staffUser, $staffProfile] = createTransportStaff('teacher', [], 'ramesh');
    [$commuterStaffUser, $commuterStaff] = createTransportStaff('receptionist', [], 'commuter');
    [$studentOneUser, $studentOne] = createTransportStudent($year, $class, $section, 'aarav');
    [$studentTwoUser, $studentTwo] = createTransportStudent($year, $class, $section, 'diya');

    // 1. Create vehicle with capacity 1 + expired insurance + expiring PUC
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/vehicles", [
        'vehicle_code' => 'BUS-02',
        'registration_number' => 'UP32CD5678',
        'name' => 'Tata Starbus',
        'vehicle_type' => TransportVehicle::TYPE_MINI_BUS,
        'seating_capacity' => 1,
        'fuel_type' => 'diesel',
        'current_odometer' => 15000,
        'insurance_expiry_date' => today()->subDays(5)->toDateString(),
        'pollution_expiry_date' => today()->addDays(10)->toDateString(),
        'has_cctv' => '1',
        'has_first_aid' => '1',
        'status' => TransportVehicle::STATUS_ACTIVE,
    ])->assertRedirect();

    $vehicle = TransportVehicle::where('vehicle_code', 'BUS-02')->firstOrFail();
    $issues = $vehicle->complianceIssues(30);
    expect($issues)->toHaveCount(2);

    // 2. Create driver linked to StaffProfile + standalone attendant
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/staff", [
        'staff_profile_id' => $staffProfile->id,
        'role' => TransportStaff::ROLE_DRIVER,
        'employee_code' => 'DRV-01',
        'name' => 'Ramesh Kumar',
        'phone' => '9876543210',
        'license_number' => 'UP32-2026-8899',
        'license_expiry_date' => today()->addYear()->toDateString(),
        'police_verified' => '1',
        'status' => TransportStaff::STATUS_ACTIVE,
    ])->assertRedirect();

    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/staff", [
        'role' => TransportStaff::ROLE_ATTENDANT,
        'employee_code' => 'ATT-01',
        'name' => 'Suresh Yadav',
        'phone' => '9876500000',
        'status' => TransportStaff::STATUS_ACTIVE,
    ])->assertRedirect();

    $driver = TransportStaff::where('role', TransportStaff::ROLE_DRIVER)->firstOrFail();
    $attendant = TransportStaff::where('role', TransportStaff::ROLE_ATTENDANT)->firstOrFail();

    // 3. Create route and ordered stops
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/routes", [
        'route_code' => 'RT-01',
        'name' => 'Gomti Nagar Express',
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'attendant_id' => $attendant->id,
        'start_point' => 'Patrakarpuram',
        'end_point' => 'School Campus',
        'morning_start_time' => '07:10',
        'afternoon_departure_time' => '14:15',
        'distance_km' => 14.5,
        'default_monthly_fee' => 1200,
        'status' => TransportRoute::STATUS_ACTIVE,
    ])->assertRedirect();

    $route = TransportRoute::where('route_code', 'RT-01')->firstOrFail();

    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/routes/{$route->id}/stops", [
        'name' => 'Munshi Pulia',
        'landmark' => 'Metro Station',
        'sort_order' => 1,
        'pickup_time' => '07:20',
        'drop_time' => '14:35',
        'distance_km' => 6.2,
        'monthly_fee' => 1500,
    ])->assertRedirect();

    $stop = TransportStop::where('transport_route_id', $route->id)->firstOrFail();

    // 4. Assign student 1 (consumes full capacity 1/1)
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/allocations", [
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STUDENT,
        'student_profile_id' => $studentOne->id,
        'transport_route_id' => $route->id,
        'pickup_stop_id' => $stop->id,
        'drop_stop_id' => $stop->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'effective_from' => '2026-04-01',
        'sync_fee_head' => '1',
    ])->assertRedirect();

    $allocOne = TransportAllocation::where('student_profile_id', $studentOne->id)->firstOrFail();
    expect((float) $allocOne->monthly_fee)->toBe(1500.0)
        ->and($allocOne->pass_number)->toStartWith('TRP-');

    // 5. Assign student 2 without override -> capacity validation error
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/allocations", [
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STUDENT,
        'student_profile_id' => $studentTwo->id,
        'transport_route_id' => $route->id,
        'pickup_stop_id' => $stop->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'effective_from' => '2026-04-01',
    ])->assertSessionHasErrors('transport_route_id');

    // 6. Assign staff commuter with allow_over_capacity = true
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/allocations", [
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STAFF,
        'staff_profile_id' => $commuterStaff->id,
        'transport_route_id' => $route->id,
        'pickup_stop_id' => $stop->id,
        'trip_type' => TransportAllocation::TRIP_PICKUP_ONLY,
        'effective_from' => '2026-04-01',
        'monthly_fee' => 800,
        'allow_over_capacity' => '1',
    ])->assertRedirect();

    // 7. Verify management views render cleanly plus route stops JSON, passenger search JSON, manifest print, bus pass print, and profile views
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/vehicles")
        ->assertSuccessful()
        ->assertSee('BUS-02');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/staff")
        ->assertSuccessful()
        ->assertSee('Ramesh Kumar');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/routes")
        ->assertSuccessful()
        ->assertSee('Gomti Nagar Express');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/routes/{$route->id}")
        ->assertSuccessful()
        ->assertSee('Munshi Pulia');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/allocations?route_id={$route->id}")
        ->assertSuccessful()
        ->assertSee($allocOne->pass_number);

    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/transport/routes/{$route->id}/stops")
        ->assertSuccessful()
        ->assertJsonFragment(['name' => 'Munshi Pulia', 'monthly_fee' => 1500.0]);

    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/allocations", [
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STUDENT,
        'transport_route_id' => $route->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'effective_from' => '2026-04-01',
    ])->assertSessionHasErrors('student_profile_id');

    StudentFamilyDetail::create([
        'student_profile_id' => $studentTwo->id,
        'father_name' => 'Rajesh Sharma',
        'father_mobile' => '9811122233',
    ]);

    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/transport/allocations/search-passengers?type=student&q=Diya")
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $studentTwo->id, 'father_name' => 'Rajesh Sharma'])
        ->assertSee('Rajesh Sharma')
        ->assertDontSee($studentTwo->admission_number);

    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/transport/allocations/search-passengers?type=student&q=Rajesh")
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $studentTwo->id]);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/routes/{$route->id}/manifest")
        ->assertSuccessful()
        ->assertSee('Gomti Nagar Express')
        ->assertSee('Aarav Student')
        ->assertSee('Commuter Staff');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/allocations/{$allocOne->id}/pass")
        ->assertSuccessful()
        ->assertSee($allocOne->pass_number)
        ->assertSee('Munshi Pulia');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/students/{$studentOne->id}")
        ->assertSuccessful()
        ->assertSee($allocOne->pass_number)
        ->assertSee('Gomti Nagar Express');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$commuterStaff->id}")
        ->assertSuccessful()
        ->assertSee('Staff Transport Pass');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff/{$staffProfile->id}")
        ->assertSuccessful()
        ->assertSee('Transport Crew Duty');
});

it('syncs optional transport fee override and generates idempotent transport fee demands', function () {
    $tenant = createTransportTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTransportUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 7', 'order' => 1, 'has_sections' => false]);
    [$studentUser, $student] = createTransportStudent($year, $class, null, 'kabir');

    $vehicle = TransportVehicle::create([
        'vehicle_code' => 'BUS-10',
        'registration_number' => 'UP32EF9999',
        'vehicle_type' => TransportVehicle::TYPE_BUS,
        'seating_capacity' => 30,
        'fuel_type' => 'diesel',
        'status' => TransportVehicle::STATUS_ACTIVE,
    ]);

    $route = TransportRoute::create([
        'route_code' => 'RT-10',
        'name' => 'Alambagh Loop',
        'vehicle_id' => $vehicle->id,
        'default_monthly_fee' => 1100,
        'status' => TransportRoute::STATUS_ACTIVE,
    ]);

    $transportFeeHead = FeeHead::where('name', 'Transport Fee')->firstOrFail();

    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/allocations", [
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STUDENT,
        'student_profile_id' => $student->id,
        'transport_route_id' => $route->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'effective_from' => '2026-07-01',
        'monthly_fee' => 1350,
        'sync_fee_head' => '1',
    ])->assertRedirect();

    $allocation = TransportAllocation::where('student_profile_id', $student->id)->firstOrFail();

    $override = StudentFeeOverride::where('student_profile_id', $student->id)
        ->where('fee_head_id', $transportFeeHead->id)
        ->where('academic_year_id', $year->id)
        ->first();

    expect($override)->not->toBeNull()
        ->and((float) $override->amount)->toBe(1350.0);

    // First demand generation for July 2026
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/fees/generate-demands", [
        'billing_month' => '2026-07-01',
        'route_id' => $route->id,
        'due_day' => 10,
    ])->assertRedirect();

    expect(FeeDemand::where('student_profile_id', $student->id)
        ->where('fee_head_id', $transportFeeHead->id)
        ->count())->toBe(1);

    $demand = FeeDemand::where('student_profile_id', $student->id)
        ->where('fee_head_id', $transportFeeHead->id)
        ->firstOrFail();
    expect((float) $demand->amount_due)->toBe(1350.0);

    // Re-running for the same month must skip idempotently
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/fees/generate-demands", [
        'billing_month' => '2026-07-01',
        'route_id' => $route->id,
        'due_day' => 10,
    ])->assertRedirect();

    expect(FeeDemand::where('student_profile_id', $student->id)
        ->where('fee_head_id', $transportFeeHead->id)
        ->count())->toBe(1);

    // Updating allocation to uncheck sync_fee_head removes the auto-created Transport override
    $this->actingAs($admin, 'tenant')->put("http://{$domain}/transport/allocations/{$allocation->id}", [
        'transport_route_id' => $route->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'effective_from' => '2026-07-01',
        'monthly_fee' => 1350,
        'sync_fee_head' => '0',
        'status' => TransportAllocation::STATUS_ACTIVE,
    ])->assertRedirect();

    expect(StudentFeeOverride::where('student_profile_id', $student->id)
        ->where('fee_head_id', $transportFeeHead->id)
        ->count())->toBe(0);
});

it('tracks fuel logs with odometer mileage, maintenance logs, and analytics reports with exports', function () {
    $tenant = createTransportTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createTransportUser('school_admin', 'admin');

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 9', 'order' => 1, 'has_sections' => false]);
    [, $student] = createTransportStudent($year, $class, null, 'rohan');

    $vehicle = TransportVehicle::create([
        'vehicle_code' => 'BUS-20',
        'registration_number' => 'UP32GH4321',
        'vehicle_type' => TransportVehicle::TYPE_BUS,
        'seating_capacity' => 40,
        'fuel_type' => 'diesel',
        'current_odometer' => 10000,
        'status' => TransportVehicle::STATUS_ACTIVE,
    ]);

    $route = TransportRoute::create([
        'route_code' => 'RT-20',
        'name' => 'Hazratganj Line',
        'vehicle_id' => $vehicle->id,
        'default_monthly_fee' => 1600,
        'status' => TransportRoute::STATUS_ACTIVE,
    ]);

    TransportAllocation::create([
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STUDENT,
        'student_profile_id' => $student->id,
        'transport_route_id' => $route->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'pass_number' => 'TP-2026-0001',
        'effective_from' => today()->startOfMonth()->toDateString(),
        'monthly_fee' => 1600,
        'sync_fee_head' => true,
        'status' => TransportAllocation::STATUS_ACTIVE,
    ]);

    // Seed Transport Fee collection for monthly economics chart
    $feeHead = FeeHead::where('name', 'Transport Fee')->firstOrFail();
    $collection = FeeCollection::create([
        'receipt_number' => 'RCPT-TRN-01',
        'student_profile_id' => $student->id,
        'collection_date' => today()->toDateString(),
        'payment_mode' => 'cash',
        'total_amount' => 1600,
        'collected_by' => $admin->id,
    ]);
    FeeCollectionItem::create([
        'fee_collection_id' => $collection->id,
        'fee_head_id' => $feeHead->id,
        'item_name' => $feeHead->name,
        'period_label' => today()->format('M Y'),
        'amount_paid' => 1600,
    ]);

    // Log fuel (10000 -> 10400 = 400 km on 40 L => 10 km/L)
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/logs/fuel", [
        'transport_vehicle_id' => $vehicle->id,
        'log_date' => today()->toDateString(),
        'fuel_type' => 'diesel',
        'quantity_liters' => 40,
        'rate_per_liter' => 90,
        'odometer_km' => 10400,
        'fuel_station' => 'IndianOil Station',
    ])->assertRedirect();

    $fuelLog = TransportFuelLog::firstOrFail();
    expect($fuelLog->distance_covered_km)->toBe(400)
        ->and((float) $fuelLog->total_cost)->toBe(3600.0)
        ->and($fuelLog->mileageKmPerLiter())->toBe(10.0)
        ->and($vehicle->fresh()->current_odometer)->toBe(10400);

    // Log maintenance (10550 odometer)
    $this->actingAs($admin, 'tenant')->post("http://{$domain}/transport/logs/maintenance", [
        'transport_vehicle_id' => $vehicle->id,
        'service_date' => today()->toDateString(),
        'category' => 'routine',
        'title' => 'Engine Oil & Filter Change',
        'vendor_name' => 'Tata Authorized Service',
        'cost' => 2400,
        'odometer_km' => 10550,
        'status' => TransportMaintenanceLog::STATUS_COMPLETED,
    ])->assertRedirect();

    expect($vehicle->fresh()->current_odometer)->toBe(10550);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/logs")
        ->assertSuccessful()
        ->assertSee('IndianOil Station')
        ->assertSee('Engine Oil &amp; Filter Change', false);

    // Visual analytics page & dynamic JSON API
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/reports")
        ->assertSuccessful()
        ->assertSee('Route Occupancy vs Vehicle Capacity');

    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/transport/reports/data?academic_year_id={$year->id}")
        ->assertSuccessful()
        ->assertJsonStructure([
            'kpis' => [
                'total_vehicles',
                'active_routes',
                'total_riders',
                'utilization_rate',
                'fee_collected',
                'fuel_cost',
                'maintenance_cost',
                'avg_mileage',
            ],
            'charts' => [
                'route_occupancy' => ['labels', 'assigned', 'available'],
                'monthly_economics' => ['labels', 'fee_collected', 'fuel_cost', 'maintenance_cost'],
                'expense_breakdown' => ['labels', 'amounts', 'total'],
                'class_adoption' => ['labels', 'counts'],
            ],
            'route_summary',
        ])
        ->assertJsonPath('kpis.total_riders', 1)
        ->assertJsonPath('kpis.fee_collected', 1600)
        ->assertJsonPath('kpis.fuel_cost', 3600)
        ->assertJsonPath('kpis.maintenance_cost', 2400);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/reports/print")
        ->assertSuccessful()
        ->assertSee('Hazratganj Line');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/reports/export?format=xlsx")
        ->assertSuccessful()
        ->assertHeader('content-disposition');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/transport/reports/export?format=csv")
        ->assertSuccessful()
        ->assertHeader('content-disposition');
});

it('displays transport details on student and parent portals and restricts cross-family access', function () {
    $tenant = createTransportTenant();
    $domain = $tenant->domains()->first()->domain;

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 4', 'order' => 1, 'has_sections' => false]);

    [$studentUser, $student] = createTransportStudent($year, $class, null, 'meera');
    [$otherStudentUser, $otherStudent] = createTransportStudent($year, $class, null, 'other');
    [$parentUser] = createTransportParent($student, 'father');

    $vehicle = TransportVehicle::create([
        'vehicle_code' => 'BUS-30',
        'registration_number' => 'UP32JK7777',
        'vehicle_type' => TransportVehicle::TYPE_BUS,
        'seating_capacity' => 35,
        'fuel_type' => 'cng',
        'status' => TransportVehicle::STATUS_ACTIVE,
    ]);

    $driver = TransportStaff::create([
        'role' => TransportStaff::ROLE_DRIVER,
        'name' => 'Vikram Singh',
        'phone' => '9988776655',
        'status' => TransportStaff::STATUS_ACTIVE,
    ]);

    $route = TransportRoute::create([
        'route_code' => 'RT-30',
        'name' => 'Indira Nagar Express',
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'default_monthly_fee' => 1400,
        'status' => TransportRoute::STATUS_ACTIVE,
    ]);

    $stop = TransportStop::create([
        'transport_route_id' => $route->id,
        'name' => 'Bhootnath Market',
        'sort_order' => 1,
        'pickup_time' => '07:25',
        'drop_time' => '14:25',
        'monthly_fee' => 1400,
        'is_active' => true,
    ]);

    TransportAllocation::create([
        'academic_year_id' => $year->id,
        'passenger_type' => TransportAllocation::PASSENGER_STUDENT,
        'student_profile_id' => $student->id,
        'transport_route_id' => $route->id,
        'pickup_stop_id' => $stop->id,
        'drop_stop_id' => $stop->id,
        'trip_type' => TransportAllocation::TRIP_BOTH,
        'pass_number' => 'TP-2026-0099',
        'effective_from' => '2026-04-01',
        'monthly_fee' => 1400,
        'sync_fee_head' => true,
        'status' => TransportAllocation::STATUS_ACTIVE,
    ]);

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('TP-2026-0099')
        ->assertSee('Indira Nagar Express');

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/transport")
        ->assertSuccessful()
        ->assertSee('Bhootnath Market')
        ->assertSee('Vikram Singh')
        ->assertSee('9988776655');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/dashboard")
        ->assertSuccessful()
        ->assertSee('RT-30');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/children/{$student->id}")
        ->assertSuccessful()
        ->assertSee('Indira Nagar Express');

    $this->actingAs($parentUser, 'tenant')
        ->get("/school/{$tenant->id}/parent-portal/transport/{$student->id}")
        ->assertSuccessful()
        ->assertSee('TP-2026-0099')
        ->assertSee('Bhootnath Market');

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/transport/{$otherStudent->id}")
        ->assertForbidden();
});
