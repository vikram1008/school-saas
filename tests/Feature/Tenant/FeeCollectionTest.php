<?php

use App\Http\Controllers\Tenant\FeeCollectionController;
use App\Http\Controllers\Tenant\StudentController;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\FeeCollection;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\StaffPermission;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\FeeService;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

test('generateReceiptNumber returns a valid receipt number format', function () {
    $receiptNo = FeeCollection::generateReceiptNumber();
    $prefix = 'RCP-'.date('Ym').'-';

    expect($receiptNo)->toStartWith($prefix)
        ->and(strlen($receiptNo))->toBe(strlen($prefix) + 4);
});

test('student fee override stores and correctly retrieves concession', function () {
    $user = TenantUser::create([
        'name' => 'Kavita Roy',
        'email' => 'kavita@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-FEE-001',
        'first_name' => 'Kavita',
        'last_name' => 'Roy',
        'status' => 'active',
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $feeHead = FeeHead::create([
        'name' => 'Tuition Fee',
        'fee_type' => 'tuition',
        'frequency' => 'monthly',
        'is_active' => true,
    ]);

    $override = StudentFeeOverride::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $year->id,
        'amount' => 500.00,
        'reason' => 'Merit Scholarship',
    ]);

    expect((float) $override->amount)->toBe(500.00)
        ->and($override->reason)->toBe('Merit Scholarship')
        ->and($override->student->id)->toBe($student->id)
        ->and($override->feeHead->id)->toBe($feeHead->id);
});

