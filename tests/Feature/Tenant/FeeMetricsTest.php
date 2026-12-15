<?php

use App\Models\AcademicYear;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffPermission;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\FeeReportService;
use App\Services\FeeService;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

function createFeeMetricsTenant(array $moduleOverrides = []): array
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'feemet-'.uniqid(),
        'school_name' => 'Apex International School',
        'email' => 'metrics-'.uniqid().'@school.test',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 25,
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

function seedFeeMetricsDataset(): array
{
    $admin = TenantUser::create([
        'name' => 'Principal Admin',
        'email' => 'admin-met-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $accountant = TenantUser::create([
        'name' => 'Accountant User',
        'email' => 'acc-met-'.uniqid().'@school.test',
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

    $activeYear = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class5 = SchoolClass::create(['academic_year_id' => $activeYear->id, 'name' => 'Class 5', 'order' => 5]);
    $sec5A = Section::create(['class_id' => $class5->id, 'name' => 'A', 'order' => 1]);
    $class6 = SchoolClass::create(['academic_year_id' => $activeYear->id, 'name' => 'Class 6', 'order' => 6]);
    $sec6A = Section::create(['class_id' => $class6->id, 'name' => 'A', 'order' => 1]);

    $stu1User = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'aarav-met-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $stu1 = StudentProfile::create([
        'user_id' => $stu1User->id,
        'admission_number' => 'ADM-M-001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'academic_year_id' => $activeYear->id,
        'class_id' => $class5->id,
        'section_id' => $sec5A->id,
        'status' => 'active',
    ]);

    $stu2User = TenantUser::create([
        'name' => 'Diya Patel',
        'email' => 'diya-met-'.uniqid().'@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);
    $stu2 = StudentProfile::create([
        'user_id' => $stu2User->id,
        'admission_number' => 'ADM-M-002',
        'first_name' => 'Diya',
        'last_name' => 'Patel',
        'academic_year_id' => $activeYear->id,
        'class_id' => $class6->id,
        'section_id' => $sec6A->id,
        'status' => 'active',
    ]);

    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    $sportsHead = FeeHead::where('name', 'Sports Fee')->firstOrFail();
    $examHead = FeeHead::where('name', 'Exam Fee')->firstOrFail();

    // Fee Structure for Class 5 Tuition = 2500; override for Aarav = 2000 => ₹500 concession
    FeeStructure::create([
        'academic_year_id' => $activeYear->id,
        'class_id' => $class5->id,
        'fee_head_id' => $tuitionHead->id,
        'amount' => 2500,
        'due_day' => 10,
        'is_active' => true,
    ]);
    StudentFeeOverride::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $activeYear->id,
        'amount' => 2000,
        'reason' => 'Merit scholarship concession',
    ]);

    $today = today();
    $todayStr = $today->toDateString();
    $earlierInMonthStr = $today->day > 1
        ? $today->copy()->startOfMonth()->toDateString()
        : $todayStr;
    $pastMonthInYearStr = '2026-05-15';

    // Demands in 2026-2027
    // d1: Class 5 Tuition, due 2000, paid 2000 (today)
    $d1 = FeeDemand::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $activeYear->id,
        'period_label' => 'Dec 2026',
        'period_start' => $today->copy()->startOfMonth()->toDateString(),
        'period_end' => $today->copy()->endOfMonth()->toDateString(),
        'due_date' => $todayStr,
        'amount_due' => 2000,
        'amount_paid' => 0,
        'balance' => 2000,
        'status' => 'pending',
    ]);

    // d2: Class 6 Exam, due 3000, paid 1500 (earlier/past), balance 1500 (overdue)
    $d2 = FeeDemand::create([
        'student_profile_id' => $stu2->id,
        'fee_head_id' => $examHead->id,
        'academic_year_id' => $activeYear->id,
        'period_label' => 'May 2026',
        'period_start' => '2026-05-01',
        'period_end' => '2026-05-31',
        'due_date' => '2026-05-10',
        'amount_due' => 3000,
        'amount_paid' => 0,
        'balance' => 3000,
        'status' => 'overdue',
    ]);

    // d3: Class 5 Sports, waived 800
    FeeDemand::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $sportsHead->id,
        'academic_year_id' => $activeYear->id,
        'period_label' => '2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2027-03-31',
        'due_date' => '2026-04-20',
        'amount_due' => 800,
        'amount_paid' => 0,
        'balance' => 0,
        'status' => 'waived',
        'waive_reason' => 'Sports quota waiver',
    ]);

    // Previous year demand (2025-2026) — unpaid 1200
    $dPrev = FeeDemand::create([
        'student_profile_id' => $stu1->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $prevYear->id,
        'period_label' => 'March 2026',
        'period_start' => '2026-03-01',
        'period_end' => '2026-03-31',
        'due_date' => '2026-03-10',
        'amount_due' => 1200,
        'amount_paid' => 0,
        'balance' => 1200,
        'status' => 'overdue',
    ]);

    $feeService = app(FeeService::class);

    // Collection 1 (today, Cash): Aarav pays d1 (2000) + direct Sports Fee (500) = 2500
    $feeService->collectPayment(
        student: $stu1,
        demandIds: [$d1->id],
        amounts: [$d1->id => 2000],
        paymentMode: 'cash',
        collectionDate: $todayStr,
        collectedBy: $accountant->id,
        extraItems: [
            ['fee_head_id' => $sportsHead->id, 'period_label' => '2026-27', 'amount' => 500],
        ],
    );

    // Collection 2 (May 2026, UPI): Diya pays 1500 of d2 (3000) -> 1500 pending overdue
    $feeService->collectPayment(
        student: $stu2,
        demandIds: [$d2->id],
        amounts: [$d2->id => 1500],
        paymentMode: 'upi',
        collectionDate: $pastMonthInYearStr,
        collectedBy: $accountant->id,
        reference: 'UPI-9988',
    );

    // Collection 3 (earlier in current month if day > 1, else May 2026, Bank Transfer): Diya pays direct Tuition 1000
    $feeService->collectPayment(
        student: $stu2,
        demandIds: [],
        amounts: [],
        paymentMode: 'bank_transfer',
        collectionDate: $earlierInMonthStr,
        collectedBy: $accountant->id,
        reference: 'NEFT-123',
        extraItems: [
            ['fee_head_id' => $tuitionHead->id, 'period_label' => '2026-27', 'amount' => 1000],
        ],
    );

    return compact(
        'admin',
        'accountant',
        'prevYear',
        'activeYear',
        'class5',
        'class6',
        'stu1',
        'stu2',
        'tuitionHead',
        'sportsHead',
        'examHead',
        'dPrev',
        'todayStr',
        'earlierInMonthStr',
        'pastMonthInYearStr'
    );
}

