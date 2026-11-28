<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\FeeHead;
use App\Models\SchoolClass;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use Illuminate\Http\Request;

class FeeOverrideController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_fee_setup');

        $activeYear = AcademicYear::active();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $feeHeads = FeeHead::where('is_active', true)->orderBy('name')->get();
        $yearId = $request->get('academic_year_id', $activeYear?->id);
        $classes = SchoolClass::when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->orderBy('order')
            ->get();
        $classId = $request->get('class_id');
        $feeHeadId = $request->get('fee_head_id');
        $search = $request->get('search');

        $query = StudentFeeOverride::with(['student.class', 'student.section', 'feeHead'])
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($feeHeadId, fn ($q) => $q->where('fee_head_id', $feeHeadId))
            ->when($classId, function ($q) use ($classId) {
                $q->whereHas('student', fn ($s) => $s->where('class_id', $classId));
            })
            ->when($search, function ($q) use ($search) {
                $q->whereHas('student', function ($s) use ($search) {
                    $s->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%");
                });
            });

        $overrides = $query->latest()->paginate(20)->withQueryString();

        return view('tenant.fees.overrides.index', compact(
            'overrides',
            'activeYear',
            'academicYears',
            'feeHeads',
            'classes',
            'yearId',
            'classId',
            'feeHeadId',
            'search'
        ));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_fee_setup');

        $request->validate([
            'student_profile_id' => ['required', 'exists:student_profiles,id'],
            'fee_head_id' => ['required', 'exists:fee_heads,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        StudentFeeOverride::updateOrCreate(
            [
                'student_profile_id' => $request->student_profile_id,
                'fee_head_id' => $request->fee_head_id,
                'academic_year_id' => $request->academic_year_id,
            ],
            [
                'amount' => $request->amount,
                'reason' => $request->reason,
            ]
        );

        return redirect()
            ->route('tenant.fees.overrides.index')
            ->with('success', 'Student fee concession / override saved successfully.');
    }

    public function destroy(StudentFeeOverride $override)
    {
        $this->tenantUser()->authorizePermission('can_manage_fee_setup');

        $override->delete();

        return redirect()
            ->route('tenant.fees.overrides.index')
            ->with('success', 'Fee concession removed.');
    }

    public function searchStudents(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_fee_setup');

        $q = $request->get('q', '');
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $students = StudentProfile::where('status', 'active')
            ->where(function ($query) use ($q) {
                $query->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('admission_number', 'like', "%{$q}%");
            })
            ->with(['class', 'section'])
            ->limit(20)
            ->get()
            ->map(function ($s) {
                $classInfo = $s->class ? " ({$s->class->name}".($s->section ? "-{$s->section->name}" : '').')' : '';

                return [
                    'id' => $s->id,
                    'text' => "{$s->first_name} {$s->last_name} [{$s->admission_number}]{$classInfo}",
                ];
            });

        return response()->json($students);
    }
}
