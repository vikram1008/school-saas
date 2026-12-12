<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Show the change-password form for the authenticated Super Admin.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('superadmin.account.password', compact('user'));
    }

    /**
     * Update the authenticated Super Admin password after verifying the current one.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return redirect()
            ->route('superadmin.account.password.edit')
            ->with('success', 'Your password has been updated successfully.');
    }
}
