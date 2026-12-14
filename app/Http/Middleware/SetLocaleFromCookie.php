<?php

namespace App\Http\Middleware;

use App\Support\LocaleManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromCookie
{
    /**
     * Resolve the browser-local language preference for non-superadmin requests.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('superadmin') || $request->is('superadmin/*')) {
            App::setLocale(LocaleManager::DEFAULT_LOCALE);

            return $next($request);
        }

        $cookieLocale = $request->cookie(LocaleManager::COOKIE_NAME);
        $locale = LocaleManager::normalize(is_string($cookieLocale) ? $cookieLocale : null);

        App::setLocale($locale);

        return $next($request);
    }
}
