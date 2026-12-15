<?php

use App\Models\AcademicYear;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\FeeReportService;
use App\Services\FeeService;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createFeeReportTenant(array $moduleOverrides = []): array
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'feerep-'.uniqid(),
        'school_name' => 'Sunrise Public Academy',
        'email' => 'accounts-'.uniqid().'@school.test',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => array_merge(ModuleRegistry::defaults(), $moduleOverrides),
    ]));

    $domain = $tenant->id.'.school-saas.test';
    $tenant->domains()->create(['domain' => $domain]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return [$tenant, $domain];
}

function seedFeeReportDataset(): array
{
    $admin = TenantUser::create([
        'name' => 'Principal Admin',
        'email' => 'admin-rep-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $accountant = TenantUser::create([
        'name' => 'Ramesh Accountant',
        'email' => 'acc-rep-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'accountant',
        'is_active' => true,
    ]);

    $prevYear = AcademicYear::create([
        'name' => '2025-2026',
        'start_date' => '2025-04-01',
        'end_date' => '2026-03-31',
        'is_active' => false,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class5 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 5', 'order' => 5]);
    $secA = Section::create(['class_id' => $class5->id, 'name' => 'A', 'order' => 1]);
    $secB = Section::create(['class_id' => $class5->id, 'name' => 'B', 'order' => 2]);
    $class6 = SchoolClass::create(['academic_year_id' => $year->id, 'name' => 'Class 6', 'order' => 6]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A', 'order' => 1]);

    $stu1User = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'aarav-rep-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $stu1 = StudentProfile::create([
        'user_id' => $stu1User->id,
        'admission_number' => 'ADM-R-001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'section_id' => $secA->id,
        'status' => 'active',
    ]);

    $stu2User = TenantUser::create([
        'name' => 'Meera Verma',
        'email' => 'meera-rep-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $stu2 = StudentProfile::create([
        'user_id' => $stu2User->id,
        'admission_number' => 'ADM-R-002',
        'first_name' => 'Meera',
        'last_name' => 'Verma',
        'academic_year_id' => $year->id,
        'class_id' => $class5->id,
        'section_id' => $secB->id,
        'status' => 'active',
    ]);

    $stu3User = TenantUser::create([
        'name' => 'Kabir Khan',
        'email' => 'kabir-rep-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $stu3 = StudentProfile::create([
        'user_id' => $stu3User->id,
        'admission_number' => 'ADM-R-003',
        'first_name' => 'Kabir',
        'last_name' => 'Khan',
        'academic_year_id' => $year->id,
        'class_id' => $class6->id,
        'section_id' => $sec6A->id,
        'status' => 'active',
    ]);

    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    $sportsHead = FeeHead::where('name', 'Sports Fee')->firstOrFail();
    $examHead = FeeHead::where('name', 'Exam Fee')->firstOrFail();

    // Demands for 2026-2027
    $d1 = FeeDemand::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 2000,
        'amount_paid' => 0,
        'balance' => 2000,
        'status' => 'pending',
    ]);

    $d2 = FeeDemand::create([
        'student_profile_id' => $stu2->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 2000,
        'amount_paid' => 0,
        'balance' => 2000,
        'status' => 'overdue',
    ]);

    $d3 = FeeDemand::create([
        'student_profile_id' => $stu3->id,
        'fee_head_id' => $examHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'Term 1 2026',
        'period_start' => '2026-05-01',
        'period_end' => '2026-05-31',
        'due_date' => '2026-05-15',
        'amount_due' => 1500,
        'amount_paid' => 0,
        'balance' => 1500,
        'status' => 'pending',
    ]);

    // Waived demand for stu1 — must NOT count as pending balance or expected dues
    FeeDemand::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $sportsHead->id,
        'academic_year_id' => $year->id,
        'period_label' => '2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2027-03-31',
        'due_date' => '2026-04-20',
        'amount_due' => 900,
        'amount_paid' => 0,
        'balance' => 0,
        'status' => 'waived',
        'waive_reason' => 'Sports scholarship',
    ]);

    // Previous year unpaid demand (2025-26) to test academic_year_id filtering
    FeeDemand::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $prevYear->id,
        'period_label' => 'March 2026',
        'period_start' => '2026-03-01',
        'period_end' => '2026-03-31',
        'due_date' => '2026-03-10',
        'amount_due' => 1800,
        'amount_paid' => 0,
        'balance' => 1800,
        'status' => 'overdue',
    ]);

    $feeService = app(FeeService::class);

    // Collection 1 (2026-04-05, Cash): Aarav pays d1 (2000) + direct Sports Fee (500) = 2500
    $c1 = $feeService->collectPayment(
        student: $stu1,
        demandIds: [$d1->id],
        amounts: [$d1->id => 2000],
        paymentMode: 'cash',
        collectionDate: '2026-04-05',
        collectedBy: $accountant->id,
        extraItems: [
            ['fee_head_id' => $sportsHead->id, 'period_label' => '2026-27', 'amount' => 500],
        ],
    );

    // Collection 2 (2026-04-05, UPI): Meera pays partial d2 (1200 of 2000 -> balance 800)
    $c2 = $feeService->collectPayment(
        student: $stu2,
        demandIds: [$d2->id],
        amounts: [$d2->id => 1200],
        paymentMode: 'upi',
        collectionDate: '2026-04-05',
        collectedBy: $accountant->id,
        reference: 'UPI-5544',
    );

    // Collection 3 (2026-05-10, Bank Transfer): Kabir pays partial d3 (500 of 1500 -> balance 1000)
    $c3 = $feeService->collectPayment(
        student: $stu3,
        demandIds: [$d3->id],
        amounts: [$d3->id => 500],
        paymentMode: 'bank_transfer',
        collectionDate: '2026-05-10',
        collectedBy: $admin->id,
        reference: 'NEFT-901',
    );

    // Collection 4 (2026-05-12, Cheque): Aarav pays direct custom item (300)
    $c4 = $feeService->collectPayment(
        student: $stu1,
        demandIds: [],
        amounts: [],
        paymentMode: 'cheque',
        collectionDate: '2026-05-12',
        collectedBy: $accountant->id,
        reference: 'CHQ-1122',
        extraItems: [
            ['item_name' => 'ID Card Fee', 'period_label' => 'One Time', 'amount' => 300],
        ],
    );

    // Collection 5 (2026-02-15, Cash - previous academic year 2025-2026)
    $cPrev = $feeService->collectPayment(
        student: $stu1,
        demandIds: [],
        amounts: [],
        paymentMode: 'cash',
        collectionDate: '2026-02-15',
        collectedBy: $admin->id,
        extraItems: [
            ['fee_head_id' => $tuitionHead->id, 'period_label' => 'Feb 2026', 'amount' => 1800],
        ],
    );

    return compact(
        'admin', 'accountant', 'prevYear', 'year',
        'class5', 'secA', 'secB', 'class6', 'sec6A',
        'stu1', 'stu2', 'stu3',
        'tuitionHead', 'sportsHead', 'examHead',
        'c1', 'c2', 'c3', 'c4', 'cPrev'
    );
}

