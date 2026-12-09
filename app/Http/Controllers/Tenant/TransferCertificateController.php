<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\FeeDemand;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\StudentProfile;
use App\Models\TransferCertificate;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransferCertificateController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();

        $query = TransferCertificate::with(['studentProfile.class', 'academicYear'])
            ->when($request->academic_year_id, fn ($q, $y) => $q->where('academic_year_id', $y))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('tc_number', 'like', "%{$search}%")
                        ->orWhere('student_name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%");
                });
            });

        $certificates = $query->latest('issue_date')->paginate(15)->withQueryString();

        return view('tenant.students.tc.index', compact(
            'certificates',
            'academicYears',
            'activeYear'
        ));
    }

    public function create(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $classes = SchoolClass::when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('order')
            ->get();

        $student = null;
        $pendingFeeBalance = 0;
        $tcData = [
            'tc_number' => TransferCertificate::generateTcNumber($activeYear),
            'application_date' => now()->toDateString(),
            'issue_date' => now()->toDateString(),
            'nationality' => 'Indian',
            'general_conduct' => 'Good',
            'working_days_total' => 0,
            'working_days_present' => 0,
            'fee_paid_up_to_month' => now()->format('F Y'),
            'subjects_studied' => '',
        ];

        if ($request->filled('student_id')) {
            $student = StudentProfile::with(['class', 'section', 'familyDetail'])->find($request->student_id);

            if ($student) {
                // Calculate attendance
                $attendanceQuery = StudentAttendance::where('student_profile_id', $student->id);
                if ($activeYear) {
                    $attendanceQuery->whereBetween('date', [$activeYear->start_date, $activeYear->end_date]);
                }
                $workingDaysTotal = (clone $attendanceQuery)->count();
                $workingDaysPresent = (clone $attendanceQuery)->where('status', 'present')->count();

                $pendingFeeBalance = (float) FeeDemand::where('student_profile_id', $student->id)
                    ->whereIn('status', ['pending', 'partial', 'overdue'])
                    ->sum('balance');

                // Get class subjects
                $subjects = ClassSubject::where('class_id', $student->class_id)
                    ->where('is_active', true)
                    ->pluck('subject_name')
                    ->implode(', ');

                $tcData = array_merge($tcData, [
                    'student_profile_id' => $student->id,
                    'admission_number' => $student->admission_number,
                    'student_name' => $student->full_name,
                    'student_name_hi' => $student->full_name_hi,
                    'father_name' => $student->familyDetail?->father_name,
                    'mother_name' => $student->familyDetail?->mother_name,
                    'dob' => $student->date_of_birth?->toDateString(),
                    'nationality' => $student->nationality ?? 'Indian',
                    'caste_category' => $student->category ?? 'General',
                    'date_of_admission' => $student->admission_date?->toDateString(),
                    'class_left' => $student->class?->name ?? '',
                    'working_days_total' => $workingDaysTotal,
                    'working_days_present' => $workingDaysPresent,
                    'subjects_studied' => $subjects,
                ]);
            }
        }

        return view('tenant.students.tc.create', compact(
            'activeYear',
            'academicYears',
            'classes',
            'student',
            'pendingFeeBalance',
            'tcData'
        ));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $validated = $request->validate([
            'tc_number' => ['required', 'string', 'max:100', Rule::unique(TransferCertificate::class, 'tc_number')],
            'student_profile_id' => ['required', Rule::exists(StudentProfile::class, 'id')],
            'academic_year_id' => ['required', Rule::exists(AcademicYear::class, 'id')],
            'admission_number' => ['required', 'string', 'max:100'],
            'student_name' => ['required', 'string', 'max:255'],
            'student_name_hi' => ['nullable', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'dob' => ['nullable', 'date'],
            'dob_words' => ['nullable', 'string', 'max:255'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'caste_category' => ['nullable', 'string', 'max:100'],
            'date_of_admission' => ['nullable', 'date'],
            'class_admitted' => ['nullable', 'string', 'max:100'],
            'class_left' => ['required', 'string', 'max:100'],
            'exam_last_taken' => ['nullable', 'string', 'max:255'],
            'exam_result' => ['nullable', 'string', 'max:100'],
            'whether_failed' => ['nullable', 'string', 'max:100'],
            'subjects_studied' => ['nullable', 'string'],
            'promoted_to_class' => ['nullable', 'string', 'max:100'],
            'fee_paid_up_to_month' => ['nullable', 'string', 'max:100'],
            'concessions_details' => ['nullable', 'string', 'max:255'],
            'working_days_total' => ['nullable', 'integer', 'min:0'],
            'working_days_present' => ['nullable', 'integer', 'min:0'],
            'general_conduct' => ['required', 'string', 'max:100'],
            'application_date' => ['required', 'date'],
            'issue_date' => ['required', 'date'],
            'reason_for_leaving' => ['required', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'update_student_status' => ['nullable', 'boolean'],
        ]);

        $validated['issued_by'] = auth('tenant')->id();
        $validated['status'] = 'issued';

        $tc = DB::connection('tenant')->transaction(function () use ($validated, $request) {
            $createdTc = TransferCertificate::create($validated);

            if ($request->boolean('update_student_status')) {
                StudentProfile::where('id', $validated['student_profile_id'])
                    ->update(['status' => 'transferred']);
            }

            return $createdTc;
        });

        ActivityLogger::log(
            action: 'tc_issued',
            description: "Transfer Certificate {$tc->tc_number} issued to {$tc->student_name} ({$tc->admission_number})",
            subject: $tc,
            properties: [
                'tc_number' => $tc->tc_number,
                'student_name' => $tc->student_name,
                'admission_number' => $tc->admission_number,
                'class_left' => $tc->class_left,
                'student_status_updated' => $request->boolean('update_student_status'),
            ]
        );

        return redirect()
            ->route('tenant.students.tc.show', $tc)
            ->with('success', "Transfer Certificate {$tc->tc_number} generated successfully.");
    }

    public function show(TransferCertificate $tc)
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $tc->load(['studentProfile.class', 'studentProfile.section', 'academicYear', 'issuer']);

        return view('tenant.students.tc.show', compact('tc'));
    }

    public function print(TransferCertificate $tc)
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $tc->load(['studentProfile.class', 'studentProfile.section', 'academicYear', 'issuer']);
        $school = tenant();

        return view('tenant.students.tc.print', compact('tc', 'school'));
    }

    public function cancel(Request $request, TransferCertificate $tc)
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:255'],
        ]);

        $tc->update([
            'status' => 'cancelled',
            'cancelled_reason' => $request->cancelled_reason,
            'cancelled_at' => now(),
        ]);

        ActivityLogger::log(
            action: 'tc_cancelled',
            description: "Transfer Certificate {$tc->tc_number} for {$tc->student_name} was cancelled: {$request->cancelled_reason}",
            subject: $tc,
            properties: [
                'tc_number' => $tc->tc_number,
                'student_name' => $tc->student_name,
                'cancelled_reason' => $request->cancelled_reason,
            ]
        );

        return redirect()
            ->route('tenant.students.tc.show', $tc)
            ->with('success', "Transfer Certificate {$tc->tc_number} has been cancelled.");
    }

    /**
     * Search active students for Transfer Certificate issuance.
     */
    public function searchStudents(Request $request): JsonResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_transfer_certificates');

        $query = trim((string) $request->get('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $students = StudentProfile::where('status', 'active')
            ->where(function ($builder) use ($query): void {
                $builder->where('first_name', 'like', "%{$query}%")
                    ->orWhere('last_name', 'like', "%{$query}%")
                    ->orWhere('admission_number', 'like', "%{$query}%");
            })
            ->with(['class', 'section'])
            ->limit(20)
            ->get()
            ->map(function (StudentProfile $student): array {
                $classInfo = $student->class
                    ? " ({$student->class->name}".($student->section ? "-{$student->section->name}" : '').')'
                    : '';

                return [
                    'id' => $student->id,
                    'text' => "{$student->first_name} {$student->last_name} [{$student->admission_number}]{$classInfo}",
                ];
            });

        return response()->json($students);
    }
}
