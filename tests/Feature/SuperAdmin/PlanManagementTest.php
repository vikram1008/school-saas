<?php

use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\SchoolSettingsController;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Support\ModuleRegistry;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Events\TenantCreated;

use function Pest\Laravel\partialMock;

uses(RefreshDatabase::class);

function makePlanSuperAdmin(): User
{
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function makePlanTenant(array $overrides = []): Tenant
{
    return Tenant::withoutEvents(fn () => Tenant::create(array_merge([
        'id' => 'plan-school-'.uniqid(),
        'school_name' => 'Plan Test Academy',
        'email' => 'plan-'.uniqid().'@school.test',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
    ], $overrides)));
}

test('default erp plans are seeded in order and PlanSeeder is idempotent', function () {
    $plans = Plan::ordered()->get();

    expect($plans->pluck('name')->all())->toBe([
        'Essential',
        'Starter',
        'Growth',
        'Advanced',
        'Professional',
    ]);

    (new PlanSeeder)->run();

    expect(Plan::count())->toBe(5);

    $essential = Plan::where('slug', 'essential')->firstOrFail();
    $professional = Plan::where('slug', 'professional')->firstOrFail();

    expect($essential->includesModule('student_attendance'))->toBeTrue()
        ->and($essential->includesModule('library'))->toBeFalse()
        ->and($professional->includedModuleCount())->toBe(count(ModuleRegistry::keys()));
});

test('guests and non-super-admins cannot access erp plan management', function () {
    $plan = Plan::where('slug', 'essential')->firstOrFail();
    $school = makePlanTenant();

    $this->get(route('superadmin.plans.index'))
        ->assertRedirect(route('superadmin.login'));

    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->get(route('superadmin.plans.index'))
        ->assertForbidden();

    $this->actingAs($regularUser)
        ->post(route('superadmin.plans.store'), ['name' => 'Unauthorized'])
        ->assertForbidden();

    $this->actingAs($regularUser)
        ->post(route('superadmin.schools.modules.assign-plan', $school), ['plan_id' => $plan->id])
        ->assertForbidden();
});

test('super admin can create, update, sync, and safely delete erp plans', function () {
    $admin = makePlanSuperAdmin();

    $this->actingAs($admin)
        ->get(route('superadmin.plans.index'))
        ->assertOk()
        ->assertSee('Essential')
        ->assertSee('Professional');

    $this->actingAs($admin)
        ->get(route('superadmin.plans.create'))
        ->assertOk()
        ->assertSee('Create ERP Plan')
        ->assertSee('Predefined Plan Modules');

    $this->actingAs($admin)
        ->post(route('superadmin.plans.store'), [
            'name' => 'Boutique',
            'description' => 'Tailored plan for boutique academies',
            'badge_label' => 'Boutique',
            'badge_color' => 'primary',
            'monthly_price' => 2499,
            'annual_price' => 24990,
            'per_student_rate' => 18,
            'display_order' => 6,
            'is_active' => '1',
            'modules' => [
                'student_attendance' => '1',
                'fees' => '1',
                'notices' => '1',
            ],
        ])
        ->assertRedirect(route('superadmin.plans.index'));

    $boutique = Plan::where('slug', 'boutique')->firstOrFail();

    expect($boutique->per_student_rate)->toBe(18)
        ->and($boutique->normalizedIncludedModules())->toBe(['fees', 'student_attendance', 'notices']);

    $this->actingAs($admin)
        ->get(route('superadmin.plans.edit', $boutique))
        ->assertOk()
        ->assertSee('Boutique');

    // Assign school with an extra add-on module (`library`)
    $school = makePlanTenant(['plan_id' => $boutique->id]);
    $school->assignPlan($boutique);
    $school->update([
        'enabled_modules' => array_merge($school->enabled_modules, ['library' => true]),
    ]);

    // Assigned plan cannot be deleted
    $this->actingAs($admin)
        ->delete(route('superadmin.plans.destroy', $boutique))
        ->assertRedirect(route('superadmin.plans.index'))
        ->assertSessionHas('error');

    expect(Plan::find($boutique->id))->not->toBeNull();

    // Updating the plan with sync_existing_schools + preserve_addons enables new plan module without stripping add-on
    $this->actingAs($admin)
        ->put(route('superadmin.plans.update', $boutique), [
            'name' => 'Boutique Plus',
            'slug' => 'boutique',
            'description' => 'Updated description',
            'badge_label' => 'Custom Tier',
            'badge_color' => 'info',
            'monthly_price' => 2999,
            'annual_price' => 29990,
            'per_student_rate' => 22,
            'display_order' => 6,
            'is_active' => '1',
            'sync_existing_schools' => '1',
            'preserve_addons' => '1',
            'modules' => [
                'student_attendance' => '1',
                'fees' => '1',
                'notices' => '1',
                'timetable' => '1',
            ],
        ])
        ->assertRedirect(route('superadmin.plans.index'));

    $school->refresh();

    expect($boutique->fresh()->name)->toBe('Boutique Plus')
        ->and($school->hasModule('timetable'))->toBeTrue()
        ->and($school->hasModule('library'))->toBeTrue();

    // Unassigned plan can be deleted
    $school->update(['plan_id' => null]);

    $this->actingAs($admin)
        ->delete(route('superadmin.plans.destroy', $boutique))
        ->assertRedirect(route('superadmin.plans.index'))
        ->assertSessionHas('success');

    expect(Plan::find($boutique->id))->toBeNull();
});

test('provisioning a school with a plan syncs modules and allows custom discounted pricing in billing snapshots', function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    Event::fake([TenantCreated::class]);

    $admin = makePlanSuperAdmin();
    $advanced = Plan::where('slug', 'advanced')->firstOrFail();

    // Super Admin assigns Advanced plan (std ₹40) at a custom agreed ₹15/student rate
    $this->actingAs($admin)
        ->post(route('superadmin.schools.store'), [
            'school_name' => 'Discounted Advanced School',
            'email' => 'contact@discounted-advanced.test',
            'plan_id' => $advanced->id,
            'per_student_rate' => 15,
            'billing_cycle' => 'monthly',
            'admin_name' => 'Meera Nair',
            'admin_email' => 'meera@discounted-advanced.test',
            'admin_password' => 'Password123!',
            'subdomain' => 'discounted-'.uniqid(),
        ])
        ->assertRedirect();

    $school = Tenant::where('email', 'contact@discounted-advanced.test')->firstOrFail();

    expect($school->plan_id)->toBe($advanced->id)
        ->and($school->per_student_rate)->toBe(15)
        ->and($school->hasCustomPricing())->toBeTrue()
        ->and($school->hasModule('library'))->toBeTrue()
        ->and($school->hasModule('parent_portal'))->toBeTrue()
        ->and($school->hasModule('public_website'))->toBeFalse();

    $initialSub = Subscription::where('tenant_id', $school->id)->firstOrFail();

    expect($initialSub->plan_id)->toBe($advanced->id)
        ->and($initialSub->plan_name_snapshot)->toBe('Advanced')
        ->and((int) $initialSub->per_student_rate)->toBe(15);

    // Renewing billing cycle preserves plan snapshot and custom school rate
    $service = app(SubscriptionService::class);
    $renewedSub = $service->renewSubscription($school, $initialSub, 120);

    expect($renewedSub->plan_id)->toBe($advanced->id)
        ->and($renewedSub->plan_name_snapshot)->toBe('Advanced')
        ->and((int) $renewedSub->per_student_rate)->toBe(15)
        ->and((float) $renewedSub->amount_due)->toBe(1800.0);

    $this->actingAs($admin)
        ->get(route('superadmin.schools.index'))
        ->assertOk()
        ->assertSee('Advanced')
        ->assertSee('15/student');

    $this->actingAs($admin)
        ->get(route('superadmin.subscriptions.show', $school))
        ->assertOk()
        ->assertSee('Advanced Plan');
});