test('fee metrics dashboard page renders and returns accurate KPIs and chart datasets', function () {
    [$tenant, $domain] = createFeeMetricsTenant();
    $data = seedFeeMetricsDataset();

    // HTML view
    $this->actingAs($data['admin'], 'tenant')
        ->get("http://{$domain}/fees/metrics")
        ->assertSuccessful()
        ->assertSee('Fee Collection Metrics &amp; Analytics', false)
        ->assertSee('feeTrendChart')
        ->assertSee('classComparisonChart')
        ->assertSee('paymentModeChart')
        ->assertSee('feeHeadChart');

    // JSON data endpoint (default active year 2026-2027)
    $response = $this->actingAs($data['admin'], 'tenant')
        ->getJson("http://{$domain}/fees/metrics/data");

    $response->assertSuccessful();
    $payload = $response->json();

    // Today's collection = 2500 (1 receipt)
    expect((float) $payload['kpis']['today_collection'])->toBe(2500.0)
        ->and((int) $payload['kpis']['today_receipts'])->toBe(1);

    // This month's collection = 2500 + 1000 = 3500 (2 receipts)
    expect((float) $payload['kpis']['month_collection'])->toBe(3500.0)
        ->and((int) $payload['kpis']['month_receipts'])->toBe(2);

    // Filtered period collection across 2026-2027 = 2500 + 1500 + 1000 = 5000 (3 receipts)
    expect((float) $payload['kpis']['period_collection'])->toBe(5000.0)
        ->and((int) $payload['kpis']['period_receipts'])->toBe(3);

    // Demands in 2026-2027 (excluding waived): d1 (2000 expected, 2000 paid, 0 bal) + d2 (3000 expected, 1500 paid, 1500 bal)
    expect((float) $payload['kpis']['demand_expected'])->toBe(5000.0)
        ->and((float) $payload['kpis']['demand_paid'])->toBe(3500.0)
        ->and((float) $payload['kpis']['pending_dues'])->toBe(1500.0)
        ->and((float) $payload['kpis']['overdue_dues'])->toBe(1500.0)
        ->and((int) $payload['kpis']['defaulter_students'])->toBe(1)
        ->and((float) $payload['kpis']['collection_rate'])->toBe(70.0);

    // Waivers (800) + Concessions (2500 - 2000 = 500) = 1300
    expect((float) $payload['kpis']['waived_amount'])->toBe(800.0)
        ->and((int) $payload['kpis']['waived_count'])->toBe(1)
        ->and((float) $payload['kpis']['concession_amount'])->toBe(500.0)
        ->and((int) $payload['kpis']['concessions_count'])->toBe(1)
        ->and((float) $payload['kpis']['waivers_total'])->toBe(1300.0);

    // Class comparison: Class 5 (2500 collected, 0 pending), Class 6 (2500 collected, 1500 pending)
    expect($payload['charts']['class_comparison']['labels'])->toBe(['Class 5', 'Class 6'])
        ->and(array_map('floatval', $payload['charts']['class_comparison']['collected']))->toBe([2500.0, 2500.0])
        ->and(array_map('floatval', $payload['charts']['class_comparison']['pending']))->toBe([0.0, 1500.0]);

    // Payment mode breakdown: Cash 2500, UPI 1500, Bank Transfer 1000
    expect((float) $payload['charts']['payment_modes']['total'])->toBe(5000.0)
        ->and($payload['charts']['payment_modes']['keys'])->toBe(['cash', 'upi', 'bank_transfer'])
        ->and(array_map('floatval', $payload['charts']['payment_modes']['amounts']))->toBe([2500.0, 1500.0, 1000.0]);

    // Fee head breakdown: Tuition Fee 3000 (2000 + 1000), Exam Fee 1500, Sports Fee 500
    expect((float) $payload['charts']['fee_heads']['total'])->toBe(5000.0)
        ->and($payload['charts']['fee_heads']['labels'])->toBe(['Tuition Fee', 'Exam Fee', 'Sports Fee'])
        ->and(array_map('floatval', $payload['charts']['fee_heads']['amounts']))->toBe([3000.0, 1500.0, 500.0]);

    // Trend datasets contain today's collection in daily and monthly series
    $dailyDates = $payload['charts']['trend']['daily']['dates'];
    $todayIdx = array_search($data['todayStr'], $dailyDates, true);
    expect($todayIdx)->not->toBeFalse()
        ->and((float) $payload['charts']['trend']['daily']['amounts'][$todayIdx])->toBe(2500.0)
        ->and((float) array_sum($payload['charts']['trend']['monthly']['collected']))->toBe(5000.0);

    // metrics.index also serves JSON for AJAX/JSON requests
    $this->actingAs($data['admin'], 'tenant')
        ->getJson("http://{$domain}/fees/metrics")
        ->assertSuccessful()
        ->assertJsonPath('kpis.period_collection', 5000);
});

