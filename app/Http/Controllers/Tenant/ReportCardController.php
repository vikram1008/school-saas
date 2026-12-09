<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\StudentProfile;
use App\Services\ResultService;
use App\Services\StaffAccessScope;
use Illuminate\Http\Request;

class ReportCardController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected ResultService $resultService) {}

    // Class result list
    public function classResults(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_view_report_cards');

        $scope = app(StaffAccessScope::class);
        $activeYear = AcademicYear::active();
        $exams = Exam::where('academic_year_id', $activeYear?->id)->latest()->get();
        $classes = $scope->accessibleClasses($user, $activeYear?->id, classTeacherOnly: true);

        $examId = $request->filled('exam_id') ? (int) $request->exam_id : null;
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $sectionId = $scope->resolveSectionIdForClass($classId, $request->section_id);

        if ($classId && ! $scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $activeYear?->id)) {
            abort(403, 'You can only view report cards for your assigned classes.');
        }

        $sections = $classId
            ? $scope->accessibleSections($user, $classId, $activeYear?->id, classTeacherOnly: true)
            : collect();

        $results = [];
        $exam = null;
        $subjects = collect();

        if ($examId && $classId) {
            $exam = Exam::findOrFail($examId);
            $results = $this->resultService->getClassResults($exam, $classId, $sectionId ?: null);

            $allowedSections = $sectionId === null
                ? $scope->allowedSectionIdsForClass($user, (int) $classId, $activeYear?->id, classTeacherOnly: true)
                : null;

            if ($allowedSections !== null) {
                $results = array_values(array_filter(
                    $results,
                    static fn (array $row): bool => in_array((int) ($row['student']->section_id ?? 0), $allowedSections, true)
                ));
            }

            $subjects = ExamSubject::where('exam_id', $examId)
                ->where('class_id', $classId)
                ->orderBy('sort_order')
                ->get();
        }

        return view('tenant.results.report-cards.class-results', compact(
            'exams', 'classes', 'sections',
            'results', 'exam', 'subjects',
            'examId', 'classId', 'sectionId'
        ));
    }

    // Individual printable report card
    public function print(Request $request, StudentProfile $student)
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_view_report_cards');

        if (! app(StaffAccessScope::class)->canAccessStudent($user, $student, forDirectory: false, classTeacherOnly: true)) {
            abort(403, 'You can only print report cards for students in your assigned classes.');
        }

        $exam = Exam::findOrFail($request->exam_id);
        $result = $this->resultService->getStudentResult($student, $exam);
        $student->load(['class', 'section', 'familyDetail']);

        return view('tenant.results.report-cards.print', compact(
            'student', 'exam', 'result'
        ));
    }
}
