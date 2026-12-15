<?php

use App\Models\Tenant;
use App\Support\LocaleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    App::setLocale(LocaleManager::DEFAULT_LOCALE);
});

test('Tenant localized helper uses Hindi column for hi and hinglish and falls back to English when empty', function () {
    $bilingualSchool = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'bilingual-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'school_name_hi' => 'सनराइज पब्लिक स्कूल',
        'email' => 'sunrise@school.test',
        'per_student_rate' => 100,
    ]));

    $englishOnlySchool = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'english-only-'.uniqid(),
        'school_name' => 'Greenwood Academy',
        'school_name_hi' => null,
        'email' => 'greenwood@school.test',
        'per_student_rate' => 100,
    ]));

    expect($bilingualSchool->localized('school_name', '', 'en'))->toBe('Sunrise Public School')
        ->and($bilingualSchool->localized('school_name', '', 'hi'))->toBe('सनराइज पब्लिक स्कूल')
        ->and($bilingualSchool->localized('school_name', '', 'hinglish'))->toBe('सनराइज पब्लिक स्कूल')
        ->and($englishOnlySchool->localized('school_name', '', 'hi'))->toBe('Greenwood Academy')
        ->and($englishOnlySchool->localized('school_name', '', 'hinglish'))->toBe('Greenwood Academy');
});

test('parent/student login page renders localized copy and school name across en, hi, and hinglish', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'login-loc-'.uniqid(),
        'school_name' => 'Sunrise Public School',
        'school_name_hi' => 'सनराइज पब्लिक स्कूल',
        'email' => 'login@school.test',
        'per_student_rate' => 100,
        'is_active' => true,
    ]));

    $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'en')
        ->get("/school/{$tenant->id}/login")
        ->assertOk()
        ->assertSee('Sunrise Public School')
        ->assertSee('Welcome back!')
        ->assertSee('Sign In')
        ->assertSee('window.__authValidationMessages', false);

    $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("/school/{$tenant->id}/login")
        ->assertOk()
        ->assertSee('सनराइज पब्लिक स्कूल')
        ->assertSee('पुनः स्वागत है!')
        ->assertSee('साइन इन करें')
        ->assertSee('अभिभावक');

    $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("/school/{$tenant->id}/login")
        ->assertOk()
        ->assertSee('सनराइज पब्लिक स्कूल')
        ->assertSee('वापस स्वागत है!')
        ->assertSee('लॉगिन करें')
        ->assertSee('पैरेंट');
});

test('staff login and forgot password pages render localized copy and fall back to English school name when _hi is missing', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'staff-loc-'.uniqid(),
        'school_name' => 'Oakridge International',
        'school_name_hi' => '',
        'email' => 'oak@school.test',
        'per_student_rate' => 100,
        'is_active' => true,
    ]));

    $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("/school/{$tenant->id}/staff/login")
        ->assertOk()
        ->assertSee('Oakridge International')
        ->assertSee('स्कूल / स्टाफ लॉगिन')
        ->assertSee('लॉगिन करें');

    $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->get("/school/{$tenant->id}/forgot-password")
        ->assertOk()
        ->assertSee('Oakridge International')
        ->assertSee('वेरीफाई')
        ->assertSee('लॉगिन पेज पर वापस जाएं');

    $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->get("/school/{$tenant->id}/forgot-password")
        ->assertOk()
        ->assertSee('सत्यापित')
        ->assertSee('साइन इन पर वापस जाएं');
});

test('failed login and validation errors are returned in the active cookie locale', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'err-loc-'.uniqid(),
        'school_name' => 'Test Academy',
        'email' => 'err@school.test',
        'per_student_rate' => 100,
        'is_active' => true,
    ]));

    $response = $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hinglish')
        ->from("/school/{$tenant->id}/login")
        ->post("/school/{$tenant->id}/login", [
            'portal' => 'parent',
            'login' => 'NONEXISTENT',
            'password' => 'wrong-pass',
        ]);

    $response->assertRedirect("/school/{$tenant->id}/login")
        ->assertSessionHasErrors([
            'login' => 'आपकी जानकारी हमारे रिकॉर्ड से मैच नहीं कर रही है।',
        ]);

    $validationResponse = $this->withUnencryptedCookie(LocaleManager::COOKIE_NAME, 'hi')
        ->from("/school/{$tenant->id}/login")
        ->post("/school/{$tenant->id}/login", [
            'portal' => 'parent',
            'login' => '',
            'password' => '',
        ]);

    $validationResponse->assertRedirect("/school/{$tenant->id}/login")
        ->assertSessionHasErrors('password');

    $errors = $validationResponse->getSession()->get('errors');
    expect($errors->first('password'))->toContain('पासवर्ड');
});