test('fee metrics quick filters accurately scope by class, date range, and academic year', function () {
    [, $domain] = createFeeMetricsTenant();
    $data = seedFeeMetricsDataset();

    // Filter by Class 5 only
    $classResponse = $this->actingAs($data['admin'], 'tenant')
        ->getJson("http://{$domain}/fees/metrics/data?academic_year_id={$data['activeYear']->id}&class_id={$data['class5']->id}")
        ->assertSuccessful()
        ->json();

    expect((float) $classResponse['kpis']['period_collection'])->toBe(2500.0)
        ->and((float) $classResponse['kpis']['pending_dues'])->toBe(0.0)
        ->and((float) $classResponse['kpis']['collection_rate'])->toBe(100.0)
        ->and((float) $classResponse['kpis']['waived_amount'])->toBe(800.0)
        ->and((float) $classResponse['kpis']['concession_amount'])->toBe(500.0)
        ->and($classResponse['charts']['class_comparison']['labels'])->toBe(['Class 5']);

    // Filter by date range (May 2026 only -> UPI 1500 & d2 due 3000 / balance 1500)
    $dateResponse = $this->actingAs($data['admin'], 'tenant')
        ->getJson("http://{$domain}/fees/metrics/data?academic_year_id={$data['activeYear']->id}&from_date=2026-05-01&to_date=2026-05-31")
        ->assertSuccessful()
        ->json();

    expect((float) $dateResponse['kpis']['period_collection'])->toBe(1500.0)
        ->and((int) $dateResponse['kpis']['period_receipts'])->toBe(1)
        ->and((float) $dateResponse['kpis']['pending_dues'])->toBe(1500.0)
        ->and((float) $dateResponse['kpis']['today_collection'])->toBe(2500.0) // live pulse preserved
        ->and($dateResponse['charts']['payment_modes']['keys'])->toBe(['upi']);

    // Filter by previous academic year (2025-2026)
    $prevYearResponse = $this->actingAs($data['admin'], 'tenant')
        ->getJson("http://{$domain}/fees/metrics/data?academic_year_id={$data['prevYear']->id}")
        ->assertSuccessful()
        ->json();

    expect((float) $prevYearResponse['kpis']['period_collection'])->toBe(0.0)
        ->and((float) $prevYearResponse['kpis']['pending_dues'])->toBe(1200.0)
        ->and((float) $prevYearResponse['kpis']['waivers_total'])->toBe(0.0);

    // All academic years combines active (1500) + previous (1200) = 2700 pending dues
    $allYearsResponse = $this->actingAs($data['admin'], 'tenant')
        ->getJson("http://{$domain}/fees/metrics/data?academic_year_id=all")
        ->assertSuccessful()
        ->json();

    expect((float) $allYearsResponse['kpis']['pending_dues'])->toBe(2700.0)
        ->and((float) $allYearsResponse['kpis']['period_collection'])->toBe(5000.0);
});

