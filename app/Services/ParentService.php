<?php

namespace App\Services;

use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Support\Facades\Hash;

class ParentService
{
    /**
     * Auto-create parent account when student is admitted.
     * Called from StudentController@store
     */
    public function createFromStudent(StudentProfile $student): ?ParentProfile
    {
        $family = $student->familyDetail;
        if (! $family) {
            return null;
        }

        // Use father's mobile as primary login
        $mobile = $family->father_mobile
            ?? $family->mother_mobile
            ?? $family->guardian_mobile;

        if (! $mobile) {
            return null;
        }

        // Check if parent user already exists (same mobile = same family)
        $existingUser = TenantUser::where('email', $mobile.'@parent.local')->first();
        $matchingStaffUserId = $this->resolveMatchingStaffUserId($mobile);

        if ($existingUser) {
            // Link existing parent to this student
            $parent = ParentProfile::where('user_id', $existingUser->id)->first();
            if ($parent) {
                if ($parent->linked_staff_user_id === null && $matchingStaffUserId !== null) {
                    $parent->update(['linked_staff_user_id' => $matchingStaffUserId]);
                }

                $this->linkStudentToParent($parent, $student, 'father');

                return $parent;
            }
        }

        // Create new parent user account
        // Default password = student's admission number
        $user = TenantUser::create([
            'name' => $family->father_name ?? $family->guardian_name ?? 'Parent',
            'email' => $mobile.'@parent.local',
            'password' => Hash::make($student->admission_number),
            'role' => 'parent',
            'is_active' => true,
        ]);

        // Create parent profile
        $parent = ParentProfile::create([
            'user_id' => $user->id,
            'linked_staff_user_id' => $matchingStaffUserId,
            'first_name' => $family->father_name
                ? explode(' ', $family->father_name)[0]
                : ($family->guardian_name ? explode(' ', $family->guardian_name)[0] : 'Parent'),
            'first_name_hi' => $family->father_name_hi
                ? explode(' ', $family->father_name_hi)[0]
                : null,
            'last_name' => $family->father_name
                ? (explode(' ', $family->father_name, 2)[1] ?? '')
                : '',
            'last_name_hi' => $family->father_name_hi
                ? (explode(' ', $family->father_name_hi, 2)[1] ?? null)
                : null,
            'relation' => 'father',
            'phone' => $family->father_mobile,
            'mobile' => $mobile,
            'occupation' => $family->father_occupation,
            'occupation_hi' => $family->father_occupation_hi,
            'is_active' => true,
        ]);

        // Link to student
        $this->linkStudentToParent($parent, $student, 'father');

        return $parent;
    }

    public function linkStudentToParent(
        ParentProfile $parent,
        StudentProfile $student,
        string $relationship = 'father'
    ): void {
        ParentStudentLink::updateOrCreate(
            [
                'parent_profile_id' => $parent->id,
                'student_profile_id' => $student->id,
            ],
            [
                'relationship' => $relationship,
                'is_primary' => true,
            ]
        );

        // Update student's parent_profile_id
        $student->update(['parent_profile_id' => $parent->id]);
    }

    /**
     * Resolve a unique active staff/admin user ID matching the given mobile number.
     */
    public function resolveMatchingStaffUserId(?string $mobile): ?int
    {
        $normalized = trim((string) $mobile);
        if ($normalized === '') {
            return null;
        }

        $matchingUserIds = StaffProfile::with('user')
            ->where('status', 'active')
            ->where(function ($query) use ($normalized): void {
                $query->where('phone', $normalized)
                    ->orWhere('whatsapp', $normalized);
            })
            ->get()
            ->filter(static fn (StaffProfile $staff): bool => (bool) ($staff->user && $staff->user->is_active && $staff->user->isStaffOrAdmin()))
            ->pluck('user_id')
            ->unique()
            ->values();

        return $matchingUserIds->count() === 1 ? (int) $matchingUserIds->first() : null;
    }

    /**
     * Link existing unlinked parent profiles that match a staff member's phone or WhatsApp.
     */
    public function syncMatchingParentLinksForStaff(StaffProfile $staff): void
    {
        $staff->loadMissing('user');

        if ($staff->status !== 'active' || ! $staff->user || ! $staff->user->is_active || ! $staff->user->isStaffOrAdmin()) {
            return;
        }

        $phones = collect([$staff->phone, $staff->whatsapp])
            ->map(static fn (?string $value): string => trim((string) $value))
            ->filter()
            ->unique()
            ->values();

        foreach ($phones as $phone) {
            if ($this->resolveMatchingStaffUserId($phone) !== $staff->user_id) {
                continue;
            }

            ParentProfile::whereNull('linked_staff_user_id')
                ->where(function ($query) use ($phone): void {
                    $query->where('mobile', $phone)
                        ->orWhere('phone', $phone);
                })
                ->update(['linked_staff_user_id' => $staff->user_id]);
        }
    }

    /**
     * Reset parent password to student's admission number
     */
    public function resetPassword(ParentProfile $parent, string $newPassword): void
    {
        $parent->user->update([
            'password' => Hash::make($newPassword),
        ]);
    }
}
