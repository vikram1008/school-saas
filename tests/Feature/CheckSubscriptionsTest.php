<?php

use App\Models\SaasSettings;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\partialMock;

uses(RefreshDatabase::class);

test('subscriptions:check applies warning, readonly, and suspended thresholds in order', function () {
    SaasSettings::set('grace_warning_days', 7);
    SaasSettings::set('grace_readonly_days', 30);
    SaasSettings::set('suspension_days', 31);

    $makeTenantWithOverdueDays = function (int $daysOverdue): array {
        $tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => 'sub-test-'.uniqid(),
            'school_name' => 'Test School '.$daysOverdue,
            'email' => "school{$daysOverdue}@test.local",
            'per_student_rate' => 100,
            'is_active' => true,
        ]));

        $periodEnd = now()->startOfDay()->subDays($daysOverdue);
        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'billing_cycle' => 'monthly',
            'period_start' => $periodEnd->copy()->startOfMonth(),
            'period_end' => $periodEnd,
            'due_date' => $periodEnd->copy()->addDays(7),
            'student_count_snapshot' => 10,
            'per_student_rate' => 100,
            'amount_due' => 1000,
            'status' => 'active',
        ]);

        return [$tenant, $subscription];
    };

    [$tWarning, $sWarning] = $makeTenantWithOverdueDays(10);
    [$tReadonly, $sReadonly] = $makeTenantWithOverdueDays(30);
    [$tSuspend, $sSuspend] = $makeTenantWithOverdueDays(31);

    $this->artisan('subscriptions:check')->assertSuccessful();

    expect($sWarning->fresh()->status)->toBe('grace_warning')
        ->and($tWarning->fresh()->subscription_status)->toBe('grace_warning')
        ->and((bool) $tWarning->fresh()->is_active)->toBeTrue();

    expect($sReadonly->fresh()->status)->toBe('grace_readonly')
        ->and($tReadonly->fresh()->subscription_status)->toBe('grace_readonly')
        ->and((bool) $tReadonly->fresh()->is_active)->toBeTrue();

    expect($sSuspend->fresh()->status)->toBe('suspended')
        ->and($tSuspend->fresh()->subscription_status)->toBe('suspended')
        ->and((bool) $tSuspend->fresh()->is_active)->toBeFalse();
});

test('subscriptions:check backfills zero student snapshot on overdue subscriptions without overwriting non-zero snapshots', function () {
    SaasSettings::set('grace_warning_days', 7);
    SaasSettings::set('grace_readonly_days', 30);
    SaasSettings::set('suspension_days', 31);

    $tenantZero = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'sub-zero-'.uniqid(),
        'school_name' => 'Zero Snapshot School',
        'email' => 'zero@test.local',
        'per_student_rate' => 30,
        'is_active' => true,
    ]));

    $tenantExisting = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'sub-existing-'.uniqid(),
        'school_name' => 'Existing Snapshot School',
        'email' => 'existing@test.local',
        'per_student_rate' => 40,
        'is_active' => true,
    ]));

    $periodEnd = now()->startOfDay()->subDays(45);

    $subZero = Subscription::create([
        'tenant_id' => $tenantZero->id,
        'billing_cycle' => 'monthly',
        'period_start' => $periodEnd->copy()->subMonth()->addDay(),
        'period_end' => $periodEnd,
        'due_date' => $periodEnd,
        'student_count_snapshot' => 0,
        'per_student_rate' => 30,
        'amount_due' => 0,
        'status' => 'active',
    ]);

    $subExisting = Subscription::create([
        'tenant_id' => $tenantExisting->id,
        'billing_cycle' => 'monthly',
        'period_start' => $periodEnd->copy()->subMonth()->addDay(),
        'period_end' => $periodEnd,
        'due_date' => $periodEnd,
        'student_count_snapshot' => 12,
        'per_student_rate' => 40,
        'amount_due' => 480,
        'status' => 'active',
    ]);

    partialMock(SubscriptionService::class, function ($mock) use ($tenantZero) {
        $mock->shouldReceive('getStudentCount')
            ->once()
            ->withArgs(fn (Tenant $tenant) => $tenant->id === $tenantZero->id)
            ->andReturn(75);
    });

    $this->artisan('subscriptions:check')->assertSuccessful();

    expect($subZero->fresh())
        ->student_count_snapshot->toBe(75)
        ->amount_due->toBe('2250.00')
        ->status->toBe('suspended')
        ->days_overdue->toBe(45);

    expect($subExisting->fresh())
        ->student_count_snapshot->toBe(12)
        ->amount_due->toBe('480.00')
        ->status->toBe('suspended')
        ->days_overdue->toBe(45);
});

test('superadmin subscriptions page shows check details button inside success alert and opens modal', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($role);

    $response = $this->actingAs($superAdmin)
        ->followingRedirects()
        ->post(route('superadmin.subscriptions.run-check'));

    $response->assertSuccessful()
        ->assertSee('Subscription check completed successfully.')
        ->assertSee('View Details')
        ->assertSee('#checkOutputModal')
        ->assertSee('Subscription Check Details');
});

