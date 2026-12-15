<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SaasSettings;
use App\Models\TenantUser;
use App\Support\ModuleRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::guard('tenant')->user();

        if ($user?->isStudent()) {
            return redirect()->route('tenant.student.dashboard');
        }

        if ($user?->isParent()) {
            return redirect()->route('tenant.parent-portal.dashboard');
        }

        if ($user?->isStaff()) {
            return redirect()->route('tenant.staff.dashboard');
        }

        if ($user && ! $user->isSchoolAdmin()) {
            abort(403, 'Unauthorized access to school management dashboard.');
        }

        $school = tenant();
        $school?->loadMissing('plan');
        $currentPlan = $school?->plan;
        $nextUpgradePlan = $currentPlan
            ? Plan::activeOrdered()->where('display_order', '>', $currentPlan->display_order)->first()
            : Plan::activeOrdered()->first();
        $supportEmail = (string) SaasSettings::get('support_email', 'support@saas.com');
        $enabledModuleCount = $school ? count($school->enabledModuleKeys()) : count(ModuleRegistry::keys());
        $totalModuleCount = count(ModuleRegistry::keys());

        // Consolidated live user stats from tenant DB in a single query
        $sub30Days = now()->subDays(30);
        $staffRolesSql = "'".implode("', '", TenantUser::STAFF_ROLES)."'";
        $allStaffRolesSql = "'".implode("', '", array_merge(TenantUser::STAFF_ROLES, ['school_admin']))."'";
        $userStats = DB::connection('tenant')
            ->table('users')
            ->selectRaw("
                count(case when role = 'student' then 1 end) as total_students,
                count(case when role = 'student' and is_active = 1 then 1 end) as active_students,
                count(case when role in ({$allStaffRolesSql}) then 1 end) as total_staff,
                count(case when role in ({$allStaffRolesSql}) and is_active = 1 then 1 end) as active_staff,
                count(case when role = 'parent' then 1 end) as total_parents,
                count(case when role = 'parent' and is_active = 1 then 1 end) as active_parents,
                count(case when role = 'student' and created_at >= ? then 1 end) as recent_students,
                count(case when role in ({$staffRolesSql}) and created_at >= ? then 1 end) as recent_staff
            ", [$sub30Days, $sub30Days])
            ->first();

        $totalStudents = (int) ($userStats->total_students ?? 0);
        $activeStudents = (int) ($userStats->active_students ?? 0);
        $totalStaff = (int) ($userStats->total_staff ?? 0);
        $activeStaff = (int) ($userStats->active_staff ?? 0);
        $totalParents = (int) ($userStats->total_parents ?? 0);
        $activeParents = (int) ($userStats->active_parents ?? 0);
        $recentStudents = (int) ($userStats->recent_students ?? 0);
        $recentStaff = (int) ($userStats->recent_staff ?? 0);

        // Monthly billing estimate based on per-student rate
        $monthlyBill = $activeStudents * (float) ($school?->per_student_rate ?? 0);

        // Gender breakdown from student_profiles
        $genderStats = DB::connection('tenant')
            ->table('student_profiles')
            ->selectRaw('gender, count(*) as total')
            ->whereNotNull('gender')
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();

        // Subscription info from central DB — prioritize oldest unpaid cycle so overdue
        // schools do not show "good standing", falling back to latest cycle when settled.
        $subscription = $school?->activeSubscription()?->first()
            ?? $school?->latestSubscription()?->first();
        $unpaidCyclesCount = $school ? $school->unpaidSubscriptions()->count() : 0;
        $totalUnpaidAmount = $school ? (float) $school->unpaidSubscriptions()->sum('amount_due') : 0.0;

        // ── Additional dashboard data ──────────────────────────────

        // Total classes
        $totalClasses = DB::connection('tenant')
            ->table('classes')
            ->count();

        // Total subjects
        $totalSubjects = DB::connection('tenant')
            ->table('class_subjects')
            ->count();

        // Active academic year
        $activeAcademicYear = DB::connection('tenant')
            ->table('academic_years')
            ->where('is_active', true)
            ->first();

        // Today's student attendance summary
        $todayStudentAttendance = $school?->hasModule('student_attendance') ?? true
            ? DB::connection('tenant')
                ->table('student_attendance')
                ->where('date', now()->toDateString())
                ->selectRaw("
                    count(*) as total_marked,
                    sum(case when status = 'present' then 1 else 0 end) as present,
                    sum(case when status = 'absent' then 1 else 0 end) as absent,
                    sum(case when status = 'late' then 1 else 0 end) as late
                ")
                ->first()
            : (object) ['total_marked' => 0, 'present' => 0, 'absent' => 0, 'late' => 0];

        // Today's staff attendance summary
        $todayStaffAttendance = $school?->hasModule('staff_attendance') ?? true
            ? DB::connection('tenant')
                ->table('staff_attendance')
                ->where('date', now()->toDateString())
                ->selectRaw("
                    count(*) as total_marked,
                    sum(case when status = 'present' then 1 else 0 end) as present,
                    sum(case when status = 'absent' then 1 else 0 end) as absent,
                    sum(case when status = 'late' then 1 else 0 end) as late
                ")
                ->first()
            : (object) ['total_marked' => 0, 'present' => 0, 'absent' => 0, 'late' => 0];

        // Fee collection — this month
        $monthlyFeeCollection = $school?->hasModule('fees') ?? true
            ? DB::connection('tenant')
                ->table('fee_collections')
                ->whereMonth('collection_date', now()->month)
                ->whereYear('collection_date', now()->year)
                ->selectRaw('coalesce(sum(total_amount), 0) as total, count(*) as receipts')
                ->first()
            : (object) ['total' => 0, 'receipts' => 0];

        // Recent notices (latest 5)
        $recentNotices = $school?->hasModule('notices') ?? true
            ? DB::connection('tenant')
                ->table('notices')
                ->where('is_published', true)
                ->whereNull('deleted_at')
                ->orderByDesc('published_at')
                ->limit(5)
                ->get(['id', 'title', 'visible_to', 'published_at'])
            : collect();

        return view('tenant.dashboard', compact(
            'user',
            'school',
            'currentPlan',
            'nextUpgradePlan',
            'supportEmail',
            'enabledModuleCount',
            'totalModuleCount',
            'totalStudents',
            'activeStudents',
            'totalStaff',
            'activeStaff',
            'totalParents',
            'activeParents',
            'monthlyBill',
            'recentStudents',
            'recentStaff',
            'genderStats',
            'subscription',
            'unpaidCyclesCount',
            'totalUnpaidAmount',
            'totalClasses',
            'totalSubjects',
            'activeAcademicYear',
            'todayStudentAttendance',
            'todayStaffAttendance',
            'monthlyFeeCollection',
            'recentNotices',
        ));
    }
}
