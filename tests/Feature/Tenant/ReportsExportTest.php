<?php

use App\Exports\AttendanceReportExport;
use App\Exports\ExamMarksExport;
use App\Exports\FeeCollectionsExport;
use App\Http\Controllers\Tenant\AttendanceReportController;
use App\Http\Controllers\Tenant\ExamController;
use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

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

test('fee collections export endpoint generates an xlsx workbook with collector, payment mode, reference, and notes', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'fee-export-'.uniqid(),
        'school_name' => 'DPA Test School',
        'email' => 'dpa@school.test',
        'per_student_rate' => 150.00,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));
    $domain = 'fee-export-'.uniqid().'.school-saas.test';
    $tenant->domains()->create(['domain' => $domain]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-export@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $collector = TenantUser::create([
        'name' => 'Ramesh Cashier',
        'email' => 'cashier-export@school.test',
        'password' => Hash::make('password'),
        'role' => 'accountant',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $classFive = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 5',
        'order' => 5,
    ]);

    $sectionA = Section::create([
        'class_id' => $classFive->id,
        'name' => 'A',
        'order' => 1,
    ]);

    $classSix = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'order' => 6,
    ]);

    $studentUserOne = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $studentOne = StudentProfile::create([
        'user_id' => $studentUserOne->id,
        'admission_number' => 'ADM-2026-001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'academic_year_id' => $year->id,
        'class_id' => $classFive->id,
        'section_id' => $sectionA->id,
        'status' => 'active',
    ]);

    $studentUserTwo = TenantUser::create([
        'name' => 'Meera Verma',
        'email' => 'meera@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $studentTwo = StudentProfile::create([
        'user_id' => $studentUserTwo->id,
        'admission_number' => 'ADM-2026-002',
        'first_name' => 'Meera',
        'last_name' => 'Verma',
        'academic_year_id' => $year->id,
        'class_id' => $classSix->id,
        'status' => 'active',
    ]);

    FeeCollection::create([
        'receipt_number' => 'RCP-202606-0001',
        'student_profile_id' => $studentOne->id,
        'collected_by' => $collector->id,
        'payment_mode' => 'bank_transfer',
        'payment_reference' => 'UTR-998877',
        'total_amount' => 4500.50,
        'collection_date' => '2026-06-15',
        'notes' => 'Term 1 fee received',
    ]);

    FeeCollection::create([
        'receipt_number' => 'RCP-202605-0001',
        'student_profile_id' => $studentTwo->id,
        'collected_by' => $admin->id,
        'payment_mode' => 'cash',
        'payment_reference' => null,
        'total_amount' => 1200.00,
        'collection_date' => '2026-05-10',
        'notes' => null,
    ]);

    $response = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/fees/collections/export");

    $response->assertSuccessful();

    $baseResponse = $response->baseResponse;
    expect($baseResponse)->toBeInstanceOf(BinaryFileResponse::class);

    $spreadsheet = IOFactory::load($baseResponse->getFile()->getPathname());
    $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

    expect($rows)->toHaveCount(3)
        ->and($rows[0])->toBe([
            'Receipt No.',
            'Date',
            'Admission No.',
            'Student Name',
            'Class',
            'Section',
            'Payment Mode',
            'Transaction / Cheque Ref',
            'Amount Paid (₹)',
            'Collected By',
            'Remarks',
        ])
        ->and($rows[1])->toBe([
            'RCP-202606-0001',
            '15/06/2026',
            'ADM-2026-001',
            'Aarav Sharma',
            'Class 5',
            'A',
            'BANK TRANSFER',
            'UTR-998877',
            4500.5,
            'Ramesh Cashier',
            'Term 1 fee received',
        ])
        ->and($rows[2])->toBe([
            'RCP-202605-0001',
            '10/05/2026',
            'ADM-2026-002',
            'Meera Verma',
            'Class 6',
            null,
            'CASH',
            '—',
            1200.0,
            'School Admin',
            '—',
        ]);

    // Verify filters: payment_mode, class_id, date range, and legacy payment_method param
    $filteredResponse = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/fees/collections/export?from_date=2026-06-01&to_date=2026-06-30&payment_mode=bank_transfer&class_id={$classFive->id}");

    $filteredResponse->assertSuccessful();
    $filteredRows = IOFactory::load($filteredResponse->baseResponse->getFile()->getPathname())
        ->getActiveSheet()
        ->toArray(null, true, false, false);

    expect($filteredRows)->toHaveCount(2)
        ->and($filteredRows[1][0])->toBe('RCP-202606-0001');

    $legacyFilterResponse = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/fees/collections/export?payment_method=cash");

    $legacyFilterResponse->assertSuccessful();
    $legacyFilteredRows = IOFactory::load($legacyFilterResponse->baseResponse->getFile()->getPathname())
        ->getActiveSheet()
        ->toArray(null, true, false, false);

    expect($legacyFilteredRows)->toHaveCount(2)
        ->and($legacyFilteredRows[1][0])->toBe('RCP-202605-0001');
});