test('subscriptions:check generates missing monthly cycles for 4 unpaid months and keeps school suspended', function () {
    SaasSettings::set('grace_warning_days', 7);
    SaasSettings::set('grace_readonly_days', 30);
    SaasSettings::set('suspension_days', 31);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'sub-4mo-'.uniqid(),
        'school_name' => 'Four Months Unpaid School',
        'email' => 'fourmo@test.local',
        'per_student_rate' => 50,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
    ]));

    $firstStart = now()->startOfDay()->subMonths(4);
    $firstEnd = $firstStart->copy()->addMonth()->subDay();

    Subscription::create([
        'tenant_id' => $tenant->id,
        'billing_cycle' => 'monthly',
        'period_start' => $firstStart,
        'period_end' => $firstEnd,
        'due_date' => $firstEnd,
        'student_count_snapshot' => 20,
        'per_student_rate' => 50,
        'amount_due' => 1000,
        'status' => 'active',
    ]);

    partialMock(SubscriptionService::class, function ($mock) use ($tenant) {
        $mock->shouldReceive('getStudentCount')
            ->once()
            ->withArgs(fn (Tenant $t) => $t->id === $tenant->id)
            ->andReturn(20);
    });

    $this->artisan('subscriptions:check')->assertSuccessful();

    $cycles = Subscription::where('tenant_id', $tenant->id)
        ->orderBy('period_start')
        ->get();

    expect($cycles)->toHaveCount(5)
        ->and($cycles->first()->status)->toBe('suspended')
        ->and($cycles->last()->status)->toBe('active')
        ->and((float) $tenant->unpaidSubscriptions()->sum('amount_due'))->toBe(5000.0)
        ->and($tenant->fresh()->subscription_status)->toBe('suspended')
        ->and((bool) $tenant->fresh()->is_active)->toBeFalse();
});

test('superadmin subscriptions views aggregate multi-month unpaid amounts and markPaid does not duplicate existing cycles', function () {
    SaasSettings::set('grace_warning_days', 7);
    SaasSettings::set('grace_readonly_days', 30);
    SaasSettings::set('suspension_days', 31);

    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($role);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'sub-agg-'.uniqid(),
        'school_name' => 'Accrual Billing School',
        'email' => 'accrual@test.local',
        'per_student_rate' => 100,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'suspended',
        'is_active' => false,
    ]));

    $baseStart = now()->startOfDay()->subMonths(3);
    $cycles = [];
    for ($i = 0; $i < 4; $i++) {
        $start = $baseStart->copy()->addMonths($i);
        $end = $start->copy()->addMonth()->subDay();
        $daysOverdue = max(0, (int) (now()->startOfDay()->diffInDays($end, false) * -1));
        $status = match (true) {
            $daysOverdue >= 31 => 'suspended',
            $daysOverdue >= 30 => 'grace_readonly',
            $daysOverdue >= 7 => 'grace_warning',
            default => 'active',
        };

        $cycles[] = Subscription::create([
            'tenant_id' => $tenant->id,
            'billing_cycle' => 'monthly',
            'period_start' => $start,
            'period_end' => $end,
            'due_date' => $end,
            'student_count_snapshot' => 10,
            'per_student_rate' => 100,
            'amount_due' => 1000,
            'status' => $status,
            'days_overdue' => $daysOverdue,
        ]);
    }

    $this->actingAs($superAdmin)
        ->get(route('superadmin.subscriptions.index'))
        ->assertSuccessful()
        ->assertSee('Accrual Billing School')
        ->assertSee('4,000')
        ->assertSee('4 unpaid cycles');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.subscriptions.show', $tenant))
        ->assertSuccessful()
        ->assertSee('Pay All (4)')
        ->assertSee('Waive All (4)')
        ->assertSee('4,000');

    // Settling only the oldest cycle must NOT duplicate Month 2 and must keep school suspended
    $this->actingAs($superAdmin)
        ->post(route('superadmin.subscriptions.mark-paid', $cycles[0]), [
            'amount_paid' => 1000,
            'payment_reference' => 'UTR-1',
        ])
        ->assertRedirect(route('superadmin.subscriptions.show', $tenant));

    expect(Subscription::where('tenant_id', $tenant->id)->count())->toBe(4)
        ->and($cycles[0]->fresh()->status)->toBe('paid')
        ->and($tenant->fresh()->subscription_status)->toBe('suspended')
        ->and((bool) $tenant->fresh()->is_active)->toBeFalse();
});

