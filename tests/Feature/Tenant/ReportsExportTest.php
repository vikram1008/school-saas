<?php

use App\Exports\AttendanceReportExport;
use App\Exports\ExamMarksExport;
use App\Exports\FeeCollectionsExport;
use App\Http\Controllers\Tenant\AttendanceReportController;
use App\Http\Controllers\Tenant\ExamController;
use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('admin can export fee collections to excel', function () {
    Excel::fake();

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

    $controller = app(FeeCollectionController::class);
    $request = Request::create('/fees/collections/export', 'GET', [
        'from_date' => '2026-06-01',
        'to_date' => '2026-06-30',
    ]);

    $response = $controller->export($request);

    Excel::assertDownloaded('fee_collections_'.now()->format('Y_m_d_His').'.xlsx', function (FeeCollectionsExport $export) {
        return true;
    });
});

test('admin can export daily attendance report to excel', function () {
    Excel::fake();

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

    $controller = new AttendanceReportController;
    $request = Request::create('/attendance/reports/daily/export', 'GET', [
        'date' => '2026-06-01',
    ]);

    $response = $controller->exportDaily($request);

    Excel::assertDownloaded('attendance_report_2026-06-01.xlsx', function (AttendanceReportExport $export) {
        return true;
    });
});

test('admin can export exam marks to excel', function () {
    Excel::fake();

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
        'name' => 'Term 1 Exam',
        'academic_year_id' => $year->id,
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-20',
        'status' => 'scheduled',
    ]);

    $controller = new ExamController;
    $request = Request::create("/results/exams/{$exam->id}/export-marks", 'GET');

    $response = $controller->exportMarks($request, $exam);

    $expectedFilename = 'marks_term_1_exam_'.now()->format('Ymd').'.xlsx';
    Excel::assertDownloaded($expectedFilename, function (ExamMarksExport $export) {
        return true;
    });
});

test('staff without permissions cannot export reports', function () {
    $staffUser = TenantUser::create([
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
    Auth::guard('tenant')->login($staffUser);

    $feeController = app(FeeCollectionController::class);
    $attendanceController = new AttendanceReportController;
    $request = Request::create('/', 'GET');

    try {
        $feeController->export($request);
        $this->fail('Expected 403 HttpException was not thrown for fee export');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }

    try {
        $attendanceController->exportDaily($request);
        $this->fail('Expected 403 HttpException was not thrown for attendance export');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }
});
