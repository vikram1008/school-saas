<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ParentProfile;
use App\Models\StaffProfile;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        // Already logged in — redirect to dashboard
        if (Auth::guard('tenant')->check()) {
            return redirect()->route('tenant.dashboard');
        }

        $school = tenant();

        return view('tenant.auth.login', compact('school'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required_without:login', 'nullable', 'string'],
            'login' => ['required_without:email', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $inputField = $request->filled('login') ? 'login' : 'email';
        $loginValue = trim($request->input('login', $request->input('email', '')));
        $password = (string) $request->input('password');

        // Check if input is a 10-digit mobile number
        $isMobile = (bool) preg_match('/^[0-9]{10}$/', $loginValue);

        $user = null;
        if ($isMobile) {
            $user = TenantUser::where('email', $loginValue.'@parent.local')
                ->orWhere('email', $loginValue)
                ->first();

            if (! $user) {
                $parent = ParentProfile::where('mobile', $loginValue)
                    ->orWhere('phone', $loginValue)
                    ->first();
                if ($parent?->user_id) {
                    $user = TenantUser::find($parent->user_id);
                }
            }

            if (! $user) {
                $staff = StaffProfile::where('phone', $loginValue)
                    ->orWhere('whatsapp', $loginValue)
                    ->first();
                if ($staff?->user_id) {
                    $user = TenantUser::find($staff->user_id);
                }
            }
        } else {
            $user = TenantUser::where('email', $loginValue)->first();
        }

        if (! $user) {
            return back()
                ->withInput($request->only('email', 'login'))
                ->withErrors([$inputField => 'These credentials do not match our records.']);
        }

        // Check if account is active
        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email', 'login'))
                ->withErrors([$inputField => 'Your account has been deactivated. Contact your school administrator.']);
        }

        // Check if portal module is enabled for parent / student accounts
        $school = tenant();
        if ($user->isParent() && $school && ! $school->hasModule('parent_portal')) {
            return back()
                ->withInput($request->only('email', 'login'))
                ->withErrors([$inputField => 'Parent Portal is not enabled for this school. Please contact your school administrator.']);
        }

        if ($user->isStudent() && $school && ! $school->hasModule('student_portal')) {
            return back()
                ->withInput($request->only('email', 'login'))
                ->withErrors([$inputField => 'Student Portal is not enabled for this school. Please contact your school administrator.']);
        }

        $credentials = [
            'email' => $user->email,
            'password' => $password,
        ];

        if (Auth::guard('tenant')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $authUser = Auth::guard('tenant')->user();

            // Role-based redirect
            return redirect()->intended(route($authUser->getDashboardRoute()));
        }

        return back()
            ->withInput($request->only('email', 'login'))
            ->withErrors([$inputField => 'These credentials do not match our records.']);
    }

    public function logout(Request $request)
    {
        Auth::guard('tenant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login');
    }
}