test('daily fee collection report computes receipt-wise and payment-mode totals with all filters', function () {
    [, $domain] = createFeeReportTenant();
    $data = seedFeeReportDataset();
    $service = app(FeeReportService::class);

    // 1. All dates in active year 2026-2027 (cash 2500 + upi 1200 + bank 500 + cheque 300 = 4500)
    $filtersAll = $service->resolveFilters([
        'tab' => 'daily',
        'academic_year_id' => $data['year']->id,
        'from_date' => '2026-04-01',
        'to_date' => '2026-05-31',
    ]);
    $dailyAll = $service->buildDailyReport($filtersAll);

    expect($dailyAll['summary']['receipt_count'])->toBe(4)
        ->and($dailyAll['summary']['grand_total'])->toBe(4500.0)
        ->and($dailyAll['summary']['cash_total'])->toBe(2500.0)
        ->and($dailyAll['summary']['upi_total'])->toBe(1200.0)
        ->and($dailyAll['summary']['bank_total'])->toBe(500.0)
        ->and($dailyAll['summary']['cheque_total'])->toBe(300.0);

    // 2. Date range narrowed to 2026-04-05 (Cash 2500 + UPI 1200 = 3700)
    $filtersDay = $service->resolveFilters([
        'tab' => 'daily',
        'from_date' => '2026-04-05',
        'to_date' => '2026-04-05',
    ]);
    $dailyOneDay = $service->buildDailyReport($filtersDay);
    expect($dailyOneDay['summary']['receipt_count'])->toBe(2)
        ->and($dailyOneDay['summary']['grand_total'])->toBe(3700.0);

    // 3. Fee head filter on multi-head receipt c1 (Tuition Fee = 2000 out of 2500) + Meera c2 (1200) = 3200
    $filtersTuition = $service->resolveFilters([
        'tab' => 'daily',
        'from_date' => '2026-04-01',
        'to_date' => '2026-05-31',
        'fee_head_id' => $data['tuitionHead']->id,
    ]);
    $dailyTuition = $service->buildDailyReport($filtersTuition);
    expect($dailyTuition['summary']['receipt_count'])->toBe(2)
        ->and($dailyTuition['summary']['grand_total'])->toBe(3200.0)
        ->and($dailyTuition['summary']['cash_total'])->toBe(2000.0)
        ->and($dailyTuition['summary']['upi_total'])->toBe(1200.0);

    // 4. Class + Section + Payment Mode filter (Class 5, Section B, UPI -> Meera 1200)
    $filtersSecB = $service->resolveFilters([
        'tab' => 'daily',
        'from_date' => '2026-04-01',
        'to_date' => '2026-05-31',
        'class_id' => $data['class5']->id,
        'section_id' => $data['secB']->id,
        'payment_mode' => 'upi',
    ]);
    $dailySecB = $service->buildDailyReport($filtersSecB);
    expect($dailySecB['summary']['receipt_count'])->toBe(1)
        ->and($dailySecB['summary']['grand_total'])->toBe(1200.0);

    // 5. HTTP HTML response renders DataTable shell & SQL KPIs without double-escaped entities
    $dailyPage = $this->actingAs($data['accountant'], 'tenant')
        ->get("http://{$domain}/fees/reports?tab=daily&from_date=2026-04-05&to_date=2026-04-05")
        ->assertSuccessful()
        ->assertSee('dailyCollectionsTable')
        ->assertSee('3,700.00');

    preg_match('/.{0,60}&amp;amp;.{0,60}/', $dailyPage->getContent(), $doubleEscapedMatch);
    expect($doubleEscapedMatch)->toBe([], 'Unexpected double-escaped entity: '.($doubleEscapedMatch[0] ?? ''));

    // 6. Server-side DataTable JSON pagination & search for daily collections
    $dtResponse = $this->actingAs($data['accountant'], 'tenant')
        ->getJson("http://{$domain}/fees/reports?tab=daily&academic_year_id={$data['year']->id}&draw=1&start=0&length=2")
        ->assertSuccessful()
        ->assertJson([
            'draw' => 1,
            'recordsTotal' => 4,
            'recordsFiltered' => 4,
        ]);
    expect($dtResponse->json('data'))->toHaveCount(2);

    $dtSearch = $this->actingAs($data['accountant'], 'tenant')
        ->getJson("http://{$domain}/fees/reports?tab=daily&academic_year_id={$data['year']->id}&draw=2&start=0&length=10&search[value]=Meera")
        ->assertSuccessful()
        ->assertJson([
            'draw' => 2,
            'recordsTotal' => 4,
            'recordsFiltered' => 1,
        ]);
    expect($dtSearch->json('data.0.receipt_number'))->toBe($data['c2']->receipt_number)
        ->and((float) $dtSearch->json('data.0.filtered_amount'))->toBe(1200.0);

    // 7. Default daily view uses Flatpickr component without auto-filling today's date
    $this->actingAs($data['accountant'], 'tenant')
        ->get("http://{$domain}/fees/reports")
        ->assertSuccessful()
        ->assertSee('js-date-picker flatpickr-input', false)
        ->assertDontSee('type="date"', false)
        ->assertSee('4,500.00');

    expect($service->resolveFilters(['tab' => 'daily'])['from_date'])->toBeNull()
        ->and($service->resolveFilters(['tab' => 'daily'])['to_date'])->toBeNull();
});

