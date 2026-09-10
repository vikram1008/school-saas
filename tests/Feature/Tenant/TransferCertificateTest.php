<?php

use App\Http\Controllers\Tenant\TransferCertificateController;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TransferCertificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('admin can issue a transfer certificate and update student status to transferred', function () {
    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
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
        'name' => 'Class 10',
        'order' => 10,
        'academic_year_id' => $year->id,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Amit Sharma',
        'email' => 'amit@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-888',
        'first_name' => 'Amit',
        'last_name' => 'Sharma',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $tcNumber = TransferCertificate::generateTcNumber($year);
    expect($tcNumber)->toContain('TC/2026-2027/');

    $controller = new TransferCertificateController;
    $request = Request::create('/students/tc', 'POST', [
        'tc_number' => $tcNumber,
        'student_profile_id' => $student->id,
        'academic_year_id' => $year->id,
        'admission_number' => $student->admission_number,
        'student_name' => 'Amit Sharma',
        'class_left' => 'Class 10 (Tenth)',
        'general_conduct' => 'Good',
        'application_date' => '2026-06-01',
        'issue_date' => '2026-06-02',
        'reason_for_leaving' => "Parent's job transfer to Mumbai",
        'update_student_status' => '1',
    ]);

    $response = $controller->store($request);
    expect($response->isRedirect())->toBeTrue();

    // Verify TC created
    $tc = TransferCertificate::where('admission_number', 'ADM-2026-888')->first();
    expect($tc)->not->toBeNull()
        ->and($tc->student_name)->toBe('Amit Sharma')
        ->and($tc->status)->toBe('issued')
        ->and($tc->class_left)->toBe('Class 10 (Tenth)');

    // Verify student status updated to transferred
    $student->refresh();
    expect($student->status)->toBe('transferred');

    // Verify Print View
    $printResponse = $controller->print($tc);
    expect($printResponse->getName())->toBe('tenant.students.tc.print');
    $html = $printResponse->render();
    expect($html)->toContain('TRANSFER CERTIFICATE')
        ->and($html)->toContain('AMIT SHARMA')
        ->and($html)->toContain(e("Parent's job transfer to Mumbai"));

    // Verify Cancellation
    $cancelRequest = Request::create("/students/tc/{$tc->id}/cancel", 'POST', [
        'cancelled_reason' => 'Student decided to stay',
    ]);
    $controller->cancel($cancelRequest, $tc);
    $tc->refresh();
    expect($tc->status)->toBe('cancelled')
        ->and($tc->cancelled_reason)->toBe('Student decided to stay');
});
