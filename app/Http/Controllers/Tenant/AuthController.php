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
    private const GENERIC_LOGIN_ERROR = 'These credentials do not match our records.';

    /**
     * Show the parent & student login form with role-based portal tabs.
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
            TenantUser::PORTAL_PARENT => $this->isPortalEnabledFor($school, TenantUser::PORTAL_PARENT),
            TenantUser::PORTAL_STUDENT => $this->isPortalEnabledFor($school, TenantUser::PORTAL_STUDENT),
        ];

        $requestedPortal = (string) ($request->old('portal') ?? $request->query('portal', TenantUser::PORTAL_PARENT));
        if (array_key_exists($requestedPortal, $portalAvailability) && $portalAvailability[$requestedPortal]) {
            $activePortal = $requestedPortal;
        } elseif ($portalAvailability[TenantUser::PORTAL_PARENT]) {
            $activePortal = TenantUser::PORTAL_PARENT;
        } elseif ($portalAvailability[TenantUser::PORTAL_STUDENT]) {
            $activePortal = TenantUser::PORTAL_STUDENT;
        } else {
            $activePortal = null;
        }

        return view('tenant.auth.login', compact('school', 'portalAvailability', 'activePortal'));
    }

    /**
     * Show the dedicated school admin & staff login form.
     */
    public function showStaffLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('tenant')->check()) {
            return redirect()->route(Auth::guard('tenant')->user()->getDashboardRoute());
        }

        $school = tenant();

        return view('tenant.auth.staff-login', compact('school'));
    }

    /**
     * Authenticate a parent or student user scoped to the family login page.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'portal' => ['nullable', 'in:parent,student'],
            'email' => ['required_without:login', 'nullable', 'string'],
            'login' => ['required_without:email', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        return $this->authenticateForPortals(
            $request,
            [TenantUser::PORTAL_PARENT, TenantUser::PORTAL_STUDENT]
        );
    }

    /**
     * Authenticate a school admin or staff user scoped to the staff login page.
     */
    public function staffLogin(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required_without:login', 'nullable', 'string'],
            'login' => ['required_without:email', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        return $this->authenticateForPortals(
            $request,
            [TenantUser::PORTAL_STAFF],
            TenantUser::PORTAL_STAFF
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        $isStaffPortal = Auth::guard('tenant')->user()?->portalKey() === TenantUser::PORTAL_STAFF;

        Auth::guard('tenant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isStaffPortal ? 'tenant.staff.login' : 'tenant.login');
    }

    /**
     * Authenticate a tenant user against the allowed portals for the current login endpoint.
     *
     * @param  list<string>  $allowedPortals
     */
    private function authenticateForPortals(Request $request, array $allowedPortals, ?string $forcedPortal = null): RedirectResponse
    {
        $inputField = $request->filled('login') ? 'login' : 'email';
        $loginValue = trim((string) $request->input('login', $request->input('email', '')));
        $password = (string) $request->input('password');
        $selectedPortal = $forcedPortal ?? ($request->filled('portal') ? (string) $request->input('portal') : null);
        $school = tenant();
        $throttleScope = 'tenant:'.($school?->id ?? 'default');

        LoginRateLimiter::ensureIsNotRateLimited($request, $throttleScope, $loginValue, $inputField);

        if ($selectedPortal !== null && ! $this->isPortalEnabledFor($school, $selectedPortal)) {
            return $this->loginError($request, $inputField, $this->disabledPortalMessage($selectedPortal));
        }

        $enabledPortals = array_values(array_filter(
            $allowedPortals,
            fn (string $portal): bool => $this->isPortalEnabledFor($school, $portal)
        ));

        if ($enabledPortals === []) {
            return $this->loginError(
                $request,
                $inputField,
                'Parent and Student portals are not enabled for this school. Please contact your school administrator.'
            );
        }

        $portalsToSearch = $selectedPortal !== null ? [$selectedPortal] : $enabledPortals;
        $matchedUser = $this->resolveAuthenticatedUser($loginValue, $password, $portalsToSearch);

        if (! $matchedUser || ! $matchedUser->is_active) {
            LoginRateLimiter::hit($request, $throttleScope, $loginValue);

            return $this->loginError($request, $inputField, self::GENERIC_LOGIN_ERROR);
        }

        $targetPortal = $matchedUser->portalKey();
        if (! $this->isPortalEnabledFor($school, $targetPortal)) {
            return $this->loginError($request, $inputField, $this->disabledPortalMessage($targetPortal));
        }

        $credentials = [
            'id' => $matchedUser->id,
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

        return $this->loginError($request, $inputField, self::GENERIC_LOGIN_ERROR);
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

    /**
     * Resolve a candidate user whose password matches within the given portals.
     *
     * @param  list<string>  $portals
     */
    private function resolveAuthenticatedUser(string $loginValue, string $password, array $portals): ?TenantUser
    {
        $candidates = collect();
        foreach ($portals as $portal) {
            $candidates = $candidates->merge($this->findCandidatesForPortal($portal, $loginValue));
        }

        $candidates = $candidates->unique('id')->values();

        return $candidates->first(
            static fn (TenantUser $candidate): bool => Hash::check($password, $candidate->password)
        );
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
            $normalizedLogin = strtoupper($loginValue);
            $candidates = TenantUser::where('role', 'parent')
                ->where(static function ($query) use ($loginValue, $normalizedLogin): void {
                    $query->where('login_id', $normalizedLogin)
                        ->orWhere('login_id', $loginValue)
                        ->orWhere('email', $loginValue);
                })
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
            $normalizedLogin = strtoupper($loginValue);
            $candidates = TenantUser::where('role', 'student')
                ->where(static function ($query) use ($loginValue, $normalizedLogin): void {
                    $query->where('login_id', $normalizedLogin)
                        ->orWhere('login_id', $loginValue)
                        ->orWhere('email', $loginValue);
                })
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
