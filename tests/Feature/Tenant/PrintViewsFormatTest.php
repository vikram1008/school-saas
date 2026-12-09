<?php

use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Http\Controllers\Tenant\ParentPortalController;
use App\Http\Controllers\Tenant\ReportCardController;
use App\Http\Controllers\Tenant\TimetableController;
use App\Http\Controllers\Tenant\TransferCertificateController;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSlot;
use App\Models\TransferCertificate;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

function createPrintTestTenant(): Tenant
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'printtest-'.uniqid(),
        'school_name' => 'Sunrise Public Academy',
        'school_name_hi' => 'सनराइज पब्लिक एकेडमी',
        'tagline' => 'Excellence in Learning',
        'address_line1' => '12 Station Road',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'pincode' => '302001',
        'phone' => '9876543210',
        'email' => 'office@sunrise.test',
        'board_affiliation' => 'CBSE',
        'affiliation_number' => '1730456',
        'school_code' => '10845',
        'udise_code' => '08123456789',
        'principal_name' => 'Dr. Meera Joshi',
        'primary_color' => '#2563eb',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return $tenant;
}

function createPrintAdminUser(): TenantUser
{
    return TenantUser::create([
        'name' => 'Print Admin',
        'email' => 'admin-'.uniqid().'@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);
}

function assertFixedPrintDocument(string $html, string $orientation = 'portrait'): void
{
    $expectedSheetWidth = $orientation === 'landscape' ? '1060px' : '794px';

    expect($html)
        ->toContain('class="print-sheet"')
        ->toContain('id="printScaleBox"')
        ->toContain("--sheet-width: {$expectedSheetWidth};")
        ->toContain("size: A4 {$orientation};")
        ->toContain('fitPrintSheet()')
        ->not->toContain('col-sm-')
        ->not->toContain('col-md-')
        ->not->toContain('col-12')
        ->not->toContain('d-sm-')
        ->not->toContain('text-sm-end')
        ->not->toContain('table-responsive')
        ->not->toContain('@media (max-width:');
}

test('report card print view renders in consistent fixed A4 portrait format for staff and parents', function () {
    createPrintTestTenant();
    $admin = createPrintAdminUser();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 8',
        'order' => 8,
    ]);

    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'A',
        'order' => 1,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Rohan Verma',
        'email' => 'rohan@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-101',
        'first_name' => 'Rohan',
        'last_name' => 'Verma',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    $exam = Exam::create([
        'academic_year_id' => $year->id,
        'name' => 'Annual Examination 2026',
        'exam_type' => 'annual',
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-15',
        'is_published' => true,
    ]);

    $subject = ExamSubject::create([
        'exam_id' => $exam->id,
        'class_id' => $class->id,
        'subject_name' => 'Mathematics',
        'subject_name_hi' => 'गणित',
        'max_marks' => 100,
        'pass_marks' => 33,
        'sort_order' => 1,
    ]);

    StudentMark::create([
        'exam_id' => $exam->id,
        'student_profile_id' => $student->id,
        'exam_subject_id' => $subject->id,
        'marks_obtained' => 88,
        'is_absent' => false,
    ]);

    Auth::guard('tenant')->login($admin);

    $staffView = app(ReportCardController::class)->print(
        Request::create('/results/report-cards/'.$student->id.'/print', 'GET', ['exam_id' => $exam->id]),
        $student
    );

    expect($staffView->getName())->toBe('tenant.results.report-cards.print');
    $staffHtml = $staffView->render();

    assertFixedPrintDocument($staffHtml, 'portrait');
    expect($staffHtml)
        ->toContain('Sunrise Public Academy')
        ->toContain('rc-header')
        ->toContain('rc-title-bar')
        ->toContain('rc-info-grid')
        ->toContain('rc-marks-table')
        ->toContain('rc-summary-strip')
        ->toContain('rc-signatures')
        ->toContain('REPORT CARD')
        ->toContain('Rohan Verma')
        ->toContain('ADM-2026-101')
        ->toContain('Annual Examination 2026')
        ->toContain('Session: 2026-27')
        ->toContain('Mathematics')
        ->toContain('88 / 100')
        ->toContain('PASS / उत्तीर्ण')
        ->toContain('Dr. Meera Joshi')
        ->toContain('Class Results')
        ->not->toContain('Back to Results')
        ->not->toContain('class="doc-header"')
        ->not->toContain('class="doc-summary-strip')
        ->not->toContain('class="doc-panel')
        ->not->toContain('class="doc-stat-card')
        ->not->toContain('class="doc-perforation')
        ->not->toContain('class="doc-footer-strip');

    $parentUser = TenantUser::create([
        'name' => 'Parent Verma',
        'email' => 'parent.verma@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajeev',
        'last_name' => 'Verma',
        'relation' => 'father',
        'is_active' => true,
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relation' => 'father',
        'is_primary' => true,
    ]);

    Auth::guard('tenant')->login($parentUser);

    $parentView = app(ParentPortalController::class)->printChildReportCard(
        Request::create('/parent-portal/results/'.$student->id.'/print', 'GET', ['exam_id' => $exam->id]),
        $student->id
    );

    $parentHtml = $parentView->render();
    assertFixedPrintDocument($parentHtml, 'portrait');
    expect($parentHtml)
        ->toContain('Back to Results')
        ->not->toContain('Class Results');
});

