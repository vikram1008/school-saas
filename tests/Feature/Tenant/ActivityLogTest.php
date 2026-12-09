<?php

use App\Http\Controllers\Tenant\ActivityLogController;
use App\Http\Controllers\Tenant\ExamController;
use App\Http\Controllers\Tenant\TransferCertificateController;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TransferCertificate;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('ActivityLogger records activity log with authenticated user and metadata', function () {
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

    $log = ActivityLogger::log(
        action: 'test_action',
        description: 'Test action occurred',
        subject: null,
        properties: ['key' => 'value']
    );

    expect($log)->not->toBeNull()
        ->and($log->action)->toBe('test_action')
        ->and($log->description)->toBe('Test action occurred')
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->properties)->toBe(['key' => 'value']);

    $saved = ActivityLog::where('action', 'test_action')->first();
    expect($saved)->not->toBeNull()
        ->and($saved->user->id)->toBe($admin->id);
});

test('admin can view activity logs index with filtering', function () {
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

    ActivityLog::create([
        'user_id' => $admin->id,
        'action' => 'fee_collected',
        'description' => 'Collected 1000 rupees fee',
        'properties' => ['receipt_number' => 'RCP-001'],
        'created_at' => now(),
    ]);

    ActivityLog::create([
        'user_id' => $admin->id,
        'action' => 'tc_issued',
        'description' => 'TC issued to student',
        'properties' => ['tc_number' => 'TC/2026/001'],
        'created_at' => now(),
    ]);

    $controller = new ActivityLogController;

    // Default view
    $request = Request::create('/activity-logs', 'GET');
    $response = $controller->index($request);

    expect($response->getName())->toBe('tenant.activity-logs.index')
        ->and($response->getData()['logs']->total())->toBe(2)
        ->and($response->getData()['actions']->count())->toBe(2);

    // Filter by action
    $filterRequest = Request::create('/activity-logs', 'GET', ['action' => 'tc_issued']);
    $filterResponse = $controller->index($filterRequest);

    expect($filterResponse->getData()['logs']->total())->toBe(1)
        ->and($filterResponse->getData()['logs']->first()->action)->toBe('tc_issued');
});

test('non-admin user cannot access activity logs', function () {
    $teacher = TenantUser::create([
        'name' => 'Teacher User',
        'email' => 'teacher@school.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($teacher);

    $controller = new ActivityLogController;
    $request = Request::create('/activity-logs', 'GET');

    try {
        $controller->index($request);
        $this->fail('Expected 403 HttpException was not thrown');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }
});

test('transfer certificate actions automatically record activity logs', function () {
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
        'name' => 'Kunal Verma',
        'email' => 'kunal@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Kunal',
        'last_name' => 'Verma',
        'admission_number' => 'ADM-TC-099',
        'gender' => 'male',
        'status' => 'active',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
    ]);

    $tcNumber = 'TC/2026-2027/0099';

    $controller = new TransferCertificateController;
    $storeRequest = Request::create('/students/tc', 'POST', [
        'tc_number' => $tcNumber,
        'student_profile_id' => $student->id,
        'academic_year_id' => $year->id,
        'admission_number' => $student->admission_number,
        'student_name' => 'Kunal Verma',
        'class_left' => 'Class 10',
        'general_conduct' => 'Good',
        'application_date' => '2026-06-01',
        'issue_date' => '2026-06-02',
        'reason_for_leaving' => 'Relocation',
        'update_student_status' => '1',
    ]);

    $controller->store($storeRequest);

    $tc = TransferCertificate::where('tc_number', $tcNumber)->first();
    expect($tc)->not->toBeNull();

    $issuedLog = ActivityLog::where('action', 'tc_issued')->first();
    expect($issuedLog)->not->toBeNull()
        ->and($issuedLog->subject_id)->toBe($tc->id)
        ->and($issuedLog->description)->toContain($tcNumber);

    // Cancel TC
    $cancelRequest = Request::create("/students/tc/{$tc->id}/cancel", 'POST', [
        'cancelled_reason' => 'Issue error duplicate',
    ]);
    $controller->cancel($cancelRequest, $tc);

    $cancelledLog = ActivityLog::where('action', 'tc_cancelled')->first();
    expect($cancelledLog)->not->toBeNull()
        ->and($cancelledLog->subject_id)->toBe($tc->id)
        ->and($cancelledLog->description)->toContain('Issue error duplicate');
});

