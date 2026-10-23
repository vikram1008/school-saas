<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

/**
 * When the request comes through path-based tenant routing (/school/{tenant}/...),
 * this middleware overrides the route URL generator so that all route('tenant.xxx')
 * calls in Blade views automatically generate path-based URLs instead of domain-based ones.
 *
 * This avoids having to change any existing Blade templates.
 *
 * How it works:
 *  - Detects path-based access by checking if the request path starts with /school/
 *  - Collects all 'path.tenant.*' route names and maps them back to 'tenant.*'
 *  - Swaps the URL generator's route collection so 'tenant.*' names resolve
 *    to path-based routes instead of domain-based ones
 */
class PathTenantRouteResolver
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = tenant();

        if (! $tenant) {
            return $next($request);
        }

        $isPathBased = str_starts_with($request->getPathInfo(), '/school/');

        // Share access mode with all views
        view()->share('tenantPathMode', $isPathBased);
        view()->share('tenantSlug', $tenant->id);

        if ($isPathBased) {
            // Set URL default so {tenant} parameter is auto-filled in route() calls
            URL::defaults(['tenant' => $tenant->id]);

            // Remap 'tenant.*' named routes to their 'path.tenant.*' equivalents
            // so existing route('tenant.xxx') calls in Blade views generate correct URLs
            $router = app('router');
            $routes = $router->getRoutes();

            $ref = new \ReflectionProperty($routes, 'nameList');
            $nameList = $ref->getValue($routes);

            foreach ($routes->getRoutesByName() as $name => $route) {
                if (str_starts_with($name, 'path.tenant.')) {
                    $originalName = substr($name, 5); // Remove 'path.' prefix → 'tenant.xxx'
                    $nameList[$originalName] = $route;
                }
            }

            $ref->setValue($routes, $nameList);
        }

        return $next($request);
    }
}
