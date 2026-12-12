<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AttendanceDateUnlock;
use App\Models\AttendancePeriod;
use App\Models\AttendanceUnlockRequest;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\StaffProfile;
use App\Models\StaffSubjectAssignment;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resolves record-level academic scopes (assigned classes, sections, subjects)
 * and attendance governance locks for non-admin staff users.
 */
class StaffAccessScope
{
    public function hasSchoolWideStudentDirectoryAccess(TenantUser $user): bool
    {
        return $user->isSchoolAdmin()
            || $user->hasAnyPermission(
                'can_view_all_classes',
                'can_manage_students',
                'can_promote_students',
                'can_manage_transfer_certificates'
            );
    }

    public function hasSchoolWideAcademicAccess(TenantUser $user): bool
    {
        return $user->isSchoolAdmin()
            || $user->hasAnyPermission('can_view_all_classes', 'can_manage_exams');
    }

    public function hasSchoolWideParentAccess(TenantUser $user): bool
    {
        return $user->isSchoolAdmin()
            || $user->hasAnyPermission('can_view_all_classes', 'can_manage_parents');
    }

    /**
     * Whether the user is authorized to see unmasked student/parent contact info
     * (mobile numbers, WhatsApp, email, and residential address).
     */
    public function canViewStudentContactInfo(TenantUser $user): bool
    {
        return $user->isSchoolAdmin()
            || $user->hasPermission('can_view_student_contact_info');
    }

    /**
     * Resolve class-teacher-only assignments (SchoolClass + Section level).
     *
     * @return array{full_class_ids: list<int>, section_ids: list<int>, class_ids: list<int>}
     */
    public function classTeacherScope(TenantUser $user, ?int $academicYearId = null): array
    {
        $activeClassIds = $this->resolveActiveClassIds($academicYearId);
        if ($activeClassIds === []) {
            return ['full_class_ids' => [], 'section_ids' => [], 'class_ids' => []];
        }

        $fullClassIds = SchoolClass::whereIn('id', $activeClassIds)
            ->where('class_teacher_id', $user->id)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $sectionRows = Section::whereIn('class_id', $activeClassIds)
            ->where('class_teacher_id', $user->id)
            ->get(['id', 'class_id']);

        $sectionIds = $sectionRows->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        $sectionClassIds = $sectionRows->pluck('class_id')->map(static fn ($id): int => (int) $id)->values()->all();

        $classIds = array_values(array_unique(array_merge($fullClassIds, $sectionClassIds)));

        return [
            'full_class_ids' => $fullClassIds,
            'section_ids' => $sectionIds,
            'class_ids' => $classIds,
        ];
    }