test('cashier can collect multiple fee heads and custom deductions in a single payment and print simple receipt', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'feemulti-'.uniqid(),
        'school_name' => 'Vidya Mandir School',
        'email' => 'vidya@school.test',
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

    $admin = TenantUser::create([
        'name' => 'Cashier Admin',
        'email' => 'cashier@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Riya Sharma',
        'email' => 'riya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'order' => 6,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-FEE-101',
        'first_name' => 'Riya',
        'last_name' => 'Sharma',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $admissionHead = FeeHead::where('name', 'Admission Fee')->firstOrFail();
    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    $sportsHead = FeeHead::where('name', 'Sports Fee')->firstOrFail();

    Auth::guard('tenant')->login($admin);

    $controller = app(FeeCollectionController::class);
    $createHtml = $controller->create(Request::create('/fees/collections/create', 'GET', [
        'student_id' => $student->id,
    ]))->render();

    expect($createHtml)
        ->toContain('Fee Items / Deductions')
        ->toContain('Add Fee Item')
        ->toContain('Admission Fee')
        ->toContain('Tuition Fee')
        ->toContain('Sports Fee');

    $request = Request::create('/fees/collections', 'POST', [
        'student_id' => $student->id,
        'payment_mode' => 'cash',
        'collection_date' => '2026-04-05',
        'extra_items' => [
            [
                'fee_head_id' => $admissionHead->id,
                'period_label' => 'One Time',
                'amount' => '500',
            ],
            [
                'fee_head_id' => $tuitionHead->id,
                'period_label' => 'April 2026',
                'amount' => '1200',
            ],
            [
                'fee_head_id' => '',
                'item_name' => 'Caution Money',
                'period_label' => 'Refundable',
                'amount' => '1000',
            ],
            [
                'fee_head_id' => $sportsHead->id,
                'period_label' => '2026-27',
                'amount' => '800',
            ],
        ],
    ]);

    $response = $controller->store($request);
    $collection = FeeCollection::with(['items.feeHead', 'items.demand.feeHead'])->firstOrFail();

    expect($response->isRedirect())->toBeTrue()
        ->and($response->getTargetUrl())->toBe(route('tenant.fees.collections.ledger', ['student_id' => $student->id]))
        ->and($response->getSession()->get('recent_receipt_id'))->toBe($collection->id)
        ->and($response->getSession()->get('recent_receipt_number'))->toBe($collection->receipt_number);

    expect((float) $collection->total_amount)->toBe(3500.0)
        ->and($collection->items)->toHaveCount(4)
        ->and($collection->items->pluck('display_name')->all())->toBe([
            'Admission Fee',
            'Tuition Fee',
            'Caution Money',
            'Sports Fee',
        ]);

    $receiptView = $controller->receipt($collection);
    $html = $receiptView->render();

    expect($html)
        ->toContain('Vidya Mandir School')
        ->toContain('FEE RECEIPT')
        ->toContain('Admission Fee')
        ->toContain('500.00')
        ->toContain('Tuition Fee')
        ->toContain('1,200.00')
        ->toContain('Caution Money')
        ->toContain('1,000.00')
        ->toContain('Sports Fee')
        ->toContain('800.00')
        ->toContain('3,500.00')
        ->toContain('Rupees Three Thousand Five Hundred Only')
        ->not->toContain('watermark-stamp');

    $summary = app(FeeService::class)->getStudentFeeSummary($student, $year->id);
    expect($summary['total_paid'])->toBe(3500.0);
});

test('collectPayment accurately maps non-contiguous selected demands alongside direct extra items', function () {
    $admin = TenantUser::create([
        'name' => 'Accountant',
        'email' => 'acc-multi@school.test',
        'password' => Hash::make('password'),
        'role' => 'accountant',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Mohan Das',
        'email' => 'mohan@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-FEE-202',
        'first_name' => 'Mohan',
        'last_name' => 'Das',
        'academic_year_id' => $year->id,
        'status' => 'active',
    ]);

    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    $sportsHead = FeeHead::where('name', 'Sports Fee')->firstOrFail();
    $libraryHead = FeeHead::where('name', 'Library Fee')->firstOrFail();

    $d1 = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 1200,
        'amount_paid' => 0,
        'balance' => 1200,
        'status' => 'pending',
    ]);

    $d2 = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $libraryHead->id,
        'academic_year_id' => $year->id,
        'period_label' => '2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2027-03-31',
        'due_date' => '2026-04-10',
        'amount_due' => 300,
        'amount_paid' => 0,
        'balance' => 300,
        'status' => 'pending',
    ]);

    $d3 = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $sportsHead->id,
        'academic_year_id' => $year->id,
        'period_label' => '2026-27',
        'period_start' => '2026-04-01',
        'period_end' => '2027-03-31',
        'due_date' => '2026-04-10',
        'amount_due' => 800,
        'amount_paid' => 0,
        'balance' => 800,
        'status' => 'pending',
    ]);

    // Skip $d2 and pay $d1 (1200) and $d3 (800) keyed by demand ID + Caution Money (1000)
    $collection = app(FeeService::class)->collectPayment(
        student: $student,
        demandIds: [$d1->id, $d3->id],
        amounts: [
            $d1->id => '1200',
            $d3->id => '800',
        ],
        paymentMode: 'upi',
        collectionDate: '2026-04-05',
        collectedBy: $admin->id,
        extraItems: [
            [
                'item_name' => 'Caution Money',
                'period_label' => 'One Time',
                'amount' => '1000',
            ],
        ],
    );

    $d1->refresh();
    $d2->refresh();
    $d3->refresh();

    expect((float) $collection->total_amount)->toBe(3000.0)
        ->and($collection->items)->toHaveCount(3)
        ->and($d1->status)->toBe('paid')
        ->and((float) $d1->balance)->toBe(0.0)
        ->and($d2->status)->toBe('pending')
        ->and((float) $d2->balance)->toBe(300.0)
        ->and($d3->status)->toBe('paid')
        ->and((float) $d3->balance)->toBe(0.0);

    $summary = app(FeeService::class)->getStudentFeeSummary($student, $year->id);
    expect($summary['total_paid'])->toBe(3000.0)
        ->and($summary['total_balance'])->toBe(300.0);
});