test('mark-all-paid and waive-all settle all unpaid cycles and restore tenant active and is_active state', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($role);

    $makeSuspendedSchool = function (string $suffix): Tenant {
        $tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => "sub-settle-{$suffix}-".uniqid(),
            'school_name' => "Settle School {$suffix}",
            'email' => "settle-{$suffix}@test.local",
            'per_student_rate' => 100,
            'billing_cycle' => 'monthly',
            'subscription_status' => 'suspended',
            'is_active' => false,
        ]));

        $start1 = now()->startOfDay()->subMonths(2);
        $end1 = $start1->copy()->addMonth()->subDay();
        Subscription::create([
            'tenant_id' => $tenant->id,
            'billing_cycle' => 'monthly',
            'period_start' => $start1,
            'period_end' => $end1,
            'due_date' => $end1,
            'student_count_snapshot' => 5,
            'per_student_rate' => 100,
            'amount_due' => 500,
            'status' => 'suspended',
            'days_overdue' => 45,
        ]);

        $start2 = $end1->copy()->addDay();
        $end2 = $start2->copy()->addMonth()->subDay();
        Subscription::create([
            'tenant_id' => $tenant->id,
            'billing_cycle' => 'monthly',
            'period_start' => $start2,
            'period_end' => $end2,
            'due_date' => $end2,
            'student_count_snapshot' => 5,
            'per_student_rate' => 100,
            'amount_due' => 500,
            'status' => 'grace_warning',
            'days_overdue' => 15,
        ]);

        return $tenant;
    };

    $paidTenant = $makeSuspendedSchool('paid');
    $waivedTenant = $makeSuspendedSchool('waived');

    partialMock(SubscriptionService::class, function ($mock) use ($paidTenant, $waivedTenant) {
        $mock->shouldReceive('getStudentCount')
            ->withArgs(fn (Tenant $t) => in_array($t->id, [$paidTenant->id, $waivedTenant->id], true))
            ->andReturn(5);
    });

    $this->actingAs($superAdmin)
        ->post(route('superadmin.subscriptions.mark-all-paid', $paidTenant), [
            'amount_paid' => 1000,
            'payment_reference' => 'BULK-001',
            'notes' => 'Settled both months',
        ])
        ->assertRedirect(route('superadmin.subscriptions.show', $paidTenant));

    expect($paidTenant->subscriptions()->where('status', 'paid')->count())->toBe(2)
        ->and($paidTenant->subscriptions()->where('status', 'active')->count())->toBe(1)
        ->and($paidTenant->fresh()->subscription_status)->toBe('active')
        ->and((bool) $paidTenant->fresh()->is_active)->toBeTrue();

    $this->actingAs($superAdmin)
        ->post(route('superadmin.subscriptions.waive-all', $waivedTenant), [
            'notes' => 'Approved 2-month waiver',
        ])
        ->assertRedirect(route('superadmin.subscriptions.show', $waivedTenant));

    expect($waivedTenant->subscriptions()->where('status', 'waived')->count())->toBe(2)
        ->and($waivedTenant->subscriptions()->where('status', 'active')->count())->toBe(1)
        ->and($waivedTenant->fresh()->subscription_status)->toBe('active')
        ->and((bool) $waivedTenant->fresh()->is_active)->toBeTrue();
});

test('superadmin subscription details page supports status filter pills and renders KPI summary cards', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($role);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'sub-filter-'.uniqid(),
        'school_name' => 'Filter Test School',
        'email' => 'filter@test.local',
        'per_student_rate' => 50,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'grace_warning',
        'is_active' => true,
    ]));

    $start1 = now()->startOfDay()->subMonths(2);
    $end1 = $start1->copy()->addMonth()->subDay();
    Subscription::create([
        'tenant_id' => $tenant->id,
        'billing_cycle' => 'monthly',
        'period_start' => $start1,
        'period_end' => $end1,
        'due_date' => $end1,
        'student_count_snapshot' => 10,
        'per_student_rate' => 50,
        'amount_due' => 500,
        'amount_paid' => 500,
        'paid_at' => now()->subMonth(),
        'payment_reference' => 'REF-PAID-1',
        'status' => 'paid',
    ]);

    $start2 = $end1->copy()->addDay();
    $end2 = $start2->copy()->addMonth()->subDay();
    Subscription::create([
        'tenant_id' => $tenant->id,
        'billing_cycle' => 'monthly',
        'period_start' => $start2,
        'period_end' => $end2,
        'due_date' => $end2,
        'student_count_snapshot' => 10,
        'per_student_rate' => 50,
        'amount_due' => 500,
        'status' => 'grace_warning',
        'days_overdue' => 10,
        'notes' => 'Pending NEFT confirmation',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.subscriptions.show', $tenant))
        ->assertSuccessful()
        ->assertSee('Pending Balance')
        ->assertSee('Total Collected')
        ->assertSee('All (2)')
        ->assertSee('Unpaid (1)')
        ->assertSee('Paid (1)')
        ->assertSee('Pending NEFT confirmation');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.subscriptions.show', [$tenant, 'status' => 'paid']))
        ->assertSuccessful()
        ->assertSee('REF-PAID-1')
        ->assertDontSee('Pending NEFT confirmation');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.subscriptions.show', [$tenant, 'status' => 'unpaid']))
        ->assertSuccessful()
        ->assertSee('Pending NEFT confirmation')
        ->assertDontSee('REF-PAID-1');
});