test('fee collection summary calculates fee-head-wise and class-wise totals accurately', function () {
    [, $domain] = createFeeReportTenant();
    $data = seedFeeReportDataset();
    $service = app(FeeReportService::class);

    $filters = $service->resolveFilters([
        'tab' => 'summary',
        'academic_year_id' => $data['year']->id,
    ]);
    $summary = $service->buildSummaryReport($filters);

    expect($summary['summary']['grand_total'])->toBe(4500.0)
        ->and($summary['summary']['receipt_count'])->toBe(4)
        ->and($summary['summary']['student_count'])->toBe(3);

    $byHead = $summary['feeHeadRows']->keyBy('name');
    expect((float) $byHead['Tuition Fee']['total'])->toBe(3200.0)
        ->and((float) $byHead['Sports Fee']['total'])->toBe(500.0)
        ->and((float) $byHead['Exam Fee']['total'])->toBe(500.0)
        ->and((float) $byHead['ID Card Fee']['total'])->toBe(300.0);

    $byClass = $summary['classRows']->keyBy('class_name');
    expect((float) $byClass['Class 5']['total'])->toBe(4000.0)
        ->and((float) $byClass['Class 5']['cash'])->toBe(2500.0)
        ->and((float) $byClass['Class 5']['upi'])->toBe(1200.0)
        ->and((float) $byClass['Class 5']['cheque_dd'])->toBe(300.0)
        ->and((float) $byClass['Class 6']['total'])->toBe(500.0)
        ->and((float) $byClass['Class 6']['bank_online'])->toBe(500.0);

    $this->actingAs($data['accountant'], 'tenant')
        ->get("http://{$domain}/fees/reports?tab=summary&academic_year_id={$data['year']->id}")
        ->assertSuccessful()
        ->assertSee('Fee-Head-Wise Totals')
        ->assertSee('Class-Wise Collection Totals')
        ->assertSee('4,500.00');
});