    /**
     * Resolve combined class-teacher, subject-teacher, timetable, and period assignments.
     *
     * @return array{
     *     full_class_ids: list<int>,
     *     section_ids: list<int>,
     *     class_ids: list<int>,
     *     period_ids: list<int>,
     *     subject_scopes: list<array{class_id: int, section_id: ?int, subject: string}>
     * }
     */
    public function academicTeachingScope(TenantUser $user, ?int $academicYearId = null): array
    {
        $ctScope = $this->classTeacherScope($user, $academicYearId);
        $fullClassIds = $ctScope['full_class_ids'];
        $sectionIds = $ctScope['section_ids'];
        $classIds = $ctScope['class_ids'];
        $periodIds = [];
        $subjectScopes = [];

        $activeClassIds = $this->resolveActiveClassIds($academicYearId);
        if ($activeClassIds === []) {
            return [
                'full_class_ids' => $fullClassIds,
                'section_ids' => $sectionIds,
                'class_ids' => $classIds,
                'period_ids' => $periodIds,
                'subject_scopes' => $subjectScopes,
            ];
        }

        $staffProfileId = StaffProfile::where('user_id', $user->id)->value('id');

        if ($staffProfileId) {
            $sectionTeacherOverrides = SectionSubjectTeacher::whereIn('class_id', $activeClassIds)
                ->get(['class_id', 'subject_name'])
                ->groupBy(fn ($row): string => $row->class_id.'|'.mb_strtolower(trim((string) $row->subject_name)));

            $classSubjects = ClassSubject::whereIn('class_id', $activeClassIds)
                ->where('teacher_id', $staffProfileId)
                ->where('is_active', true)
                ->get(['class_id', 'subject_name']);

            foreach ($classSubjects as $cs) {
                $cid = (int) $cs->class_id;
                $subjKey = $cid.'|'.mb_strtolower(trim($cs->subject_name));

                // When per-section subject teachers are configured for this class+subject,
                // defer section access to SectionSubjectTeacher rather than granting full-class access.
                if ($sectionTeacherOverrides->has($subjKey)) {
                    continue;
                }

                $fullClassIds[] = $cid;
                $classIds[] = $cid;
                $subjectScopes[] = [
                    'class_id' => $cid,
                    'section_id' => null,
                    'subject' => mb_strtolower(trim($cs->subject_name)),
                ];
            }

            $assignments = StaffSubjectAssignment::where('staff_profile_id', $staffProfileId)
                ->whereIn('class_id', $activeClassIds)
                ->get(['class_id', 'section_id', 'subject_name']);

            foreach ($assignments as $a) {
                $cid = (int) $a->class_id;
                $sid = $a->section_id ? (int) $a->section_id : null;
                $classIds[] = $cid;
                if ($sid === null) {
                    $fullClassIds[] = $cid;
                } else {
                    $sectionIds[] = $sid;
                }
                if ($a->subject_name) {
                    $subjectScopes[] = [
                        'class_id' => $cid,
                        'section_id' => $sid,
                        'subject' => mb_strtolower(trim($a->subject_name)),
                    ];
                }
            }

            $ttEntries = TimetableEntry::where('teacher_id', $staffProfileId)
                ->whereIn('class_id', $activeClassIds)
                ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->get(['class_id', 'section_id', 'subject_name']);

            foreach ($ttEntries as $entry) {
                $cid = (int) $entry->class_id;
                $sid = $entry->section_id ? (int) $entry->section_id : null;
                $classIds[] = $cid;
                if ($sid === null) {
                    $fullClassIds[] = $cid;
                } else {
                    $sectionIds[] = $sid;
                }
                if ($entry->subject_name) {
                    $subjectScopes[] = [
                        'class_id' => $cid,
                        'section_id' => $sid,
                        'subject' => mb_strtolower(trim($entry->subject_name)),
                    ];
                }
            }
        }

        $sectionSubjectTeachers = SectionSubjectTeacher::where('user_id', $user->id)
            ->whereIn('class_id', $activeClassIds)
            ->get(['class_id', 'section_id', 'subject_name']);

        foreach ($sectionSubjectTeachers as $sst) {
            $cid = (int) $sst->class_id;
            $sid = (int) $sst->section_id;
            $classIds[] = $cid;
            $sectionIds[] = $sid;
            if ($sst->subject_name) {
                $subjectScopes[] = [
                    'class_id' => $cid,
                    'section_id' => $sid,
                    'subject' => mb_strtolower(trim($sst->subject_name)),
                ];
            }
        }

        $periods = AttendancePeriod::where('teacher_id', $user->id)
            ->whereIn('class_id', $activeClassIds)
            ->where('is_active', true)
            ->get(['id', 'class_id', 'section_id', 'subject_name']);

        foreach ($periods as $p) {
            $cid = (int) $p->class_id;
            $sid = $p->section_id ? (int) $p->section_id : null;
            $periodIds[] = (int) $p->id;
            $classIds[] = $cid;
            if ($sid === null) {
                $fullClassIds[] = $cid;
            } else {
                $sectionIds[] = $sid;
            }
            if ($p->subject_name) {
                $subjectScopes[] = [
                    'class_id' => $cid,
                    'section_id' => $sid,
                    'subject' => mb_strtolower(trim($p->subject_name)),
                ];
            }
        }

        return [
            'full_class_ids' => array_values(array_unique($fullClassIds)),
            'section_ids' => array_values(array_unique($sectionIds)),
            'class_ids' => array_values(array_unique($classIds)),
            'period_ids' => array_values(array_unique($periodIds)),
            'subject_scopes' => $subjectScopes,
        ];
    }

