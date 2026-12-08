<?php

use App\Http\Controllers\Tenant\NoticeController;
use App\Models\ActivityLog;
use App\Models\Notice;
use App\Models\ParentProfile;
use App\Models\StudentProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Notifications\NoticePublished;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('publishing a notice creates activity log and dispatches in-app notifications to audience', function () {
    Notification::fake();

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $student = TenantUser::create([
        'name' => 'Student User',
        'email' => 'student@school.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $teacher = TenantUser::create([
        'name' => 'Teacher User',
        'email' => 'teacher@school.test',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'test-school-'.uniqid(),
        'school_name' => 'Test School Academy',
        'email' => 'contact@school.test',
        'per_student_rate' => 150.00,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $controller = new NoticeController;
    $request = Request::create('/notices', 'POST', [
        'title' => 'Annual Sports Day 2026',
        'content' => 'All students are invited to register for events.',
        'visible_to' => 'students',
        'is_published' => '1',
    ]);

    $response = $controller->store($request);
    expect($response->isRedirect())->toBeTrue();

    // Verify Notice created
    $notice = Notice::where('title', 'Annual Sports Day 2026')->first();
    expect($notice)->not->toBeNull()
        ->and($notice->is_published)->toBeTrue();

    // Verify ActivityLog created
    $log = ActivityLog::where('action', 'notice_created')->first();
    expect($log)->not->toBeNull()
        ->and($log->subject_id)->toBe($notice->id)
        ->and($log->properties['title'])->toBe('Annual Sports Day 2026');

    // Verify Notification sent only to targeted students
    Notification::assertSentTo(
        [$student],
        NoticePublished::class,
        function ($notification) use ($notice) {
            return $notification->notice->id === $notice->id;
        }
    );

    Notification::assertNotSentTo([$teacher], NoticePublished::class);

    // Update notice
    $updateRequest = Request::create("/notices/{$notice->id}", 'PUT', [
        'title' => 'Annual Sports Day 2026 — Rescheduled',
        'content' => 'Due to rain, sports day is postponed to next week.',
        'visible_to' => 'all',
        'is_published' => '1',
    ]);
    $controller->update($updateRequest, $notice);

    $updateLog = ActivityLog::where('action', 'notice_updated')->first();
    expect($updateLog)->not->toBeNull();

    // Delete notice
    $controller->destroy($notice);
    $deleteLog = ActivityLog::where('action', 'notice_deleted')->first();
    expect($deleteLog)->not->toBeNull();
});

test('parent clicking notice notification redirects to parent-portal notices without 403', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'notice-notif-'.uniqid(),
        'school_name' => 'DPA Test School',
        'email' => 'dpa-notice@school.test',
        'per_student_rate' => 150.00,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));
    $domain = 'notice-notif-'.uniqid().'.school-saas.test';
    $tenant->domains()->create(['domain' => $domain]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-notice@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $parentUser = TenantUser::create([
        'name' => 'Parent User',
        'email' => 'parent-notice@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Parent',
        'last_name' => 'User',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/notices", [
            'title' => 'Holiday Notice',
            'content' => 'School remains closed tomorrow.',
            'visible_to' => 'parents',
            'is_published' => '1',
        ])
        ->assertRedirect();

    $notice = Notice::where('title', 'Holiday Notice')->firstOrFail();
    $notification = $parentUser->notifications()->latest()->firstOrFail();

    $readResponse = $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/notifications/{$notification->id}/read");

    $readResponse->assertRedirect("http://{$domain}/parent-portal/notices#notice-{$notice->id}");

    $this->actingAs($parentUser, 'tenant')
        ->get("http://{$domain}/parent-portal/notices")
        ->assertSuccessful()
        ->assertSee('Holiday Notice');
});

test('student clicking notice notification redirects to student-portal notices without 403', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'stu-notice-notif-'.uniqid(),
        'school_name' => 'DPA Test School',
        'email' => 'dpa-stu-notice@school.test',
        'per_student_rate' => 150.00,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));
    $domain = 'stu-notice-notif-'.uniqid().'.school-saas.test';
    $tenant->domains()->create(['domain' => $domain]);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'School Admin',
        'email' => 'admin-stu-notice@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Student User',
        'email' => 'student-notice@school.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-NOTIF-01',
        'first_name' => 'Student',
        'last_name' => 'User',
        'status' => 'active',
    ]);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/notices", [
            'title' => 'Winter Assembly Notice',
            'content' => 'Assembly timing is updated.',
            'visible_to' => 'students',
            'is_published' => '1',
        ])
        ->assertRedirect();

    $notice = Notice::where('title', 'Winter Assembly Notice')->firstOrFail();
    $notification = $studentUser->notifications()->latest()->firstOrFail();

    $readResponse = $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/notifications/{$notification->id}/read");

    $readResponse->assertRedirect("http://{$domain}/student-portal/notices#notice-{$notice->id}");

    $this->actingAs($studentUser, 'tenant')
        ->get("http://{$domain}/student-portal/notices")
        ->assertSuccessful()
        ->assertSee('Winter Assembly Notice');
});
