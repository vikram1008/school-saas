<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ParentProfile;
use App\Models\TenantUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalSwitchController extends Controller
{
    /**
     * Switch an authenticated staff/admin user into their linked Parent Portal session.
     */
    public function switchToParent(Request $request): RedirectResponse
    {
        /** @var TenantUser|null $staffUser */
        $staffUser = Auth::guard('tenant')->user();

        if (! $staffUser || ! $staffUser->isStaffOrAdmin()) {
            abort(403, 'Only staff or school admin accounts can switch to a linked parent portal.');
        }

        $school = tenant();
        if ($school && ! $school->hasModule('parent_portal')) {
            abort(403, 'Parent Portal is not enabled for this school.');
        }

        $parentProfile = $staffUser->resolveSwitchableParentProfile();
        if (! $parentProfile || ! $parentProfile->user) {
            return back()->withErrors([
                'portal' => 'No active linked parent account found for your profile.',
            ]);
        }

        $parentUser = $parentProfile->user;
        $staffUserId = $staffUser->id;

        Auth::guard('tenant')->login($parentUser);
        $request->session()->regenerate();
        $request->session()->put('portal_switch_staff_user_id', $staffUserId);
        $request->session()->put('portal_switch_parent_user_id', $parentUser->id);

        return redirect()->route('tenant.parent-portal.dashboard');
    }

    /**
     * Return from a switched Parent Portal session back to the originating Staff/Admin account.
     */
    public function switchToStaff(Request $request): RedirectResponse
    {
        /** @var TenantUser|null $currentUser */
        $currentUser = Auth::guard('tenant')->user();
        $originStaffId = (int) $request->session()->get('portal_switch_staff_user_id', 0);
        $originParentId = (int) $request->session()->get('portal_switch_parent_user_id', 0);

        if (! $currentUser || ! $currentUser->isParent() || $originStaffId <= 0 || $originParentId !== $currentUser->id) {
            abort(403, 'Unable to return to staff portal.');
        }

        $hasActiveLink = ParentProfile::where('user_id', $currentUser->id)
            ->where('linked_staff_user_id', $originStaffId)
            ->where('is_active', true)
            ->exists();

        if (! $hasActiveLink) {
            abort(403, 'Unable to return to staff portal.');
        }

        $staffUser = TenantUser::where('id', $originStaffId)
            ->where('is_active', true)
            ->first();

        if (! $staffUser || ! $staffUser->isStaffOrAdmin()) {
            abort(403, 'Originating staff account is unavailable.');
        }

        Auth::guard('tenant')->login($staffUser);
        $request->session()->regenerate();
        $request->session()->forget(['portal_switch_staff_user_id', 'portal_switch_parent_user_id']);

        return redirect()->route($staffUser->getDashboardRoute());
    }
}
