<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Support\LoginRateLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->hasRole('Super Admin')) {
            return redirect()->route('superadmin.dashboard');
        }

        return view('superadmin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $email = (string) $credentials['email'];
        LoginRateLimiter::ensureIsNotRateLimited($request, 'superadmin', $email, 'email');

        if (Auth::attempt($credentials, false)) {
            // STRICT CHECK: Is this user a SaaS Super Admin?
            if (Auth::user()->hasRole('Super Admin')) {
                LoginRateLimiter::clear($request, 'superadmin', $email);
                $request->session()->regenerate();

                Log::info('Super Admin login succeeded.', [
                    'user_id' => Auth::id(),
                    'email' => $email,
                    'ip' => $request->ip(),
                ]);

                return redirect()->intended(route('superadmin.dashboard'));
            }

            // Kick out non-Super Admin without leaking role/account existence
            $userId = Auth::id();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            LoginRateLimiter::hit($request, 'superadmin', $email);
            Log::warning('Super Admin login denied for non-Super Admin account.', [
                'user_id' => $userId,
                'email' => $email,
                'ip' => $request->ip(),
            ]);

            return back()->withErrors([
                'email' => 'Invalid HQ credentials.',
            ])->onlyInput('email');
        }

        LoginRateLimiter::hit($request, 'superadmin', $email);
        Log::warning('Super Admin login failed.', [
            'email' => $email,
            'ip' => $request->ip(),
        ]);

        return back()->withErrors([
            'email' => 'Invalid HQ credentials.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('superadmin.login');
    }
}