    /**
     * Resolve directory access scope. When explicit allowed_class_ids are configured on
     * StaffPermission, directory access is strictly limited to those active classes;
     * otherwise it falls back to the staff member's academic teaching scope.
     *
     * @return array{
     *     full_class_ids: list<int>,
     *     section_ids: list<int>,
     *     class_ids: list<int>,
     *     period_ids: list<int>,
     *     subject_scopes: list<array{class_id: int, section_id: ?int, subject: string}>
     * }
     */
    public function studentDirectoryScope(TenantUser $user, ?int $academicYearId = null): array
    {
        if ($user->isStaff()) {
            $configuredIds = $user->resolvedPermissions()->allowed_class_ids ?? [];
            if (is_array($configuredIds) && $configuredIds !== []) {
                $activeClassIds = $this->resolveActiveClassIds($academicYearId);
                $explicitClassIds = $activeClassIds === []
                    ? []
                    : array_values(array_intersect(
                        $activeClassIds,
                        array_map('intval', $configuredIds)
                    ));

                return [
                    'full_class_ids' => $explicitClassIds,
                    'section_ids' => [],
                    'class_ids' => $explicitClassIds,
                    'period_ids' => [],
                    'subject_scopes' => [],
                ];
            }
        }

        return $this->academicTeachingScope($user, $academicYearId);
    }

    /**
     * Restrict a StudentProfile query to the staff member's assigned classes/sections.
     */
    public function applyStudentScope(
        Builder $query,
        TenantUser $user,
        ?int $academicYearId = null,
        bool $classTeacherOnly = false,
        bool $forDirectory = false
    ): Builder {
        $scope = $classTeacherOnly
            ? $this->classTeacherScope($user, $academicYearId)
            : ($forDirectory
                ? $this->studentDirectoryScope($user, $academicYearId)
                : $this->academicTeachingScope($user, $academicYearId));

        if ($scope['full_class_ids'] === [] && $scope['section_ids'] === []) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where(function (Builder $sub) use ($scope): void {
            if ($scope['full_class_ids'] !== []) {
                $sub->whereIn('class_id', $scope['full_class_ids']);
            }
            if ($scope['section_ids'] !== []) {
                $method = $scope['full_class_ids'] !== [] ? 'orWhereIn' : 'whereIn';
                $sub->{$method}('section_id', $scope['section_ids']);
            }
        });
    }

    public function canAccessStudent(
        TenantUser $user,
        StudentProfile $student,
        bool $forDirectory = true,
        bool $classTeacherOnly = false
    ): bool {
        if ($forDirectory && $this->hasSchoolWideStudentDirectoryAccess($user)) {
            return true;
        }
        if (! $forDirectory && $this->hasSchoolWideAcademicAccess($user)) {
            return true;
        }
        if (! $student->class_id) {
            return false;
        }

        $scope = $classTeacherOnly
            ? $this->classTeacherScope($user, $student->academic_year_id)
            : ($forDirectory
                ? $this->studentDirectoryScope($user, $student->academic_year_id)
                : $this->academicTeachingScope($user, $student->academic_year_id));

        if (in_array((int) $student->class_id, $scope['full_class_ids'], true)) {
            return true;
        }

        return $student->section_id !== null
            && in_array((int) $student->section_id, $scope['section_ids'], true);
    }

    /**
     * @return Collection<int, SchoolClass>
     */
    public function accessibleClasses(
        TenantUser $user,
        ?int $academicYearId = null,
        bool $classTeacherOnly = false,
        bool $forDirectory = false
    ): Collection {
        if ($forDirectory ? $this->hasSchoolWideStudentDirectoryAccess($user) : $this->hasSchoolWideAcademicAccess($user)) {
            return $academicYearId
                ? SchoolClass::where('academic_year_id', $academicYearId)->orderBy('order')->get()
                : SchoolClass::orderBy('order')->get();
        }

        $scope = $classTeacherOnly
            ? $this->classTeacherScope($user, $academicYearId)
            : ($forDirectory
                ? $this->studentDirectoryScope($user, $academicYearId)
                : $this->academicTeachingScope($user, $academicYearId));

        if ($scope['class_ids'] === []) {
            return collect();
        }

        return SchoolClass::whereIn('id', $scope['class_ids'])
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->orderBy('order')
            ->get();
    }

