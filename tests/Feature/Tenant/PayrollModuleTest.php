<?php

use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\PayrollRun;
use App\Models\Plan;
use App\Models\SalaryComponent;
use App\Models\SchoolEvent;
use App\Models\StaffAttendance;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\PayrollService;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createPayrollTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'pay-'.uniqid(),
        'school_name' => 'Sunrise Public Academy',
        'school_name_hi' => 'सनराइज पब्लिक एकेडमी',
        'email' => 'payroll@sunrise-'.uniqid().'.test',
        'phone' => '9876543210',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return $tenant;
}

function createPayrollUser(string $role, string $prefix = 'user'): TenantUser
{
    return TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function createPayrollStaff(
    string $role = 'teacher',
    array $permOverrides = [],
    array $profileOverrides = [],
    string $prefix = 'staff'
): array {
    $user = createPayrollUser($role, $prefix);

    $profile = StaffProfile::create(array_merge([
        'user_id' => $user->id,
        'staff_type' => $role === 'teacher' ? 'teaching' : 'non_teaching',
        'employee_code' => 'EMP-'.strtoupper(substr(uniqid(), -5)),
        'first_name' => ucfirst($prefix),
        'last_name' => 'Sharma',
        'designation' => $role === 'teacher' ? 'PGT' : 'Accountant',
        'department' => 'Academics',
        'gender' => 'female',
        'joining_date' => '2025-04-01',
        'status' => 'active',
    ], $profileOverrides));

    if ($role !== 'school_admin') {
        StaffPermission::create(array_merge(
            ['user_id' => $user->id],
            StaffPermission::defaultsForRole($role),
            $permOverrides
        ));
    }

    return [$user, $profile];
}

test('payroll module is registered in config, ModuleRegistry, StaffPermission, and default plans', function () {
    expect(ModuleRegistry::keys())->toContain('payroll')
        ->and(ModuleRegistry::meta('payroll')['label'])->toBe('Staff Payroll')
        ->and(ModuleRegistry::meta('payroll')['category'])->toBe('Finance')
        ->and(ModuleRegistry::modulesForStaffAbility('can_view_payroll'))->toBe(['payroll'])
        ->and(ModuleRegistry::modulesForStaffAbility('can_manage_payroll'))->toBe(['payroll'])
        ->and(StaffPermission::defaultsForRole('teacher')['can_view_payroll'])->toBeFalse()
        ->and(StaffPermission::defaultsForRole('teacher')['can_manage_payroll'])->toBeFalse()
        ->and(StaffPermission::defaultsForRole('accountant')['can_manage_payroll'])->toBeFalse();

    $starterPlan = Plan::where('slug', 'starter')->first();
    $professionalPlan = Plan::where('slug', 'professional')->first();
    expect($starterPlan?->includesModule('payroll'))->toBeTrue()
        ->and($professionalPlan?->includesModule('payroll'))->toBeTrue();
});

test('disabling payroll module blocks admin and staff payroll and my-payslips routes across domain and path tenancy', function () {
    $tenant = createPayrollTenant(['payroll' => false]);
    $domain = $tenant->domains()->first()->domain;

    $admin = createPayrollUser('school_admin', 'admin');
    [$teacher] = createPayrollStaff('teacher', ['can_manage_payroll' => true], [], 'tch');

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/payroll")
        ->assertForbidden()
        ->assertSee('Staff Payroll is Not Enabled');

    $this->actingAs($teacher, 'tenant')
        ->get("/school/{$tenant->id}/payroll")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/my-payslips")
        ->assertForbidden();

    $this->actingAs($teacher, 'tenant')
        ->get("/school/{$tenant->id}/my-payslips")
        ->assertForbidden();
});

test('salary structure computes basic, percentage earnings, deductions, net salary, and effective date history', function () {
    createPayrollTenant();
    $admin = createPayrollUser('school_admin', 'admin');
    [, $staff] = createPayrollStaff('teacher', [], ['salary' => null], 'ananya');

    $basic = SalaryComponent::where('code', 'BASIC')->firstOrFail();
    $hra = SalaryComponent::where('code', 'HRA')->firstOrFail();
    $ta = SalaryComponent::where('code', 'TA')->firstOrFail();
    $pf = SalaryComponent::where('code', 'PF')->firstOrFail();
    $pt = SalaryComponent::where('code', 'PT')->firstOrFail();

    /** @var PayrollService $service */
    $service = app(PayrollService::class);

    // April structure: Basic 20000 + HRA 40% of Basic (8000) + TA 1600 = 29600 gross
    // Deductions: PF 12% of Basic (2400) + PT 200 = 2600 -> Net = 27000
    $aprilStructure = $service->assignSalaryStructure(
        staff: $staff,
        effectiveFrom: '2026-04-01',
        itemsInput: [
            ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 20000],
            ['salary_component_id' => $hra->id, 'calculation_type' => 'percentage_of_basic', 'rate_or_amount' => 40],
            ['salary_component_id' => $ta->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 1600],
            ['salary_component_id' => $pf->id, 'calculation_type' => 'percentage_of_basic', 'rate_or_amount' => 12],
            ['salary_component_id' => $pt->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 200],
        ],
        notes: 'Initial FY 2026-27 structure',
        userId: $admin->id,
        bankDetails: [
            'bank_name' => 'State Bank of India',
            'bank_account_number' => '12345678901',
            'ifsc_code' => 'SBIN0001234',
            'uan_number' => '100200300400',
        ]
    );

    expect((float) $aprilStructure->gross_salary)->toBe(29600.00)
        ->and((float) $aprilStructure->total_deductions)->toBe(2600.00)
        ->and((float) $aprilStructure->net_salary)->toBe(27000.00)
        ->and((float) $staff->fresh()->salary)->toBe(29600.00)
        ->and($staff->fresh()->bank_name)->toBe('State Bank of India')
        ->and($staff->fresh()->ifsc_code)->toBe('SBIN0001234');

    // Assign October revision: Basic 25000 + HRA 40% (10000) = 35000 gross; PF 12% (3000) -> Net 32000
    $octStructure = $service->assignSalaryStructure(
        staff: $staff->fresh(),
        effectiveFrom: '2026-10-01',
        itemsInput: [
            ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 25000],
            ['salary_component_id' => $hra->id, 'calculation_type' => 'percentage_of_basic', 'rate_or_amount' => 40],
            ['salary_component_id' => $pf->id, 'calculation_type' => 'percentage_of_basic', 'rate_or_amount' => 12],
        ],
        userId: $admin->id
    );

    expect($aprilStructure->fresh()->effective_to?->toDateString())->toBe('2026-09-30')
        ->and($octStructure->effective_to)->toBeNull()
        ->and((float) $octStructure->gross_salary)->toBe(35000.00)
        ->and((float) $octStructure->total_deductions)->toBe(3000.00)
        ->and((float) $octStructure->net_salary)->toBe(32000.00);

    // Resolving structure for September picks April structure; November picks October structure
    expect($service->resolveEffectiveStructure($staff, '2026-09-01', '2026-09-30')?->id)->toBe($aprilStructure->id)
        ->and($service->resolveEffectiveStructure($staff, '2026-11-01', '2026-11-30')?->id)->toBe($octStructure->id);
});

