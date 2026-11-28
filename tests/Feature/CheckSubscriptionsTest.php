<?php

use App\Models\SaasSettings;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
