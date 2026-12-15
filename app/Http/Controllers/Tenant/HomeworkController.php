<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\Homework;
use App\Models\HomeworkAttachment;
use App\Models\HomeworkSubmission;
use App\Models\Section;
use App\Services\ActivityLogger;
use App\Services\HomeworkService;
use App\Services\StaffAccessScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HomeworkController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected HomeworkService $homeworkService,
        protected StaffAccessScope $scope
    ) {}

    public function index(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_homework', 'can_manage_homework');

        $activeYear = AcademicYear::active();
        $canManage = $user->hasPermission('can_manage_homework');
        $classes = $this->homeworkService->accessibleClasses($user, $activeYear?->id);

        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($classId && ! $classes->contains('id', $classId)) {
            $classId = null;
        }

        $sectionId = $this->scope->resolveSectionIdForClass($classId, $request->input('section_id'));
        if ($classId && $sectionId && ! $this->scope->canAccessClassSection($user, $classId, $sectionId, academicYearId: $activeYear?->id)) {
            $sectionId = null;
        }

        $sections = $classId
            ? $this->homeworkService->accessibleSections($user, $classId, $activeYear?->id)
            : collect();

        $subjects = $classId
            ? $this->homeworkService->availableSubjectsForUser($user, $classId, $sectionId, $activeYear?->id)
            : collect();

        $viewMode = $request->input('view', 'all');
        if (! in_array($viewMode, ['all', 'daily', 'weekly'], true)) {
            $viewMode = 'all';
        }
        $referenceDate = $this->homeworkService->parseDateOrToday($request->input('date'));

        $query = Homework::query()
            ->when($activeYear, fn (Builder $q) => $q->where(function (Builder $sub) use ($activeYear): void {
                $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id');
            }))
            ->with(['class', 'section', 'creator', 'attachments'])
            ->withCount([
                'attachments',
                'submissions as submitted_count' => fn (Builder $q) => $q->whereIn('status', [
                    HomeworkSubmission::STATUS_SUBMITTED,
                    HomeworkSubmission::STATUS_CHECKED,
                ]),
                'submissions as checked_count' => fn (Builder $q) => $q->where('status', HomeworkSubmission::STATUS_CHECKED),
            ]);

        $this->homeworkService->applyStaffScope($query, $user, $activeYear?->id);

        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($sectionId) {
            $query->where(function (Builder $sub) use ($sectionId): void {
                $sub->where('section_id', $sectionId)->orWhereNull('section_id');
            });
        }

        if ($request->filled('type') && in_array($request->input('type'), [Homework::TYPE_HOMEWORK, Homework::TYPE_CLASSWORK], true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('subject')) {
            $subjectFilter = mb_strtolower(trim((string) $request->input('subject')));
            $query->whereRaw('LOWER(TRIM(subject_name)) = ?', [$subjectFilter]);
        }

        if ($viewMode === 'daily') {
            $query->whereDate('work_date', $referenceDate->toDateString());
        } elseif ($viewMode === 'weekly') {
            $query->whereBetween('work_date', [
                $referenceDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                $referenceDate->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
            ]);
        } else {
            if ($request->filled('date_from')) {
                $query->whereDate('work_date', '>=', $this->homeworkService->parseDateOrToday($request->input('date_from'))->toDateString());
            }
            if ($request->filled('date_to')) {
                $query->whereDate('work_date', '<=', $this->homeworkService->parseDateOrToday($request->input('date_to'))->toDateString());
            }
        }

        if ($request->filled('search')) {
            $term = '%'.trim((string) $request->input('search')).'%';
            $query->where(function (Builder $sub) use ($term): void {
                $sub->where('title', 'like', $term)
                    ->orWhere('subject_name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        $homeworks = $query->orderByDesc('work_date')->orderByDesc('id')->get();

        $stats = [
            'total' => $homeworks->count(),
            'homework' => $homeworks->where('type', Homework::TYPE_HOMEWORK)->count(),
            'classwork' => $homeworks->where('type', Homework::TYPE_CLASSWORK)->count(),
            'checked' => (int) $homeworks->sum('checked_count'),
        ];

        return view('tenant.homework.index', [
            'homeworks' => $homeworks,
            'stats' => $stats,
            'classes' => $classes,
            'sections' => $sections,
            'subjects' => $subjects,
            'activeYear' => $activeYear,
            'canManage' => $canManage,
            'classId' => $classId,
            'sectionId' => $sectionId,
            'viewMode' => $viewMode,
            'referenceDate' => $referenceDate,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        $activeYear = AcademicYear::active();
        $classes = $this->homeworkService->accessibleClasses($user, $activeYear?->id);

        $selectedClassId = $request->filled('class_id')
            ? (int) $request->input('class_id')
            : ($classes->first()?->id ?? null);

        if ($selectedClassId && ! $classes->contains('id', $selectedClassId)) {
            $selectedClassId = $classes->first()?->id ?? null;
        }

        $selectedSectionId = $this->scope->resolveSectionIdForClass($selectedClassId, $request->input('section_id'));
        $sections = $selectedClassId
            ? $this->homeworkService->accessibleSections($user, $selectedClassId, $activeYear?->id)
            : collect();
        $subjects = $selectedClassId
            ? $this->homeworkService->availableSubjectsForUser($user, $selectedClassId, $selectedSectionId, $activeYear?->id)
            : collect();

        return view('tenant.homework.create', [
            'activeYear' => $activeYear,
            'classes' => $classes,
            'sections' => $sections,
            'subjects' => $subjects,
            'selectedClassId' => $selectedClassId,
            'selectedSectionId' => $selectedSectionId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        $validated = $this->validateHomework($request);
        $activeYear = AcademicYear::active();
        $classId = (int) $validated['class_id'];
        $sectionId = isset($validated['section_id']) && $validated['section_id'] !== '' ? (int) $validated['section_id'] : null;

        $this->ensureSectionBelongsToClass($classId, $sectionId);

        $classSubject = $this->homeworkService->resolveClassSubject(
            $classId,
            isset($validated['class_subject_id']) ? (int) $validated['class_subject_id'] : null,
            $validated['subject_name']
        );

        $subjectName = $classSubject?->subject_name ?? trim($validated['subject_name']);
        $subjectNameHi = $validated['subject_name_hi'] ?? $classSubject?->subject_name_hi;

        if (! $this->homeworkService->canManageTarget($user, $classId, $sectionId, $subjectName, $activeYear?->id)) {
            abort(403, 'You are not authorized to assign homework for this class, section, or subject.');
        }

        $isPublished = $request->boolean('is_published', true);

        $homework = Homework::create([
            'academic_year_id' => $activeYear?->id,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'class_subject_id' => $classSubject?->id,
            'subject_name' => $subjectName,
            'subject_name_hi' => $subjectNameHi,
            'type' => $validated['type'],
            'title' => trim($validated['title']),
            'title_hi' => isset($validated['title_hi']) ? trim((string) $validated['title_hi']) ?: null : null,
            'description' => $validated['description'] ?? null,
            'work_date' => $validated['work_date'],
            'due_date' => $validated['due_date'] ?? null,
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'is_published' => $isPublished,
        ]);

        if ($request->hasFile('attachments')) {
            $this->homeworkService->storeAttachments($homework, $request->file('attachments', []), $user->id);
        }

        ActivityLogger::log(
            action: 'homework_created',
            description: ucfirst($homework->type)." created: {$homework->title} ({$homework->subject_name})",
            subject: $homework,
            properties: [
                'homework_id' => $homework->id,
                'type' => $homework->type,
                'class_id' => $homework->class_id,
                'section_id' => $homework->section_id,
                'subject_name' => $homework->subject_name,
                'is_published' => $homework->is_published,
            ]
        );

        if ($homework->is_published && $request->boolean('notify_students', true)) {
            $this->homeworkService->notifyStudentsAndParents($homework, $user->id);
        }

        return redirect()
            ->route('tenant.homework.show', $homework)
            ->with('success', ucfirst($homework->type).' posted successfully.');
    }

    public function show(Homework $homework): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_homework', 'can_manage_homework');

        if (! $this->homeworkService->canViewHomework($user, $homework)) {
            abort(403, 'You do not have access to this homework item.');
        }

        $homework->load(['academicYear', 'class', 'section', 'creator', 'attachments', 'submissions.checker']);

        $students = $this->homeworkService->targetStudents($homework);
        $submissionsByStudent = $homework->submissions->keyBy('student_profile_id');
        $canEdit = $this->homeworkService->canEditHomework($user, $homework);

        $statusCounts = [
            HomeworkSubmission::STATUS_PENDING => 0,
            HomeworkSubmission::STATUS_SUBMITTED => 0,
            HomeworkSubmission::STATUS_CHECKED => 0,
        ];

        foreach ($students as $student) {
            $status = $submissionsByStudent->get($student->id)?->status ?? HomeworkSubmission::STATUS_PENDING;
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;
        }

        return view('tenant.homework.show', [
            'homework' => $homework,
            'students' => $students,
            'submissionsByStudent' => $submissionsByStudent,
            'statusCounts' => $statusCounts,
            'canEdit' => $canEdit,
        ]);
    }

    public function edit(Homework $homework): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        if (! $this->homeworkService->canEditHomework($user, $homework)) {
            abort(403, 'You are not authorized to edit this homework item.');
        }

        $homework->load('attachments');
        $activeYear = AcademicYear::active();
        $classes = $this->homeworkService->accessibleClasses($user, $activeYear?->id);
        $sections = $this->homeworkService->accessibleSections($user, (int) $homework->class_id, $activeYear?->id);
        $subjects = $this->homeworkService->availableSubjectsForUser(
            $user,
            (int) $homework->class_id,
            $homework->section_id ? (int) $homework->section_id : null,
            $activeYear?->id
        );

        return view('tenant.homework.edit', [
            'homework' => $homework,
            'activeYear' => $activeYear,
            'classes' => $classes,
            'sections' => $sections,
            'subjects' => $subjects,
        ]);
    }

    public function update(Request $request, Homework $homework): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        if (! $this->homeworkService->canEditHomework($user, $homework)) {
            abort(403, 'You are not authorized to edit this homework item.');
        }

        $validated = $this->validateHomework($request);
        $classId = (int) $validated['class_id'];
        $sectionId = isset($validated['section_id']) && $validated['section_id'] !== '' ? (int) $validated['section_id'] : null;

        $this->ensureSectionBelongsToClass($classId, $sectionId);

        $classSubject = $this->homeworkService->resolveClassSubject(
            $classId,
            isset($validated['class_subject_id']) ? (int) $validated['class_subject_id'] : null,
            $validated['subject_name']
        );

        $subjectName = $classSubject?->subject_name ?? trim($validated['subject_name']);
        $subjectNameHi = $validated['subject_name_hi'] ?? $classSubject?->subject_name_hi;

        $yearId = $homework->academic_year_id ? (int) $homework->academic_year_id : AcademicYear::active()?->id;
        if (! $this->homeworkService->canManageTarget($user, $classId, $sectionId, $subjectName, $yearId)) {
            abort(403, 'You are not authorized to assign homework for the selected class, section, or subject.');
        }

        $wasUnpublished = ! $homework->is_published;
        $isPublished = $request->boolean('is_published', true);

        $homework->update([
            'class_id' => $classId,
            'section_id' => $sectionId,
            'class_subject_id' => $classSubject?->id,
            'subject_name' => $subjectName,
            'subject_name_hi' => $subjectNameHi,
            'type' => $validated['type'],
            'title' => trim($validated['title']),
            'title_hi' => isset($validated['title_hi']) ? trim((string) $validated['title_hi']) ?: null : null,
            'description' => $validated['description'] ?? null,
            'work_date' => $validated['work_date'],
            'due_date' => $validated['due_date'] ?? null,
            'updated_by' => $user->id,
            'is_published' => $isPublished,
        ]);

        if ($request->filled('remove_attachment_ids')) {
            $removeIds = array_map('intval', (array) $request->input('remove_attachment_ids', []));
            $homework->attachments()->whereIn('id', $removeIds)->get()->each(function (HomeworkAttachment $attachment): void {
                $this->homeworkService->deleteAttachment($attachment);
            });
        }

        if ($request->hasFile('attachments')) {
            $this->homeworkService->storeAttachments($homework, $request->file('attachments', []), $user->id);
        }

        ActivityLogger::log(
            action: 'homework_updated',
            description: ucfirst($homework->type)." updated: {$homework->title}",
            subject: $homework,
            properties: [
                'homework_id' => $homework->id,
                'type' => $homework->type,
                'class_id' => $homework->class_id,
                'section_id' => $homework->section_id,
                'subject_name' => $homework->subject_name,
            ]
        );

        if ($homework->is_published && $wasUnpublished && $request->boolean('notify_students', true)) {
            $this->homeworkService->notifyStudentsAndParents($homework, $user->id);
        }

        return redirect()
            ->route('tenant.homework.show', $homework)
            ->with('success', ucfirst($homework->type).' updated successfully.');
    }

    public function destroy(Homework $homework): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        if (! $this->homeworkService->canEditHomework($user, $homework)) {
            abort(403, 'You are not authorized to delete this homework item.');
        }

        ActivityLogger::log(
            action: 'homework_deleted',
            description: ucfirst($homework->type)." deleted: {$homework->title}",
            subject: $homework,
            properties: ['homework_id' => $homework->id, 'title' => $homework->title]
        );

        $homework->delete();

        return redirect()
            ->route('tenant.homework.index')
            ->with('success', 'Homework/Classwork deleted.');
    }

    public function updateSubmissions(Request $request, Homework $homework): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        if (! $this->homeworkService->canEditHomework($user, $homework)) {
            abort(403, 'You are not authorized to review submissions for this homework item.');
        }

        $validated = $request->validate([
            'submissions' => ['required', 'array'],
            'submissions.*.status' => ['required', Rule::in([
                HomeworkSubmission::STATUS_PENDING,
                HomeworkSubmission::STATUS_SUBMITTED,
                HomeworkSubmission::STATUS_CHECKED,
            ])],
            'submissions.*.remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $count = $this->homeworkService->updateSubmissions($homework, $validated['submissions'], $user->id);

        ActivityLogger::log(
            action: 'homework_submissions_updated',
            description: "Updated {$count} completion record(s) for {$homework->title}",
            subject: $homework,
            properties: ['homework_id' => $homework->id, 'updated_count' => $count]
        );

        return redirect()
            ->route('tenant.homework.show', $homework)
            ->with('success', 'Student completion status updated.');
    }

    public function downloadAttachment(Homework $homework, HomeworkAttachment $attachment): BinaryFileResponse|StreamedResponse
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_homework', 'can_manage_homework');

        if ((int) $attachment->homework_id !== (int) $homework->id) {
            abort(404);
        }

        if (! $this->homeworkService->canViewHomework($user, $homework)) {
            abort(403, 'You do not have permission to download this attachment.');
        }

        if (! Storage::disk(HomeworkService::ATTACHMENT_DISK)->exists($attachment->file_path)) {
            abort(404, 'Attachment file not found.');
        }

        return Storage::disk(HomeworkService::ATTACHMENT_DISK)->download($attachment->file_path, $attachment->file_name);
    }

    public function destroyAttachment(Homework $homework, HomeworkAttachment $attachment): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_homework');

        if ((int) $attachment->homework_id !== (int) $homework->id) {
            abort(404);
        }

        if (! $this->homeworkService->canEditHomework($user, $homework)) {
            abort(403, 'You are not authorized to remove this attachment.');
        }

        $this->homeworkService->deleteAttachment($attachment);

        return redirect()
            ->back()
            ->with('success', 'Attachment removed.');
    }

    public function metadata(Request $request): JsonResponse
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_homework', 'can_manage_homework');

        $classId = $request->integer('class_id');
        if ($classId <= 0) {
            return response()->json(['sections' => [], 'subjects' => []]);
        }

        $activeYear = AcademicYear::active();
        $classes = $this->homeworkService->accessibleClasses($user, $activeYear?->id);
        if (! $classes->contains('id', $classId)) {
            return response()->json(['sections' => [], 'subjects' => []]);
        }

        $sectionId = $this->scope->resolveSectionIdForClass($classId, $request->input('section_id'));
        $sections = $this->homeworkService->accessibleSections($user, $classId, $activeYear?->id)
            ->map(static fn (Section $section): array => [
                'id' => (int) $section->id,
                'name' => $section->name,
            ])
            ->values();

        $subjects = $this->homeworkService->availableSubjectsForUser($user, $classId, $sectionId, $activeYear?->id);

        return response()->json([
            'sections' => $sections,
            'subjects' => $subjects,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateHomework(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in([Homework::TYPE_HOMEWORK, Homework::TYPE_CLASSWORK])],
            'class_id' => ['required', 'integer', 'exists:tenant.classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:tenant.sections,id'],
            'class_subject_id' => ['nullable', 'integer', 'exists:tenant.class_subjects,id'],
            'subject_name' => ['required', 'string', 'max:120'],
            'subject_name_hi' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'title_hi' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'work_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:work_date'],
            'is_published' => ['nullable', 'boolean'],
            'notify_students' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,webp,zip'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ]);
    }

    private function ensureSectionBelongsToClass(int $classId, ?int $sectionId): void
    {
        if ($sectionId === null) {
            return;
        }

        $belongs = Section::where('id', $sectionId)->where('class_id', $classId)->exists();
        if (! $belongs) {
            throw ValidationException::withMessages([
                'section_id' => 'The selected section does not belong to the chosen class.',
            ]);
        }
    }
}
