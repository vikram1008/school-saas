<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Blocks parents and students from accessing staff/teacher/admin-facing routes.
 * Allows school_admin, teacher, accountant, librarian, receptionist, etc.
 */
class EnsureNotParent
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('tenant')->user();

        if (! $user || $user->isParent() || $user->isStudent()) {
            abort(403, 'You are not authorized to access this area.');
        }

        return $next($request);
    }
}
