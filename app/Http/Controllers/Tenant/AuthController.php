<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ParentProfile;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Support\LoginRateLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the tenant login form with role-based portal tabs.
     */
    public function showLoginForm(?Request $request = null): View|RedirectResponse
    {
        $request ??= request();

        // Already logged in — redirect to role dashboard
        if (Auth::guard('tenant')->check()) {
            return redirect()->route(Auth::guard('tenant')->user()->getDashboardRoute());
        }

        $school = tenant();
        $portalAvailability = [
            TenantUser::PORTAL_STAFF => true,
            TenantUser::PORTAL_PARENT => $this->isPortalEnabledFor($school, TenantUser::PORTAL_PARENT),
            TenantUser::PORTAL_STUDENT => $this->isPortalEnabledFor($school, TenantUser::PORTAL_STUDENT),
        ];

        $requestedPortal = (string) ($request->old('portal') ?? $request->query('portal', TenantUser::PORTAL_STAFF));
        $activePortal = array_key_exists($requestedPortal, $portalAvailability) && $portalAvailability[$requestedPortal]
            ? $requestedPortal
            : TenantUser::PORTAL_STAFF;

        return view('tenant.auth.login', compact('school', 'portalAvailability', 'activePortal'));
    }

    /**
     * Authenticate a tenant user scoped to the selected portal (when provided).
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'portal' => ['nullable', 'in:staff,parent,student'],
            'email' => ['required_without:login', 'nullable', 'string'],
            'login' => ['required_without:email', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $inputField = $request->filled('login') ? 'login' : 'email';
        $loginValue = trim((string) $request->input('login', $request->input('email', '')));
        $password = (string) $request->input('password');
        $selectedPortal = $request->filled('portal') ? (string) $request->input('portal') : null;
        $school = tenant();
        $throttleScope = 'tenant:'.($school?->id ?? 'default');

        LoginRateLimiter::ensureIsNotRateLimited($request, $throttleScope, $loginValue, $inputField);

        if ($selectedPortal !== null && ! $this->isPortalEnabledFor($school, $selectedPortal)) {
            return $this->loginError($request, $inputField, $this->disabledPortalMessage($selectedPortal));
        }

        $matchedUser = $this->resolveAuthenticatedUser($loginValue, $password, $selectedPortal);

        if (! $matchedUser) {
            if ($selectedPortal !== null) {
                $otherPortalMatch = $this->findPasswordMatchInOtherPortals($loginValue, $password, $selectedPortal);

                if ($otherPortalMatch) {
                    if (! $otherPortalMatch->is_active) {
                        LoginRateLimiter::hit($request, $throttleScope, $loginValue);

                        return $this->loginError($request, $inputField, 'Your account has been deactivated. Contact your school administrator.');
                    }

                    $otherPortal = $otherPortalMatch->portalKey();
                    if (! $this->isPortalEnabledFor($school, $otherPortal)) {
                        return $this->loginError($request, $inputField, $this->disabledPortalMessage($otherPortal));
                    }

                    $label = $this->portalDisplayName($otherPortal);
                    LoginRateLimiter::hit($request, $throttleScope, $loginValue);

                    return $this->loginError(
                        $request,
                        $inputField,
                        "This login belongs to the {$label} portal. Please switch to the {$label} tab to sign in."
                    );
                }
            }

            LoginRateLimiter::hit($request, $throttleScope, $loginValue);

            return $this->loginError($request, $inputField, 'These credentials do not match our records.');
        }

        if (! $matchedUser->is_active) {
            LoginRateLimiter::hit($request, $throttleScope, $loginValue);

            return $this->loginError($request, $inputField, 'Your account has been deactivated. Contact your school administrator.');
        }

        $targetPortal = $matchedUser->portalKey();
        if (! $this->isPortalEnabledFor($school, $targetPortal)) {
            return $this->loginError($request, $inputField, $this->disabledPortalMessage($targetPortal));
        }

        $credentials = [
            'email' => $matchedUser->email,
            'password' => $password,
        ];

        if (Auth::guard('tenant')->attempt($credentials, $request->boolean('remember'))) {
            LoginRateLimiter::clear($request, $throttleScope, $loginValue);
            $request->session()->regenerate();
            $request->session()->forget(['portal_switch_staff_user_id', 'portal_switch_parent_user_id']);

            $authUser = Auth::guard('tenant')->user();

            return redirect()->intended(route($authUser->getDashboardRoute()));
        }

        LoginRateLimiter::hit($request, $throttleScope, $loginValue);

        return $this->loginError($request, $inputField, 'These credentials do not match our records.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('tenant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login');
    }

    private function loginError(Request $request, string $inputField, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->only('email', 'login', 'portal'))
            ->withErrors([$inputField => $message]);
    }

    private function isPortalEnabledFor(?Tenant $school, string $portal): bool
    {
        if (! $school) {
            return true;
        }

        return match ($portal) {
            TenantUser::PORTAL_PARENT => $school->hasModule('parent_portal'),
            TenantUser::PORTAL_STUDENT => $school->hasModule('student_portal'),
            default => true,
        };
    }

    private function disabledPortalMessage(string $portal): string
    {
        return match ($portal) {
            TenantUser::PORTAL_PARENT => 'Parent Portal is not enabled for this school. Please contact your school administrator.',
            TenantUser::PORTAL_STUDENT => 'Student Portal is not enabled for this school. Please contact your school administrator.',
            default => 'This portal is not enabled for this school.',
        };
    }

    private function portalDisplayName(string $portal): string
    {
        return match ($portal) {
            TenantUser::PORTAL_PARENT => 'Parent',
            TenantUser::PORTAL_STUDENT => 'Student',
            default => 'School / Staff',
        };
    }

    /**
     * Resolve a candidate user whose password matches within the selected portal (or across all portals when omitted).
     */
    private function resolveAuthenticatedUser(string $loginValue, string $password, ?string $selectedPortal): ?TenantUser
    {
        $portals = $selectedPortal !== null
            ? [$selectedPortal]
            : [TenantUser::PORTAL_PARENT, TenantUser::PORTAL_STAFF, TenantUser::PORTAL_STUDENT];

        $candidates = collect();
        foreach ($portals as $portal) {
            $candidates = $candidates->merge($this->findCandidatesForPortal($portal, $loginValue));
        }

        $candidates = $candidates->unique('id')->values();

        return $candidates->first(
            static fn (TenantUser $candidate): bool => Hash::check($password, $candidate->password)
        );
    }

    private function findPasswordMatchInOtherPortals(string $loginValue, string $password, string $selectedPortal): ?TenantUser
    {
        $otherPortals = array_values(array_diff(
            [TenantUser::PORTAL_STAFF, TenantUser::PORTAL_PARENT, TenantUser::PORTAL_STUDENT],
            [$selectedPortal]
        ));

        foreach ($otherPortals as $portal) {
            $match = $this->findCandidatesForPortal($portal, $loginValue)
                ->first(static fn (TenantUser $candidate): bool => Hash::check($password, $candidate->password));

            if ($match) {
                return $match;
            }
        }

        return null;
    }

    /**
     * Find all candidate users for the specified portal and login identifier.
     *
     * @return Collection<int, TenantUser>
     */
    private function findCandidatesForPortal(string $portal, string $loginValue): Collection
    {
        $isMobile = (bool) preg_match('/^[0-9]{10}$/', $loginValue);

        if ($portal === TenantUser::PORTAL_STAFF) {
            $staffRoles = array_merge(['school_admin'], TenantUser::STAFF_ROLES);
            $candidates = TenantUser::whereIn('role', $staffRoles)
                ->where('email', $loginValue)
                ->get();

            $profileUserIds = $isMobile
                ? StaffProfile::where('phone', $loginValue)
                    ->orWhere('whatsapp', $loginValue)
                    ->pluck('user_id')
                : StaffProfile::where('employee_code', $loginValue)
                    ->pluck('user_id');

            $profileUserIds = $profileUserIds->filter()->unique()->values()->all();
            if ($profileUserIds !== []) {
                $candidates = $candidates->merge(
                    TenantUser::whereIn('id', $profileUserIds)
                        ->whereIn('role', $staffRoles)
                        ->get()
                );
            }

            return $candidates->unique('id')->sortByDesc('is_active')->values();
        }

        if ($portal === TenantUser::PORTAL_PARENT) {
            $candidates = TenantUser::where('role', 'parent')
                ->where('email', $loginValue)
                ->get();

            if ($isMobile) {
                $byMobileEmail = TenantUser::where('role', 'parent')
                    ->where(static function ($query) use ($loginValue): void {
                        $query->where('email', $loginValue.'@parent.local')
                            ->orWhere('email', $loginValue);
                    })
                    ->get();

                $profileUserIds = ParentProfile::where('mobile', $loginValue)
                    ->orWhere('phone', $loginValue)
                    ->pluck('user_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $byProfile = $profileUserIds !== []
                    ? TenantUser::whereIn('id', $profileUserIds)->where('role', 'parent')->get()
                    : collect();

                $candidates = $candidates->merge($byMobileEmail)->merge($byProfile);
            }

            return $candidates->unique('id')->sortByDesc('is_active')->values();
        }

        if ($portal === TenantUser::PORTAL_STUDENT) {
            $candidates = TenantUser::where('role', 'student')
                ->where('email', $loginValue)
                ->get();

            $profileUserIds = StudentProfile::where('admission_number', $loginValue)
                ->pluck('user_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($profileUserIds !== []) {
                $candidates = $candidates->merge(
                    TenantUser::whereIn('id', $profileUserIds)
                        ->where('role', 'student')
                        ->get()
                );
            }

            return $candidates->unique('id')->sortByDesc('is_active')->values();
        }

        return collect();
    }
}
