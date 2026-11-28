<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentPromotionController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_promote_students');

        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $fromYearId = $request->get('from_year_id', AcademicYear::active()?->id);
        $classes = SchoolClass::with('sections')
            ->when($fromYearId, fn ($q) => $q->where('academic_year_id', $fromYearId))
            ->orderBy('order')
            ->get();
        $fromClassId = $request->get('from_class_id');
        $fromSectionId = $request->get('from_section_id');

        $students = collect();
        if ($fromYearId && $fromClassId) {
            $students = StudentProfile::where('academic_year_id', $fromYearId)
                ->where('class_id', $fromClassId)
                ->when($fromSectionId, fn ($q) => $q->where('section_id', $fromSectionId))
                ->where('status', 'active')
                ->with(['class', 'section'])
                ->orderBy('first_name')
                ->get();
        }

        return view('tenant.students.promotion.index', compact(
            'academicYears',
            'classes',
            'fromYearId',
            'fromClassId',
            'fromSectionId',
            'students'
        ));
    }

    public function promote(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_promote_students');

        $request->validate([
            'from_year_id' => ['required', 'exists:academic_years,id'],
            'to_year_id' => ['required', 'exists:academic_years,id', 'different:from_year_id'],
            'target_class_id' => ['nullable', 'exists:classes,id'],
            'target_section_id' => ['nullable', 'exists:sections,id'],
            'students' => ['required', 'array', 'min:1'],
            'students.*.id' => ['required', 'exists:student_profiles,id'],
            'students.*.action' => ['required', 'in:promote,repeat,graduate,leave'],
            'students.*.target_class_id' => ['nullable', 'exists:classes,id'],
            'students.*.target_section_id' => ['nullable', 'exists:sections,id'],
        ]);

        $toYearId = $request->to_year_id;
        $globalTargetClassId = $request->target_class_id;
        $globalTargetSectionId = $request->target_section_id;

        DB::beginTransaction();
        try {
            $promotedCount = 0;

            foreach ($request->students as $item) {
                if (empty($item['selected'])) {
                    continue;
                }

                $student = StudentProfile::find($item['id']);
                if (! $student) {
                    continue;
                }

                $action = $item['action'] ?? 'promote';

                if ($action === 'promote') {
                    $targetClassId = $item['target_class_id'] ?? $globalTargetClassId;
                    $targetSectionId = $item['target_section_id'] ?? $globalTargetSectionId;

                    $student->update([
                        'academic_year_id' => $toYearId,
                        'class_id' => $targetClassId ?: $student->class_id,
                        'section_id' => $targetSectionId ?: null,
                    ]);
                } elseif ($action === 'repeat') {
                    $student->update([
                        'academic_year_id' => $toYearId,
                    ]);
                } elseif ($action === 'graduate') {
                    $student->update([
                        'status' => 'graduated',
                    ]);
                } elseif ($action === 'leave') {
                    $student->update([
                        'status' => 'transferred',
                    ]);
                }

                $promotedCount++;
            }

            DB::commit();

            ActivityLogger::log(
                action: 'student_promoted',
                description: "Processed promotion workflow for {$promotedCount} students",
                subject: null,
                properties: [
                    'count' => $promotedCount,
                    'target_year_id' => $toYearId,
                    'target_class_id' => $globalTargetClassId,
                ]
            );

            return redirect()
                ->route('tenant.students.promotion')
                ->with('success', "Successfully processed promotion for {$promotedCount} students.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student promotion error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['error' => 'An error occurred while processing student promotion. Please try again.']);
        }
    }
}
