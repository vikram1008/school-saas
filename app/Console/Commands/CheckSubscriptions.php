<?php

namespace App\Console\Commands;

use App\Models\SaasSettings;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class CheckSubscriptions extends Command
{
    protected $signature = 'subscriptions:check';

    protected $description = 'Daily check — updates subscription statuses and tenant access levels.';

    public function handle(SubscriptionService $subscriptionService): void
    {
        // Load thresholds from settings
        $warningDays = SaasSettings::get('grace_warning_days', 7);
        $readonlyDays = SaasSettings::get('grace_readonly_days', 30);
        $suspendDays = SaasSettings::get('suspension_days', 31);

        $this->info('Running subscription check — '.now()->toDateString());
        $this->info("Thresholds → Warning: {$warningDays}d | Read-Only: {$readonlyDays}d | Suspend: {$suspendDays}d");
        $this->newLine();

        $tenants = Tenant::with('domains')->get();

        $counts = [
            'active' => 0,
            'grace_warning' => 0,
            'grace_readonly' => 0,
            'suspended' => 0,
            'renewed' => 0,
            'skipped' => 0,
        ];

        foreach ($tenants as $tenant) {
            $this->line("Processing: {$tenant->school_name} ({$tenant->id})");

            $hasAnySubscription = Subscription::where('tenant_id', $tenant->id)->exists();

            if (! $hasAnySubscription) {
                $this->warn('  → No active subscription found. Skipping.');
                $counts['skipped']++;

                continue;
            }

            $today = now()->startOfDay();
            $liveStudentCount = null;
            $getLiveStudentCount = function () use (&$liveStudentCount, $subscriptionService, $tenant): int {
                if ($liveStudentCount === null) {
                    $liveStudentCount = $subscriptionService->getStudentCount($tenant);
                }

                return $liveStudentCount;
            };

            // Generate any elapsed billing cycles up to today
            $latestBefore = Subscription::where('tenant_id', $tenant->id)
                ->orderByDesc('period_end')
                ->orderByDesc('id')
                ->first();

            $createdCount = 0;
            if ($latestBefore && $latestBefore->period_end->copy()->startOfDay()->lt($today)) {
                $createdCount = $subscriptionService->ensureCyclesUpToDate(
                    $tenant,
                    $today,
                    $getLiveStudentCount()
                );
                $counts['renewed'] += $createdCount;

                if ($createdCount > 0) {
                    $this->info("  → Generated {$createdCount} missing billing cycle(s).");
                }
            }

            $unpaidSubscriptions = $tenant->unpaidSubscriptions()->get();

            if ($unpaidSubscriptions->isEmpty()) {
                $subscriptionService->syncTenantStatus($tenant, $warningDays, $readonlyDays, $suspendDays, $today);
                $this->info('  → All cycles settled. Tenant active.');
                $counts['active']++;

                continue;
            }

            foreach ($unpaidSubscriptions as $subscription) {
                $periodEnd = $subscription->period_end->copy()->startOfDay();
                $daysOverdue = (int) ($today->diffInDays($periodEnd, false) * -1);

                if ($daysOverdue <= 0) {
                    $studentCount = $getLiveStudentCount();
                    $amountDue = $studentCount * $tenant->per_student_rate;

                    $subscription->update([
                        'student_count_snapshot' => $studentCount,
                        'amount_due' => $amountDue,
                        'days_overdue' => 0,
                        'status' => 'active',
                    ]);

                    continue;
                }

                $newStatus = $subscriptionService->resolveOverdueStatus(
                    $daysOverdue,
                    $warningDays,
                    $readonlyDays,
                    $suspendDays
                );

                $updateData = [
                    'status' => $newStatus,
                    'days_overdue' => $daysOverdue,
                ];

                // Backfill student snapshot if none was captured before the cycle ended
                if ((int) $subscription->student_count_snapshot === 0) {
                    $studentCount = $getLiveStudentCount();
                    if ($studentCount > 0) {
                        $rate = $subscription->per_student_rate ?: $tenant->per_student_rate;
                        $updateData['student_count_snapshot'] = $studentCount;
                        $updateData['amount_due'] = $studentCount * $rate;
                    }
                }

                $subscription->update($updateData);
            }

            $tenantStatus = $subscriptionService->syncTenantStatus(
                $tenant,
                $warningDays,
                $readonlyDays,
                $suspendDays,
                $today
            );

            $oldestUnpaid = $unpaidSubscriptions->first()->fresh();
            if ($oldestUnpaid && $oldestUnpaid->days_overdue > 0) {
                $this->warn("  → Oldest cycle overdue {$oldestUnpaid->days_overdue} days ({$unpaidSubscriptions->count()} unpaid) → Status: {$tenantStatus}");
            } else {
                $daysRemaining = $oldestUnpaid ? $today->diffInDays($oldestUnpaid->period_end->copy()->startOfDay(), false) : 0;
                $this->info("  → Active. {$daysRemaining} days remaining.");
            }

            $counts[$tenantStatus]++;
        }

        $this->newLine();
        $this->table(
            ['Status', 'Count'],
            collect($counts)->map(fn ($v, $k) => [ucfirst(str_replace('_', ' ', $k)), $v])->values()->toArray()
        );

        $this->info('Subscription check complete.');
    }
}
