<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /**
     * Show the forgot-password helpdesk notice page (self-service reset is disabled).
     */
    public function showLinkRequestForm(): View
    {
        $school = tenant();
        $loginSettings = (object) [
            'school_name' => $school?->school_name ?: __('auth.school_portal_fallback'),
            'school_name_hi' => $school?->school_name_hi ?? '',
            'logo_url' => $school?->logo_url ?? asset('assets/img/school-logo-placeholder.png'),
        ];

        return view('tenant.auth.forgot-password', compact('school', 'loginSettings'));
    }
}
