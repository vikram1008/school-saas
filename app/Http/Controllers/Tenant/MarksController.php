<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\StudentMark;
use App\Models\StudentProfile;
use App\Services\ActivityLogger;
use App\Services\StaffAccessScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class MarksController extends Controller
{
    use TenantAuthorization;

    public function index(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_enter_marks');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $exams = Exam::where('academic_year_id', $activeYear?->id)
            ->latest()->get();

        $classes = $scope->accessibleClasses($user, $activeYear?->id);

        $examId = $request->filled('exam_id') ? (int) $request->exam_id : null;
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $scope->resolveSectionIdForClass($classId, $request->section_id);
        $subjectId = $request->filled('subject_id') ? (int) $request->subject_id : null;

        $selectedExam = $examId ? $exams->firstWhere('id', $examId) : null;
        if ($examId && ! $selectedExam) {
            $examId = null;
            $subjectId = null;
        }

        if ($selectedExam && ! $scope->hasSchoolWideAcademicAccess($user) && $classes->isNotEmpty()) {
            $markableClassIds = ExamSubject::where('exam_id', $selectedExam->id)
                ->whereIn('class_id', $classes->pluck('id'))
                ->get()
                ->filter(function (ExamSubject $subj) use ($scope, $user, $activeYear): bool {
                    return $scope->canEnterMarksFor(
                        $user,
                        (int) $subj->class_id,
                        $subj->section_id ? (int) $subj->section_id : null,
                        $subj->subject_name,
                        $activeYear?->id
                    );
                })
                ->pluck('class_id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->all();

            $classes = $classes
                ->filter(fn ($class): bool => in_array((int) $class->id, $markableClassIds, true))
                ->values();
        }

        if ($classId) {
            if (! $scope->canEnterMarksFor($user, $classId, null, null, $activeYear?->id)) {
                abort(403, 'You are not assigned to enter marks for this class.');
            }

            if ($sectionId && ! $scope->canEnterMarksFor($user, $classId, $sectionId, null, $activeYear?->id)) {
                abort(403, 'You are not assigned to enter marks for this class or section.');
            }
        } else {
            $sectionId = null;
            $subjectId = null;
        }

        if ($request->filled('section_id') && $sectionId === null) {
            $subjectId = null;
        }

        $sections = $classId
            ? $scope->accessibleSections($user, $classId, $activeYear?->id)
            : collect();

        $allExamSubjectsForClass = ($examId && $classId)
            ? ExamSubject::where('exam_id', $examId)
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(function ($q) use ($sectionId) {
                    $q->where('section_id', $sectionId)->orWhereNull('section_id');
                }))
                ->orderBy('sort_order')
                ->get()
            : collect();

        $examHasSubjectsForClass = $allExamSubjectsForClass->isNotEmpty();

        $subjects = $allExamSubjectsForClass
            ->filter(function (ExamSubject $subj) use ($scope, $user, $classId, $sectionId, $activeYear): bool {
                $effectiveSectionId = $sectionId ?: ($subj->section_id ? (int) $subj->section_id : null);

                return $scope->canEnterMarksFor($user, $classId, $effectiveSectionId, $subj->subject_name, $activeYear?->id);
            })
            ->values();

        if ($subjectId) {
            $requestedSubject = ExamSubject::find($subjectId);
            $matchesSelectedContext = $examId
                && $classId
                && $requestedSubject
                && (int) $requestedSubject->exam_id === $examId
                && (int) $requestedSubject->class_id === $classId
                && (! $sectionId || $requestedSubject->section_id === null || (int) $requestedSubject->section_id === $sectionId);

            if (! $matchesSelectedContext) {
                $subjectId = null;
            } elseif (! $subjects->contains('id', $subjectId)) {
                abort(403, 'You are not assigned to enter marks for this subject.');
            }
        }

        $subjectAllowedSections = [];
        if ($classId) {
            foreach ($subjects as $subj) {
                $allowed = $scope->allowedSectionIdsForMarks($user, $classId, $subj->subject_name, $activeYear?->id);
                $subjectAllowedSections[$subj->id] = $allowed === null ? 'all' : implode(',', $allowed);
            }
        }

        // If no exam subjects defined yet, suggest importing
        $classSubjectsAvailable = ($examId && $classId && $subjects->isEmpty())
            ? ClassSubject::where('class_id', $classId)
                ->where('is_active', true)->count()
            : 0;

        $isExamLocked = (bool) ($selectedExam?->is_published);

        $students = collect();
        $existingMarks = collect();
        $selectedSubject = $subjectId
            ? $subjects->firstWhere('id', $subjectId)
            : null;

        if ($examId && $classId && $selectedSubject) {
            $allowedSections = $scope->allowedSectionIdsForMarks(
                $user,
                $classId,
                $selectedSubject->subject_name,
                $activeYear?->id
            );

            $effectiveSectionId = $sectionId
                ?: ($selectedSubject->section_id ? (int) $selectedSubject->section_id : null);

            if ($effectiveSectionId && $allowedSections !== null && ! in_array($effectiveSectionId, $allowedSections, true)) {
                abort(403, 'You are not assigned to enter marks for this section.');
            }

            $students = StudentProfile::with('section')
                ->where('class_id', $classId)
                ->when($effectiveSectionId, fn ($q) => $q->where('section_id', $effectiveSectionId))
                ->when(! $effectiveSectionId && $allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
                ->where('status', 'active')
                ->orderBy('first_name')
                ->get();

            $existingMarks = StudentMark::where('exam_id', $examId)
                ->where('exam_subject_id', $subjectId)
                ->get()
                ->keyBy('student_profile_id');
        }

        return view('tenant.results.marks.index', compact(
            'exams', 'classes', 'sections', 'subjects',
            'students', 'existingMarks', 'selectedSubject', 'selectedExam', 'isExamLocked',
            'examId', 'classId', 'sectionId', 'subjectId', 'classSubjectsAvailable',
            'examHasSubjectsForClass', 'subjectAllowedSections'
        ));
    }

    public function store(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_enter_marks');

        $scope = app(StaffAccessScope::class);
        $subject = ExamSubject::with('exam')->findOrFail($request->exam_subject_id);

        if (! $scope->canEnterMarksFor($user, (int) $subject->class_id, $subject->section_id ? (int) $subject->section_id : null, $subject->subject_name, $subject->exam?->academic_year_id)) {
            abort(403, 'You are not assigned to enter marks for this class or subject.');
        }

        if ($subject->exam?->is_published) {
            return back()->withErrors(['error' => "Marks are locked because \"{$subject->exam->name}\" results are published. Unpublish the exam first."]);
        }

        $submittedIds = array_map('intval', array_keys((array) $request->marks));
        if ($submittedIds !== []) {
            $allowedSections = $scope->allowedSectionIdsForMarks(
                $user,
                (int) $subject->class_id,
                $subject->subject_name,
                $subject->exam?->academic_year_id
            );
            $validCount = StudentProfile::whereIn('id', $submittedIds)
                ->where('class_id', $subject->class_id)
                ->when($subject->section_id, fn ($q) => $q->where('section_id', $subject->section_id))
                ->when(! $subject->section_id && $allowedSections !== null, fn ($q) => $q->whereIn('section_id', $allowedSections))
                ->count();

            if ($validCount !== count($submittedIds)) {
                abort(403, 'Submitted marks contain students outside this subject class/section.');
            }
        }

        $request->validate([
            'exam_id' => ['required', Rule::exists(Exam::class, 'id')],
            'exam_subject_id' => ['required', Rule::exists(ExamSubject::class, 'id')],
            'marks' => ['required', 'array'],
            'marks.*.marks_obtained' => ['nullable', 'numeric', 'min:0', "max:{$subject->max_marks}"],
        ], [
            'marks.*.marks_obtained.max' => "Marks obtained cannot exceed maximum marks ({$subject->max_marks}).",
            'marks.*.marks_obtained.min' => 'Marks obtained cannot be negative.',
            'marks.*.marks_obtained.numeric' => 'Marks obtained must be a valid number.',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->marks as $studentId => $data) {
                $isAbsent = isset($data['is_absent']) && $data['is_absent'] == '1';
                $marks = $isAbsent ? 0 : min(
                    floatval($data['marks_obtained'] ?? 0),
                    $subject->max_marks
                );

                StudentMark::updateOrCreate(
                    [
                        'exam_id' => $request->exam_id,
                        'student_profile_id' => $studentId,
                        'exam_subject_id' => $request->exam_subject_id,
                    ],
                    [
                        'marks_obtained' => $marks,
                        'is_absent' => $isAbsent,
                        'remarks' => $data['remarks'] ?? null,
                    ]
                );
            }
            DB::commit();

            ActivityLogger::log(
                action: 'marks_entered',
                description: "Entered marks for {$subject->subject_name} in ".($subject->exam?->name ?? 'Exam').' ('.count($request->marks).' students)',
                subject: $subject,
                properties: [
                    'exam_id' => $request->exam_id,
                    'exam_name' => $subject->exam?->name,
                    'subject_id' => $subject->id,
                    'subject_name' => $subject->subject_name,
                    'max_marks' => $subject->max_marks,
                    'students_count' => count($request->marks),
                ]
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Marks save error: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['error' => 'An error occurred while saving marks. Please try again.']);
        }

        return redirect()->back()
            ->with('success', 'Marks saved for '.count($request->marks).' students.');
    }
}
