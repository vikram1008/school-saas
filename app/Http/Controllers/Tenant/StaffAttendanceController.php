<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\LeaveApplication;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Services\ActivityLogger;
use App\Services\SchoolCalendarService;
use App\Services\StaffAccessScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StaffAttendanceController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_mark_staff_attendance');

        $scope = app(StaffAccessScope::class);
        $date = $request->date ?? today()->toDateString();
        $type = $request->staff_type ?? '';
        $lockReason = $scope->isAttendanceDateLockedFor($user, $date);

        $staff = StaffProfile::with('user')
            ->where('status', 'active')
            ->when($type, fn ($q) => $q->where('staff_type', $type))
            ->when(! $user->isSchoolAdmin(), function ($q) use ($user): void {
                // Non-admin staff cannot mark or overwrite their own or school admin attendance
                $q->where(function ($sub) use ($user): void {
                    $sub->whereNull('user_id')
                        ->orWhere('user_id', '!=', $user->id);
                })->whereDoesntHave('user', fn ($uq) => $uq->where('role', 'school_admin'));
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $staffIds = $staff->pluck('id');

        $existingAttendance = StaffAttendance::with('markedBy')
            ->whereDate('date', $date)
            ->whereIn('staff_profile_id', $staffIds)
            ->get()
            ->keyBy('staff_profile_id');

        $approvedLeaves = LeaveApplication::forStaff()
            ->with('leaveType')
            ->where('status', 'approved')
            ->whereIn('applicant_id', $staffIds)
            ->whereDate('from_date', '<=', $date)
            ->whereDate('to_date', '>=', $date)
            ->get()
            ->keyBy('applicant_id');

        $summary = [
            'present' => $existingAttendance->where('status', 'present')->count(),
            'absent' => $existingAttendance->where('status', 'absent')->count(),
            'late' => $existingAttendance->where('status', 'late')->count(),
            'half_day' => $existingAttendance->where('status', 'half_day')->count(),
            'leave' => $existingAttendance->where('status', 'leave')->count(),
            'holiday' => $existingAttendance->where('status', 'holiday')->count(),
            'marked' => $existingAttendance->count(),
            'total' => $staff->count(),
        ];

        $departments = $staff->pluck('department')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $lastSavedRecord = $existingAttendance->sortByDesc('updated_at')->first();

        $isSunday = false;
        try {
            $isSunday = Carbon::parse($date)->isSunday();
        } catch (\Throwable) {
            $isSunday = false;
        }

        $isHolidayDate = app(SchoolCalendarService::class)->isHoliday($date)
            || ($existingAttendance->isNotEmpty()
                && $existingAttendance->where('status', 'holiday')->count() === $existingAttendance->count());

        return view('tenant.attendance.staff.index', compact(
            'staff',
            'existingAttendance',
            'approvedLeaves',
            'summary',
            'departments',
            'lastSavedRecord',
            'date',
            'type',
            'lockReason',
            'isSunday',
            'isHolidayDate'
        ));
    }

    public function store(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_mark_staff_attendance');

        $request->validate([
            'date' => ['required', 'date'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:present,absent,late,half_day,leave,holiday'],
            'attendance.*.in_time' => ['nullable', 'string', 'max:20'],
            'attendance.*.out_time' => ['nullable', 'string', 'max:20'],
            'attendance.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $scope = app(StaffAccessScope::class);
        $lockReason = $scope->isAttendanceDateLockedFor($user, $request->date);
        if ($lockReason !== null) {
            abort(403, $lockReason);
        }

        $submittedIds = array_map('intval', array_keys($request->attendance));
        if (! $user->isSchoolAdmin()) {
            $hasProtectedTarget = StaffProfile::whereIn('id', $submittedIds)
                ->where(function ($q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->orWhereHas('user', fn ($uq) => $uq->where('role', 'school_admin'));
                })
                ->exists();

            if ($hasProtectedTarget) {
                abort(403, 'Staff cannot modify their own or school admin attendance records.');
            }
        }

        $isSunday = Carbon::parse($request->date)->isSunday();
        $isHolidayDate = app(SchoolCalendarService::class)->isHoliday($request->date)
            || (StaffAttendance::whereDate('date', $request->date)
                ->where('status', 'holiday')
                ->exists()
                && ! StaffAttendance::whereDate('date', $request->date)
                    ->whereIn('status', ['present', 'absent', 'late', 'half_day'])
                    ->exists());

        $hasNonHolidayEntries = collect($request->attendance)
            ->contains(fn (array $entry): bool => ($entry['status'] ?? 'present') !== 'holiday');

        if (($isSunday || $isHolidayDate) && $hasNonHolidayEntries && ! $request->boolean('confirm_holiday_attendance')) {
            $dayType = $isSunday ? 'a Sunday (weekly holiday)' : 'marked as a school holiday';
            throw ValidationException::withMessages([
                'date' => "Selected date ({$request->date}) is {$dayType}. Please confirm before submitting working attendance, or mark staff as Holiday.",
            ]);
        }

        $markedBy = $user->id;

        DB::beginTransaction();
        try {
            $updatedExisting = 0;
            foreach ($request->attendance as $staffId => $data) {
                $record = StaffAttendance::updateOrCreate(
                    [
                        'staff_profile_id' => $staffId,
                        'date' => $request->date,
                    ],
                    [
                        'status' => $data['status'] ?? 'present',
                        'in_time' => $data['in_time'] ?? null,
                        'out_time' => $data['out_time'] ?? null,
                        'remarks' => $data['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ]
                );
                if (! $record->wasRecentlyCreated && $record->wasChanged()) {
                    $updatedExisting++;
                }
            }
            DB::commit();

            ActivityLogger::log(
                action: 'staff_attendance_saved',
                description: "Saved staff attendance for {$request->date} (".count($request->attendance).' members)',
                properties: [
                    'date' => $request->date,
                    'staff_count' => count($request->attendance),
                    'updated_existing' => $updatedExisting,
                ]
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Staff attendance save error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['error' => 'An error occurred while saving staff attendance. Please try again.']);
        }

        return redirect()
            ->back()
            ->with('success', 'Staff attendance saved for '.count($request->attendance).' members.');
    }

    /**
     * Self-service monthly attendance view for the authenticated staff member.
     */
    public function myAttendance(Request $request)
    {
        $user = $this->tenantUser();
        if (! $user->isStaffOrAdmin()) {
            abort(403, 'Only staff members can access personal attendance logs.');
        }

        $month = max(1, min(12, (int) ($request->month ?? now()->month)));
        $year = max(2020, min(2100, (int) ($request->year ?? now()->year)));

        $staffProfile = StaffProfile::where('user_id', $user->id)->first();
        $records = $staffProfile
            ? StaffAttendance::with('markedBy')
                ->where('staff_profile_id', $staffProfile->id)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->orderByDesc('date')
                ->get()
            : collect();

        $present = $records->whereIn('status', ['present', 'late'])->count();
        $absent = $records->where('status', 'absent')->count();
        $late = $records->where('status', 'late')->count();
        $halfDay = $records->where('status', 'half_day')->count();
        $leave = $records->where('status', 'leave')->count();
        $holiday = $records->where('status', 'holiday')->count();
        $workingDays = max(0, $records->count() - $holiday);
        $percentage = $workingDays > 0
            ? round((($present + ($halfDay * 0.5)) / $workingDays) * 100, 1)
            : 0;

        $summary = compact('present', 'absent', 'late', 'halfDay', 'leave', 'holiday', 'workingDays', 'percentage');

        $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [
            $m => Carbon::create()->month($m)->format('F'),
        ]);

        return view('tenant.attendance.staff.my', compact(
            'staffProfile',
            'records',
            'summary',
            'month',
            'year',
            'months'
        ));
    }
}