test('payment receipt print view renders in consistent fixed A4 portrait format without responsive reflow', function () {
    createPrintTestTenant();
    $admin = createPrintAdminUser();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 5',
        'order' => 5,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Ananya Gupta',
        'email' => 'ananya@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-205',
        'first_name' => 'Ananya',
        'last_name' => 'Gupta',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $feeHead = FeeHead::first();
    $demand = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 2500.00,
        'amount_paid' => 2500.00,
        'balance' => 0.00,
        'status' => 'paid',
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => 'RCP-2026-0042',
        'student_profile_id' => $student->id,
        'collected_by' => $admin->id,
        'payment_mode' => 'upi',
        'payment_reference' => 'UTR99887766',
        'total_amount' => 2500.00,
        'collection_date' => '2026-04-05',
        'notes' => 'Paid via school QR.',
    ]);

    FeeCollectionItem::create([
        'fee_collection_id' => $collection->id,
        'fee_demand_id' => $demand->id,
        'amount_paid' => 2500.00,
    ]);

    Auth::guard('tenant')->login($admin);

    $view = app(FeeCollectionController::class)->receipt($collection);
    expect($view->getName())->toBe('tenant.fees.collections.receipt');

    $html = $view->render();
    assertFixedPrintDocument($html, 'portrait');

    expect($html)
        ->toContain('Sunrise Public Academy')
        ->toContain('FEE RECEIPT')
        ->toContain('RCP-2026-0042')
        ->toContain('Ananya Gupta')
        ->toContain('ADM-2026-205')
        ->toContain('April 2026')
        ->toContain('Rupees Two Thousand Five Hundred Only')
        ->toContain('Paid via school QR.');
});

test('transfer certificate and timetable print views use the unified fixed-format print layout', function () {
    createPrintTestTenant();
    $admin = createPrintAdminUser();

    $year = AcademicYear::create([
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 9',
        'order' => 9,
    ]);

    $section = Section::create([
        'class_id' => $class->id,
        'name' => 'B',
        'order' => 2,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Kabir Singh',
        'email' => 'kabir@sunrise.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-2026-309',
        'first_name' => 'Kabir',
        'last_name' => 'Singh',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'status' => 'active',
    ]);

    $tc = TransferCertificate::create([
        'tc_number' => 'TC-2026-0009',
        'student_profile_id' => $student->id,
        'academic_year_id' => $year->id,
        'admission_number' => $student->admission_number,
        'student_name' => 'Kabir Singh',
        'class_left' => 'Class 9',
        'nationality' => 'Indian',
        'working_days_total' => 210,
        'working_days_present' => 198,
        'general_conduct' => 'Good',
        'application_date' => '2026-05-01',
        'issue_date' => '2026-05-02',
        'reason_for_leaving' => 'Family relocation',
        'issued_by' => $admin->id,
        'status' => 'issued',
    ]);

    TimetableSlot::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'period_number' => 1,
        'period_name' => 'Period 1',
        'start_time' => '09:00',
        'end_time' => '09:45',
        'is_break' => false,
        'is_active' => true,
    ]);

    TimetableEntry::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'day_of_week' => 1,
        'period_number' => 1,
        'subject_name' => 'Science',
        'room_number' => '104',
    ]);

    Auth::guard('tenant')->login($admin);

    $tcView = app(TransferCertificateController::class)->print($tc);
    expect($tcView->getName())->toBe('tenant.students.tc.print');
    $tcHtml = $tcView->render();

    assertFixedPrintDocument($tcHtml, 'portrait');
    expect($tcHtml)
        ->toContain('TRANSFER CERTIFICATE')
        ->toContain('TC-2026-0009')
        ->toContain('KABIR SINGH');

    $ttView = app(TimetableController::class)->print(
        Request::create('/timetable/print', 'GET', [
            'class_id' => $class->id,
            'section_id' => $section->id,
        ])
    );
    expect($ttView->getName())->toBe('tenant.timetable.print');
    $ttHtml = $ttView->render();

    assertFixedPrintDocument($ttHtml, 'landscape');
    expect($ttHtml)
        ->toContain('TIME TABLE')
        ->toContain('tt-simple-header')
        ->toContain('tt-simple-footer')
        ->toContain('break-inside: auto !important;')
        ->toContain('overflow: visible !important;')
        ->toContain('Period 1')
        ->toContain('Science')
        ->toContain('Room: 104')
        ->not->toContain('class="doc-header"')
        ->not->toContain('class="doc-summary-strip');
});
