<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\ExamMarksExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Services\ActivityLogger;
use App\Services\StaffAccessScope;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExamController extends Controller
{
    use TenantAuthorization;

    public function index()
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_exams', 'can_manage_exams');

        $activeYear = AcademicYear::active();
        $exams = Exam::where('academic_year_id', $activeYear?->id)
            ->withCount('subjects')
            ->latest()
            ->get();

        return view('tenant.results.exams.index', compact('exams', 'activeYear'));
    }

    public function store(Request $request)
    {
        $this->tenantUser()->authorizePermission('can_manage_exams');

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'exam_type' => ['required', 'in:unit_test,half_yearly,annual,quarterly,pre_board,other'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
        ]);

        Exam::create($request->only([
            'academic_year_id', 'name', 'name_hi',
            'exam_type', 'start_date', 'end_date', 'description',
        ]) + ['is_published' => false]);

        return redirect()
            ->route('tenant.results.exams.index')
            ->with('success', "Exam \"{$request->name}\" created.");
    }

    public function update(Request $request, Exam $exam)
    {
        $this->tenantUser()->authorizePermission('can_manage_exams');

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'exam_type' => ['required'],
        ]);

        $exam->update($request->only([
            'name', 'name_hi', 'exam_type',
            'start_date', 'end_date',
            'description', 'is_published',
        ]));

        return redirect()
            ->route('tenant.results.exams.index')
            ->with('success', 'Exam updated.');
    }

    public function destroy(Exam $exam)
    {
        $this->tenantUser()->authorizePermission('can_manage_exams');

        $exam->delete();

        return redirect()
            ->route('tenant.results.exams.index')
            ->with('success', 'Exam deleted.');
    }

    public function togglePublish(Exam $exam)
    {
        $this->tenantUser()->authorizePermission('can_manage_exams');

        $exam->update(['is_published' => ! $exam->is_published]);

        $status = $exam->is_published ? 'published' : 'unpublished';

        ActivityLogger::log(
            action: $exam->is_published ? 'exam_published' : 'exam_unpublished',
            description: "Exam '{$exam->name}' results were {$status}",
            subject: $exam,
            properties: [
                'exam_id' => $exam->id,
                'exam_name' => $exam->name,
                'is_published' => $exam->is_published,
            ]
        );

        return redirect()
            ->back()
            ->with('success', "Exam \"{$exam->name}\" results are now {$status}.");
    }

    // Manage subjects for an exam
    public function subjects(Request $request, Exam $exam)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_exams', 'can_manage_exams');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $classes = $scope->accessibleClasses($user, $activeYear?->id);

        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $scope->resolveSectionIdForClass($classId, $request->section_id);

        if ($classId && ! $scope->canAccessClassSection($user, $classId, $sectionId, false, $activeYear?->id)) {
            abort(403, 'You can only view exam subjects for your assigned classes.');
        }

        $sections = $classId
            ? $scope->accessibleSections($user, $classId, $activeYear?->id)
            : collect();

        $allowedSections = ($classId && ! $sectionId)
            ? $scope->allowedSectionIdsForClass($user, $classId, $activeYear?->id)
            : null;

        // Existing exam subjects
        $subjects = ($classId)
            ? ExamSubject::where('exam_id', $exam->id)
                ->where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(function ($sub) use ($sectionId) {
                    $sub->where('section_id', $sectionId)->orWhereNull('section_id');
                }))
                ->when(! $sectionId && $allowedSections !== null, fn ($q) => $q->where(function ($sub) use ($allowedSections) {
                    $sub->whereIn('section_id', $allowedSections)->orWhereNull('section_id');
                }))
                ->orderBy('sort_order')
                ->get()
            : collect();

        // Class subjects not yet added to this exam
        $classSubjects = $classId
            ? ClassSubject::where('class_id', $classId)
                ->where('is_active', true)
                ->whereNotIn('subject_name', $subjects->pluck('subject_name'))
                ->orderBy('sort_order')
                ->get()
            : collect();

        return view('tenant.results.exams.subjects', compact(
            'exam',
            'classes',
            'sections',
            'subjects',
            'classSubjects',
            'classId',
            'sectionId'
        ));
    }

    public function storeSubject(Request $request, Exam $exam)
    {
        $this->tenantUser()->authorizePermission('can_manage_exams');

        // Bulk import from class subjects
        if ($request->boolean('import_all') && $request->class_id) {

            $classSubjects = ClassSubject::where('class_id', $request->class_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            if ($classSubjects->isEmpty()) {
                return redirect()
                    ->route('tenant.results.exams.subjects', [
                        'exam' => $exam,
                        'class_id' => $request->class_id,
                    ])
                    ->withErrors(['error' => 'No subjects found for this class. Add subjects to the class first.']);
            }

            $order = ExamSubject::where('exam_id', $exam->id)
                ->where('class_id', $request->class_id)
                ->max('sort_order') ?? 0;

            $imported = 0;
            foreach ($classSubjects as $cs) {
                $exists = ExamSubject::where('exam_id', $exam->id)
                    ->where('class_id', $request->class_id)
                    ->where('subject_name', $cs->subject_name)
                    ->exists();

                if (! $exists) {
                    ExamSubject::create([
                        'exam_id' => $exam->id,
                        'class_id' => $request->class_id,
                        'section_id' => $request->section_id ?: null,
                        'subject_name' => $cs->subject_name,
                        'subject_name_hi' => $cs->subject_name_hi,
                        'max_marks' => $request->default_max_marks ?? 100,
                        'pass_marks' => $request->default_pass_marks ?? 33,
                        'sort_order' => ++$order,
                    ]);
                    $imported++;
                }
            }

            return redirect()
                ->route('tenant.results.exams.subjects', [
                    'exam' => $exam,
                    'class_id' => $request->class_id,
                    'section_id' => $request->section_id,
                ])
                ->with('success', "{$imported} subjects imported successfully.");
        }

        // Single subject — from dropdown
        $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'subject_name' => ['required', 'string', 'max:100'],
            'max_marks' => ['required', 'integer', 'min:1'],
            'pass_marks' => ['required', 'integer', 'min:1'],
        ]);

        // Duplicate check
        $exists = ExamSubject::where('exam_id', $exam->id)
            ->where('class_id', $request->class_id)
            ->where('subject_name', $request->subject_name)
            ->exists();

        if ($exists) {
            return redirect()
                ->route('tenant.results.exams.subjects', [
                    'exam' => $exam,
                    'class_id' => $request->class_id,
                    'section_id' => $request->section_id,
                ])
                ->withErrors(['error' => "\"{$request->subject_name}\" is already added to this exam."]);
        }

        ExamSubject::create([
            'exam_id' => $exam->id,
            'class_id' => $request->class_id,
            'section_id' => $request->section_id ?: null,
            'subject_name' => $request->subject_name,
            'subject_name_hi' => $request->subject_name_hi,
            'max_marks' => $request->max_marks,
            'pass_marks' => $request->pass_marks,
            'sort_order' => ExamSubject::where('exam_id', $exam->id)
                ->where('class_id', $request->class_id)
                ->max('sort_order') + 1,
        ]);

        return redirect()
            ->route('tenant.results.exams.subjects', [
                'exam' => $exam,
                'class_id' => $request->class_id,
                'section_id' => $request->section_id,
            ])
            ->with('success', 'Subject added.');
    }

    public function destroySubject(Exam $exam, ExamSubject $subject)
    {
        $this->tenantUser()->authorizePermission('can_manage_exams');

        $classId = $subject->class_id;
        $sectionId = $subject->section_id;
        $subject->delete();

        return redirect()
            ->route('tenant.results.exams.subjects', [
                'exam' => $exam,
                'class_id' => $classId,
                'section_id' => $sectionId,
            ])
            ->with('success', 'Subject removed.');
    }

    public function exportMarks(Request $request, Exam $exam)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_exams', 'can_manage_exams', 'can_enter_marks', 'can_view_report_cards');

        $scope = app(StaffAccessScope::class);
        $allowedFullClassIds = null;
        $allowedSectionIds = null;
        $allowedSubjectSections = null;

        if (! $scope->hasSchoolWideAcademicAccess($user)) {
            if ($request->filled('class_id') && ! $scope->canAccessClassSection($user, (int) $request->class_id, null, false, $exam->academic_year_id)) {
                abort(403, 'You can only export marks for your assigned classes.');
            }
            if ($request->filled('subject_id')) {
                $requestedSubject = ExamSubject::where('exam_id', $exam->id)->find((int) $request->subject_id);
                if (! $requestedSubject || ! $scope->canEnterMarksFor(
                    $user,
                    (int) $requestedSubject->class_id,
                    $requestedSubject->section_id ? (int) $requestedSubject->section_id : null,
                    $requestedSubject->subject_name,
                    $exam->academic_year_id
                )) {
                    abort(403, 'You can only export marks for your assigned subjects.');
                }
            }

            $teachingScope = $scope->academicTeachingScope($user, $exam->academic_year_id);
            $allowedFullClassIds = $teachingScope['full_class_ids'];
            $allowedSectionIds = $teachingScope['section_ids'];
            $allowedSubjectSections = [];

            $examSubjects = ExamSubject::where('exam_id', $exam->id)
                ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
                ->when($request->filled('subject_id'), fn ($q) => $q->where('id', $request->subject_id))
                ->get();

            foreach ($examSubjects as $examSubj) {
                $subjClassId = (int) $examSubj->class_id;
                $subjSectionId = $examSubj->section_id ? (int) $examSubj->section_id : null;

                if (! $scope->canEnterMarksFor($user, $subjClassId, $subjSectionId, $examSubj->subject_name, $exam->academic_year_id)) {
                    continue;
                }

                $allowedSections = $scope->allowedSectionIdsForMarks($user, $subjClassId, $examSubj->subject_name, $exam->academic_year_id);
                if ($subjSectionId !== null) {
                    if ($allowedSections !== null && ! in_array($subjSectionId, $allowedSections, true)) {
                        continue;
                    }
                    $allowedSections = [$subjSectionId];
                }

                $allowedSubjectSections[(int) $examSubj->id] = $allowedSections;
            }
        }

        $filename = 'marks_'.str_replace(' ', '_', strtolower($exam->name)).'_'.now()->format('Ymd').'.xlsx';

        return Excel::download(
            new ExamMarksExport(
                $exam->id,
                $request->class_id,
                $request->subject_id,
                $allowedFullClassIds,
                $allowedSectionIds,
                $allowedSubjectSections,
            ),
            $filename
        );
    }
}
