<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SubscriptionController extends Controller
{
    public function __construct(protected SubscriptionService $subscriptionService) {}

    public function index()
    {
        $unpaidByTenant = Subscription::with(['tenant.domains', 'tenant.plan', 'plan'])
            ->whereNotIn('status', ['paid', 'waived'])
            ->orderBy('period_start')
            ->orderBy('id')
            ->get()
            ->groupBy('tenant_id');

        // Oldest unpaid subscription per school (drives overdue state & actions)
        $subscriptions = $unpaidByTenant
            ->map(function ($cycles) {
                $oldest = $cycles->first();
                $newest = $cycles->last();
                $overdueCycles = $cycles->whereIn('status', ['grace_warning', 'grace_readonly', 'suspended']);

                $oldest->unpaid_count = $cycles->count();
                $oldest->overdue_count = $overdueCycles->count();
                $oldest->total_unpaid_amount = (float) $cycles->sum('amount_due');
                $oldest->total_overdue_amount = (float) $overdueCycles->sum('amount_due');
                $oldest->latest_period_end = $newest->period_end;

                return $oldest;
            })
            ->sortByDesc('days_overdue')
            ->values();

        // Summary stats
        $stats = [
            'total' => Tenant::count(),
            'active' => $subscriptions->where('status', 'active')->count(),
            'grace_warning' => $subscriptions->where('status', 'grace_warning')->count(),
            'grace_readonly' => $subscriptions->where('status', 'grace_readonly')->count(),
            'suspended' => $subscriptions->where('status', 'suspended')->count(),
        ];

        // Overdue revenue at risk across all unpaid overdue cycles
        $overdueRevenue = (float) $unpaidByTenant
            ->flatten(1)
            ->whereIn('status', ['grace_warning', 'grace_readonly', 'suspended'])
            ->sum('amount_due');

        return view('superadmin.subscriptions.index', compact(
            'subscriptions', 'stats', 'overdueRevenue'
        ));
    }

    public function show(Request $request, Tenant $school)
    {
        $school->load('domains', 'plan');

        $statusFilter = $request->query('status');
        $allowedFilters = ['unpaid', 'paid', 'waived'];
        if (! in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = null;
        }

        // Full history — all cycles (newest first), optionally filtered
        $historyQuery = Subscription::where('tenant_id', $school->id);
        if ($statusFilter === 'unpaid') {
            $historyQuery->whereNotIn('status', ['paid', 'waived']);
        } elseif ($statusFilter !== null) {
            $historyQuery->where('status', $statusFilter);
        }

        $history = $historyQuery
            ->with('plan')
            ->orderByDesc('period_start')
            ->orderByDesc('id')
            ->get();

        $allCycles = Subscription::where('tenant_id', $school->id)->get();
        $unpaidCycles = $allCycles
            ->whereNotIn('status', ['paid', 'waived'])
            ->sortBy([['period_start', 'asc'], ['id', 'asc']])
            ->values();

        // Oldest unpaid subscription (drives enforcement)
        $current = $unpaidCycles->first();
        $unpaidCount = $unpaidCycles->count();
        $totalUnpaidAmount = (float) $unpaidCycles->sum('amount_due');
        $overdueCycles = $unpaidCycles->whereIn('status', ['grace_warning', 'grace_readonly', 'suspended']);
        $overdueCount = $overdueCycles->count();
        $totalOverdueAmount = (float) $overdueCycles->sum('amount_due');

        $paidCycles = $allCycles->where('status', 'paid');
        $waivedCycles = $allCycles->where('status', 'waived');
        $totalPaidAmount = (float) $paidCycles->sum('amount_paid');
        $cycleCounts = [
            'all' => $allCycles->count(),
            'unpaid' => $unpaidCount,
            'paid' => $paidCycles->count(),
            'waived' => $waivedCycles->count(),
        ];

        return view('superadmin.subscriptions.show', compact(
            'school',
            'history',
            'current',
            'unpaidCount',
            'totalUnpaidAmount',
            'overdueCount',
            'totalOverdueAmount',
            'totalPaidAmount',
            'cycleCounts',
            'statusFilter'
        ));
    }

    public function markPaid(Request $request, Subscription $subscription)
    {
        $validated = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->subscriptionService->markAsPaid(
            $subscription,
            $validated['amount_paid'],
            $validated['payment_reference'] ?? null
        );

        if (! empty($validated['notes'])) {
            $subscription->update(['notes' => $validated['notes']]);
        }

        // Ensure a next billing cycle exists without creating duplicates
        $this->subscriptionService->renewSubscription(
            $subscription->tenant,
            $subscription
        );

        return redirect()
            ->route('superadmin.subscriptions.show', $subscription->tenant)
            ->with('success', "Payment of ₹{$validated['amount_paid']} recorded.");
    }

    public function waive(Request $request, Subscription $subscription)
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $this->subscriptionService->waiveSubscription(
            $subscription,
            $validated['notes']
        );

        // Ensure a next billing cycle exists without creating duplicates
        $this->subscriptionService->renewSubscription(
            $subscription->tenant,
            $subscription
        );

        return redirect()
            ->route('superadmin.subscriptions.show', $subscription->tenant)
            ->with('success', 'Subscription cycle waived.');
    }

    public function markAllPaid(Request $request, Tenant $school)
    {
        $validated = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $settledCount = $this->subscriptionService->markAllUnpaidAsPaid(
            $school,
            (float) $validated['amount_paid'],
            $validated['payment_reference'] ?? null,
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('superadmin.subscriptions.show', $school)
            ->with('success', "Payment of ₹{$validated['amount_paid']} recorded across {$settledCount} unpaid cycle(s).");
    }

    public function waiveAll(Request $request, Tenant $school)
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $waivedCount = $this->subscriptionService->waiveAllUnpaid(
            $school,
            $validated['notes']
        );

        return redirect()
            ->route('superadmin.subscriptions.show', $school)
            ->with('success', "Waived {$waivedCount} unpaid cycle(s).");
    }

    public function reactivate(Tenant $school)
    {
        $school->update([
            'subscription_status' => 'active',
            'is_active' => true,
        ]);

        // Update current subscription status
        $subscription = $school->activeSubscription()->first();
        if ($subscription) {
            $subscription->update([
                'status' => 'active',
                'days_overdue' => 0,
            ]);
        }

        return redirect()
            ->route('superadmin.subscriptions.show', $school)
            ->with('success', "\"{$school->school_name}\" reactivated successfully.");
    }

    public function runCheck()
    {
        Artisan::call('subscriptions:check');
        $output = Artisan::output();

        return redirect()
            ->route('superadmin.subscriptions.index')
            ->with('success', 'Subscription check completed successfully.')
            ->with('check_output', $output);
    }
}
