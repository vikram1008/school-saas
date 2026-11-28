<?php

use App\Helpers\Helpers;
use App\Http\Controllers\Tenant\ContactEnquiryController;
use App\Http\Controllers\Tenant\NotificationController;
use App\Http\Controllers\Tenant\SchoolHomeController;
use App\Http\Controllers\Tenant\StaffDashboardController;
use App\Models\ContactEnquiry;
use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('accountant staff dashboard loads without column errors', function () {
    $accountant = TenantUser::create([
        'name' => 'Accounts Officer',
        'email' => 'accounts@school.test',
        'password' => Hash::make('password'),
        'role' => 'accountant',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'acct-test-'.uniqid(),
        'school_name' => 'Accountant Test School',
        'email' => 'acct@school.test',
        'per_student_rate' => 100,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($accountant);

    $response = (new StaffDashboardController)->index();

    expect($response->getName())->toBe('tenant.staff.dashboard')
        ->and($response->getData()['accountantStats'])->toBeArray()
        ->and($response->getData()['accountantStats'])->toHaveKeys([
            'todayFeeCollection',
            'monthlyFeeCollection',
            'pendingDemands',
            'recentCollections',
        ]);
});

test('school public contact form persists contact enquiry in tenant database', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'contact-test-'.uniqid(),
        'school_name' => 'Contact Test School',
        'email' => 'info@school.test',
        'per_student_rate' => 100,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $request = Request::create('/contact', 'POST', [
        'name' => 'Rohan Sharma',
        'phone' => '9876543210',
        'email' => 'rohan@example.com',
        'subject' => 'Class V Admission',
        'message' => 'Please share the admission schedule.',
    ]);

    $response = (new SchoolHomeController)->contact($request);

    expect($response->isRedirect())->toBeTrue();

    $enquiry = ContactEnquiry::first();
    expect($enquiry)->not->toBeNull()
        ->and($enquiry->name)->toBe('Rohan Sharma')
        ->and($enquiry->subject)->toBe('Class V Admission')
        ->and($enquiry->status)->toBe('new');
});

test('helpers format currency and dates using tenant settings and staff roles include receptionist', function () {
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'fmt-test-'.uniqid(),
        'school_name' => 'Format Test School',
        'email' => 'fmt@school.test',
        'currency_symbol' => '$',
        'date_format' => 'Y-m-d',
        'per_student_rate' => 100,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    expect(Helpers::currencySymbol())->toBe('$')
        ->and(Helpers::formatCurrency(1250))->toBe('$1,250')
        ->and(Helpers::formatDate('2026-11-28'))->toBe('2026-11-28')
        ->and(TenantUser::STAFF_ROLES)->toContain('receptionist');
});

test('school admin can list and update contact enquiries and view notifications index', function () {
    $admin = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin-enq@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'enq-ui-'.uniqid(),
        'school_name' => 'Enquiry UI School',
        'email' => 'ui@school.test',
        'per_student_rate' => 100,
    ]));

    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);
    Auth::guard('tenant')->login($admin);

    $enquiry = ContactEnquiry::create([
        'name' => 'Priya Verma',
        'phone' => '9988776655',
        'subject' => 'Transport Route',
        'message' => 'Do you cover Sector 14?',
        'status' => 'new',
    ]);

    $enqController = new ContactEnquiryController;
    $indexView = $enqController->index(Request::create('/enquiries', 'GET'));
    expect($indexView->getName())->toBe('tenant.enquiries.index')
        ->and($indexView->getData()['counts']['new'])->toBe(1);

    $enqController->update(Request::create("/enquiries/{$enquiry->id}", 'PUT', [
        'status' => 'resolved',
        'admin_notes' => 'Called parent.',
    ]), $enquiry);

    expect($enquiry->fresh()->status)->toBe('resolved')
        ->and($enquiry->fresh()->admin_notes)->toBe('Called parent.')
        ->and($enquiry->fresh()->handled_by)->toBe($admin->id);

    $notifView = (new NotificationController)->index();
    expect($notifView->getName())->toBe('tenant.notifications.index');
});