test('pending dues defaulters report computes expected paid balance and respects filters', function () {
    [, $domain] = createFeeReportTenant();
    $data = seedFeeReportDataset();
    $service = app(FeeReportService::class);

    // Active year 2026-2027: Aarav paid 2000 (waived 900 excluded), so only Meera (2000 / 1200 / 800) & Kabir (1500 / 500 / 1000) have balance > 0
    $filters = $service->resolveFilters([
        'tab' => 'defaulters',
        'academic_year_id' => $data['year']->id,
    ]);
    $defaulters = $service->buildDefaultersReport($filters);

    expect($defaulters['summary']['defaulter_count'])->toBe(2)
        ->and($defaulters['summary']['total_expected'])->toBe(3500.0)
        ->and($defaulters['summary']['total_paid'])->toBe(1700.0)
        ->and($defaulters['summary']['total_balance'])->toBe(1800.0)
        ->and($defaulters['summary']['total_overdue_balance'])->toBe(1800.0);

    $byAdm = $defaulters['rows']->keyBy('admission_number');
    expect($byAdm->has('ADM-R-001'))->toBeFalse()
        ->and($byAdm['ADM-R-003']['balance_amount'])->toBe(1000.0)
        ->and($byAdm['ADM-R-002']['balance_amount'])->toBe(800.0);

    // Filter to previous academic year 2025-2026 -> Aarav has 1800 unpaid demand
    $prevFilters = $service->resolveFilters([
        'tab' => 'defaulters',
        'academic_year_id' => $data['prevYear']->id,
    ]);
    $prevDefaulters = $service->buildDefaultersReport($prevFilters);
    expect($prevDefaulters['summary']['defaulter_count'])->toBe(1)
        ->and($prevDefaulters['summary']['total_balance'])->toBe(1800.0);

    $this->actingAs($data['accountant'], 'tenant')
        ->get("http://{$domain}/fees/reports?tab=defaulters&academic_year_id={$data['year']->id}")
        ->assertSuccessful()
        ->assertSee('defaultersDataTable')
        ->assertSee('1,800.00');

    // Server-side DataTable JSON pagination, search & overdue-only filter for defaulters
    $dtDefaulters = $this->actingAs($data['accountant'], 'tenant')
        ->getJson("http://{$domain}/fees/reports?tab=defaulters&academic_year_id={$data['year']->id}&draw=1&start=0&length=1")
        ->assertSuccessful()
        ->assertJson([
            'draw' => 1,
            'recordsTotal' => 2,
            'recordsFiltered' => 2,
        ]);
    expect($dtDefaulters->json('data'))->toHaveCount(1)
        ->and($dtDefaulters->json('data.0.admission_number'))->toBe('ADM-R-003');

    $dtOverdue = $this->actingAs($data['accountant'], 'tenant')
        ->getJson("http://{$domain}/fees/reports?tab=defaulters&academic_year_id={$data['year']->id}&draw=2&start=0&length=10&overdue_only=1&search[value]=Meera")
        ->assertSuccessful()
        ->assertJson([
            'draw' => 2,
            'recordsTotal' => 2,
            'recordsFiltered' => 1,
        ]);
    expect($dtOverdue->json('data.0.admission_number'))->toBe('ADM-R-002');
});