test('monthly payroll run calculates working days, attendance LOP, paid vs unpaid leave, cross-month leaves, and mid-month joining', function () {
    createPayrollTenant();
    $admin = createPayrollUser('school_admin', 'admin');

    // December 2026: 31 days; Sundays = 6, 13, 20, 27 (4 Sundays) -> 27 weekdays.
    // Add 1 staff-applicable holiday on 2026-12-25 (Fri) => 26 working days for staff.
    // Add 1 student-only holiday on 2026-12-15 (Tue) => must NOT reduce staff working days.
    SchoolEvent::create([
        'title' => 'Christmas Holiday',
        'category' => 'holiday',
        'start_date' => '2026-12-25',
        'end_date' => '2026-12-25',
        'audience_type' => SchoolEvent::AUDIENCE_ALL,
        'is_holiday' => true,
        'is_published' => true,
    ]);
    SchoolEvent::create([
        'title' => 'Students Prep Day Off',
        'category' => 'holiday',
        'start_date' => '2026-12-15',
        'end_date' => '2026-12-15',
        'audience_type' => SchoolEvent::AUDIENCE_STUDENTS,
        'is_holiday' => true,
        'is_published' => true,
    ]);

    [, $staffA] = createPayrollStaff('teacher', [], ['joining_date' => '2025-04-01'], 'meera');
    [, $staffB] = createPayrollStaff('teacher', [], ['joining_date' => '2026-12-08'], 'rohan');

    $basic = SalaryComponent::where('code', 'BASIC')->firstOrFail();
    $pf = SalaryComponent::where('code', 'PF')->firstOrFail();

    /** @var PayrollService $service */
    $service = app(PayrollService::class);

    // Give Staff A exact 26,000 gross (1,000 per working day!) & 1,000 PF deduction
    $service->assignSalaryStructure($staffA, '2026-04-01', [
        ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 26000],
        ['salary_component_id' => $pf->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 1000],
    ], userId: $admin->id);

    // Give Staff B exact 26,000 gross & 0 deduction
    $service->assignSalaryStructure($staffB, '2026-12-08', [
        ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 26000],
    ], userId: $admin->id);

    $paidLeaveType = LeaveType::where('applicable_to_staff', true)->where('is_paid', true)->firstOrFail();
    $lopLeaveType = LeaveType::where('applicable_to_staff', true)->where('is_paid', false)->firstOrFail();

    // Staff A:
    // - 2026-12-01 (Tue): present
    // - 2026-12-02 (Wed): late (0 LOP)
    // - 2026-12-03 (Thu): half_day without paid leave (0.5 LOP)
    // - 2026-12-04 (Fri): absent without paid leave (1.0 LOP)
    // - 2026-12-07 (Mon): marked leave, covered by approved PAID leave (0 LOP)
    // - 2026-12-08 (Tue) to 2026-12-09 (Wed): approved UNPAID LOP leave (2.0 LOP)
    // - Cross-month paid leave 2026-11-30 to 2026-12-01 (only Dec 1 falls in Dec, already present)
    // - Cross-month unpaid leave 2026-12-30 (Wed) to 2027-01-02 (only Dec 30 & Dec 31 = 2 working days fall in Dec -> 2.0 LOP)
    // Total LOP for Staff A = 0.5 + 1.0 + 2.0 + 2.0 = 5.5 days -> LOP deduction = 5,500
    // Gross = 26,000, Deductions = 1,000 (PF) + 5,500 (LOP) = 6,500 -> Net = 19,500
    StaffAttendance::create(['staff_profile_id' => $staffA->id, 'date' => '2026-12-01', 'status' => 'present', 'marked_by' => $admin->id]);
    StaffAttendance::create(['staff_profile_id' => $staffA->id, 'date' => '2026-12-02', 'status' => 'late', 'marked_by' => $admin->id]);
    StaffAttendance::create(['staff_profile_id' => $staffA->id, 'date' => '2026-12-03', 'status' => 'half_day', 'marked_by' => $admin->id]);
    StaffAttendance::create(['staff_profile_id' => $staffA->id, 'date' => '2026-12-04', 'status' => 'absent', 'marked_by' => $admin->id]);
    StaffAttendance::create(['staff_profile_id' => $staffA->id, 'date' => '2026-12-07', 'status' => 'leave', 'marked_by' => $admin->id]);

    LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $staffA->id,
        'user_id' => $staffA->user_id,
        'leave_type_id' => $paidLeaveType->id,
        'from_date' => '2026-12-07',
        'to_date' => '2026-12-07',
        'total_days' => 1,
        'reason' => 'Personal work',
        'status' => 'approved',
    ]);
    LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $staffA->id,
        'user_id' => $staffA->user_id,
        'leave_type_id' => $lopLeaveType->id,
        'from_date' => '2026-12-08',
        'to_date' => '2026-12-09',
        'total_days' => 2,
        'reason' => 'Extended unpaid leave',
        'status' => 'approved',
    ]);
    LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $staffA->id,
        'user_id' => $staffA->user_id,
        'leave_type_id' => $lopLeaveType->id,
        'from_date' => '2026-12-30',
        'to_date' => '2027-01-02',
        'total_days' => 4,
        'reason' => 'Year-end travel',
        'status' => 'approved',
    ]);

    // Pending leave must NOT count toward LOP
    LeaveApplication::create([
        'applicant_type' => 'staff',
        'applicant_id' => $staffA->id,
        'user_id' => $staffA->user_id,
        'leave_type_id' => $lopLeaveType->id,
        'from_date' => '2026-12-16',
        'to_date' => '2026-12-16',
        'total_days' => 1,
        'reason' => 'Pending leave',
        'status' => 'pending',
    ]);

    // Staff B joined on 2026-12-08 (Tue):
    // Working days in Dec 2026 strictly before Dec 8 are Dec 1, 2, 3, 4, 5, 7 (6 working days; Dec 6 is Sunday).
    // So Staff B automatically has 6.0 pre-joining LOP days -> payable_days = 20, LOP deduction = 6,000, Net = 20,000.
    $run = $service->generateMonthlyRun(2026, 12, $admin->id);

    expect($run->working_days)->toBe(26)
        ->and($run->status)->toBe(PayrollRun::STATUS_DRAFT)
        ->and($run->total_staff_count)->toBe(2);

    $itemA = $run->items->firstWhere('staff_profile_id', $staffA->id);
    expect($itemA)->not->toBeNull()
        ->and((float) $itemA->working_days)->toBe(26.0)
        ->and((float) $itemA->present_days)->toBe(2.0)
        ->and((float) $itemA->late_days)->toBe(1.0)
        ->and((float) $itemA->half_days)->toBe(1.0)
        ->and((float) $itemA->paid_leave_days)->toBe(1.0)
        ->and((float) $itemA->absent_days)->toBe(1.0)
        ->and((float) $itemA->unpaid_leave_days)->toBe(4.0)
        ->and((float) $itemA->lop_days)->toBe(5.5)
        ->and((float) $itemA->payable_days)->toBe(20.5)
        ->and((float) $itemA->lop_deduction)->toBe(5500.00)
        ->and((float) $itemA->total_deductions)->toBe(6500.00)
        ->and((float) $itemA->net_payable)->toBe(19500.00);

    $itemB = $run->items->firstWhere('staff_profile_id', $staffB->id);
    expect($itemB)->not->toBeNull()
        ->and((float) $itemB->lop_days)->toBe(6.0)
        ->and((float) $itemB->payable_days)->toBe(20.0)
        ->and((float) $itemB->lop_deduction)->toBe(6000.00)
        ->and((float) $itemB->net_payable)->toBe(20000.00);
});

