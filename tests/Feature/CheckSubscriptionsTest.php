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
