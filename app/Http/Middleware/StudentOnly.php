<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('tenant')->user();

        if (! $user || ! $user->isStudent()) {
            abort(403, 'This area is for students only.');
        }

        return $next($request);
    }
}
