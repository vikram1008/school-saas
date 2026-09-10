<?php

use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Models\AcademicYear;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Notifications\FeePaymentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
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