test('monthly financial summary builds month-by-month academic year breakdown', function () {
    [, $domain] = createFeeReportTenant();
    $data = seedFeeReportDataset();
    $service = app(FeeReportService::class);

    $filters = $service->resolveFilters([
        'tab' => 'monthly',
        'academic_year_id' => $data['year']->id,
    ]);
    $monthly = $service->buildMonthlyReport($filters);

    expect($monthly['rows'])->toHaveCount(12)
        ->and($monthly['summary']['total_collected'])->toBe(4500.0)
        ->and($monthly['summary']['cash'])->toBe(2500.0)
        ->and($monthly['summary']['upi'])->toBe(1200.0)
        ->and($monthly['summary']['bank_online'])->toBe(500.0)
        ->and($monthly['summary']['cheque_dd'])->toBe(300.0)
        ->and($monthly['summary']['demand_expected'])->toBe(5500.0)
        ->and($monthly['summary']['demand_balance'])->toBe(1800.0);

    $byMonth = $monthly['rows']->keyBy('month_key');
    expect($byMonth['2026-04']['total_collected'])->toBe(3700.0)
        ->and($byMonth['2026-04']['cash'])->toBe(2500.0)
        ->and($byMonth['2026-04']['upi'])->toBe(1200.0)
        ->and($byMonth['2026-05']['total_collected'])->toBe(800.0)
        ->and($byMonth['2026-05']['bank_online'])->toBe(500.0)
        ->and($byMonth['2026-05']['cheque_dd'])->toBe(300.0);

    $this->actingAs($data['accountant'], 'tenant')
        ->get("http://{$domain}/fees/reports?tab=monthly&academic_year_id={$data['year']->id}")
        ->assertSuccessful()
        ->assertSee('Monthly Financial Summary')
        ->assertSee('April 2026')
        ->assertSee('May 2026');
});

test('printable views and excel/csv exports render and download valid spreadsheets for all report tabs', function (string $tab, string $expectedText) {
    [, $domain] = createFeeReportTenant();
    $data = seedFeeReportDataset();

    $query = http_build_query([
        'tab' => $tab,
        'academic_year_id' => $data['year']->id,
        'from_date' => '2026-04-01',
        'to_date' => '2026-05-31',
    ]);

    // Printable view
    $this->actingAs($data['admin'], 'tenant')
        ->get("http://{$domain}/fees/reports/print?{$query}")
        ->assertSuccessful()
        ->assertSee($expectedText)
        ->assertSee('Sunrise Public Academy');

    // Excel XLSX export
    $xlsxResponse = $this->actingAs($data['admin'], 'tenant')
        ->get("http://{$domain}/fees/reports/export?{$query}&format=xlsx");
    $xlsxResponse->assertSuccessful();
    expect($xlsxResponse->baseResponse)->toBeInstanceOf(BinaryFileResponse::class);

    $sheet = IOFactory::load($xlsxResponse->baseResponse->getFile()->getPathname())->getActiveSheet();
    $rows = $sheet->toArray(null, true, false, false);
    expect(count($rows))->toBeGreaterThanOrEqual(2);

    // CSV export
    $csvResponse = $this->actingAs($data['admin'], 'tenant')
        ->get("http://{$domain}/fees/reports/export?{$query}&format=csv");
    $csvResponse->assertSuccessful();
    expect($csvResponse->baseResponse)->toBeInstanceOf(BinaryFileResponse::class);
})->with([
    'daily' => ['daily', 'Daily Fee Collection Report'],
    'summary' => ['summary', 'Fee Collection Summary Report'],
    'defaulters' => ['defaulters', 'Pending Dues & Defaulters Report'],
    'monthly' => ['monthly', 'Monthly Financial Summary Report'],
]);

