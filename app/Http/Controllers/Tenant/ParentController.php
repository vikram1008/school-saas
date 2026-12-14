<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Services\LoginCredentialService;
use App\Services\ParentService;
use App\Services\StaffAccessScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ParentController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected ParentService $parentService,
        protected LoginCredentialService $credentialService,
    ) {}

    public function index(Request $request)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_parents', 'can_manage_parents');

        $scope = app(StaffAccessScope::class);
        $canViewContactInfo = $scope->canViewStudentContactInfo($user);
        $query = ParentProfile::with(['user', 'students'])
            ->orderBy('first_name');

        if (! $scope->hasSchoolWideParentAccess($user)) {
            $query->whereHas('students', fn ($q) => $scope->applyStudentScope($q, $user, forDirectory: true));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $canViewContactInfo): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('login_id', 'like', "%{$search}%"));
                if ($canViewContactInfo) {
                    $q->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $parents = $query->paginate(20)->withQueryString();

        return view('tenant.parents.index', compact('parents', 'canViewContactInfo'));
    }

    public function show(ParentProfile $parent)
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_parents', 'can_manage_parents');

        $scope = app(StaffAccessScope::class);
        $canViewContactInfo = $scope->canViewStudentContactInfo($user);
        $canManageParents = $user->isSchoolAdmin() || $user->hasPermission('can_manage_parents');

        if (! $scope->hasSchoolWideParentAccess($user)) {
            $hasAccessibleChild = $parent->students()
                ->where(fn ($q) => $scope->applyStudentScope($q, $user, forDirectory: true))
                ->exists();

            if (! $hasAccessibleChild) {
                abort(403, 'You can only view parents of students in your assigned classes.');
            }
        }

        $parent->load(['user', 'linkedStaffUser.staffProfile', 'students.class', 'students.section']);

        $canViewStudentLinks = $user->hasAnyPermission('can_view_students', 'can_manage_students');
        $accessibleStudentIds = $canViewStudentLinks
            ? $parent->students
                ->filter(fn (StudentProfile $student): bool => $scope->canAccessStudent($user, $student, forDirectory: true))
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all()
            : [];

        $defaultParentPassword = $this->credentialService->defaultParentPassword($parent, $parent->students->first());

        return view('tenant.parents.show', compact('parent', 'accessibleStudentIds', 'canViewContactInfo', 'canManageParents', 'defaultParentPassword'));
    }

    public function edit(ParentProfile $parent)
    {
        $this->tenantUser()->authorizePermission('can_manage_parents');

        $parent->load(['user', 'linkedStaffUser', 'students']);
        $allStudents = StudentProfile::where('status', 'active')
            ->orderBy('first_name')->get();
        $staffUsers = TenantUser::whereIn('role', array_merge(['school_admin'], TenantUser::STAFF_ROLES))
            ->where('is_active', true)
            ->with('staffProfile')
            ->orderBy('name')
            ->get();

        return view('tenant.parents.edit', compact('parent', 'allStudents', 'staffUsers'));
    }

    public function update(Request $request, ParentProfile $parent)
    {
        $this->tenantUser()->authorizePermission('can_manage_parents');

        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'mobile' => ['required', 'string', 'max:15'],
            'linked_staff_user_id' => [
                'nullable',
                Rule::exists(TenantUser::class, 'id')->where(static function ($query): void {
                    $query->whereIn('role', array_merge(['school_admin'], TenantUser::STAFF_ROLES))
                        ->where('is_active', true);
                }),
            ],
        ]);

        $parent->update(array_merge(
            $request->only([
                'first_name', 'first_name_hi',
                'last_name', 'last_name_hi',
                'relation', 'phone', 'mobile',
                'alternate_phone', 'occupation', 'occupation_hi',
                'address', 'city', 'state', 'pincode',
                'is_active',
            ]),
            [
                'linked_staff_user_id' => $request->filled('linked_staff_user_id')
                    ? (int) $request->input('linked_staff_user_id')
                    : null,
            ]
        ));

        // Update user name
        $parent->user?->update([
            'name' => $request->first_name.' '.$request->last_name,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('tenant.parents.show', $parent)
            ->with('success', 'Parent details updated.');
    }

    public function resetPassword(Request $request, ParentProfile $parent)
    {
        $this->tenantUser()->authorizePermission('can_manage_parents');

        $request->validate([
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (! $parent->user) {
            return redirect()
                ->route('tenant.parents.show', $parent)
                ->with('error', 'No login account found for this parent.');
        }

        $newPassword = $request->filled('password')
            ? $request->password
            : $this->credentialService->defaultParentPassword($parent, $parent->students->first());

        $this->parentService->resetPassword($parent, $newPassword);

        return redirect()
            ->route('tenant.parents.show', $parent)
            ->with('success', 'Password reset to "'.$newPassword.'" successfully.');
    }

    public function linkStudent(Request $request, ParentProfile $parent)
    {
        $this->tenantUser()->authorizePermission('can_manage_parents');

        $request->validate([
            'student_profile_id' => ['required', 'exists:student_profiles,id'],
            'relationship' => ['required', 'in:father,mother,guardian,other'],
        ]);

        $this->parentService->linkStudentToParent(
            $parent,
            StudentProfile::findOrFail($request->student_profile_id),
            $request->relationship
        );

        return redirect()
            ->route('tenant.parents.show', $parent)
            ->with('success', 'Student linked successfully.');
    }

    public function unlinkStudent(ParentProfile $parent, StudentProfile $student)
    {
        $this->tenantUser()->authorizePermission('can_manage_parents');

        ParentStudentLink::where('parent_profile_id', $parent->id)
            ->where('student_profile_id', $student->id)
            ->delete();

        return redirect()
            ->route('tenant.parents.show', $parent)
            ->with('success', 'Student unlinked.');
    }
}
