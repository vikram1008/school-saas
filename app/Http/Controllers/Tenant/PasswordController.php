<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Http\Requests\Tenant\UpdatePasswordRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordController extends Controller
{
    use TenantAuthorization;

    /**
     * Show the change-password form for the authenticated tenant user.
     */
    public function edit(): View
    {
        $user = $this->tenantUser();

        return view('tenant.account.password', compact('user'));
    }

    /**
     * Update the authenticated tenant user's password after verifying the current one.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $this->tenantUser();

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        $request->session()->regenerate();

        ActivityLogger::log(
            action: 'password_changed',
            description: 'Changed own account password',
            subject: $user,
            properties: ['role' => $user->role]
        );

        return redirect()
            ->route('tenant.account.password.edit')
            ->with('success', 'Your password has been updated successfully.');
    }
}
