<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\StaffProfile;
use App\Services\SubjectAllocationService;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    // ── Master Subject List ──────────────────────────────────────────

    public function index()
    {
        // Group class_subjects by subject_name to get unique subjects
        $subjects = ClassSubject::with(['class', 'teacher'])
            ->orderBy('subject_name')
            ->get()
            ->groupBy('subject_name');

        // Unique subject names with their Hindi names
        $uniqueSubjects = ClassSubject::select('subject_name', 'subject_name_hi')
            ->groupBy('subject_name', 'subject_name_hi')
            ->orderBy('subject_name')
            ->get();

        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::with('subjects')
                ->where('academic_year_id', $activeYear->id)
                ->orderBy('order')
                ->get()
            : collect();

        return view('tenant.subjects.index', compact(
            'subjects', 'uniqueSubjects', 'classes', 'activeYear'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject_name' => ['required', 'string', 'max:100'],
        ]);

        // Add this subject to selected classes
        $classIds = $request->class_ids ?? [];

        if (empty($classIds)) {
            return back()->withErrors(['class_ids' => 'Select at least one class.'])
                ->withInput();
        }

        foreach ($classIds as $classId) {
            ClassSubject::firstOrCreate(
                [
                    'class_id' => $classId,
                    'subject_name' => $request->subject_name,
                ],
                [
                    'subject_name_hi' => $request->subject_name_hi,
                    'periods_per_week' => $request->periods_per_week ?? 5,
                    'sort_order' => ClassSubject::where('class_id', $classId)
                        ->max('sort_order') + 1,
                    'is_active' => true,
                ]
            );
        }

        return redirect()
            ->route('tenant.subjects.index')
            ->with('success', "\"{$request->subject_name}\" added to ".count($classIds).' class(es).');
    }

    public function update(Request $request, ClassSubject $subject)
    {
        $request->validate([
            'subject_name' => ['required', 'string', 'max:100'],
        ]);

        $oldName = $subject->subject_name;
        $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;
        $allocations = app(SubjectAllocationService::class);

        if ($sectionId !== null && $request->exists('teacher_id')) {
            $overrideTeacherId = $request->filled('teacher_id') ? (int) $request->teacher_id : null;
            $allocations->syncFromClassSubject($subject, $sectionId, $overrideTeacherId);

            return redirect()
                ->back()
                ->with('success', 'Section subject teacher updated.');
        }

        $payload = [
            'subject_name' => $request->subject_name,
            'subject_name_hi' => $request->subject_name_hi,
            'periods_per_week' => $request->periods_per_week ?? $subject->periods_per_week,
            'is_active' => $request->boolean('is_active'),
        ];
        if ($request->exists('teacher_id')) {
            $payload['teacher_id'] = $request->filled('teacher_id') ? (int) $request->teacher_id : null;
        }

        $subject->update($payload);

        if (mb_strtolower(trim($oldName)) !== mb_strtolower(trim($subject->subject_name)) || $subject->wasChanged('subject_name_hi')) {
            $allocations->renameSubject((int) $subject->class_id, $oldName, $subject->subject_name, $subject->subject_name_hi);
        }

        if ($request->exists('teacher_id')) {
            $allocations->syncFromClassSubject($subject);
        }

        return redirect()
            ->back()
            ->with('success', 'Subject updated.');
    }

    public function destroy(ClassSubject $subject)
    {
        app(SubjectAllocationService::class)->removeSubjectAllocations((int) $subject->class_id, $subject->subject_name);
        $subject->delete();

        return redirect()
            ->route('tenant.subjects.index')
            ->with('success', 'Subject removed from class.');
    }

    // ── Assign Subject to Class ──────────────────────────────────────

    public function assign(Request $request)
    {
        $activeYear = AcademicYear::active();
        $classes = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)
                ->orderBy('order')->get()
            : collect();

        $classId = $request->class_id;
        $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;

        $sections = $classId
            ? Section::where('class_id', $classId)->orderBy('order')->get()
            : collect();

        // Already assigned subjects for this class
        $assignedSubjects = $classId
            ? ClassSubject::with('teacher')
                ->where('class_id', $classId)
                ->orderBy('sort_order')
                ->get()
            : collect();

        $sectionTeacherIds = [];
        if ($classId && $sectionId) {
            $overrides = SectionSubjectTeacher::where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->get();
            if ($overrides->isNotEmpty()) {
                $staffByUserId = StaffProfile::whereIn('user_id', $overrides->pluck('user_id')->filter())
                    ->pluck('id', 'user_id');
                foreach ($overrides as $ov) {
                    $sectionTeacherIds[mb_strtolower(trim($ov->subject_name))] = $staffByUserId->get($ov->user_id);
                }
            }
        }

        // Available subject names (from all existing subjects in the system)
        $availableSubjects = ClassSubject::select('subject_name', 'subject_name_hi')
            ->groupBy('subject_name', 'subject_name_hi')
            ->orderBy('subject_name')
            ->get();

        $teachers = StaffProfile::where('staff_type', 'teaching')
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        return view('tenant.subjects.assign', compact(
            'classes', 'sections', 'classId', 'sectionId',
            'assignedSubjects', 'sectionTeacherIds', 'availableSubjects', 'teachers', 'activeYear'
        ));
    }

    public function saveAssign(Request $request)
    {
        $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'subject_name' => ['required', 'string', 'max:100'],
        ]);

        $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;
        $teacherId = $request->filled('teacher_id') ? (int) $request->teacher_id : null;
        $allocations = app(SubjectAllocationService::class);

        if ($sectionId !== null) {
            $subject = ClassSubject::firstOrCreate(
                [
                    'class_id' => $request->class_id,
                    'subject_name' => $request->subject_name,
                ],
                [
                    'subject_name_hi' => $request->subject_name_hi,
                    'teacher_id' => null,
                    'periods_per_week' => $request->periods_per_week ?? 5,
                    'sort_order' => ClassSubject::where('class_id', $request->class_id)
                        ->max('sort_order') + 1,
                    'is_active' => true,
                ]
            );
            $allocations->syncFromClassSubject($subject, $sectionId, $teacherId);
        } else {
            $subject = ClassSubject::updateOrCreate(
                [
                    'class_id' => $request->class_id,
                    'subject_name' => $request->subject_name,
                ],
                [
                    'subject_name_hi' => $request->subject_name_hi,
                    'teacher_id' => $teacherId,
                    'periods_per_week' => $request->periods_per_week ?? 5,
                    'sort_order' => ClassSubject::where('class_id', $request->class_id)
                        ->max('sort_order') + 1,
                    'is_active' => true,
                ]
            );
            $allocations->syncFromClassSubject($subject);
        }

        return redirect()
            ->route('tenant.subjects.assign', [
                'class_id' => $request->class_id,
                'section_id' => $request->section_id,
            ])
            ->with('success', "\"{$request->subject_name}\" assigned successfully.");
    }

    public function removeAssign(ClassSubject $subject)
    {
        $classId = $subject->class_id;
        app(SubjectAllocationService::class)->removeSubjectAllocations((int) $classId, $subject->subject_name);
        $subject->delete();

        return redirect()
            ->route('tenant.subjects.assign', ['class_id' => $classId])
            ->with('success', 'Subject removed.');
    }
}