test('super admin can switch school plan, add extra modules without changing plan, and reset to plan defaults', function () {
    $admin = makePlanSuperAdmin();
    $essential = Plan::where('slug', 'essential')->firstOrFail();
    $starter = Plan::where('slug', 'starter')->firstOrFail();

    $school = makePlanTenant(['per_student_rate' => 12]);

    // Assign Essential plan without changing school's custom ₹12 rate
    $this->actingAs($admin)
        ->post(route('superadmin.schools.modules.assign-plan', $school), [
            'plan_id' => $essential->id,
        ])
        ->assertRedirect(route('superadmin.schools.modules.edit', $school));

    $school->refresh();

    expect($school->plan_id)->toBe($essential->id)
        ->and($school->per_student_rate)->toBe(12)
        ->and($school->hasModule('student_attendance'))->toBeTrue()
        ->and($school->hasModule('fees'))->toBeFalse();

    // Enable an extra add-on module (`library`) via SchoolModuleController without changing plan
    $modulesPayload = array_fill_keys($essential->normalizedIncludedModules(), '1');
    $modulesPayload['library'] = '1';

    $this->actingAs($admin)
        ->put(route('superadmin.schools.modules.update', $school), [
            'modules' => $modulesPayload,
        ])
        ->assertRedirect(route('superadmin.schools.modules.edit', $school));

    $school->refresh();

    expect($school->plan_id)->toBe($essential->id)
        ->and($school->hasModule('library'))->toBeTrue()
        ->and($school->addonModuleKeys())->toBe(['library'])
        ->and($school->hasModuleOverrides())->toBeTrue();

    // Reset back to Essential plan defaults removes add-on
    $this->actingAs($admin)
        ->post(route('superadmin.schools.modules.reset-plan', $school))
        ->assertRedirect(route('superadmin.schools.modules.edit', $school));

    $school->refresh();

    expect($school->plan_id)->toBe($essential->id)
        ->and($school->hasModule('library'))->toBeFalse()
        ->and($school->addonModuleKeys())->toBe([]);

    // Switching plan via SchoolController::update without modules_configured auto-syncs Starter modules
    $this->actingAs($admin)
        ->put(route('superadmin.schools.update', $school), [
            'school_name' => $school->school_name,
            'email' => $school->email,
            'plan_id' => $starter->id,
            'per_student_rate' => 12,
            'billing_cycle' => 'monthly',
            'is_active' => 1,
        ])
        ->assertRedirect(route('superadmin.schools.show', $school));

    $school->refresh();

    expect($school->plan_id)->toBe($starter->id)
        ->and($school->hasModule('fees'))->toBeTrue()
        ->and($school->hasModule('timetable'))->toBeTrue()
        ->and($school->hasModule('library'))->toBeFalse();
});