test('draft payroll supports manual adjustments, blocks payment before lock, enforces immutability after lock, and records payments', function () {
    $tenant = createPayrollTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createPayrollUser('school_admin', 'admin');
    [$teacher, $staff] = createPayrollStaff('teacher', [], ['joining_date' => '2025-04-01'], 'vikram');

    $basic = SalaryComponent::where('code', 'BASIC')->firstOrFail();

    /** @var PayrollService $service */
    $service = app(PayrollService::class);
    $service->assignSalaryStructure($staff, '2026-04-01', [
        ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 30000],
    ], userId: $admin->id);

    $run = $service->generateMonthlyRun(2026, 11, $admin->id);
    $item = $run->items->firstOrFail();

    // Payment rejected while draft
    expect(fn () => $service->markItemPaid($item, [
        'payment_date' => '2026-12-01',
        'payment_mode' => 'bank_transfer',
    ], $admin->id))->toThrow(ValidationException::class);

    // Manual adjustment in draft via HTTP endpoint
    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/payroll/runs/{$run->id}/items/{$item->id}", [
            'lop_days' => 0,
            'bonus_adjustment' => 2500,
            'deduction_adjustment' => 500,
            'adjustment_reason' => 'Exam duty allowance & advance recovery',
        ])
        ->assertRedirect();

    $item->refresh();
    expect((float) $item->bonus_adjustment)->toBe(2500.00)
        ->and((float) $item->deduction_adjustment)->toBe(500.00)
        ->and((float) $item->gross_earnings)->toBe(32500.00)
        ->and((float) $item->total_deductions)->toBe(500.00)
        ->and((float) $item->net_payable)->toBe(32000.00);

    // Draft payslip is NOT visible in staff My Payslips yet
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/my-payslips")
        ->assertOk()
        ->assertDontSee($item->payslip_number);

    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/my-payslips/{$item->id}/print")
        ->assertForbidden();

    // Lock the run
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/payroll/runs/{$run->id}/lock")
        ->assertRedirect();

    expect($run->fresh()->isLocked())->toBeTrue();

    // Locked run blocks adjustment, regeneration, and deletion
    $this->actingAs($admin, 'tenant')
        ->patch("http://{$domain}/payroll/runs/{$run->id}/items/{$item->id}", [
            'lop_days' => 2,
            'bonus_adjustment' => 0,
            'deduction_adjustment' => 0,
        ])
        ->assertSessionHasErrors('payroll');

    expect(fn () => $service->generateMonthlyRun(2026, 11, $admin->id))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->deleteDraftRun($run->fresh()))
        ->toThrow(ValidationException::class);

    // Record payment via HTTP endpoint
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/payroll/runs/{$run->id}/items/{$item->id}/pay", [
            'payment_date' => '2026-12-02',
            'payment_mode' => 'bank_transfer',
            'payment_reference' => 'UTR-99887766',
            'payment_notes' => 'November salary credited',
        ])
        ->assertRedirect();

    $item->refresh();
    $run->refresh();
    expect($item->isPaid())->toBeTrue()
        ->and($item->payment_mode)->toBe('bank_transfer')
        ->and($item->payment_reference)->toBe('UTR-99887766')
        ->and((float) $run->total_paid)->toBe(32000.00);

    // Staff can now see finalized payslip & print A4 payslip PDF
    $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/my-payslips")
        ->assertOk()
        ->assertSee($item->payslip_number)
        ->assertSee('November 2026')
        ->assertSee('32,000.00');

    $printHtml = $this->actingAs($teacher, 'tenant')
        ->get("http://{$domain}/my-payslips/{$item->id}/print")
        ->assertOk()
        ->assertSee('Sunrise Public Academy')
        ->assertSee($item->payslip_number)
        ->assertSee('UTR-99887766')
        ->assertSee('Rupees Thirty Two Thousand Only')
        ->getContent();

    expect($printHtml)
        ->toContain('class="print-sheet"')
        ->toContain('--sheet-width: 794px;')
        ->toContain('size: A4 portrait;')
        ->not->toContain('col-sm-')
        ->not->toContain('table-responsive');
});

