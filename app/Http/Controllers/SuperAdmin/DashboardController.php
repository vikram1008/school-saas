<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Central DB stats
        $totalSchools = Tenant::count();
        $activeSchools = Tenant::where('is_active', true)->count();
        $inactiveSchools = Tenant::where('is_active', false)->count();

        // Recent schools
        $recentSchools = Tenant::with('domains')
            ->latest()
            ->take(5)
            ->get();

        // Per-school unpaid subscription summary (single central query)
        $unpaidByTenant = Subscription::whereNotIn('status', ['paid', 'waived'])
            ->get()
            ->groupBy('tenant_id');

        // Per-school student counts + revenue calculation
        $schools = Tenant::with('domains')->get();

        $totalStudents = 0;
        $currentMonthRev = 0;
        $schoolStats = [];

        foreach ($schools as $school) {
            $schoolUnpaid = $unpaidByTenant->get($school->id, collect());
            $unpaidAmount = (float) $schoolUnpaid->sum('amount_due');
            $unpaidCount = $schoolUnpaid->count();

            try {
                tenancy()->initialize($school);
                $studentCount = DB::connection('tenant')
                    ->table('users')
                    ->where('role', 'student')
                    ->where('is_active', true)
                    ->count();
                tenancy()->end();

                $totalStudents += $studentCount;
                $monthlyBill = $school->is_active ? $studentCount * $school->per_student_rate : 0;
                $currentMonthRev += $monthlyBill;

                $schoolStats[] = [
                    'name' => $school->school_name,
                    'students' => $studentCount,
                    'monthly_bill' => $monthlyBill,
                    'rate' => $school->per_student_rate,
                    'is_active' => $school->is_active,
                    'domain' => $school->domains->first()?->domain,
                    'id' => $school->id,
                    'has_logo' => $school->hasLogo(),
                    'logo_url' => $school->logo_url,
                    'billing_cycle' => $school->billing_cycle,
                    'subscription_status' => $school->subscription_status,
                    'email' => $school->email,
                    'location' => collect([$school->city, $school->state])->filter()->implode(', '),
                    'provisioned_at' => $school->provisioned_at?->format('d M Y'),
                    'unpaid_amount' => $unpaidAmount,
                    'unpaid_count' => $unpaidCount,
                ];
            } catch (\Exception $e) {
                tenancy()->end();
                $schoolStats[] = [
                    'name' => $school->school_name,
                    'students' => 0,
                    'monthly_bill' => 0,
                    'rate' => $school->per_student_rate,
                    'is_active' => $school->is_active,
                    'domain' => $school->domains->first()?->domain,
                    'id' => $school->id,
                    'has_logo' => $school->hasLogo(),
                    'logo_url' => $school->logo_url,
                    'billing_cycle' => $school->billing_cycle,
                    'subscription_status' => $school->subscription_status,
                    'email' => $school->email,
                    'location' => collect([$school->city, $school->state])->filter()->implode(', '),
                    'provisioned_at' => $school->provisioned_at?->format('d M Y'),
                    'unpaid_amount' => $unpaidAmount,
                    'unpaid_count' => $unpaidCount,
                ];
            }
        }

        // Build last 6 months revenue chart data (collected vs pending/MRR)
        $monthlyRevenueChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $monthStart = $monthDate->copy()->startOfMonth();
            $monthEnd = $monthDate->copy()->endOfMonth();

            $paidRevenue = (float) Subscription::where('status', 'paid')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount_paid');

            if ($i === 0) {
                $pendingRevenue = max(0.0, round($currentMonthRev - $paidRevenue, 2));
                $revenue = round(max($currentMonthRev, $paidRevenue), 2);
            } else {
                $pendingRevenue = (float) Subscription::whereNotIn('status', ['paid', 'waived'])
                    ->whereBetween('period_start', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('amount_due');
                $revenue = round($paidRevenue + $pendingRevenue, 2);
            }

            $monthlyRevenueChart[] = [
                'month' => $monthDate->format('M'),
                'collected' => round($paidRevenue, 2),
                'pending' => round($pendingRevenue, 2),
                'revenue' => $revenue,
            ];
        }

        $sixMonthTotal = round(array_sum(array_column($monthlyRevenueChart, 'revenue')), 2);
        $sixMonthAvg = round($sixMonthTotal / max(1, count($monthlyRevenueChart)), 2);
        $peakMonth = collect($monthlyRevenueChart)->sortByDesc('revenue')->first();
        $prevMonthRev = $monthlyRevenueChart[count($monthlyRevenueChart) - 2]['revenue'] ?? 0.0;
        $momGrowthPct = $prevMonthRev > 0
            ? round((($currentMonthRev - $prevMonthRev) / $prevMonthRev) * 100, 1)
            : null;

        $overdueRevenue = (float) $unpaidByTenant
            ->flatten(1)
            ->whereIn('status', ['grace_warning', 'grace_readonly', 'suspended'])
            ->sum('amount_due');

        $subscriptionHealth = [
            'active' => $schools->where('subscription_status', 'active')->count(),
            'grace_warning' => $schools->where('subscription_status', 'grace_warning')->count(),
            'grace_readonly' => $schools->where('subscription_status', 'grace_readonly')->count(),
            'suspended' => $schools->where('subscription_status', 'suspended')->count(),
        ];

        // Schools added this month
        $newSchoolsThisMonth = Tenant::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        return view('superadmin.dashboard', compact(
            'totalSchools',
            'activeSchools',
            'inactiveSchools',
            'totalStudents',
            'currentMonthRev',
            'recentSchools',
            'schoolStats',
            'monthlyRevenueChart',
            'sixMonthTotal',
            'sixMonthAvg',
            'peakMonth',
            'momGrowthPct',
            'overdueRevenue',
            'subscriptionHealth',
            'newSchoolsThisMonth'
        ));
    }
}
