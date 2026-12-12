<?php

use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('superadmin dashboard renders top revenue trend, subscription health, and schools overview datatable', function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($role);

    $activeSchool = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'dash-active-'.uniqid(),
        'school_name' => 'Sunrise Academy',
        'email' => 'sunrise@test.local',
        'per_student_rate' => 50,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
    ]));

    $suspendedSchool = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'dash-suspended-'.uniqid(),
        'school_name' => 'Horizon Public School',
        'email' => 'horizon@test.local',
        'per_student_rate' => 40,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'suspended',
        'is_active' => false,
    ]));

    $lastMonthStart = now()->subMonth()->startOfMonth();
    $lastMonthEnd = $lastMonthStart->copy()->endOfMonth();

    Subscription::create([
        'tenant_id' => $activeSchool->id,
        'billing_cycle' => 'monthly',
        'period_start' => $lastMonthStart,
        'period_end' => $lastMonthEnd,
        'due_date' => $lastMonthEnd,
        'student_count_snapshot' => 30,
        'per_student_rate' => 50,
        'amount_due' => 1500,
        'amount_paid' => 1500,
        'paid_at' => $lastMonthStart->copy()->addDays(5),
        'status' => 'paid',
    ]);

    Subscription::create([
        'tenant_id' => $suspendedSchool->id,
        'billing_cycle' => 'monthly',
        'period_start' => $lastMonthStart,
        'period_end' => $lastMonthEnd,
        'due_date' => $lastMonthEnd,
        'student_count_snapshot' => 25,
        'per_student_rate' => 40,
        'amount_due' => 1000,
        'status' => 'suspended',
        'days_overdue' => 35,
    ]);

    $response = $this->actingAs($superAdmin)
        ->get(route('superadmin.dashboard'));

    $response->assertSuccessful()
        ->assertSee('Revenue Trend')
        ->assertSee('6-Month Total')
        ->assertSee('Monthly Average')
        ->assertSee('Peak Month')
        ->assertSee('Subscription Health')
        ->assertSee('Sunrise Academy')
        ->assertSee('Horizon Public School')
        ->assertSee('schoolsOverviewTable')
        ->assertSee('1,000');

    // Verify Revenue Trend appears before Schools Overview in HTML order
    $content = $response->getContent();
    expect(strpos($content, 'Revenue Trend'))->toBeLessThan(strpos($content, 'schoolsOverviewTable'));
});
