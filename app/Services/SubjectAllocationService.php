<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SectionSubjectTeacher;
use App\Models\StaffProfile;
use App\Models\StaffSubjectAssignment;
use Illuminate\Support\Collection;

/**
 * Single source of truth for reading and synchronizing teacher-to-subject
 * assignments across ClassSubject, SectionSubjectTeacher, and StaffSubjectAssignment.
 */
class SubjectAllocationService
{
    /**
     * Resolve deduplicated active-year subject allocations for a staff profile,
     * used identically by both staff profile display and staff edit prefill.
     *
     * @return Collection<int, array{
     *     class_id: int,
     *     class_name: string,
     *     section_id: ?int,
     *     section_name: string,
     *     subject_name: string,
     *     subject_name_hi: ?string,
     *     periods_per_week: ?int,
     *     source: string
     * }>
     */
    public function allocationsForStaff(StaffProfile $staff, ?AcademicYear $activeYear = null): Collection
    {
        $activeYear ??= AcademicYear::active();
        $activeClasses = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)->orderBy('order')->get()->keyBy('id')
            : SchoolClass::orderBy('order')->get()->keyBy('id');

        if ($activeClasses->isEmpty()) {
            return collect();
        }

        $activeClassIds = $activeClasses->keys()->all();
        $sectionsById = Section::whereIn('class_id', $activeClassIds)
            ->orderBy('order')
            ->get()
            ->keyBy('id');

        $classSubjects = ClassSubject::whereIn('class_id', $activeClassIds)
            ->where('teacher_id', $staff->id)
            ->where('is_active', true)
            ->orderBy('class_id')
            ->orderBy('sort_order')
            ->get();

        $allSectionOverrides = SectionSubjectTeacher::whereIn('class_id', $activeClassIds)
            ->get()
            ->groupBy(fn (SectionSubjectTeacher $row): string => $this->subjectKey((int) $row->class_id, $row->subject_name));

        $subjectMetaByKey = ClassSubject::whereIn('class_id', $activeClassIds)
            ->get()
            ->keyBy(fn (ClassSubject $cs): string => $this->subjectKey((int) $cs->class_id, $cs->subject_name));

        $items = collect();
        $seenSectionKeys = [];
        $seenClassWideKeys = [];

        // 1. Class-level assignments (deferring to SectionSubjectTeacher overrides if configured)
        foreach ($classSubjects as $cs) {
            $cid = (int) $cs->class_id;
            $subjKey = $this->subjectKey($cid, $cs->subject_name);
            $overrides = $allSectionOverrides->get($subjKey, collect());

            if ($overrides->isNotEmpty()) {
                // Only collapse to "All" if every section of this class is assigned to this staff user
                $classSections = $sectionsById->where('class_id', $cid);
                $allSectionsAssignedToThisStaff = $staff->user_id
                    && $classSections->isNotEmpty()
                    && $classSections->every(function (Section $sec) use ($overrides, $staff): bool {
                        $match = $overrides->firstWhere('section_id', $sec->id);

                        return $match && (int) $match->user_id === (int) $staff->user_id;
                    });

                if (! $allSectionsAssignedToThisStaff) {
                    continue;
                }
            }

            $seenClassWideKeys[$subjKey] = true;
            $items->push([
                'class_id' => $cid,
                'class_name' => $activeClasses->get($cid)?->name ?? '—',
                'section_id' => null,
                'section_name' => 'All',
                'subject_name' => $cs->subject_name,
                'subject_name_hi' => $cs->subject_name_hi,
                'periods_per_week' => $cs->periods_per_week,
                'source' => 'curriculum',
            ]);
        }

