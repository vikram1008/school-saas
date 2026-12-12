<?php

namespace App\Support;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRateLimiter
{
    public const MAX_ATTEMPTS = 5;

    public const MAX_IP_ATTEMPTS = 20;

    public const DECAY_SECONDS = 60;

    /**
     * Ensure the current login request is not rate-limited for either the account or IP.
     *
     * @throws ValidationException
     */
    public static function ensureIsNotRateLimited(
        Request $request,
        string $scope,
        string $identifier,
        string $errorField = 'email',
        int $maxAttempts = self::MAX_ATTEMPTS,
        int $maxIpAttempts = self::MAX_IP_ATTEMPTS,
    ): void {
        $limiter = self::limiter();
        $accountKey = self::accountKey($request, $scope, $identifier);
        $ipKey = self::ipKey($request, $scope);

        $accountLimited = $limiter->tooManyAttempts($accountKey, $maxAttempts);
        $ipLimited = $limiter->tooManyAttempts($ipKey, $maxIpAttempts);

        if (! $accountLimited && ! $ipLimited) {
            return;
        }

        event(new Lockout($request));

        $seconds = max(
            $accountLimited ? $limiter->availableIn($accountKey) : 0,
            $ipLimited ? $limiter->availableIn($ipKey) : 0,
        );

        $seconds = max($seconds, 1);

        throw ValidationException::withMessages([
            $errorField => "Too many login attempts. Please try again in {$seconds} seconds.",
        ]);
    }

    /**
     * Record a failed login attempt for both the account+IP and IP-burst keys.
     */
    public static function hit(
        Request $request,
        string $scope,
        string $identifier,
        int $decaySeconds = self::DECAY_SECONDS,
    ): void {
        $limiter = self::limiter();

        $limiter->hit(self::accountKey($request, $scope, $identifier), $decaySeconds);
        $limiter->hit(self::ipKey($request, $scope), $decaySeconds);
    }

    /**
     * Clear rate-limit counters for the account+IP key after a successful login.
     */
    public static function clear(Request $request, string $scope, string $identifier): void
    {
        self::limiter()->clear(self::accountKey($request, $scope, $identifier));
    }

    /**
     * Resolve a RateLimiter backed by the central database when using the database cache driver,
     * since tenant databases do not contain a `cache` table.
     */
    private static function limiter(): CacheRateLimiter
    {
        $storeName = (string) (config('cache.limiter') ?: config('cache.default', 'database'));
        $storeDriver = (string) config("cache.stores.{$storeName}.driver", $storeName);

        if ($storeDriver === 'database') {
            $centralConnection = config("cache.stores.{$storeName}.connection")
                ?: config('tenancy.database.central_connection', config('database.default'));

            $repository = Cache::build([
                'driver' => 'database',
                'connection' => $centralConnection,
                'table' => config("cache.stores.{$storeName}.table", 'cache'),
                'lock_connection' => config("cache.stores.{$storeName}.lock_connection") ?: $centralConnection,
                'lock_table' => config("cache.stores.{$storeName}.lock_table"),
            ]);

            return new CacheRateLimiter($repository);
        }

        return new CacheRateLimiter(Cache::store($storeName));
    }

    private static function accountKey(Request $request, string $scope, string $identifier): string
    {
        return sprintf(
            'login:%s:%s|%s',
            $scope,
            Str::transliterate(Str::lower(trim($identifier))),
            (string) $request->ip(),
        );
    }

    private static function ipKey(Request $request, string $scope): string
    {
        return sprintf('login-ip:%s:%s', $scope, (string) $request->ip());
    }
}