    /**
     * Returns null when all sections of $classId are permitted, or a restricted list of Section IDs.
     *
     * @return list<int>|null
     */
    public function allowedSectionIdsForClass(
        TenantUser $user,
        int $classId,
        ?int $academicYearId = null,
        bool $classTeacherOnly = false,
        bool $forDirectory = false
    ): ?array {
        if ($forDirectory ? $this->hasSchoolWideStudentDirectoryAccess($user) : $this->hasSchoolWideAcademicAccess($user)) {
            return null;
        }

        $scope = $classTeacherOnly
            ? $this->classTeacherScope($user, $academicYearId)
            : ($forDirectory
                ? $this->studentDirectoryScope($user, $academicYearId)
                : $this->academicTeachingScope($user, $academicYearId));

        if (in_array($classId, $scope['full_class_ids'], true)) {
            return null;
        }

        if (! in_array($classId, $scope['class_ids'], true)) {
            return [];
        }

        return Section::where('class_id', $classId)
            ->whereIn('id', $scope['section_ids'])
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Section>
     */
    public function accessibleSections(
        TenantUser $user,
        int $classId,
        ?int $academicYearId = null,
        bool $classTeacherOnly = false,
        bool $forDirectory = false
    ): Collection {
        $allowedIds = $this->allowedSectionIdsForClass($user, $classId, $academicYearId, $classTeacherOnly, $forDirectory);

        if ($allowedIds === null) {
            return Section::where('class_id', $classId)->orderBy('order')->get();
        }

        if ($allowedIds === []) {
            return collect();
        }

        return Section::where('class_id', $classId)
            ->whereIn('id', $allowedIds)
            ->orderBy('order')
            ->get();
    }

    public function canAccessClassSection(
        TenantUser $user,
        int $classId,
        ?int $sectionId = null,
        bool $classTeacherOnly = false,
        ?int $academicYearId = null,
        bool $forDirectory = false
    ): bool {
        if ($forDirectory ? $this->hasSchoolWideStudentDirectoryAccess($user) : $this->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        $allowedIds = $this->allowedSectionIdsForClass($user, $classId, $academicYearId, $classTeacherOnly, $forDirectory);
        if ($allowedIds === null) {
            return true;
        }

        if ($allowedIds === []) {
            return false;
        }

        if ($sectionId !== null) {
            return in_array($sectionId, $allowedIds, true);
        }

        return true;
    }

    public function canMarkStudentAttendance(
        TenantUser $user,
        int $classId,
        ?int $sectionId,
        string $type,
        ?AttendancePeriod $period = null,
        ?int $academicYearId = null
    ): bool {
        if ($this->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        if ($type === 'class_wise') {
            return $this->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $academicYearId);
        }

        if (! $this->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: false, academicYearId: $academicYearId)) {
            return false;
        }

        if ($period === null) {
            return true;
        }

        if ($period->teacher_id && (int) $period->teacher_id === (int) $user->id) {
            return true;
        }

        if ($this->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $academicYearId)) {
            return true;
        }

        return $this->teachesSubject($user, $classId, $sectionId, $period->subject_name, $academicYearId);
    }

    public function canEnterMarksFor(
        TenantUser $user,
        int $classId,
        ?int $sectionId = null,
        ?string $subjectName = null,
        ?int $academicYearId = null
    ): bool {
        if ($this->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        if (! $this->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: false, academicYearId: $academicYearId)) {
            return false;
        }

        if ($subjectName === null) {
            return true;
        }

        if ($this->canAccessClassSection($user, $classId, $sectionId, classTeacherOnly: true, academicYearId: $academicYearId)) {
            return true;
        }

        return $this->teachesSubject($user, $classId, $sectionId, $subjectName, $academicYearId);
    }

    /**
     * Resolve section IDs within a class where a teacher can view/enter marks for a subject.
     *
     * @return list<int>|null null means all sections in the class are allowed
     */
    public function allowedSectionIdsForMarks(
        TenantUser $user,
        int $classId,
        string $subjectName,
        ?int $academicYearId = null
    ): ?array {
        if ($this->hasSchoolWideAcademicAccess($user)) {
            return null;
        }

        $classTeacherSections = $this->allowedSectionIdsForClass($user, $classId, $academicYearId, classTeacherOnly: true);
        if ($classTeacherSections === null) {
            return null;
        }

        $sectionIds = $classTeacherSections;
        $normalized = mb_strtolower(trim($subjectName));

        if ($normalized !== '') {
            $scope = $this->academicTeachingScope($user, $academicYearId);

            foreach ($scope['subject_scopes'] as $item) {
                if ($item['class_id'] !== $classId || $item['subject'] !== $normalized) {
                    continue;
                }

                if ($item['section_id'] === null) {
                    return null;
                }

                $sectionIds[] = (int) $item['section_id'];
            }
        }

        return array_values(array_unique(array_map('intval', $sectionIds)));
    }