test('only school admin can access and update collected fee payments and non-admins are blocked', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'feeedit-'.uniqid(),
        'school_name' => 'Admin Fee Edit School',
        'email' => 'feeedit@school.test',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 20,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));
    $domain = 'feeedit-'.uniqid().'.school-saas.test';
    $tenant->domains()->create(['domain' => $domain]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-feeedit@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $accountant = TenantUser::create([
        'name' => 'Cashier Staff',
        'email' => 'accountant-feeedit@school.test',
        'password' => Hash::make('password'),
        'role' => 'accountant',
        'is_active' => true,
    ]);

    StaffPermission::create([
        'user_id' => $accountant->id,
        'can_collect_fees' => true,
        'can_view_fee_reports' => true,
        'can_view_students' => true,
        'can_view_all_classes' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Sonia Kapoor',
        'email' => 'sonia@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 8',
        'order' => 8,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-FEE-801',
        'first_name' => 'Sonia',
        'last_name' => 'Kapoor',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();
    $sportsHead = FeeHead::where('name', 'Sports Fee')->firstOrFail();

    $demand = FeeDemand::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $tuitionHead->id,
        'academic_year_id' => $year->id,
        'period_label' => 'April 2026',
        'period_start' => '2026-04-01',
        'period_end' => '2026-04-30',
        'due_date' => '2026-04-10',
        'amount_due' => 1200,
        'amount_paid' => 0,
        'balance' => 1200,
        'status' => 'pending',
    ]);

    $collection = app(FeeService::class)->collectPayment(
        student: $student,
        demandIds: [$demand->id],
        amounts: [$demand->id => '1200'],
        paymentMode: 'cash',
        collectionDate: '2026-04-05',
        collectedBy: $accountant->id,
        notes: 'Initial entry',
        extraItems: [
            [
                'item_name' => 'Caution Money',
                'period_label' => 'One Time',
                'amount' => '1000',
            ],
        ],
    );

    $demand->refresh();
    expect($demand->status)->toBe('paid')
        ->and((float) $collection->total_amount)->toBe(2200.0);

    // 1. Accountant cannot access edit routes via HTTP middleware OR controller directly, and sees no Edit links
    $this->actingAs($accountant, 'tenant')
        ->get("http://{$domain}/fees/collections/{$collection->id}/edit")
        ->assertForbidden();

    $this->actingAs($accountant, 'tenant')
        ->put("http://{$domain}/fees/collections/{$collection->id}", [
            'payment_mode' => 'upi',
            'collection_date' => '2026-04-06',
            'demand_ids' => [$demand->id],
            'amounts' => [$demand->id => '500'],
        ])
        ->assertForbidden();

    Auth::guard('tenant')->login($accountant);
    $controller = app(FeeCollectionController::class);

    expect(fn () => $controller->edit($collection))->toThrow(HttpException::class);

    $editUrl = route('tenant.fees.collections.edit', $collection);
    expect($controller->index(Request::create('/fees/collections', 'GET'))->render())->not->toContain($editUrl);
    expect($controller->studentLedger(Request::create('/fees/collections/ledger', 'GET', ['student_id' => $student->id]))->render())->not->toContain($editUrl);
    expect($controller->receipt($collection)->render())->not->toContain($editUrl);
    expect(app(StudentController::class)->show($student)->render())->not->toContain($editUrl);

    // 2. School Admin sees Edit links and can open edit page + update fee items & demand balances
    Auth::guard('tenant')->login($admin);

    expect($controller->index(Request::create('/fees/collections', 'GET'))->render())->toContain($editUrl);
    expect($controller->studentLedger(Request::create('/fees/collections/ledger', 'GET', ['student_id' => $student->id]))->render())->toContain($editUrl);
    expect($controller->receipt($collection)->render())->toContain($editUrl);
    expect(app(StudentController::class)->show($student)->render())->toContain($editUrl);

    $editView = $controller->edit($collection);
    expect($editView->getName())->toBe('tenant.fees.collections.edit');
    expect($editView->render())
        ->toContain('School Admin Only')
        ->toContain('Receipt Items')
        ->toContain('Linked Demand')
        ->toContain($collection->receipt_number)
        ->toContain('Caution Money')
        ->not->toContain('Student Fee Demands');

    $updateRequest = Request::create("/fees/collections/{$collection->id}", 'PUT', [
        'payment_mode' => 'bank_transfer',
        'collection_date' => '2026-04-12',
        'payment_reference' => 'NEFT-55',
        'notes' => 'Corrected by school admin',
        'demand_ids' => [$demand->id],
        'amounts' => [$demand->id => '700'],
        'extra_items' => [
            [
                'fee_head_id' => $sportsHead->id,
                'period_label' => '2026-27',
                'amount' => '800',
            ],
        ],
    ]);

    $updateResponse = $controller->update($updateRequest, $collection);
    expect($updateResponse->isRedirect())->toBeTrue();

    $collection->refresh()->load('items');
    $demand->refresh();

    expect($collection->receipt_number)->toStartWith('RCP-')
        ->and($collection->payment_mode)->toBe('bank_transfer')
        ->and($collection->payment_reference)->toBe('NEFT-55')
        ->and($collection->notes)->toBe('Corrected by school admin')
        ->and($collection->collection_date->toDateString())->toBe('2026-04-12')
        ->and((float) $collection->total_amount)->toBe(1500.0)
        ->and($collection->items)->toHaveCount(2)
        ->and($collection->items->pluck('display_name')->all())->toBe(['Tuition Fee', 'Sports Fee'])
        ->and($demand->status)->toBe('partial')
        ->and((float) $demand->amount_paid)->toBe(700.0)
        ->and((float) $demand->balance)->toBe(500.0);

    $audit = ActivityLog::where('action', 'fee_updated')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and((float) $audit->properties['old_total'])->toBe(2200.0)
        ->and((float) $audit->properties['new_total'])->toBe(1500.0);

    // 3. Overpayment validation rolls back cleanly without corrupting demand balance or total
    expect(fn () => $controller->update(
        Request::create("/fees/collections/{$collection->id}", 'PUT', [
            'payment_mode' => 'cash',
            'collection_date' => '2026-04-12',
            'demand_ids' => [$demand->id],
            'amounts' => [$demand->id => '2000'],
        ]),
        $collection
    ))->toThrow(ValidationException::class);

    $collection->refresh();
    $demand->refresh();
    expect((float) $collection->total_amount)->toBe(1500.0)
        ->and((float) $demand->amount_paid)->toBe(700.0)
        ->and((float) $demand->balance)->toBe(500.0);
});

