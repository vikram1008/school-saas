<?php

use App\Http\Controllers\ComponentShowcaseController;
use App\Http\Controllers\pages\HomePage;
use App\Http\Controllers\SuperAdmin\AuthController as SuperAdminAuth;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\PasswordController as SuperAdminPasswordController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\SchoolController;
use App\Http\Controllers\SuperAdmin\SchoolLogoController;
use App\Http\Controllers\SuperAdmin\SchoolModuleController;
use App\Http\Controllers\SuperAdmin\SettingsController;
use App\Http\Controllers\SuperAdmin\SubscriptionController;
use App\Http\Controllers\Tenant\TranslateController;
use Illuminate\Support\Facades\Route;

foreach (config('tenancy.central_domains', ['school-saas.test', '127.0.0.1', 'localhost']) as $centralDomain) {
    Route::domain($centralDomain)->group(function () {
        Route::get('/', [HomePage::class, 'index'])->name('home');
        Route::get('/components', [ComponentShowcaseController::class, 'index'])->name('components.showcase');

        Route::prefix('superadmin')->name('superadmin.')->group(function () {
            Route::get('/login', [SuperAdminAuth::class, 'showLoginForm'])->name('login');
            Route::post('/login', [SuperAdminAuth::class, 'login'])->name('login.submit');

            Route::middleware(['auth', 'role:Super Admin'])->group(function () {
                Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
                Route::post('/logout', [SuperAdminAuth::class, 'logout'])->name('logout');

                Route::get('/schools/logos', [SchoolLogoController::class, 'index'])
                    ->name('schools.logos');
                Route::post('/schools/{tenant}/logo', [SchoolLogoController::class, 'updateLogo'])
                    ->name('schools.logo.update');
                Route::delete('/schools/{tenant}/logo', [SchoolLogoController::class, 'removeLogo'])
                    ->name('schools.logo.remove');
                Route::get('/schools/{school}/modules', [SchoolModuleController::class, 'edit'])
                    ->name('schools.modules.edit');
                Route::put('/schools/{school}/modules', [SchoolModuleController::class, 'update'])
                    ->name('schools.modules.update');
                Route::post('/schools/{school}/modules/assign-plan', [SchoolModuleController::class, 'assignPlan'])
                    ->name('schools.modules.assign-plan');
                Route::post('/schools/{school}/modules/reset-plan', [SchoolModuleController::class, 'resetToPlan'])
                    ->name('schools.modules.reset-plan');
                Route::post('/schools/{school}/reset-admin-password', [SchoolController::class, 'resetAdminPassword'])
                    ->name('schools.reset-admin-password');
                Route::resource('schools', SchoolController::class);
                Route::resource('plans', PlanController::class)->except(['show']);

                Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
                Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

                Route::prefix('account')->name('account.')->group(function () {
                    Route::get('/password', [SuperAdminPasswordController::class, 'edit'])->name('password.edit');
                    Route::put('/password', [SuperAdminPasswordController::class, 'update'])->name('password.update');
                });

                // Subscriptions
                Route::get('/subscriptions', [SubscriptionController::class, 'index'])
                    ->name('subscriptions.index');
                Route::get('/subscriptions/{school}', [SubscriptionController::class, 'show'])
                    ->name('subscriptions.show');
                Route::post('/subscriptions/{subscription}/mark-paid', [SubscriptionController::class, 'markPaid'])
                    ->name('subscriptions.mark-paid');
                Route::post('/subscriptions/{subscription}/waive', [SubscriptionController::class, 'waive'])
                    ->name('subscriptions.waive');
                Route::post('/subscriptions/{school}/mark-all-paid', [SubscriptionController::class, 'markAllPaid'])
                    ->name('subscriptions.mark-all-paid');
                Route::post('/subscriptions/{school}/waive-all', [SubscriptionController::class, 'waiveAll'])
                    ->name('subscriptions.waive-all');
                Route::post('/subscriptions/{school}/reactivate', [SubscriptionController::class, 'reactivate'])
                    ->name('subscriptions.reactivate');
                Route::post('/subscriptions/run-check', [SubscriptionController::class, 'runCheck'])
                    ->name('subscriptions.run-check');

                Route::get('/translate', TranslateController::class)->name('translate');
            });
        });
    });
}

// Illuminate\Support\Facades\DB

/*
$t = App\Models\Tenant::latest()->first();
tenancy()->initialize($t);
*/