    /**
     * Resolve a section ID only when it belongs to the specified class.
     * Prevents stale child section filters from triggering 403 errors when switching classes.
     */
    public function resolveSectionIdForClass(?int $classId, mixed $rawSectionId): ?int
    {
        $sectionId = is_numeric($rawSectionId) ? (int) $rawSectionId : null;
        if (! $classId || ! $sectionId) {
            return null;
        }

        return Section::where('id', $sectionId)
            ->where('class_id', $classId)
            ->exists()
            ? $sectionId
            : null;
    }

    public function teachesSubject(
        TenantUser $user,
        int $classId,
        ?int $sectionId,
        string $subjectName,
        ?int $academicYearId = null
    ): bool {
        $normalized = mb_strtolower(trim($subjectName));
        if ($normalized === '') {
            return false;
        }

        $scope = $this->academicTeachingScope($user, $academicYearId);

        foreach ($scope['subject_scopes'] as $item) {
            if ($item['class_id'] !== $classId || $item['subject'] !== $normalized) {
                continue;
            }
            if ($item['section_id'] === null || $sectionId === null || $item['section_id'] === $sectionId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether attendance date edits are locked for this user based on school policy.
     * Returns an error message when locked, or null when editable.
     */
    public function isAttendanceDateLockedFor(
        TenantUser $user,
        string $date,
        ?int $classId = null,
        ?int $sectionId = null,
        ?string $attendanceType = null,
        ?int $periodId = null,
    ): ?string {
        if ($user->isSchoolAdmin()) {
            return null;
        }

        try {
            $target = Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return 'Invalid attendance date.';
        }

        $today = now()->startOfDay();

        if ($target->greaterThan($today)) {
            return 'Attendance cannot be marked or edited for future dates.';
        }

        $tenant = function_exists('tenant') ? tenant() : null;
        $lockDays = $tenant ? $tenant->attendance_lock_days : 2;

        if ($lockDays < 0) {
            return null;
        }

        $daysOld = (int) $target->diffInDays($today);
        if ($daysOld > $lockDays) {
            if ($this->hasActiveAttendanceUnlock($user, $target->toDateString(), $classId, $sectionId, $attendanceType, $periodId)) {
                return null;
            }

            if ($lockDays === 0) {
                return 'Same-day attendance lock is enabled. Only today\'s attendance can be modified by staff.';
            }

            return "Attendance for dates older than {$lockDays} ".($lockDays === 1 ? 'day' : 'days').' is locked. Contact your school admin.';
        }

        return null;
    }

    /**
     * Determine whether an active admin date unlock or approved staff unlock request
     * permits editing attendance for the given date and optional class/section/period context.
     */
    public function hasActiveAttendanceUnlock(
        TenantUser $user,
        string $date,
        ?int $classId = null,
        ?int $sectionId = null,
        ?string $attendanceType = null,
        ?int $periodId = null,
    ): bool {
        $hasDirectUnlock = AttendanceDateUnlock::active()
            ->whereDate('date', $date)
            ->where(function (Builder $q) use ($classId): void {
                $q->whereNull('class_id');
                if ($classId !== null) {
                    $q->orWhere('class_id', $classId);
                }
            })
            ->where(function (Builder $q) use ($sectionId): void {
                $q->whereNull('section_id');
                if ($sectionId !== null) {
                    $q->orWhere('section_id', $sectionId);
                }
            })
            ->exists();

        if ($hasDirectUnlock) {
            return true;
        }

        if ($classId === null) {
            return false;
        }

        return AttendanceUnlockRequest::activeApproved()
            ->where('tenant_user_id', $user->id)
            ->whereDate('date', $date)
            ->where('class_id', $classId)
            ->where(function (Builder $q) use ($sectionId): void {
                $q->whereNull('section_id');
                if ($sectionId !== null) {
                    $q->orWhere('section_id', $sectionId);
                }
            })
            ->when($attendanceType !== null, fn (Builder $q) => $q->where('attendance_type', $attendanceType))
            ->where(function (Builder $q) use ($periodId): void {
                $q->whereNull('period_id');
                if ($periodId !== null) {
                    $q->orWhere('period_id', $periodId);
                }
            })
            ->exists();
    }

    /**
     * @return list<int>
     */
    private function resolveActiveClassIds(?int $academicYearId = null): array
    {
        $yearId = $academicYearId ?? AcademicYear::active()?->id;

        return SchoolClass::query()
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
