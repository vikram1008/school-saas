<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Services\PortalBannerService;
use App\Services\StaffAccessScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StaffDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::guard('tenant')->user();

        if (! $user) {
            return redirect()->route('tenant.staff.login');
        }

        if ($user->isSchoolAdmin()) {
            return redirect()->route('tenant.dashboard');
        }

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized.');
        }

        $school = tenant();

        // Ensure permissions exist (auto-seed with role defaults)
        $permissions = $user->resolvedPermissions();

        // Active academic year
        $activeAcademicYear = DB::connection('tenant')
            ->table('academic_years')
            ->where('is_active', true)
            ->first();

        // ── Teacher-specific stats ──────────────────────────────────
        $teacherStats = null;
        if ($user->isTeacher()) {
            $scope = app(StaffAccessScope::class);
            $activeYearId = $activeAcademicYear?->id;

            // Resolve staff_profile — all timetable/subject FKs use staff_profiles.id
            $staffProfile = DB::connection('tenant')
                ->table('staff_profiles')
                ->where('user_id', $user->id)
                ->first();

            $assignedClasses = $scope->accessibleClasses($user, $activeYearId);
            $assignedClassIds = $assignedClasses->pluck('id');
            $assignedSubjects = 0;
            $todayAttendanceMarked = 0;
            $upcomingExams = collect();
            $todayTimetable = collect();

            if ($staffProfile) {
                $assignedSubjects = DB::connection('tenant')
                    ->table('class_subjects')
                    ->where('teacher_id', $staffProfile->id)
                    ->where('is_active', true)
                    ->count();
            }

            // Today's class-wise attendance marked for teacher's class-teacher classes/sections
            if ((! $school || $school->hasModule('student_attendance')) && $user->hasAnyPermission('can_mark_student_attendance', 'can_view_attendance_reports')) {
                $attQuery = DB::connection('tenant')
                    ->table('student_attendance')
                    ->where('date', now()->toDateString())
                    ->where('attendance_type', 'class_wise');

                if (! $scope->hasSchoolWideAcademicAccess($user)) {
                    $ctScope = $scope->classTeacherScope($user, $activeYearId);
                    if ($ctScope['full_class_ids'] === [] && $ctScope['section_ids'] === []) {
                        $attQuery->whereRaw('0 = 1');
                    } else {
                        $attQuery->where(function ($sub) use ($ctScope): void {
                            if ($ctScope['full_class_ids'] !== []) {
                                $sub->whereIn('class_id', $ctScope['full_class_ids']);
                            }
                            if ($ctScope['section_ids'] !== []) {
                                $method = $ctScope['full_class_ids'] !== [] ? 'orWhereIn' : 'whereIn';
                                $sub->{$method}('section_id', $ctScope['section_ids']);
                            }
                        });
                    }
                }

                $todayAttendanceMarked = $attQuery->count();
            }

            // Upcoming exams in the next 7 days (using exams.start_date)
            if ($assignedClassIds->isNotEmpty() && (! $school || $school->hasModule('exams_results')) && $user->hasAnyPermission('can_view_exams', 'can_manage_exams', 'can_enter_marks', 'can_view_report_cards')) {
                $upcomingExams = DB::connection('tenant')
                    ->table('exam_subjects')
                    ->join('exams', 'exam_subjects.exam_id', '=', 'exams.id')
                    ->whereIn('exam_subjects.class_id', $assignedClassIds)
                    ->where('exams.start_date', '>=', now()->toDateString())
                    ->where('exams.start_date', '<=', now()->addDays(7)->toDateString())
                    ->whereNull('exams.deleted_at')
                    ->orderBy('exams.start_date')
                    ->limit(5)
                    ->select('exams.name as exam_name', 'exams.start_date', 'exam_subjects.subject_name')
                    ->get();
            }

            if ($staffProfile) {
                // My timetable for today (day_of_week: 1=Mon…6=Sat)
                if ((! $school || $school->hasModule('timetable')) && $user->hasAnyPermission('can_view_timetable', 'can_manage_timetable')) {
                    $todayDayOfWeek = now()->dayOfWeekIso;
                    $todayTimetable = DB::connection('tenant')
                        ->table('timetable_entries')
                        ->join(
                            'timetable_slots',
                            fn ($j) => $j
                                ->on('timetable_slots.class_id', '=', 'timetable_entries.class_id')
                                ->on('timetable_slots.period_number', '=', 'timetable_entries.period_number')
                        )
                        ->join('classes', 'timetable_entries.class_id', '=', 'classes.id')
                        ->where('timetable_entries.teacher_id', $staffProfile->id)
                        ->where('timetable_entries.day_of_week', $todayDayOfWeek)
                        ->where('timetable_slots.is_active', true)
                        ->orderBy('timetable_slots.period_number')
                        ->select(
                            'timetable_slots.start_time',
                            'timetable_slots.end_time',
                            'timetable_entries.subject_name',
                            'classes.name as class_name',
                        )
                        ->get();
                }
            }

            $teacherStats = compact(
                'assignedClasses',
                'assignedSubjects',
                'todayAttendanceMarked',
                'upcomingExams',
                'todayTimetable',
            );
        }

        // ── Fee / Accountant stats ──────────────────────────────────
        $accountantStats = null;
        if ($user->hasAnyPermission('can_view_fee_reports', 'can_collect_fees') && (! $school || $school->hasModule('fees'))) {
            $todayFeeCollection = DB::connection('tenant')
                ->table('fee_collections')
                ->where('collection_date', now()->toDateString())
                ->selectRaw('coalesce(sum(total_amount), 0) as total, count(*) as receipts')
                ->first();

            $monthlyFeeCollection = DB::connection('tenant')
                ->table('fee_collections')
                ->whereMonth('collection_date', now()->month)
                ->whereYear('collection_date', now()->year)
                ->selectRaw('coalesce(sum(total_amount), 0) as total, count(*) as receipts')
                ->first();

            $pendingDemands = DB::connection('tenant')
                ->table('fee_demands')
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->selectRaw('count(*) as count, coalesce(sum(balance), 0) as total')
                ->first();

            $recentCollections = DB::connection('tenant')
                ->table('fee_collections')
                ->join('student_profiles', 'fee_collections.student_profile_id', '=', 'student_profiles.id')
                ->orderByDesc('fee_collections.collection_date')
                ->orderByDesc('fee_collections.id')
                ->limit(10)
                ->select(
                    'fee_collections.id',
                    'student_profiles.first_name',
                    'student_profiles.last_name',
                    'fee_collections.total_amount',
                    'fee_collections.collection_date',
                    'fee_collections.payment_mode',
                )
                ->get()
                ->map(static function (object $collection): object {
                    $collection->student_name = trim(($collection->first_name ?? '').' '.($collection->last_name ?? ''));

                    return $collection;
                });

            $accountantStats = compact(
                'todayFeeCollection',
                'monthlyFeeCollection',
                'pendingDemands',
                'recentCollections',
            );
        }

        // ── Common stats ────────────────────────────────────────────
        $recentNotices = $user->hasAnyPermission('can_view_notices', 'can_post_notices') && (! $school || $school->hasModule('notices'))
            ? DB::connection('tenant')
                ->table('notices')
                ->where('is_published', true)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->where('visible_to', 'all')
                        ->orWhere('visible_to', 'staff');
                })
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                        ->orWhereDate('expires_at', '>=', now()->toDateString());
                })
                ->orderByDesc('published_at')
                ->limit(5)
                ->get(['id', 'title', 'visible_to', 'published_at'])
            : collect();

        $totalStudents = null;
        if ($user->hasAnyPermission('can_view_students', 'can_manage_students')) {
            $scope = app(StaffAccessScope::class);
            $totalStudents = $scope->hasSchoolWideStudentDirectoryAccess($user)
                ? DB::connection('tenant')
                    ->table('users')
                    ->where('role', 'student')
                    ->where('is_active', true)
                    ->count()
                : $scope->applyStudentScope(StudentProfile::where('status', 'active'), $user, forDirectory: true)->count();
        }

        // Staff's own attendance this month — staff_attendance uses staff_profile_id, not user_id
        $staffProfileForAttendance = (! $school || $school->hasModule('staff_attendance'))
            ? DB::connection('tenant')
                ->table('staff_profiles')
                ->where('user_id', $user->id)
                ->value('id')
            : null;

        $myAttendanceThisMonth = DB::connection('tenant')
            ->table('staff_attendance')
            ->when($staffProfileForAttendance, fn ($q) => $q->where('staff_profile_id', $staffProfileForAttendance))
            ->when(! $staffProfileForAttendance, fn ($q) => $q->whereRaw('0 = 1'))
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->selectRaw("
                count(*) as total,
                sum(case when status = 'present' then 1 else 0 end) as present,
                sum(case when status = 'absent' then 1 else 0 end) as absent,
                sum(case when status = 'late' then 1 else 0 end) as late
            ")
            ->first();

        $staffProfileModel = StaffProfile::where('user_id', $user->id)->first();
        $portalBanners = app(PortalBannerService::class)->getActiveBannersForStaff($user, $staffProfileModel);

        return view('tenant.staff.dashboard', compact(
            'user',
            'school',
            'permissions',
            'activeAcademicYear',
            'teacherStats',
            'accountantStats',
            'recentNotices',
            'totalStudents',
            'myAttendanceThisMonth',
            'portalBanners',
        ));
    }
}
