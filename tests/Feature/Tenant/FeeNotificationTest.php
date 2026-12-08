<?php

use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Notifications\FeePaymentReceived;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('fee collection dispatches FeePaymentReceived notification to student and linked parents', function () {
    Notification::fake();

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aditya Verma',
        'email' => 'aditya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Sanjay Verma',
        'email' => 'sanjay@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 8,
        'academic_year_id' => $year->id,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Aditya',
        'last_name' => 'Verma',
        'admission_number' => 'ADM-FEE-888',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Sanjay',
        'last_name' => 'Verma',
        'relation' => 'father',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $feeHead = FeeHead::create([
        'name' => 'Tuition Fee Q1',
        'fee_type' => 'tuition',
        'frequency' => 'quarterly',
        'is_active' => true,
    ]);

    $demand = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'Q1 2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2026-06-30',
        'due_date' => '2026-07-15',
        'amount_due' => 5000.00,
        'amount_paid' => 0.00,
        'balance' => 5000.00,
        'status' => 'pending',
    ]);

    $controller = app(FeeCollectionController::class);
    $request = Request::create('/fees/collections', 'POST', [
        'student_id' => $student->id,
        'payment_mode' => 'cash',
        'collection_date' => '2026-07-01',
        'demand_ids' => [$demand->id],
        'amounts' => [5000.00],
        'notes' => 'Full quarterly payment',
    ]);

    $response = $controller->store($request);
    expect($response->isRedirect())->toBeTrue();

    // Verify notifications delivered to both student and parent
    Notification::assertSentTo([$studentUser, $parentUser], FeePaymentReceived::class);
});

test('parent and student clicking fee payment notification redirect to their portal receipt without 403', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'fee-notif-'.uniqid(),
        'school_name' => 'DPA Test School',
        'email' => 'dpa@school.test',
        'per_student_rate' => 150.00,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));
    $domain = 'fee-notif-'.uniqid().'.school-saas.test';
    $tenant->domains()->create(['domain' => $domain]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-notif@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aditya Verma',
        'email' => 'aditya-notif@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Sanjay Verma',
        'email' => 'sanjay-notif@parent.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'name' => 'Class 8',
        'order' => 8,
        'academic_year_id' => $year->id,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Aditya',
        'last_name' => 'Verma',
        'admission_number' => 'ADM-FEE-999',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $parentProfile = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Sanjay',
        'last_name' => 'Verma',
        'relation' => 'father',
        'is_active' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parentProfile->id,
        'student_profile_id' => $student->id,
        'relationship' => 'father',
        'is_primary' => true,
    ]);

    $feeHead = FeeHead::create([
        'name' => 'Tuition Fee Q1',
        'fee_type' => 'tuition',
        'frequency' => 'quarterly',
        'is_active' => true,
    ]);

    $demand = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'Q1 2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2026-06-30',
        'due_date' => '2026-07-15',
        'amount_due' => 5000.00,
        'amount_paid' => 0.00,
        'balance' => 5000.00,
        'status' => 'pending',
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/fees/collections", [
            'student_id' => $student->id,
            'payment_mode' => 'cash',
            'collection_date' => '2026-07-01',
            'demand_ids' => [$demand->id],
            'amounts' => [$demand->id => 5000.00],
        ])
        ->assertRedirect();

    $collection = FeeCollection::firstOrFail();

    // 1. Parent notification points to parent-portal receipt, renders cleanly on notifications page, and opens 200 OK
    $parentNotification = $parentUser->notifications()->latest()->firstOrFail();
    expect($parentNotification->data['url'])
        ->toContain("/parent-portal/fees/{$student->id}/receipt/{$collection->id}");

    $indexResponse = $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/notifications");
    $indexResponse->assertSuccessful()
        ->assertSee('notification-item-unread', false)
        ->assertDontSee('class="list-group-item list-group-item-action py-3 px-4 d-flex gap-3 align-items-start bg-light"', false);

    $readResponse = $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/notifications/{$parentNotification->id}/read");
    $readResponse->assertRedirect("http://{$domain}/parent-portal/fees/{$student->id}/receipt/{$collection->id}");

    $this->actingAs($parentUser, 'tenant')
        ->get($readResponse->headers->get('Location'))
        ->assertSuccessful()
        ->assertSee($collection->receipt_number);

    // 2. Legacy DB notification with staff receipt URL still redirects parent safely to parent-portal receipt
    $legacyParentNotif = $parentUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => FeePaymentReceived::class,
        'data' => [
            'type' => 'fee_payment',
            'title' => 'Fee Payment Received',
            'message' => 'Legacy notification',
            'url' => "http://{$domain}/fees/collections/receipt/{$collection->id}",
            'collection_id' => $collection->id,
        ],
    ]);

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/notifications/{$legacyParentNotif->id}/read")
        ->assertRedirect("http://{$domain}/parent-portal/fees/{$student->id}/receipt/{$collection->id}");

    // 3. Student notification points to student-portal receipt and opens 200 OK
    $studentNotification = $studentUser->notifications()->latest()->firstOrFail();
    expect($studentNotification->data['url'])
        ->toContain("/student-portal/fees/receipt/{$collection->id}");

    $studentReadResponse = $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/notifications/{$studentNotification->id}/read");
    $studentReadResponse->assertRedirect("http://{$domain}/student-portal/fees/receipt/{$collection->id}");

    $this->actingAs($studentUser, 'tenant')
        ->get($studentReadResponse->headers->get('Location'))
        ->assertSuccessful()
        ->assertSee($collection->receipt_number);
});
