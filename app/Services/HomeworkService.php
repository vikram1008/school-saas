<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Homework;
use App\Models\HomeworkAttachment;
use App\Models\HomeworkSubmission;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffSubjectAssignment;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Notifications\HomeworkAssigned;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Handles homework/classwork scoping, attachment persistence, completion tracking,
 * portal filtering, and notifications.
 */
class HomeworkService
{
    public const ATTACHMENT_DISK = 'local';

    public function __construct(
        protected StaffAccessScope $scope
    ) {}

    /**
     * @return Collection<int, SchoolClass>
     */
    public function accessibleClasses(TenantUser $user, ?int $academicYearId = null): Collection
    {
        return $this->scope->accessibleClasses($user, $academicYearId);
    }

    /**
     * @return Collection<int, Section>
     */
    public function accessibleSections(TenantUser $user, int $classId, ?int $academicYearId = null): Collection
    {
        return $this->scope->accessibleSections($user, $classId, $academicYearId);
    }

    /**
     * Resolve selectable subjects for a class (and optional section) respecting staff scope.
     *
     * @return Collection<int, array{class_subject_id: ?int, subject_name: string, subject_name_hi: ?string}>
     */
    public function availableSubjectsForUser(
        TenantUser $user,
        int $classId,
        ?int $sectionId = null,
        ?int $academicYearId = null
    ): Collection {
        $classSubjects = ClassSubject::where('class_id', $classId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('subject_name')
            ->get();

        $allForClass = $classSubjects->map(static fn (ClassSubject $cs): array => [
            'class_subject_id' => (int) $cs->id,
            'subject_name' => $cs->subject_name,
            'subject_name_hi' => $cs->subject_name_hi,
        ]);

        // Also include StaffSubjectAssignment subjects not explicitly in ClassSubject
        $knownKeys = $allForClass->mapWithKeys(
            static fn (array $item): array => [mb_strtolower(trim($item['subject_name'])) => true]
        )->all();

        $extraAssignments = StaffSubjectAssignment::where('class_id', $classId)
            ->when($sectionId !== null, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('section_id')->orWhere('section_id', $sectionId)))
            ->get(['subject_name', 'subject_name_hi']);

        foreach ($extraAssignments as $assignment) {
            $key = mb_strtolower(trim($assignment->subject_name));
            if ($key !== '' && ! isset($knownKeys[$key])) {
                $knownKeys[$key] = true;
                $allForClass->push([
                    'class_subject_id' => null,
                    'subject_name' => $assignment->subject_name,
                    'subject_name_hi' => $assignment->subject_name_hi,
                ]);
            }
        }

        if ($this->scope->hasSchoolWideAcademicAccess($user)) {
            return $allForClass->values();
        }

        // Class teachers have access to all subjects in their assigned class/section
        if ($this->scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $academicYearId)) {
            return $allForClass->values();
        }