test('payroll enforces staff access control and isolates my-payslips to own finalized payslips', function () {
    $tenant = createPayrollTenant();
    $domain = $tenant->domains()->first()->domain;

    $admin = createPayrollUser('school_admin', 'admin');
    [$accountantReadOnly] = createPayrollStaff('accountant', [
        'can_view_payroll' => true,
        'can_manage_payroll' => false,
    ], [], 'viewer');
    [$accountantManager] = createPayrollStaff('accountant', [
        'can_view_payroll' => true,
        'can_manage_payroll' => true,
    ], [], 'manager');
    [$teacherA, $staffA] = createPayrollStaff('teacher', [], [], 'teachera');
    [$teacherB, $staffB] = createPayrollStaff('teacher', [], [], 'teacherb');
    $student = createPayrollUser('student', 'stu');
    $parent = createPayrollUser('parent', 'par');

    $basic = SalaryComponent::where('code', 'BASIC')->firstOrFail();

    /** @var PayrollService $service */
    $service = app(PayrollService::class);
    $service->assignSalaryStructure($staffA, '2026-04-01', [
        ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 25000],
    ], userId: $admin->id);
    $service->assignSalaryStructure($staffB, '2026-04-01', [
        ['salary_component_id' => $basic->id, 'calculation_type' => 'fixed', 'rate_or_amount' => 28000],
    ], userId: $admin->id);

    $run = $service->generateMonthlyRun(2026, 10, $admin->id);
    $service->lockRun($run, $admin->id);

    $slipA = $run->items()->where('staff_profile_id', $staffA->id)->firstOrFail();
    $slipB = $run->items()->where('staff_profile_id', $staffB->id)->firstOrFail();

    // Students & parents blocked from all payroll routes
    foreach ([$student, $parent] as $nonStaff) {
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/payroll")->assertForbidden();
        $this->actingAs($nonStaff, 'tenant')->get("http://{$domain}/my-payslips")->assertForbidden();
    }

    // Regular teacher without payroll permission cannot access payroll management,
    // does NOT see the admin/staff Payroll management link in sidebar,
    // can view own payslips DataTable, and cannot view another teacher's payslip
    $this->actingAs($teacherA, 'tenant')->get("http://{$domain}/payroll")->assertForbidden();
    $this->actingAs($teacherA, 'tenant')->get("http://{$domain}/payroll/payslips/{$slipB->id}/print")->assertForbidden();
    $this->actingAs($teacherA, 'tenant')
        ->get("http://{$domain}/my-payslips")
        ->assertOk()
        ->assertDontSee("href=\"http://{$domain}/payroll\"", false)
        ->assertSee('myPayslipsTable')
        ->assertSee('datatables-basic')
        ->assertSee("className: 'control'", false);
    $this->actingAs($teacherA, 'tenant')->get("http://{$domain}/my-payslips/{$slipA->id}/print")->assertOk();
    $this->actingAs($teacherA, 'tenant')->get("http://{$domain}/my-payslips/{$slipB->id}/print")->assertForbidden();

    // View-only payroll staff can read runs/structures/payslips, sees Payroll management sidebar & DataTable + button
    $this->actingAs($accountantReadOnly, 'tenant')
        ->get("http://{$domain}/payroll")
        ->assertOk()
        ->assertSee("href=\"http://{$domain}/payroll\"", false)
        ->assertSee('datatables-basic')
        ->assertSee("className: 'control'", false);
    $this->actingAs($accountantReadOnly, 'tenant')
        ->get("http://{$domain}/payroll/runs/{$run->id}")
        ->assertOk()
        ->assertSee('datatables-basic')
        ->assertSee("className: 'control'", false);
    $this->actingAs($accountantReadOnly, 'tenant')->get("http://{$domain}/payroll/payslips/{$slipA->id}/print")->assertOk();
    $this->actingAs($accountantReadOnly, 'tenant')->post("http://{$domain}/payroll/runs/generate", ['year' => 2026, 'month' => 9])->assertForbidden();
    $this->actingAs($accountantReadOnly, 'tenant')->post("http://{$domain}/payroll/runs/{$run->id}/bulk-pay", [
        'payment_date' => '2026-11-01',
        'payment_mode' => 'cash',
    ])->assertForbidden();

    // Manager with can_manage_payroll can bulk mark paid
    $this->actingAs($accountantManager, 'tenant')->post("http://{$domain}/payroll/runs/{$run->id}/bulk-pay", [
        'payment_date' => '2026-11-01',
        'payment_mode' => 'bank_transfer',
        'payment_reference' => 'BATCH-OCT',
    ])->assertRedirect();

    expect($slipA->fresh()->isPaid())->toBeTrue()
        ->and($slipB->fresh()->isPaid())->toBeTrue();
});

