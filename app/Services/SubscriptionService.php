<?php

namespace App\Services;

use App\Models\SaasSettings;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    /**
     * Create the first subscription when a school is provisioned.
     */
    public function createInitialSubscription(Tenant $tenant): Subscription
    {
        $cycle = $tenant->billing_cycle;
        $anchorDate = $tenant->provisioned_at ?? now()->toDate();
        $periodEnd = $this->calculatePeriodEnd($anchorDate, $cycle);

        // Snapshot live student count from tenant DB (0 when newly provisioned)
        $studentCount = $this->getStudentCount($tenant);
        $amountDue = $studentCount * $tenant->per_student_rate;
        $plan = $tenant->plan;

        return Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan?->id,
            'plan_name_snapshot' => $plan?->name,
            'billing_cycle' => $cycle,
            'period_start' => $anchorDate,
            'period_end' => $periodEnd,
            'due_date' => $periodEnd,
            'student_count_snapshot' => $studentCount,
            'per_student_rate' => $tenant->per_student_rate,
            'amount_due' => $amountDue,
            'status' => 'active',
            'days_overdue' => 0,
        ]);
    }

    /**
     * Create the next subscription cycle after current one ends, or return it if already generated.
     */
    public function renewSubscription(Tenant $tenant, Subscription $current, ?int $studentCount = null): Subscription
    {
        $newStart = $current->period_end->copy()->addDay()->startOfDay();

        $existing = Subscription::where('tenant_id', $tenant->id)
            ->whereDate('period_start', '>=', $newStart->toDateString())
            ->orderBy('period_start')
            ->orderBy('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $cycle = $tenant->billing_cycle ?: $current->billing_cycle;
        $newEnd = $this->calculatePeriodEnd($newStart, $cycle);

        // Snapshot live student count from tenant DB unless already provided for this run
        $resolvedStudentCount = $studentCount ?? $this->getStudentCount($tenant);
        $amountDue = $resolvedStudentCount * $tenant->per_student_rate;
        $plan = $tenant->plan;

        return Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan?->id ?? $current->plan_id,
            'plan_name_snapshot' => $plan?->name ?? $current->plan_name_snapshot,
            'billing_cycle' => $cycle,
            'period_start' => $newStart,
            'period_end' => $newEnd,
            'due_date' => $newEnd,
            'student_count_snapshot' => $resolvedStudentCount,
            'per_student_rate' => $tenant->per_student_rate,
            'amount_due' => $amountDue,
            'status' => 'active',
            'days_overdue' => 0,
        ]);
    }

    /**
     * Generate any missing billing cycles between the latest recorded cycle and the given date.
     */
    public function ensureCyclesUpToDate(
        Tenant $tenant,
        \DateTimeInterface|Carbon|null $asOf = null,
        ?int $studentCount = null
    ): int {
        $latest = Subscription::where('tenant_id', $tenant->id)
            ->orderByDesc('period_end')
            ->orderByDesc('id')
            ->first();

        if (! $latest) {
            return 0;
        }

        $today = ($asOf ? Carbon::parse($asOf) : now())->startOfDay();
        $created = 0;
        $maxIterations = 120;

        while ($latest->period_end->copy()->startOfDay()->lt($today) && $created < $maxIterations) {
            $nextStart = $latest->period_end->copy()->addDay()->startOfDay();
            $alreadyExists = Subscription::where('tenant_id', $tenant->id)
                ->whereDate('period_start', '>=', $nextStart->toDateString())
                ->exists();

            if ($alreadyExists) {
                break;
            }

            if ($studentCount === null) {
                $studentCount = $this->getStudentCount($tenant);
            }

            $latest = $this->renewSubscription($tenant, $latest, $studentCount);
            $created++;
        }

        return $created;
    }

    /**
     * Calculate period end date based on billing cycle.
     */
    public function calculatePeriodEnd(\DateTimeInterface|Carbon $startDate, string $cycle): Carbon
    {
        $start = Carbon::parse($startDate);

        return match ($cycle) {
            'monthly' => $start->copy()->addMonth()->subDay(),
            'quarterly' => $start->copy()->addMonths(3)->subDay(),
            'half_yearly' => $start->copy()->addMonths(6)->subDay(),
            'yearly' => $start->copy()->addYear()->subDay(),
            default => $start->copy()->addMonth()->subDay(),
        };
    }

    /**
     * Get live active student count from tenant DB.
     */
    public function getStudentCount(Tenant $tenant): int
    {
        try {
            tenancy()->initialize($tenant);

            return DB::connection('tenant')
                ->table('users')
                ->where('role', 'student')
                ->where('is_active', true)
                ->count();
        } catch (\Throwable) {
            return 0;
        } finally {
            tenancy()->end();
        }
    }

    /**
     * Mark a subscription as paid.
     */
    public function markAsPaid(
        Subscription $subscription,
        float $amountPaid,
        ?string $reference = null
    ): void {
        $subscription->update([
            'status' => 'paid',
            'amount_paid' => $amountPaid,
            'paid_at' => now(),
            'payment_reference' => $reference,
            'days_overdue' => 0,
        ]);

        $this->syncTenantStatus($subscription->tenant);
    }

    /**
     * Waive a subscription (Super Admin override).
     */
    public function waiveSubscription(Subscription $subscription, ?string $notes = null): void
    {
        $subscription->update([
            'status' => 'waived',
            'notes' => $notes,
            'days_overdue' => 0,
        ]);

        $this->syncTenantStatus($subscription->tenant);
    }

    /**
     * Mark all unpaid subscriptions for a school as paid.
     */
    public function markAllUnpaidAsPaid(
        Tenant $tenant,
        float $totalAmountPaid,
        ?string $reference = null,
        ?string $notes = null
    ): int {
        $unpaid = $tenant->unpaidSubscriptions()->get();

        if ($unpaid->isEmpty()) {
            return 0;
        }

        $totalDue = (float) $unpaid->sum('amount_due');
        $remainingPayment = round($totalAmountPaid, 2);
        $lastIndex = $unpaid->count() - 1;

        DB::transaction(function () use ($unpaid, $totalDue, &$remainingPayment, $lastIndex, $reference, $notes): void {
            foreach ($unpaid as $index => $subscription) {
                if ($index === $lastIndex) {
                    $allocated = max(0.0, round($remainingPayment, 2));
                } elseif ($totalDue > 0) {
                    $allocated = min($remainingPayment, (float) $subscription->amount_due);
                } else {
                    $allocated = 0.0;
                }

                $remainingPayment = round($remainingPayment - $allocated, 2);

                $updateData = [
                    'status' => 'paid',
                    'amount_paid' => $allocated,
                    'paid_at' => now(),
                    'payment_reference' => $reference,
                    'days_overdue' => 0,
                ];

                if ($notes) {
                    $updateData['notes'] = $notes;
                }

                $subscription->update($updateData);
            }
        });

        $this->renewSubscription($tenant, $unpaid->last());
        $this->syncTenantStatus($tenant);

        return $unpaid->count();
    }

    /**
     * Waive all unpaid subscriptions for a school.
     */
    public function waiveAllUnpaid(Tenant $tenant, string $notes): int
    {
        $unpaid = $tenant->unpaidSubscriptions()->get();

        if ($unpaid->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($unpaid, $notes): void {
            foreach ($unpaid as $subscription) {
                $subscription->update([
                    'status' => 'waived',
                    'notes' => $notes,
                    'days_overdue' => 0,
                ]);
            }
        });

        $this->renewSubscription($tenant, $unpaid->last());
        $this->syncTenantStatus($tenant);

        return $unpaid->count();
    }

    /**
     * Determine overdue phase for a given overdue day count.
     */
    public function resolveOverdueStatus(
        int $daysOverdue,
        ?int $warningDays = null,
        ?int $readonlyDays = null,
        ?int $suspendDays = null
    ): string {
        if ($daysOverdue <= 0) {
            return 'active';
        }

        $warning = $warningDays ?? (int) SaasSettings::get('grace_warning_days', 7);
        $readonly = $readonlyDays ?? (int) SaasSettings::get('grace_readonly_days', 30);
        $suspend = $suspendDays ?? (int) SaasSettings::get('suspension_days', 31);

        return match (true) {
            $daysOverdue >= $suspend => 'suspended',
            $daysOverdue >= $readonly => 'grace_readonly',
            $daysOverdue >= $warning => 'grace_warning',
            default => 'active',
        };
    }

    /**
     * Sync tenant's subscription_status and is_active from its oldest unpaid subscription.
     */
    public function syncTenantStatus(
        Tenant $tenant,
        ?int $warningDays = null,
        ?int $readonlyDays = null,
        ?int $suspendDays = null,
        \DateTimeInterface|Carbon|null $asOf = null
    ): string {
        $oldestUnpaid = $tenant->unpaidSubscriptions()->first();

        if (! $oldestUnpaid) {
            $tenant->update([
                'subscription_status' => 'active',
                'is_active' => true,
            ]);

            return 'active';
        }

        $today = ($asOf ? Carbon::parse($asOf) : now())->startOfDay();
        $daysOverdue = max(0, (int) ($today->diffInDays($oldestUnpaid->period_end->copy()->startOfDay(), false) * -1));
        $status = $this->resolveOverdueStatus($daysOverdue, $warningDays, $readonlyDays, $suspendDays);

        $tenant->update([
            'subscription_status' => $status,
            'is_active' => $status !== 'suspended',
        ]);

        return $status;
    }
}