test('school admin cannot tamper with plan_id and sees plan details and upgrade prompt in dashboard and settings', function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);

    $essential = Plan::where('slug', 'essential')->firstOrFail();
    $professional = Plan::where('slug', 'professional')->firstOrFail();

    $school = makePlanTenant(['per_student_rate' => 14]);
    $school->assignPlan($essential);
    $school->update([
        'enabled_modules' => array_merge($school->enabled_modules, ['library' => true]),
    ]);

    $schoolAdmin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@plan-tenant.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $school);
    Auth::guard('tenant')->login($schoolAdmin);

    // Attempt to tamper with plan_id & enabled_modules via SchoolSettingsController::update
    $updateRequest = Request::create('/settings/school', 'PUT', [
        'school_name' => 'Updated Plan School',
        'plan_id' => $professional->id,
        'per_student_rate' => 0,
        'enabled_modules' => ['public_website' => true],
    ]);

    (new SchoolSettingsController)->update($updateRequest);

    $school->refresh();

    expect($school->school_name)->toBe('Updated Plan School')
        ->and($school->plan_id)->toBe($essential->id)
        ->and($school->per_student_rate)->toBe(14)
        ->and($school->hasModule('public_website'))->toBeFalse();

    // Verify Tenant Dashboard renders plan badge and upgrade prompt
    partialMock(SubscriptionService::class, function ($mock) {
        // Keep test fast without external tenant switching
    });
    $dashboardHtml = (new DashboardController)->index()->render();

    $totalModules = count(ModuleRegistry::keys());

    expect($dashboardHtml)->toContain('Essential')
        ->toContain('Upgrade to Starter')
        ->toContain("4 of {$totalModules} modules enabled");

    // Verify Tenant School Settings renders Plan & Modules tab cleanly
    $settingsHtml = (new SchoolSettingsController)->edit()->render();

    expect($settingsHtml)->toContain('Plan &amp; Modules')
        ->toContain('Essential')
        ->toContain('Add-on')
        ->toContain('Available Upgrade Tiers');
});