test('exam togglePublish records activity log', function () {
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

    $exam = Exam::create([
        'name' => 'Half Yearly Exam',
        'academic_year_id' => $year->id,
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-20',
        'status' => 'scheduled',
        'is_published' => false,
    ]);

    $controller = new ExamController;
    $controller->togglePublish($exam);

    $log = ActivityLog::where('action', 'exam_published')->first();
    expect($log)->not->toBeNull()
        ->and($log->subject_id)->toBe($exam->id)
        ->and($log->description)->toContain('Half Yearly Exam');
});

test('activity logs page renders responsive DataTable and visible filter/reset buttons', function () {
    config(['tenancy.bootstrappers' => []]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
        'is_active' => true,
    ]));

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("/school/{$tenant->id}/activity-logs");

    $response->assertOk()
        ->assertSee('id="activityLogsTable"', false)
        ->assertSee('datatables-basic', false)
        ->assertSee('tabler-filter', false)
        ->assertSee('tabler-refresh', false)
        ->assertSee('datatables-bootstrap5', false)
        ->assertSee('responsive', false)
        ->assertSee('buttons', false)
        ->assertSee('id="activityPropsModal"', false)
        ->assertDontSee('<style>', false)
        ->assertDontSee('<div class="table-responsive">', false);
});

test('activity logs DataTable endpoint supports pagination, filtering, quick search, and sorting', function () {
    config(['tenancy.bootstrappers' => []]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
        'is_active' => true,
    ]));

    $admin = TenantUser::create([
        'name' => 'Alice Admin',
        'email' => 'alice@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $otherAdmin = TenantUser::create([
        'name' => 'Zaid Admin',
        'email' => 'zaid@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    for ($i = 1; $i <= 14; $i++) {
        ActivityLog::create([
            'user_id' => $i % 2 === 0 ? $otherAdmin->id : $admin->id,
            'action' => 'fee_collected',
            'description' => "Collected fee entry #{$i}",
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDays(5)->addMinutes($i),
        ]);
    }

    ActivityLog::create([
        'user_id' => $admin->id,
        'action' => 'tc_issued',
        'description' => 'Issued transfer certificate TC-999',
        'properties' => ['tc_number' => 'TC-999'],
        'ip_address' => '10.0.0.5',
        'created_at' => now(),
    ]);

    // Page 1 (10 per page)
    $page1 = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/activity-logs?draw=1&start=0&length=10");

    $page1->assertOk()
        ->assertJson([
            'draw' => 1,
            'recordsTotal' => 15,
            'recordsFiltered' => 15,
        ]);
    expect($page1->json('data'))->toHaveCount(10)
        ->and($page1->json('data.0.action'))->toBe('tc_issued')
        ->and($page1->json('data.0.properties'))->toBe(['tc_number' => 'TC-999']);

    // Page 2 (remaining 5)
    $page2 = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/activity-logs?draw=2&start=10&length=10");

    $page2->assertOk()
        ->assertJson([
            'draw' => 2,
            'recordsTotal' => 15,
            'recordsFiltered' => 15,
        ]);
    expect($page2->json('data'))->toHaveCount(5);

    // Filter card params + DataTables search[value] together
    $filtered = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/activity-logs?draw=3&start=0&length=10&action=fee_collected&user_id={$admin->id}&filter_search=entry&search[value]=%2313");

    $filtered->assertOk()
        ->assertJson([
            'draw' => 3,
            'recordsTotal' => 15,
            'recordsFiltered' => 1,
        ]);
    expect($filtered->json('data.0.description'))->toBe('Collected fee entry #13')
        ->and($filtered->json('data.0.user_name'))->toBe('Alice Admin');

    // Sort by user name ascending
    $sorted = $this->actingAs($admin, 'tenant')
        ->getJson("/school/{$tenant->id}/activity-logs?draw=4&start=0&length=1&order[0][column]=1&order[0][dir]=asc");

    $sorted->assertOk();
    expect($sorted->json('data.0.user_name'))->toBe('Alice Admin');
});
