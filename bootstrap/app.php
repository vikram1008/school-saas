<?php

use App\Http\Middleware\CheckModuleAccess;
use App\Http\Middleware\CheckStaffPermission;
use App\Http\Middleware\CheckSubscriptionStatus;
use App\Http\Middleware\EnsureNotParent;
use App\Http\Middleware\ParentOnly;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocaleFromCookie;
use App\Http\Middleware\StudentOnly;
use App\Http\Middleware\TenantAdminOnly;
use App\Http\Middleware\TenantAssetUrl;
use App\Support\LocaleManager;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: [
            LocaleManager::COOKIE_NAME,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            SetLocaleFromCookie::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'check.subscription' => CheckSubscriptionStatus::class,
            'tenant.assets' => TenantAssetUrl::class,
            'tenant.admin' => TenantAdminOnly::class,
            'parent.only' => ParentOnly::class,
            'student.only' => StudentOnly::class,
            'not.parent' => EnsureNotParent::class,
            'staff.permission' => CheckStaffPermission::class,
            'module' => CheckModuleAccess::class,
        ]);

        // Smart Unauthenticated Redirect Logic
        $middleware->redirectGuestsTo(function (Request $request) {

            if ($request->is('superadmin') || $request->is('superadmin/*')) {
                return route('superadmin.login');
            }

            // Path-based tenant access: /school/{tenant}/...
            if ($request->is('school/*')) {
                $segments = $request->segments();
                $tenantSlug = $segments[1] ?? null;
                if ($tenantSlug) {
                    return url('/school/'.$tenantSlug.'/login');
                }
            }

            return url('/login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            // Tenant subdomain or path → redirect to tenant login
            if (tenant()) {
                // Path-based access: /school/{tenant}/login
                if (str_starts_with($request->getPathInfo(), '/school/')) {
                    return redirect('/school/'.tenant('id').'/login');
                }

                // Domain-based access
                return redirect()->route('tenant.login');
            }

            // Central → redirect to super admin login
            return redirect()->route('superadmin.login');
        });

        $exceptions->render(function (TenantCouldNotBeIdentifiedException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'School not found.'], 404);
            }

            abort(404, 'School not found.');
        });
    })
    ->create();