test('fee metrics enforces fees module gating and can_view_fee_reports staff permission', function () {
    [$tenant, $domain] = createFeeMetricsTenant(['fees' => true]);
    $data = seedFeeMetricsDataset();

    // Staff with can_collect_fees=true but can_view_fee_reports=false MUST be forbidden
    $cashierOnly = TenantUser::create([
        'name' => 'Cashier Only',
        'email' => 'cashier-met-'.uniqid().'@school.test',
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
        ->get("http://{$domain}/fees/metrics")
        ->assertForbidden();
    $this->actingAs($cashierOnly, 'tenant')
        ->getJson("http://{$domain}/fees/metrics/data")
        ->assertForbidden();

    // Staff with can_view_fee_reports=true and can_collect_fees=false MUST succeed (domain + path routes)
    $reportViewer = TenantUser::create([
        'name' => 'Audit Staff',
        'email' => 'audit-met-'.uniqid().'@school.test',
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
        ->get("http://{$domain}/fees/metrics")
        ->assertSuccessful()
        ->assertSee('Fee Collection Metrics');

    $this->actingAs($reportViewer, 'tenant')
        ->getJson("/school/{$tenant->id}/fees/metrics/data")
        ->assertSuccessful();

    // Student cannot access metrics
    $this->actingAs($data['stu1']->user, 'tenant')
        ->get("http://{$domain}/fees/metrics")
        ->assertForbidden();

    // Disabling fees module blocks even school_admin
    [$disabledTenant, $disabledDomain] = createFeeMetricsTenant(['fees' => false]);
    $this->actingAs($data['admin'], 'tenant')
        ->get("http://{$disabledDomain}/fees/metrics")
        ->assertForbidden();
    $this->actingAs($data['admin'], 'tenant')
        ->getJson("/school/{$disabledTenant->id}/fees/metrics/data")
        ->assertForbidden();
});

test('fee metrics dashboard avoids N+1 queries using SQL aggregation', function () {
    createFeeMetricsTenant();
    seedFeeMetricsDataset();

    $service = app(FeeReportService::class);
    $filters = $service->resolveFilters([], 'metrics');

    DB::connection('tenant')->flushQueryLog();
    DB::connection('tenant')->enableQueryLog();

    $service->buildMetricsDashboard($filters);

    $queryCount = count(DB::connection('tenant')->getQueryLog());
    DB::connection('tenant')->disableQueryLog();

    expect($queryCount)->toBeLessThanOrEqual(12);
});

test('fee metrics dashboard and data localize cleanly into Hindi and Hinglish', function (string $locale, string $expectedHeading, string $expectedCashLabel) {
    [$tenant] = createFeeMetricsTenant();
    $data = seedFeeMetricsDataset();

    $this->actingAs($data['admin'], 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
        ->get("/school/{$tenant->id}/fees/metrics")
        ->assertSuccessful()
        ->assertSee($expectedHeading, false)
        ->assertDontSee('fees.metrics.', false);

    $payload = $this->actingAs($data['admin'], 'tenant')
        ->withCredentials()
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
        ->getJson("/school/{$tenant->id}/fees/metrics/data")
        ->assertSuccessful()
        ->json();

    expect($payload['charts']['payment_modes']['labels'])->toContain($expectedCashLabel)
        ->and($payload['charts']['fee_heads']['labels'])->toContain('शिक्षण शुल्क');
})->with([
    'hindi' => ['hi', 'शुल्क संग्रह मेट्रिक्स और विश्लेषण', 'नकद'],
    'hinglish' => ['hinglish', 'फीस कलेक्शन मेट्रिक्स और एनालिटिक्स', 'कैश'],
]);
