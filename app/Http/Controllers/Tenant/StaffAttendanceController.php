<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\LeaveApplication;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StaffAttendanceController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_mark_staff_attendance');

        $date = $request->date ?? today()->toDateString();
        $type = $request->staff_type ?? '';

        $staff = StaffProfile::where('status', 'active')
            ->when($type, fn ($q) => $q->where('staff_type', $type))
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

        return view('tenant.attendance.staff.index', compact(
            'staff',
            'existingAttendance',
            'approvedLeaves',
            'summary',
            'departments',
            'lastSavedRecord',
            'date',
            'type'
        ));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_mark_staff_attendance');

        $request->validate([
            'date' => ['required', 'date'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:present,absent,late,half_day,leave,holiday'],
            'attendance.*.in_time' => ['nullable', 'string', 'max:20'],
            'attendance.*.out_time' => ['nullable', 'string', 'max:20'],
            'attendance.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $markedBy = Auth::guard('tenant')->id();

        DB::beginTransaction();
        try {
            foreach ($request->attendance as $staffId => $data) {
                StaffAttendance::updateOrCreate(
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
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Staff attendance save error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['error' => 'An error occurred while saving staff attendance. Please try again.']);
        }

        return redirect()
            ->back()
            ->with('success', 'Staff attendance saved for '.count($request->attendance).' members.');
    }
}