test('payroll renders localized English, Hindi, and Devanagari Hinglish labels', function () {
    $tenant = createPayrollTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createPayrollUser('school_admin', 'admin');
    [$teacher] = createPayrollStaff('teacher', [], [], 'kavita');

    // English
    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'en')
        ->get("http://{$domain}/payroll")
        ->assertOk()
        ->assertSee('Staff Payroll')
        ->assertSee('Generate Payroll');

    // Hindi
    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("http://{$domain}/payroll")
        ->assertOk()
        ->assertSee('स्टाफ पेरोल / वेतन प्रबंधन')
        ->assertSee('पेरोल तैयार करें');

    // Hinglish (Devanagari script)
    $this->actingAs($admin, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("http://{$domain}/payroll")
        ->assertOk()
        ->assertSee('स्टाफ पेरोल')
        ->assertSee('पेरोल जनरेट करें')
        ->assertSee('पे हेड्स और नियम');

    $this->actingAs($teacher, 'tenant')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("http://{$domain}/my-payslips")
        ->assertOk()
        ->assertSee('मेरी सैलरी स्लिप्स');
});

test('small schools can deactivate or delete default pay heads and assign only a custom monthly salary head without unchecked heads re-enabling', function () {
    $tenant = createPayrollTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createPayrollUser('school_admin', 'admin');
    [, $staff] = createPayrollStaff('teacher', [], ['salary' => 18000], 'neha');

    // Create custom Monthly Salary component
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/payroll/components", [
            'name' => 'Monthly Salary',
            'name_hi' => 'मासिक वेतन',
            'code' => 'MONTHLY_SAL',
            'type' => 'earning',
            'calculation_type' => 'fixed',
            'default_value' => 18000,
        ])
        ->assertRedirect();

    $monthly = SalaryComponent::where('code', 'MONTHLY_SAL')->firstOrFail();
    $basic = SalaryComponent::where('code', 'BASIC')->firstOrFail();
    $hra = SalaryComponent::where('code', 'HRA')->firstOrFail();

    // Uncheck BASIC & HRA (enabled=0), check ONLY Monthly Salary (enabled=1)
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/payroll/structures", [
            'staff_profile_id' => $staff->id,
            'effective_from' => '2026-12-01',
            'items' => [
                [
                    'salary_component_id' => $basic->id,
                    'calculation_type' => 'fixed',
                    'rate_or_amount' => 10000,
                    'enabled' => '0',
                ],
                [
                    'salary_component_id' => $hra->id,
                    'calculation_type' => 'percentage_of_basic',
                    'rate_or_amount' => 40,
                    'enabled' => '0',
                ],
                [
                    'salary_component_id' => $monthly->id,
                    'calculation_type' => 'fixed',
                    'rate_or_amount' => 18000,
                    'enabled' => '1',
                ],
            ],
        ])
        ->assertRedirect();

    $activeStructure = $staff->fresh()->activeSalaryStructure;
    expect($activeStructure)->not->toBeNull()
        ->and($activeStructure->items)->toHaveCount(1)
        ->and((int) $activeStructure->items->first()->salary_component_id)->toBe($monthly->id)
        ->and((float) $activeStructure->gross_salary)->toBe(18000.0)
        ->and((float) $activeStructure->net_salary)->toBe(18000.0);

    // Unused default pay heads (BASIC, HRA, PF) can be deactivated or deleted cleanly
    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/payroll/components/{$basic->id}", [
            'name' => $basic->name,
            'type' => $basic->type,
            'calculation_type' => $basic->calculation_type,
            'default_value' => $basic->default_value,
            'is_active' => '0',
        ])
        ->assertRedirect();
    expect($basic->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin, 'tenant')
        ->delete("http://{$domain}/payroll/components/{$hra->id}")
        ->assertRedirect();
    expect(SalaryComponent::find($hra->id))->toBeNull();

    // Verify rendered pages include responsive tables, rounded badges, hidden enabled="0", and no gray bg-light history card
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/payroll/components")
        ->assertOk()
        ->assertSee('componentsTable')
        ->assertSee('rounded-pill')
        ->assertSee("if (e.defaultPrevented || form.dataset.noLoading === 'true')", false);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/payroll/structures")
        ->assertOk()
        ->assertSee('payrollStructuresTable')
        ->assertSee('rounded-pill');

    $editResp = $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/payroll/structures/{$staff->id}")
        ->assertOk();

    $editResp->assertSee('value="0"', false)
        ->assertSee("altFormat: 'd M Y'", false)
        ->assertDontSee('border-primary bg-light', false);
});
