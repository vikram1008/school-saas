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
    public function __construct(protected LoginCredentialService $credentialService) {}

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

        $matchingStaffUserId = $this->resolveMatchingStaffUserId($mobile);
        $admissionYear = $student->admission_year ? (int) $student->admission_year : (int) now()->year;

        // Check if parent profile/user already exists (same mobile = same family)
        $existingParent = ParentProfile::with('user')
            ->where(function ($query) use ($mobile): void {
                $query->where('mobile', $mobile)
                    ->orWhere('phone', $mobile);
            })
            ->first();

        if (! $existingParent) {
            $legacyUser = TenantUser::where('role', 'parent')
                ->where('email', $mobile.'@parent.local')
                ->first();
            if ($legacyUser) {
                $existingParent = ParentProfile::with('user')->where('user_id', $legacyUser->id)->first();
            }
        }

        if ($existingParent) {
            if ($existingParent->linked_staff_user_id === null && $matchingStaffUserId !== null) {
                $existingParent->update(['linked_staff_user_id' => $matchingStaffUserId]);
            }

            if (! $existingParent->user) {
                $defaultPassword = $this->credentialService->defaultParentPassword($existingParent, $student);
                $user = $this->credentialService->createUserWithUniqueLoginId(
                    role: 'parent',
                    name: $existingParent->full_name ?: 'Parent',
                    firstName: $existingParent->first_name,
                    lastName: $existingParent->last_name,
                    plainPassword: $defaultPassword,
                    year: $admissionYear,
                );
                $existingParent->update(['user_id' => $user->id]);
            } elseif (! $existingParent->user->login_id) {
                $existingParent->user->update([
                    'login_id' => $this->credentialService->generateParentLoginId(
                        $existingParent->first_name,
                        $existingParent->last_name,
                        $admissionYear
                    ),
                ]);
            }

            $this->linkStudentToParent($existingParent, $student, 'father');

            return $existingParent;
        }

        $firstName = $family->father_name
            ? explode(' ', $family->father_name)[0]
            : ($family->guardian_name ? explode(' ', $family->guardian_name)[0] : 'Parent');
        $lastName = $family->father_name
            ? (explode(' ', $family->father_name, 2)[1] ?? '')
            : ($family->guardian_name ? (explode(' ', $family->guardian_name, 2)[1] ?? '') : '');

        $defaultPassword = $this->credentialService->defaultParentPasswordFromDetails(
            firstName: $firstName,
            mobile: $mobile,
            year: $admissionYear,
        );

        // Create new parent user account with generated Login ID and password
        $user = $this->credentialService->createUserWithUniqueLoginId(
            role: 'parent',
            name: $family->father_name ?? $family->guardian_name ?? 'Parent',
            firstName: $firstName,
            lastName: $lastName,
            plainPassword: $defaultPassword,
            year: $admissionYear,
        );

        // Create parent profile
        $parent = ParentProfile::create([
            'user_id' => $user->id,
            'linked_staff_user_id' => $matchingStaffUserId,
            'first_name' => $firstName,
            'first_name_hi' => $family->father_name_hi
                ? explode(' ', $family->father_name_hi)[0]
                : null,
            'last_name' => $lastName,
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
