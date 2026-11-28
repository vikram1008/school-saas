<?php

namespace App\Http\Middleware;

use App\Support\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModuleAccess
{
    /**
     * Handle an incoming request by verifying that at least one required module is enabled.
     *
     * Usage in routes:
     *   ->middleware('module:library')
     *   ->middleware('module:student_attendance,staff_attendance')
     */
    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        $tenant = tenant();

        if (! $tenant || $modules === []) {
            return $next($request);
        }

        if (ModuleRegistry::anyEnabledFor($tenant, ...$modules)) {
            return $next($request);
        }

        $moduleLabels = array_map(
            static fn (string $key): string => ModuleRegistry::label($key),
            $modules
        );
        $moduleName = implode(' / ', $moduleLabels);

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Module disabled.',
                'message' => "{$moduleName} is not enabled for this school.",
                'modules' => $modules,
            ], 403);
        }

        return response()->view('tenant.errors.module-disabled', [
            'school' => $tenant,
            'moduleName' => $moduleName,
            'modules' => $modules,
        ], 403);
    }
}
