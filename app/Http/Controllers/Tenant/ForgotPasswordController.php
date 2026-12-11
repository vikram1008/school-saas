<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantUser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        $school = tenant();
        $loginSettings = (object) [
            'school_name' => $school?->school_name ?? 'School Portal',
            'school_name_hi' => $school?->school_name_hi ?? '',
            'logo_url' => $school?->logo_url ?? asset('assets/img/school-logo-placeholder.png'),
        ];

        return view('tenant.auth.forgot-password', compact('school', 'loginSettings'));
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = TenantUser::where('email', $request->email)->first();

        // Return generic success to prevent email enumeration
        if (! $user || ! $user->is_active) {
            return back()->with('status', 'If an active account exists for that email, a password reset link has been sent.');
        }

        $plainToken = Str::random(64);

        DB::connection('tenant')->table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => Hash::make($plainToken),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('tenant.password.reset', [
            'token' => $plainToken,
            'email' => $request->email,
        ]);

        // Attempt to send email; log if driver is log or mail sending is configured
        try {
            Mail::raw("Hello,\n\nYou requested a password reset for your school account.\nClick the link below to reset your password:\n\n{$resetUrl}\n\nThis link will expire in 60 minutes.\nIf you did not request this, please ignore this email.", function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Password Reset Request — '.tenant('school_name'));
            });
        } catch (\Exception $e) {
            \Log::error('Password reset email error: '.$e->getMessage(), ['reset_url' => $resetUrl]);
        }

        return back()->with('status', 'If an active account exists for that email, a password reset link has been sent.');
    }

    public function showResetForm(Request $request, string $token)
    {
        $school = tenant();
        $email = $request->query('email');
        $loginSettings = (object) [
            'school_name' => $school->school_name ?? 'School Portal',
            'school_name_hi' => $school->school_name_hi ?? '',
            'logo_url' => $school->logo ? asset('storage/'.$school->logo) : '',
        ];

        return view('tenant.auth.reset-password', compact('token', 'email', 'school', 'loginSettings'));
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::connection('tenant')->table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (! $record) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Invalid or expired password reset request.']);
        }

        // Check 60 minute expiry
        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::connection('tenant')->table('password_reset_tokens')->where('email', $request->email)->delete();

            return back()->withInput($request->only('email'))->withErrors(['email' => 'This password reset link has expired. Please request a new one.']);
        }

        // Verify token
        if (! Hash::check($request->token, $record->token)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Invalid reset token.']);
        }

        // Update password
        $user = TenantUser::where('email', $request->email)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Delete token
        DB::connection('tenant')->table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('tenant.login')->with('status', 'Your password has been reset successfully! Please sign in with your new password.');
    }
}