        // 2. Per-section overrides for this staff user (when not already collapsed to class-wide)
        if ($staff->user_id) {
            $userSectionRows = SectionSubjectTeacher::whereIn('class_id', $activeClassIds)
                ->where('user_id', $staff->user_id)
                ->orderBy('class_id')
                ->orderBy('section_id')
                ->get();

            foreach ($userSectionRows as $sst) {
                $cid = (int) $sst->class_id;
                $sid = $sst->section_id ? (int) $sst->section_id : null;
                $subjKey = $this->subjectKey($cid, $sst->subject_name);

                if (isset($seenClassWideKeys[$subjKey])) {
                    continue;
                }

                $secKey = $subjKey.'|'.($sid ?? 'all');
                if (isset($seenSectionKeys[$secKey])) {
                    continue;
                }
                $seenSectionKeys[$secKey] = true;

                $meta = $subjectMetaByKey->get($subjKey);
                $items->push([
                    'class_id' => $cid,
                    'class_name' => $activeClasses->get($cid)?->name ?? '—',
                    'section_id' => $sid,
                    'section_name' => $sid ? ($sectionsById->get($sid)?->name ?? '—') : 'All',
                    'subject_name' => $sst->subject_name,
                    'subject_name_hi' => $meta?->subject_name_hi,
                    'periods_per_week' => $meta?->periods_per_week,
                    'source' => 'section',
                ]);
            }
        }

        // 3. Direct StaffSubjectAssignment rows not already represented above
        $profileAssignments = $staff->relationLoaded('subjectAssignments')
            ? $staff->subjectAssignments
            : $staff->subjectAssignments()->get();

        foreach ($profileAssignments as $assignment) {
            $cid = (int) $assignment->class_id;
            if (! $activeClasses->has($cid)) {
                continue;
            }

            $sid = $assignment->section_id ? (int) $assignment->section_id : null;
            $subjKey = $this->subjectKey($cid, $assignment->subject_name);

            if ($sid === null && isset($seenClassWideKeys[$subjKey])) {
                continue;
            }

            $secKey = $subjKey.'|'.($sid ?? 'all');
            if (isset($seenSectionKeys[$secKey]) || ($sid !== null && isset($seenClassWideKeys[$subjKey]))) {
                continue;
            }

            $seenSectionKeys[$secKey] = true;
            if ($sid === null) {
                $seenClassWideKeys[$subjKey] = true;
            }

            $meta = $subjectMetaByKey->get($subjKey);
            $items->push([
                'class_id' => $cid,
                'class_name' => $activeClasses->get($cid)?->name ?? '—',
                'section_id' => $sid,
                'section_name' => $sid ? ($sectionsById->get($sid)?->name ?? '—') : 'All',
                'subject_name' => $assignment->subject_name,
                'subject_name_hi' => $assignment->subject_name_hi ?? $meta?->subject_name_hi,
                'periods_per_week' => $meta?->periods_per_week,
                'source' => 'profile',
            ]);
        }