test('generateMonthlyDemands creates monthly demands with valid due date and skips duplicates', function () {
    $admin = TenantUser::create([
        'name' => 'Admin Gen',
        'email' => 'admin-gen@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Priya Singh',
        'email' => 'priya@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $class = SchoolClass::create([
        'academic_year_id' => $year->id,
        'name' => 'Class 4',
        'order' => 4,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-GEN-001',
        'first_name' => 'Priya',
        'last_name' => 'Singh',
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'status' => 'active',
    ]);

    $tuitionHead = FeeHead::where('name', 'Tuition Fee')->firstOrFail();

    FeeStructure::create([
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'fee_head_id' => $tuitionHead->id,
        'amount' => 1500,
        'due_day' => 10,
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($admin);

    $response = app(FeeCollectionController::class)->generateDemands();
    expect($response->isRedirect())->toBeTrue();

    $demand = FeeDemand::where('student_profile_id', $student->id)
        ->where('fee_head_id', $tuitionHead->id)
        ->first();

    expect($demand)->not->toBeNull()
        ->and((float) $demand->amount_due)->toBe(1500.0)
        ->and($demand->due_date->day)->toBe(min(10, now()->daysInMonth))
        ->and($demand->due_date->month)->toBe(now()->month)
        ->and($demand->due_date->year)->toBe(now()->year);

    // Second run skips already-generated demand
    $second = app(FeeService::class)->generateMonthlyDemands();
    expect($second['generated'])->toBe(0)
        ->and($second['skipped'])->toBe(1);
});
