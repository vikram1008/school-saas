<?php

use App\Http\Controllers\Tenant\SchoolHomeController;
use App\Http\Middleware\SetLocaleFromCookie;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Support\LocaleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    App::setLocale(LocaleManager::DEFAULT_LOCALE);
});

test('LocaleManager normalizes locales and resolves html lang attributes', function () {
    expect(LocaleManager::isSupported('en'))->toBeTrue()
        ->and(LocaleManager::isSupported('hi'))->toBeTrue()
        ->and(LocaleManager::isSupported('hinglish'))->toBeTrue()
        ->and(LocaleManager::isSupported('fr'))->toBeFalse()
        ->and(LocaleManager::normalize('invalid'))->toBe('en')
        ->and(LocaleManager::normalize(null))->toBe('en')
        ->and(LocaleManager::htmlLang('en'))->toBe('en')
        ->and(LocaleManager::htmlLang('hi'))->toBe('hi')
        ->and(LocaleManager::htmlLang('hinglish'))->toBe('hi-Latn');
});

test('SetLocaleFromCookie sets locale from browser cookie and resets to en on superadmin routes', function () {
    $middleware = new SetLocaleFromCookie;

    $defaultRequest = Request::create('/school/springfield/dashboard', 'GET');
    $middleware->handle($defaultRequest, fn () => response('ok'));
    expect(App::getLocale())->toBe('en');

    $hindiRequest = Request::create('/school/springfield/dashboard', 'GET', [], [
        LocaleManager::COOKIE_NAME => 'hi',
    ]);
    $middleware->handle($hindiRequest, fn () => response('ok'));
    expect(App::getLocale())->toBe('hi');

    $hinglishRequest = Request::create('/school/springfield/login', 'GET', [], [
        LocaleManager::COOKIE_NAME => 'hinglish',
    ]);
    $middleware->handle($hinglishRequest, fn () => response('ok'));
    expect(App::getLocale())->toBe('hinglish');

    $invalidRequest = Request::create('/school/springfield/login', 'GET', [], [
        LocaleManager::COOKIE_NAME => 'unknown',
    ]);
    $middleware->handle($invalidRequest, fn () => response('ok'));
    expect(App::getLocale())->toBe('en');

    $superadminRequest = Request::create('/superadmin/dashboard', 'GET', [], [
        LocaleManager::COOKIE_NAME => 'hi',
    ]);
    $middleware->handle($superadminRequest, fn () => response('ok'));
    expect(App::getLocale())->toBe('en');
});

test('tenant layout renders language switcher dropdown for school admin, staff, parent, and student', function (string $role) {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'lang-school-'.uniqid(),
        'school_name' => 'Language Academy',
        'email' => 'lang@school.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $user = TenantUser::create([
        'name' => 'Test '.ucfirst($role),
        'email' => $role.'@lang.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);

    Auth::guard('tenant')->login($user);
    App::setLocale('hinglish');

    $html = view('layouts.tenant')->render();

    expect($html)
        ->toContain('data-language-switcher')
        ->toContain('data-current-locale="hinglish"')
        ->toContain('data-locale-choice="en"')
        ->toContain('data-locale-choice="hi"')
        ->toContain('data-locale-choice="hinglish"')
        ->toContain('lang="hi-Latn"');
})->with([
    'school_admin',
    'teacher',
    'parent',
    'student',
]);

test('tenant auth and public home views render language switcher dropdown', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'auth-lang-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'email' => 'auth@school.test',
        'per_student_rate' => 100.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    App::setLocale('hi');

    $errors = new ViewErrorBag;
    $loginHtml = view('tenant.auth.login', ['schoolSettings' => $tenant, 'errors' => $errors])->render();
    $staffLoginHtml = view('tenant.auth.staff-login', ['schoolSettings' => $tenant, 'errors' => $errors])->render();
    $forgotHtml = view('tenant.auth.forgot-password', ['schoolSettings' => $tenant, 'errors' => $errors])->render();
    $homeHtml = (new SchoolHomeController)->index()->render();

    foreach ([$loginHtml, $staffLoginHtml, $forgotHtml, $homeHtml] as $html) {
        expect($html)
            ->toContain('data-language-switcher')
            ->toContain('data-locale-choice="en"')
            ->toContain('data-locale-choice="hi"')
            ->toContain('data-locale-choice="hinglish"')
            ->toContain('lang="hi"');
    }
});

test('path-based tenant HTTP request applies unencrypted app_locale cookie and renders switcher', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'http-lang-'.uniqid(),
        'school_name' => 'Lotus Vidya Mandir',
        'email' => 'lotus@school.test',
        'per_student_rate' => 100.00,
        'is_active' => true,
    ]));

    $response = $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get('/school/'.$tenant->id.'/login');

    $response->assertOk()
        ->assertSee('lang="hi-Latn"', false)
        ->assertSee('data-language-switcher', false)
        ->assertSee('data-current-locale="hinglish"', false);
});

test('superadmin does not render language switcher dropdown and stays in english', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($role);

    $response = $this->actingAs($superAdmin, 'web')
        ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get(route('superadmin.dashboard'));

    $response->assertOk()
        ->assertDontSee('data-language-switcher', false);
});
