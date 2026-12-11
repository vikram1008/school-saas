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

        // Per-school student counts + revenue calculation
        $schools = Tenant::with('domains')->get();

        $totalStudents = 0;
        $currentMonthRev = 0;
        $schoolStats = [];

        foreach ($schools as $school) {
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
                ];
            }
        }

        // Build last 6 months revenue chart data from real subscriptions + current MRR
        $monthlyRevenueChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $monthStart = $monthDate->copy()->startOfMonth();
            $monthEnd = $monthDate->copy()->endOfMonth();

            if ($i === 0) {
                $revenue = $currentMonthRev;
            } else {
                $paidRevenue = (float) Subscription::where('status', 'paid')
                    ->whereBetween('paid_at', [$monthStart, $monthEnd])
                    ->sum('amount_paid');

                $billedRevenue = (float) Subscription::whereNotIn('status', ['paid', 'waived'])
                    ->whereBetween('period_start', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('amount_due');

                $revenue = round($paidRevenue + $billedRevenue, 2);
            }

            $monthlyRevenueChart[] = [
                'month' => $monthDate->format('M'),
                'revenue' => $revenue,
            ];
        }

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
            'newSchoolsThisMonth'
        ));
    }
}