test('accounts and reports enforce fees module gating and can_view_fee_reports staff permission', function () {
    [$tenant, $domain] = createFeeReportTenant(['fees' => true]);
    $data = seedFeeReportDataset();

    // Staff with can_collect_fees=true but can_view_fee_reports=false MUST be forbidden
    $cashierOnly = TenantUser::create([
        'name' => 'Cashier Only',
        'email' => 'cashier-only-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'receptionist',
        'is_active' => true,
    ]);
    StaffPermission::create([
        'user_id' => $cashierOnly->id,
        'can_collect_fees' => true,
        'can_view_fee_reports' => false,
    ]);

    $this->actingAs($cashierOnly, 'tenant')
        ->get("http://{$domain}/fees/reports")
        ->assertForbidden();
    $this->actingAs($cashierOnly, 'tenant')
        ->get("http://{$domain}/fees/reports/print")
        ->assertForbidden();
    $this->actingAs($cashierOnly, 'tenant')
        ->get("http://{$domain}/fees/reports/export")
        ->assertForbidden();

    // Staff with can_view_fee_reports=true and can_collect_fees=false MUST succeed (domain + path routes)
    $reportViewer = TenantUser::create([
        'name' => 'Audit Staff',
        'email' => 'audit-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'accountant',
        'is_active' => true,
    ]);
    StaffPermission::create([
        'user_id' => $reportViewer->id,
        'can_collect_fees' => false,
        'can_view_fee_reports' => true,
    ]);

    $this->actingAs($reportViewer, 'tenant')
        ->get("http://{$domain}/fees/reports")
        ->assertSuccessful()
        ->assertSee('Accounts &amp; Reports', false);

    $this->actingAs($reportViewer, 'tenant')
        ->get("/school/{$tenant->id}/fees/reports")
        ->assertSuccessful();

    // Student cannot access reports
    $this->actingAs($data['stu1']->user, 'tenant')
        ->get("http://{$domain}/fees/reports")
        ->assertForbidden();

    // Disabling fees module blocks even school_admin
    [$disabledTenant, $disabledDomain] = createFeeReportTenant(['fees' => false]);
    $this->actingAs($data['admin'], 'tenant')
        ->get("http://{$disabledDomain}/fees/reports")
        ->assertForbidden();
    $this->actingAs($data['admin'], 'tenant')
        ->get("/school/{$disabledTenant->id}/fees/reports/export")
        ->assertForbidden();
});

test('accounts and reports views and print pages render localized copy for en, hi, and hinglish', function (string $locale, string $expectedTitle, string $expectedTab, string $expectedPrintTitle) {
    [, $domain] = createFeeReportTenant();
    $data = seedFeeReportDataset();

    $this->actingAs($data['accountant'], 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
        ->get("http://{$domain}/fees/reports?tab=daily")
        ->assertSuccessful()
        ->assertSee($expectedTitle)
        ->assertSee($expectedTab);

    $this->actingAs($data['accountant'], 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
        ->get("http://{$domain}/fees/reports/print?tab=daily")
        ->assertSuccessful()
        ->assertSee($expectedPrintTitle);
})->with([
    'english' => ['en', 'Accounts & Reports', 'Daily Collection', 'Daily Fee Collection Report'],
    'hindi' => ['hi', 'लेखा और रिपोर्ट', 'दैनिक संग्रह', 'दैनिक शुल्क संग्रह रिपोर्ट'],
    'hinglish' => ['hinglish', 'अकाउंट्स और रिपोर्ट्स', 'डेली कलेक्शन', 'डेली फीस कलेक्शन रिपोर्ट'],
]);