        return $allForClass->filter(function (array $item) use ($user, $classId, $sectionId, $academicYearId): bool {
            return $this->scope->teachesSubject($user, $classId, $sectionId, $item['subject_name'], $academicYearId);
        })->values();
    }

    /**
     * Check whether a user can post/edit/review homework for the given class, section, and subject.
     */
    public function canManageTarget(
        TenantUser $user,
        int $classId,
        ?int $sectionId,
        string $subjectName,
        ?int $academicYearId = null
    ): bool {
        if (! $user->hasPermission('can_manage_homework')) {
            return false;
        }

        if ($this->scope->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        if ($sectionId === null) {
            // Section-less homework affects every section in the class; require full-class access
            $hasSections = Section::where('class_id', $classId)->exists();
            $allowedSections = $this->scope->allowedSectionIdsForClass($user, $classId, $academicYearId);

            if ($hasSections && $allowedSections !== null) {
                $totalSections = Section::where('class_id', $classId)->count();
                if (count($allowedSections) < $totalSections) {
                    return false;
                }
            }
        }

        if (! $this->scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: false, academicYearId: $academicYearId)) {
            return false;
        }

        if ($this->scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $academicYearId)) {
            return true;
        }

        return $this->scope->teachesSubject($user, $classId, $sectionId, $subjectName, $academicYearId);
    }

    /**
     * Check whether a staff/admin user can view an existing homework record.
     */
    public function canViewHomework(TenantUser $user, Homework $homework): bool
    {
        if (! $user->hasAnyPermission('can_view_homework', 'can_manage_homework')) {
            return false;
        }

        if ($this->scope->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        $yearId = $homework->academic_year_id ? (int) $homework->academic_year_id : null;
        $classId = (int) $homework->class_id;
        $sectionId = $homework->section_id ? (int) $homework->section_id : null;

        if (! $this->scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: false, academicYearId: $yearId)) {
            return false;
        }

        if ($this->scope->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $yearId)) {
            return true;
        }

        return $this->scope->teachesSubject($user, $classId, $sectionId, $homework->subject_name, $yearId);
    }

    /**
     * Check whether a staff/admin user can edit, delete, or review completion on an existing homework record.
     */
    public function canEditHomework(TenantUser $user, Homework $homework): bool
    {
        return $this->canManageTarget(
            $user,
            (int) $homework->class_id,
            $homework->section_id ? (int) $homework->section_id : null,
            $homework->subject_name,
            $homework->academic_year_id ? (int) $homework->academic_year_id : null
        );
    }

    /**
     * Restrict a Homework query to the staff member's academic scope.
     */
    public function applyStaffScope(Builder $query, TenantUser $user, ?int $academicYearId = null): Builder
    {
        if ($this->scope->hasSchoolWideAcademicAccess($user)) {
            return $query;
        }

        $ctScope = $this->scope->classTeacherScope($user, $academicYearId);
        $teachingScope = $this->scope->academicTeachingScope($user, $academicYearId);

        if (
            $ctScope['full_class_ids'] === []
            && $ctScope['section_ids'] === []
            && $teachingScope['subject_scopes'] === []
        ) {
            return $query->whereRaw('0 = 1');
        }

        $sectionClassIds = $ctScope['section_ids'] !== []
            ? Section::whereIn('id', $ctScope['section_ids'])->pluck('class_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all()
            : [];

        return $query->where(function (Builder $sub) use ($ctScope, $sectionClassIds, $teachingScope): void {
            if ($ctScope['full_class_ids'] !== []) {
                $sub->orWhereIn('class_id', $ctScope['full_class_ids']);
            }

            if ($ctScope['section_ids'] !== []) {
                $sub->orWhereIn('section_id', $ctScope['section_ids']);
            }

            if ($sectionClassIds !== []) {
                $sub->orWhere(function (Builder $cw) use ($sectionClassIds): void {
                    $cw->whereIn('class_id', $sectionClassIds)->whereNull('section_id');
                });
            }

            foreach ($teachingScope['subject_scopes'] as $item) {
                $sub->orWhere(function (Builder $subjQuery) use ($item): void {
                    $subjQuery->where('class_id', $item['class_id'])
                        ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$item['subject']]);

                    if ($item['section_id'] !== null) {
                        $subjQuery->where(function (Builder $secQuery) use ($item): void {
                            $secQuery->whereNull('section_id')
                                ->orWhere('section_id', $item['section_id']);
                        });
                    }
                });
            }
        });
    }

    /**
     * Build a filtered Homework query for a specific student (used by Student and Parent portals).
     *
     * @param  array{view?: string, date?: ?string, type?: ?string, subject?: ?string, status?: ?string}  $filters
     */
    public function buildPortalQueryForStudent(StudentProfile $student, array $filters, ?AcademicYear $activeYear = null): Builder
    {
        $viewMode = $filters['view'] ?? 'weekly';
        $referenceDate = $this->parseDateOrToday($filters['date'] ?? null);

        $query = Homework::query()
            ->published()
            ->forStudent($student)
            ->when($activeYear, fn (Builder $q) => $q->where(function (Builder $sub) use ($activeYear): void {
                $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id');
            }))
            ->with([
                'class',
                'section',
                'creator',
                'attachments',
                'submissions' => fn ($q) => $q->where('student_profile_id', $student->id),
            ]);

        if ($viewMode === 'daily') {
            $query->whereDate('work_date', $referenceDate->toDateString());
        } elseif ($viewMode === 'weekly') {
            $weekStart = $referenceDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $weekEnd = $referenceDate->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
            $query->whereBetween('work_date', [$weekStart, $weekEnd]);
        }

        if (! empty($filters['type']) && in_array($filters['type'], [Homework::TYPE_HOMEWORK, Homework::TYPE_CLASSWORK], true)) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['subject'])) {
            $subjectFilter = mb_strtolower(trim((string) $filters['subject']));
            $query->whereRaw('LOWER(TRIM(subject_name)) = ?', [$subjectFilter]);
        }

        if (! empty($filters['status']) && in_array($filters['status'], [
            HomeworkSubmission::STATUS_PENDING,
            HomeworkSubmission::STATUS_SUBMITTED,
            HomeworkSubmission::STATUS_CHECKED,
        ], true)) {
            $status = $filters['status'];
            if ($status === HomeworkSubmission::STATUS_PENDING) {
                $query->where(function (Builder $sub) use ($student): void {
                    $sub->whereDoesntHave('submissions', fn (Builder $sq) => $sq->where('student_profile_id', $student->id))
                        ->orWhereHas('submissions', fn (Builder $sq) => $sq->where('student_profile_id', $student->id)->where('status', HomeworkSubmission::STATUS_PENDING));
                });
            } else {
                $query->whereHas('submissions', fn (Builder $sq) => $sq->where('student_profile_id', $student->id)->where('status', $status));
            }
        }

        return $query->orderByDesc('work_date')->orderByDesc('id');
    }

    /**
     * Persist uploaded attachments for a homework item.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeAttachments(Homework $homework, array $files, int $uploadedBy): void
    {
        $tenantPrefix = function_exists('tenant') && tenant('id') ? (string) tenant('id') : 'default';

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $directory = "homework-attachments/{$tenantPrefix}/{$homework->id}";
            $storedPath = $file->store($directory, self::ATTACHMENT_DISK);

            if ($storedPath === false) {
                continue;
            }

            HomeworkAttachment::create([
                'homework_id' => $homework->id,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => (int) ($file->getSize() ?? 0),
                'uploaded_by' => $uploadedBy,
            ]);
        }
    }

    public function deleteAttachment(HomeworkAttachment $attachment): void
    {
        if ($attachment->file_path && Storage::disk(self::ATTACHMENT_DISK)->exists($attachment->file_path)) {
            Storage::disk(self::ATTACHMENT_DISK)->delete($attachment->file_path);
        }

        $attachment->delete();
    }

    public function deleteAllAttachments(Homework $homework): void
    {
        $homework->attachments()->get()->each(function (HomeworkAttachment $attachment): void {
            $this->deleteAttachment($attachment);
        });
    }

    /**
     * Resolve the ordered list of active students targeted by a homework item.
     *
     * @return Collection<int, StudentProfile>
     */
    public function targetStudents(Homework $homework): Collection
    {
        return StudentProfile::query()
            ->where('status', 'active')
            ->where('class_id', $homework->class_id)
            ->when($homework->section_id !== null, fn ($q) => $q->where('section_id', $homework->section_id))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    /**
     * Update completion status & remarks for students in the target class/section.
     *
     * @param  array<int|string, array{status?: ?string, remarks?: ?string}>  $entries
     */
    public function updateSubmissions(Homework $homework, array $entries, int $reviewerUserId): int
    {
        $validStudentIds = $this->targetStudents($homework)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $allowedStatuses = [
            HomeworkSubmission::STATUS_PENDING,
            HomeworkSubmission::STATUS_SUBMITTED,
            HomeworkSubmission::STATUS_CHECKED,
        ];

        $updatedCount = 0;

        foreach ($entries as $studentId => $payload) {
            $studentId = (int) $studentId;
            if (! in_array($studentId, $validStudentIds, true)) {
                continue;
            }

            $status = (string) ($payload['status'] ?? HomeworkSubmission::STATUS_PENDING);
            if (! in_array($status, $allowedStatuses, true)) {
                $status = HomeworkSubmission::STATUS_PENDING;
            }

            $remarks = isset($payload['remarks']) ? trim((string) $payload['remarks']) : null;
            $remarks = $remarks !== '' ? $remarks : null;

            $existing = HomeworkSubmission::where('homework_id', $homework->id)
                ->where('student_profile_id', $studentId)
                ->first();

            // Avoid creating empty default rows when status is still pending and no remarks exist
            if (! $existing && $status === HomeworkSubmission::STATUS_PENDING && $remarks === null) {
                continue;
            }

            $submittedAt = $existing?->submitted_at;
            if ($status === HomeworkSubmission::STATUS_SUBMITTED || $status === HomeworkSubmission::STATUS_CHECKED) {
                $submittedAt ??= now();
            } else {
                $submittedAt = null;
            }

            $checkedBy = $status === HomeworkSubmission::STATUS_CHECKED ? $reviewerUserId : null;
            $checkedAt = $status === HomeworkSubmission::STATUS_CHECKED ? ($existing?->checked_at ?? now()) : null;

            HomeworkSubmission::updateOrCreate(
                [
                    'homework_id' => $homework->id,
                    'student_profile_id' => $studentId,
                ],
                [
                    'status' => $status,
                    'remarks' => $remarks,
                    'submitted_at' => $submittedAt,
                    'checked_by' => $checkedBy,
                    'checked_at' => $checkedAt,
                ]
            );

            $updatedCount++;
        }

        return $updatedCount;
    }

    /**
     * Send database notifications to active students and linked parents in the homework's class/section.
     */
    public function notifyStudentsAndParents(Homework $homework, ?int $excludeUserId = null): void
    {
        if (! $homework->is_published) {
            return;
        }

        try {
            $students = StudentProfile::query()
                ->where('status', 'active')
                ->where('class_id', $homework->class_id)
                ->when($homework->section_id !== null, fn ($q) => $q->where('section_id', $homework->section_id))
                ->with(['user', 'parents.user'])
                ->get();

            $recipients = collect();

            foreach ($students as $student) {
                if ($student->user && $student->user->is_active) {
                    $recipients->push($student->user);
                }

                foreach ($student->parents as $parent) {
                    if ($parent->is_active && $parent->user && $parent->user->is_active) {
                        $recipients->push($parent->user);
                    }
                }
            }

            $uniqueRecipients = $recipients
                ->unique('id')
                ->when($excludeUserId !== null, fn (Collection $col) => $col->reject(fn (TenantUser $u): bool => (int) $u->id === $excludeUserId))
                ->values();

            if ($uniqueRecipients->isNotEmpty()) {
                Notification::send($uniqueRecipients, new HomeworkAssigned($homework));
            }
        } catch (\Throwable $e) {
            Log::warning('Homework notification delivery failed: '.$e->getMessage());
        }
    }

    /**
     * Resolve a ClassSubject matching the submitted class + subject name if one exists.
     */
    public function resolveClassSubject(int $classId, ?int $classSubjectId, ?string $subjectName): ?ClassSubject
    {
        if ($classSubjectId) {
            $byId = ClassSubject::where('id', $classSubjectId)
                ->where('class_id', $classId)
                ->first();
            if ($byId) {
                return $byId;
            }
        }

        $normalized = mb_strtolower(trim((string) $subjectName));
        if ($normalized === '') {
            return null;
        }

        return ClassSubject::where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
            ->first();
    }

    /**
     * Check whether a user can be selected as subject teacher / has teaching allocations.
     */
    public function staffCanTeachAnything(TenantUser $user, ?int $academicYearId = null): bool
    {
        if ($this->scope->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        return $this->accessibleClasses($user, $academicYearId)->isNotEmpty();
    }

    /**
     * Resolve distinct subject names available to a student for portal filtering.
     *
     * @return Collection<int, string>
     */
    public function resolveSubjectsForStudent(StudentProfile $student): Collection
    {
        if (! $student->class_id) {
            return collect();
        }

        $fromCurriculum = ClassSubject::where('class_id', $student->class_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('subject_name');

        $fromHomework = Homework::published()
            ->forStudent($student)
            ->distinct()
            ->pluck('subject_name');

        return $fromCurriculum->merge($fromHomework)
            ->map(static fn ($name): string => trim((string) $name))
            ->filter()
            ->unique(static fn (string $name): string => mb_strtolower($name))
            ->sort()
            ->values();
    }

    /**
     * Compute summary counters for the Student/Parent homework portal.
     *
     * @return array{total: int, homework_count: int, classwork_count: int, checked_count: int}
     */
    public function portalSummaryForStudent(StudentProfile $student, ?AcademicYear $activeYear = null): array
    {
        $items = Homework::published()
            ->forStudent($student)
            ->when($activeYear, fn (Builder $q) => $q->where(fn (Builder $sub) => $sub->where('academic_year_id', $activeYear->id)->orWhereNull('academic_year_id')))
            ->with(['submissions' => fn ($q) => $q->where('student_profile_id', $student->id)])
            ->get();

        return [
            'total' => $items->count(),
            'homework_count' => $items->where('type', Homework::TYPE_HOMEWORK)->count(),
            'classwork_count' => $items->where('type', Homework::TYPE_CLASSWORK)->count(),
            'checked_count' => $items->filter(fn (Homework $hw): bool => $hw->submissions->first()?->status === HomeworkSubmission::STATUS_CHECKED)->count(),
        ];
    }

    /**
     * Authorize and stream an attachment download for a specific student.
     */
    public function downloadAttachmentForStudent(
        StudentProfile $student,
        Homework $homework,
        HomeworkAttachment $attachment
    ): BinaryFileResponse|StreamedResponse {
        if ((int) $attachment->homework_id !== (int) $homework->id) {
            abort(403, 'Access denied.');
        }

        $matchesClass = (int) $homework->class_id === (int) $student->class_id;
        $matchesSection = $homework->section_id === null || (int) $homework->section_id === (int) $student->section_id;

        if (! $homework->is_published || ! $matchesClass || ! $matchesSection) {
            abort(403, 'Access denied.');
        }

        if (! Storage::disk(self::ATTACHMENT_DISK)->exists($attachment->file_path)) {
            abort(404, 'Attachment file not found.');
        }

        return Storage::disk(self::ATTACHMENT_DISK)->download($attachment->file_path, $attachment->file_name);
    }

    public function parseDateOrToday(?string $raw): Carbon
    {
        if (! $raw) {
            return now()->startOfDay();
        }

        try {
            return Carbon::parse($raw)->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }
}