        return $items->sortBy([
            fn (array $item): int => (int) ($activeClasses->get($item['class_id'])?->order ?? 9999),
            fn (array $item): string => $item['subject_name'],
            fn (array $item): string => $item['section_name'],
        ])->values();
    }

    /**
     * Save subject assignments submitted from Staff create/edit and synchronize
     * ClassSubject, SectionSubjectTeacher, and StaffSubjectAssignment consistently.
     *
     * @param  array<int, array<string, mixed>>  $rawAssignments
     */
    public function syncFromStaffForm(StaffProfile $staff, array $rawAssignments, ?AcademicYear $activeYear = null): void
    {
        $activeYear ??= AcademicYear::active();
        $activeClassIds = $activeYear
            ? SchoolClass::where('academic_year_id', $activeYear->id)->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : SchoolClass::pluck('id')->map(fn ($id): int => (int) $id)->all();

        $normalized = [];
        foreach ($rawAssignments as $row) {
            $classId = isset($row['class_id']) && is_numeric($row['class_id']) ? (int) $row['class_id'] : 0;
            $subjectName = trim((string) ($row['subject_name'] ?? ''));
            if ($classId <= 0 || $subjectName === '') {
                continue;
            }

            $sectionId = isset($row['section_id']) && is_numeric($row['section_id']) ? (int) $row['section_id'] : null;
            $subjectNameHi = isset($row['subject_name_hi']) && trim((string) $row['subject_name_hi']) !== ''
                ? trim((string) $row['subject_name_hi'])
                : null;

            $dedupeKey = $this->subjectKey($classId, $subjectName).'|'.($sectionId ?? 'all');
            $normalized[$dedupeKey] = [
                'class_id' => $classId,
                'section_id' => $sectionId,
                'subject_name' => $subjectName,
                'subject_name_hi' => $subjectNameHi,
            ];
        }

        // 1. Replace StaffSubjectAssignment rows
        $staff->subjectAssignments()->delete();
        foreach ($normalized as $entry) {
            StaffSubjectAssignment::create([
                'staff_profile_id' => $staff->id,
                'class_id' => $entry['class_id'],
                'section_id' => $entry['section_id'],
                'subject_name' => $entry['subject_name'],
                'subject_name_hi' => $entry['subject_name_hi'],
            ]);
        }

        if ($activeClassIds === []) {
            return;
        }

        // 2. Clear active-year ClassSubject & SectionSubjectTeacher links owned by this staff member
        //    before applying the updated set so removals propagate cleanly everywhere.
        $desiredClassWideKeys = [];
        $desiredSectionKeys = [];
        foreach ($normalized as $entry) {
            if (! in_array($entry['class_id'], $activeClassIds, true)) {
                continue;
            }
            if ($entry['section_id'] === null) {
                $desiredClassWideKeys[$this->subjectKey($entry['class_id'], $entry['subject_name'])] = true;
            } else {
                $desiredSectionKeys[$this->subjectKey($entry['class_id'], $entry['subject_name']).'|'.$entry['section_id']] = true;
            }
        }

        ClassSubject::whereIn('class_id', $activeClassIds)
            ->where('teacher_id', $staff->id)
            ->get()
            ->each(function (ClassSubject $cs) use ($desiredClassWideKeys): void {
                $key = $this->subjectKey((int) $cs->class_id, $cs->subject_name);
                if (! isset($desiredClassWideKeys[$key])) {
                    $cs->update(['teacher_id' => null]);
                }
            });

        if ($staff->user_id) {
            SectionSubjectTeacher::whereIn('class_id', $activeClassIds)
                ->where('user_id', $staff->user_id)
                ->get()
                ->each(function (SectionSubjectTeacher $sst) use ($desiredSectionKeys): void {
                    $key = $this->subjectKey((int) $sst->class_id, $sst->subject_name).'|'.($sst->section_id ?? 'all');
                    if (! isset($desiredSectionKeys[$key])) {
                        $sst->delete();
                    }
                });
        }

        // 3. Upsert ClassSubject & SectionSubjectTeacher for each submitted row
        foreach ($normalized as $entry) {
            $classId = $entry['class_id'];
            $sectionId = $entry['section_id'];
            $subjectName = $entry['subject_name'];
            $subjectNameHi = $entry['subject_name_hi'];

            $classSubject = ClassSubject::where('class_id', $classId)
                ->whereRaw('LOWER(TRIM(subject_name)) = ?', [mb_strtolower($subjectName)])
                ->first();

            if (! $classSubject) {
                $classSubject = ClassSubject::create([
                    'class_id' => $classId,
                    'subject_name' => $subjectName,
                    'subject_name_hi' => $subjectNameHi,
                    'teacher_id' => $sectionId === null ? $staff->id : null,
                    'periods_per_week' => 5,
                    'sort_order' => (ClassSubject::where('class_id', $classId)->max('sort_order') ?? 0) + 1,
                    'is_active' => true,
                ]);
            } elseif ($sectionId === null) {
                $classSubject->update([
                    'teacher_id' => $staff->id,
                    'is_active' => true,
                ]);
            }

            if ($sectionId === null) {
                // Class-wide assignment clears stale section-specific overrides for this subject
                SectionSubjectTeacher::where('class_id', $classId)
                    ->whereRaw('LOWER(TRIM(subject_name)) = ?', [mb_strtolower($subjectName)])
                    ->delete();
            } elseif ($staff->user_id) {
                SectionSubjectTeacher::updateOrCreate(
                    [
                        'class_id' => $classId,
                        'section_id' => $sectionId,
                        'subject_name' => $classSubject->subject_name,
                    ],
                    [
                        'user_id' => $staff->user_id,
                    ]
                );
            }
        }
    }

    /**
     * Synchronize StaffSubjectAssignment and SectionSubjectTeacher when a subject
     * teacher is assigned or changed from the Subjects -> Assign page.
     */
    public function syncFromClassSubject(ClassSubject $classSubject, ?int $sectionId = null, ?int $overrideTeacherId = null): void
    {
        $classId = (int) $classSubject->class_id;
        $subjectName = $classSubject->subject_name;
        $normalized = mb_strtolower(trim($subjectName));

        if ($sectionId !== null) {
            $teacherId = $overrideTeacherId;
            $staff = $teacherId ? StaffProfile::find($teacherId) : null;

            // Remove old section-specific StaffSubjectAssignment for this (class, section, subject)
            StaffSubjectAssignment::where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
                ->delete();

            if ($staff) {
                if ($staff->user_id) {
                    SectionSubjectTeacher::updateOrCreate(
                        [
                            'class_id' => $classId,
                            'section_id' => $sectionId,
                            'subject_name' => $subjectName,
                        ],
                        [
                            'user_id' => $staff->user_id,
                        ]
                    );
                }

                StaffSubjectAssignment::updateOrCreate(
                    [
                        'staff_profile_id' => $staff->id,
                        'class_id' => $classId,
                        'section_id' => $sectionId,
                        'subject_name' => $subjectName,
                    ],
                    [
                        'subject_name_hi' => $classSubject->subject_name_hi,
                    ]
                );
            } else {
                SectionSubjectTeacher::where('class_id', $classId)
                    ->where('section_id', $sectionId)
                    ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
                    ->delete();
            }

            return;
        }

        // Class-wide assignment: remove stale section overrides and previous class-wide StaffSubjectAssignment
        SectionSubjectTeacher::where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
            ->delete();

        StaffSubjectAssignment::where('class_id', $classId)
            ->whereNull('section_id')
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
            ->delete();

        if ($classSubject->teacher_id) {
            StaffSubjectAssignment::updateOrCreate(
                [
                    'staff_profile_id' => $classSubject->teacher_id,
                    'class_id' => $classId,
                    'section_id' => null,
                    'subject_name' => $subjectName,
                ],
                [
                    'subject_name_hi' => $classSubject->subject_name_hi,
                ]
            );
        }
    }

    /**
     * Clean up related assignments when a ClassSubject is renamed or deleted.
     */
    public function renameSubject(int $classId, string $oldName, string $newName, ?string $newNameHi): void
    {
        $normalizedOld = mb_strtolower(trim($oldName));

        SectionSubjectTeacher::where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalizedOld])
            ->update(['subject_name' => $newName]);

        StaffSubjectAssignment::where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalizedOld])
            ->update([
                'subject_name' => $newName,
                'subject_name_hi' => $newNameHi,
            ]);
    }

    /**
     * Remove all teacher assignments tied to a deleted ClassSubject.
     */
    public function removeSubjectAllocations(int $classId, string $subjectName): void
    {
        $normalized = mb_strtolower(trim($subjectName));

        SectionSubjectTeacher::where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
            ->delete();

        StaffSubjectAssignment::where('class_id', $classId)
            ->whereRaw('LOWER(TRIM(subject_name)) = ?', [$normalized])
            ->delete();
    }

    private function subjectKey(int $classId, string $subjectName): string
    {
        return $classId.'|'.mb_strtolower(trim($subjectName));
    }
}
