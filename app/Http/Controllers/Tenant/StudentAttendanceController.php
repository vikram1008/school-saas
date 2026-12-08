<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\AttendancePeriod;
use App\Models\LeaveApplication;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentAttendanceController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_mark_student_attendance');

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        $date = $request->date ?? today()->toDateString();
        $classId = $request->class_id;
        $sectionId = $request->section_id;
        $type = in_array($request->type, ['class_wise', 'subject_wise'], true)
            ? $request->type
            : 'class_wise';
        $periodId = $type === 'subject_wise' ? $request->period_id : null;

        $sections = $classId
            ? Section::where('class_id', $classId)->orderBy('order')->get()
            : collect();

        $periods = ($classId && $type === 'subject_wise')
            ? AttendancePeriod::where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(function ($q) use ($sectionId) {
                    $q->where('section_id', $sectionId)->orWhereNull('section_id');
                }))
                ->where('is_active', true)
                ->orderBy('period_number')
                ->get()
            : collect();

        $selectedPeriod = $periodId ? $periods->firstWhere('id', (int) $periodId) : null;
        $canLoadAttendance = $classId && ($type === 'class_wise' || $selectedPeriod !== null);

        $students = collect();
        $existingAttendance = collect();
        $approvedLeaves = collect();

        if ($canLoadAttendance) {
            $students = StudentProfile::with('section')
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->where('status', 'active')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();

            $studentIds = $students->pluck('id');

            $existingAttendance = StudentAttendance::with('markedBy')
                ->where('class_id', $classId)
                ->whereDate('date', $date)
                ->where('attendance_type', $type)
                ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
                ->when(! $periodId && $type === 'class_wise', fn ($q) => $q->whereNull('period_id'))
                ->whereIn('student_profile_id', $studentIds)
                ->get()
                ->keyBy('student_profile_id');

            $approvedLeaves = LeaveApplication::forStudents()
                ->with('leaveType')
                ->where('status', 'approved')
                ->whereIn('applicant_id', $studentIds)
                ->whereDate('from_date', '<=', $date)
                ->whereDate('to_date', '>=', $date)
                ->get()
                ->keyBy('applicant_id');
        }

        // Daily summary
        $dailySummary = $canLoadAttendance ? [
            'present' => $existingAttendance->where('status', 'present')->count(),
            'absent' => $existingAttendance->where('status', 'absent')->count(),
            'late' => $existingAttendance->where('status', 'late')->count(),
            'half_day' => $existingAttendance->where('status', 'half_day')->count(),
            'leave' => $existingAttendance->where('status', 'leave')->count(),
            'marked' => $existingAttendance->count(),
            'total' => $students->count(),
        ] : null;

        $lastSavedRecord = $existingAttendance->sortByDesc('updated_at')->first();
        $selectedClass = $classId ? $classes->firstWhere('id', (int) $classId) : null;
        $selectedSection = $sectionId ? $sections->firstWhere('id', (int) $sectionId) : null;

        return view('tenant.attendance.students.index', compact(
            'classes', 'sections', 'periods', 'students',
            'existingAttendance', 'approvedLeaves', 'dailySummary',
            'lastSavedRecord', 'selectedClass', 'selectedSection', 'selectedPeriod',
            'activeYear', 'date', 'classId', 'sectionId', 'type', 'periodId'
        ));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_mark_student_attendance');

        $request->validate([
            'date' => ['required', 'date'],
            'class_id' => ['required', 'exists:tenant.classes,id'],
            'academic_year_id' => ['required', 'exists:tenant.academic_years,id'],
            'attendance_type' => ['required', 'in:class_wise,subject_wise'],
            'period_id' => ['nullable', 'required_if:attendance_type,subject_wise', 'exists:tenant.attendance_periods,id'],
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:present,absent,late,half_day,leave'],
            'attendance.*.remarks' => ['nullable', 'string', 'max:255'],
            'attendance.*.subject_name' => ['nullable', 'string', 'max:255'],
        ]);

        $markedBy = Auth::guard('tenant')->id();
        $date = $request->date;
        $classId = $request->class_id;
        $sectionId = $request->section_id ?: null;
        $type = $request->attendance_type;
        $periodId = $type === 'subject_wise' ? ($request->period_id ?: null) : null;
        $periodSubjectName = $periodId
            ? AttendancePeriod::whereKey($periodId)->value('subject_name')
            : null;

        $studentSections = $sectionId
            ? []
            : StudentProfile::whereIn('id', array_keys($request->attendance))
                ->pluck('section_id', 'id')
                ->all();

        DB::beginTransaction();
        try {
            foreach ($request->attendance as $studentId => $data) {
                StudentAttendance::updateOrCreate(
                    [
                        'student_profile_id' => $studentId,
                        'date' => $date,
                        'attendance_type' => $type,
                        'period_id' => $periodId,
                    ],
                    [
                        'class_id' => $classId,
                        'section_id' => $sectionId ?? ($studentSections[$studentId] ?? null),
                        'academic_year_id' => $request->academic_year_id,
                        'status' => $data['status'] ?? 'present',
                        'subject_name' => $data['subject_name'] ?? $periodSubjectName,
                        'remarks' => $data['remarks'] ?? null,
                        'marked_by' => $markedBy,
                    ]
                );
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student attendance save error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['error' => 'An error occurred while saving student attendance. Please try again.']);
        }

        return redirect()
            ->back()
            ->with('success', 'Attendance saved for '.count($request->attendance).' students.');
    }
}
