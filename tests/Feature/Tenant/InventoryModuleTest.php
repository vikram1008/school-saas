<?php

use App\Models\InventoryAsset;
use App\Models\InventoryCategory;
use App\Models\InventoryIssue;
use App\Models\InventoryItem;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventoryStock;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use App\Models\Plan;
use App\Models\StaffPermission;
use App\Models\StaffProfile;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\InventoryService;
use App\Support\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function createInventoryTenant(array $moduleOverrides = []): Tenant
{
    $modules = array_merge(ModuleRegistry::defaults(), $moduleOverrides);

    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'inv-'.uniqid(),
        'school_name' => 'Vidya Bhavan Academy',
        'school_name_hi' => 'विद्या भवन एकेडमी',
        'email' => 'inv-'.uniqid().'@school.test',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => $modules,
    ]));

    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    return $tenant;
}

function createInventoryUser(string $role, string $prefix = 'user', array $permOverrides = []): TenantUser
{
    $user = TenantUser::create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' '.$prefix,
        'email' => $prefix.'-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => $role,
        'is_active' => true,
    ]);

    if ($role !== 'school_admin' && $role !== 'student' && $role !== 'parent') {
        StaffPermission::create(array_merge(
            ['user_id' => $user->id],
            StaffPermission::defaultsForRole($role),
            $permOverrides
        ));
    }

    return $user;
}

function createInventoryStaffProfile(TenantUser $user): StaffProfile
{
    return StaffProfile::create([
        'user_id' => $user->id,
        'staff_type' => 'teaching',
        'employee_code' => 'EMP-'.strtoupper(substr(uniqid(), -5)),
        'first_name' => 'Asha',
        'last_name' => 'Verma',
        'designation' => 'Lab Coordinator',
        'department' => 'Science',
        'gender' => 'female',
        'joining_date' => '2025-04-01',
        'status' => 'active',
    ]);
}

test('inventory module is registered in Advanced and Professional plans and permissions default to false', function () {
    expect(ModuleRegistry::keys())->toContain('inventory')
        ->and(ModuleRegistry::modulesForStaffAbility('can_view_inventory'))->toBe(['inventory'])
        ->and(ModuleRegistry::modulesForStaffAbility('can_manage_inventory'))->toBe(['inventory']);

    foreach (TenantUser::STAFF_ROLES as $role) {
        $defaults = StaffPermission::defaultsForRole($role);
        expect($defaults['can_view_inventory'])->toBeFalse()
            ->and($defaults['can_manage_inventory'])->toBeFalse();
    }

    $starter = Plan::where('slug', 'starter')->firstOrFail();
    $growth = Plan::where('slug', 'growth')->firstOrFail();
    $advanced = Plan::where('slug', 'advanced')->firstOrFail();
    $professional = Plan::where('slug', 'professional')->firstOrFail();

    expect($starter->includesModule('inventory'))->toBeFalse()
        ->and($growth->includesModule('inventory'))->toBeFalse()
        ->and($advanced->includesModule('inventory'))->toBeTrue()
        ->and($professional->includesModule('inventory'))->toBeTrue();
});

test('module gating and staff permission enforcement work across domain and path routes', function () {
    $disabledTenant = createInventoryTenant(['inventory' => false]);
    $disabledAdmin = createInventoryUser('school_admin', 'disadmin');

    $this->actingAs($disabledAdmin, 'tenant')
        ->get("/school/{$disabledTenant->id}/inventory")
        ->assertForbidden();

    $tenant = createInventoryTenant(['inventory' => true]);
    $domain = $tenant->domains()->first()->domain;
    $admin = createInventoryUser('school_admin', 'admin');
    $teacherNoAccess = createInventoryUser('teacher', 'noinv');
    $viewerStaff = createInventoryUser('accountant', 'viewer', ['can_view_inventory' => true]);
    $student = createInventoryUser('student', 'stu');

    // Admin has access on both domain and path routes
    $this->actingAs($admin, 'tenant')->get("http://{$domain}/inventory")->assertOk();
    $this->actingAs($admin, 'tenant')->get("/school/{$tenant->id}/inventory/items")->assertOk();

    // Staff without permission blocked; student blocked
    $this->actingAs($teacherNoAccess, 'tenant')->get("/school/{$tenant->id}/inventory")->assertForbidden();
    $this->actingAs($student, 'tenant')->get("/school/{$tenant->id}/inventory")->assertForbidden();

    // View-only staff can view dashboard & reports, but cannot mutate
    $this->actingAs($viewerStaff, 'tenant')->get("/school/{$tenant->id}/inventory")->assertOk();
    $this->actingAs($viewerStaff, 'tenant')->get("/school/{$tenant->id}/inventory/reports")->assertOk();
    $this->actingAs($viewerStaff, 'tenant')
        ->post("/school/{$tenant->id}/inventory/categories", [
            'name' => 'Unauthorized',
            'code' => 'UNAUTH',
            'item_type' => 'consumable',
        ])
        ->assertForbidden();
});

test('starter seeding, master CRUD, PO approval, partial & full GRN with weighted average cost work end-to-end', function () {
    $tenant = createInventoryTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createInventoryUser('school_admin', 'admin');

    // Seed starter stores and categories
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/seed-starter")
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(InventoryStore::count())->toBe(4)
        ->and(InventoryCategory::count())->toBe(8);

    $store = InventoryStore::where('is_default', true)->firstOrFail();
    $category = InventoryCategory::where('code', 'CAT-STAT')->firstOrFail();

    // Create vendor & item via HTTP
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/vendors", [
            'name' => 'Apex Stationers',
            'code' => 'VND-0001',
            'contact_person' => 'Rohan Mehta',
            'phone' => '9876543210',
            'gst_number' => '08AABCA1234F1Z5',
            'is_active' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $vendor = InventoryVendor::where('code', 'VND-0001')->firstOrFail();

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/items", [
            'sku' => 'SKU-A4PAPER',
            'name' => 'A4 Copier Paper Ream',
            'name_hi' => 'ए4 कॉपियर पेपर रीम',
            'category_id' => $category->id,
            'preferred_vendor_id' => $vendor->id,
            'item_type' => InventoryItem::TYPE_CONSUMABLE,
            'unit' => 'ream',
            'reorder_level' => 10,
            'standard_cost' => 200,
            'tax_rate' => 0,
            'opening_qty' => 10,
            'opening_store_id' => $store->id,
            'is_active' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $item = InventoryItem::where('sku', 'SKU-A4PAPER')->firstOrFail();
    $stock = InventoryStock::where('item_id', $item->id)->where('store_id', $store->id)->firstOrFail();

    expect((float) $stock->quantity_on_hand)->toBe(10.0)
        ->and((float) $stock->avg_unit_cost)->toBe(200.0);

    // Create draft PO, approve it, then partially & fully receive via GRN
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/purchase-orders", [
            'vendor_id' => $vendor->id,
            'store_id' => $store->id,
            'order_date' => '2026-12-01',
            'status' => InventoryPurchaseOrder::STATUS_DRAFT,
            'items' => [
                [
                    'item_id' => $item->id,
                    'ordered_qty' => 10,
                    'unit_price' => 300,
                    'tax_rate' => 0,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $po = InventoryPurchaseOrder::with('items')->firstOrFail();
    expect($po->status)->toBe(InventoryPurchaseOrder::STATUS_DRAFT)
        ->and((float) $po->total_amount)->toBe(3000.0);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/purchase-orders/{$po->id}/approve")
        ->assertRedirect();

    expect($po->fresh()->status)->toBe(InventoryPurchaseOrder::STATUS_ORDERED);

    $poItem = $po->items->first();

    // Partial GRN: receive 4 units at 300 => weighted avg = (10*200 + 4*300)/14 = 3200/14 = 228.57
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/grns", [
            'purchase_order_id' => $po->id,
            'received_date' => '2026-12-05',
            'invoice_number' => 'INV-101',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'item_id' => $item->id,
                    'quantity' => 4,
                    'unit_cost' => 300,
                    'tax_rate' => 0,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $po->refresh();
    $stock->refresh();

    expect($po->status)->toBe(InventoryPurchaseOrder::STATUS_PARTIALLY_RECEIVED)
        ->and((float) $stock->quantity_on_hand)->toBe(14.0)
        ->and((float) $stock->avg_unit_cost)->toBe(228.57);

    // Over-receiving beyond pending 6 units fails validation
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/grns", [
            'purchase_order_id' => $po->id,
            'received_date' => '2026-12-06',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'item_id' => $item->id,
                    'quantity' => 8,
                    'unit_cost' => 300,
                    'tax_rate' => 0,
                ],
            ],
        ])
        ->assertSessionHasErrors();

    // Receive remaining 6 units
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/grns", [
            'purchase_order_id' => $po->id,
            'received_date' => '2026-12-07',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'item_id' => $item->id,
                    'quantity' => 6,
                    'unit_cost' => 300,
                    'tax_rate' => 0,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($po->fresh()->status)->toBe(InventoryPurchaseOrder::STATUS_RECEIVED)
        ->and((float) $stock->fresh()->quantity_on_hand)->toBe(20.0);
});

test('consumable & returnable issues, damaged/lost returns, inter-store transfers, adjustments, and fixed assets work safely', function () {
    $tenant = createInventoryTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createInventoryUser('school_admin', 'admin');
    $staffUser = createInventoryUser('teacher', 'lab');
    $staff = createInventoryStaffProfile($staffUser);

    $service = app(InventoryService::class);
    $service->seedStarterCatalog();

    $central = InventoryStore::where('code', 'STR-MAIN')->firstOrFail();
    $sciStore = InventoryStore::where('code', 'STR-SCI')->firstOrFail();
    $labCat = InventoryCategory::where('code', 'CAT-LABA')->firstOrFail();

    $microscope = InventoryItem::create([
        'sku' => 'SKU-MICRO',
        'name' => 'Compound Microscope',
        'name_hi' => 'संयुक्त सूक्ष्मदर्शी',
        'category_id' => $labCat->id,
        'item_type' => InventoryItem::TYPE_FIXED_ASSET,
        'unit' => 'pcs',
        'reorder_level' => 2,
        'standard_cost' => 4500,
        'tax_rate' => 0,
        'track_assets' => true,
        'is_active' => true,
    ]);

    $service->recordAdjustment([
        'item_id' => $microscope->id,
        'store_id' => $central->id,
        'movement_type' => InventoryStockMovement::TYPE_OPENING_STOCK,
        'quantity' => 10,
        'unit_cost' => 4500,
        'movement_date' => '2026-12-01',
        'notes' => 'Initial stock',
    ], $admin->id);

    // Inter-store transfer of 4 units from Central to Science Lab
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/transfers", [
            'from_store_id' => $central->id,
            'to_store_id' => $sciStore->id,
            'transfer_date' => '2026-12-02',
            'notes' => 'Allocation for Science Lab',
            'items' => [
                ['item_id' => $microscope->id, 'quantity' => 4],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $centralStock = InventoryStock::where('item_id', $microscope->id)->where('store_id', $central->id)->firstOrFail();
    $sciStock = InventoryStock::where('item_id', $microscope->id)->where('store_id', $sciStore->id)->firstOrFail();

    expect((float) $centralStock->quantity_on_hand)->toBe(6.0)
        ->and((float) $sciStock->quantity_on_hand)->toBe(4.0);

    // Returnable issue of 3 units from Science Lab to staff
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/issues", [
            'store_id' => $sciStore->id,
            'issue_date' => '2026-12-03',
            'issue_type' => InventoryIssue::TYPE_RETURNABLE,
            'recipient_type' => InventoryIssue::RECIPIENT_STAFF,
            'staff_id' => $staff->id,
            'expected_return_date' => '2026-12-10',
            'purpose' => 'Practical exam batch',
            'items' => [
                ['item_id' => $microscope->id, 'quantity' => 3],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $issue = InventoryIssue::with('items')->firstOrFail();
    $sciStock->refresh();
    expect((float) $sciStock->quantity_on_hand)->toBe(1.0)
        ->and((float) $sciStock->issued_out_quantity)->toBe(3.0)
        ->and($issue->isOverdue())->toBeTrue();

    // Issuing more than available 1 unit is rejected cleanly
    expect(fn () => $service->createIssue([
        'store_id' => $sciStore->id,
        'issue_date' => '2026-12-04',
        'issue_type' => InventoryIssue::TYPE_CONSUMED,
        'recipient_type' => InventoryIssue::RECIPIENT_DEPARTMENT,
        'department_name' => 'Biology',
        'items' => [['item_id' => $microscope->id, 'quantity' => 5]],
    ], $admin->id))->toThrow(ValidationException::class);

    // Partial return: 2 returned good, 1 damaged
    $issueItem = $issue->items->first();
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/issues/{$issue->id}/return", [
            'return_date' => '2026-12-11',
            'items' => [
                $issueItem->id => [
                    'returned_qty' => 2,
                    'damaged_qty' => 1,
                    'lost_qty' => 0,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $issue->refresh();
    $sciStock->refresh();
    expect($issue->status)->toBe(InventoryIssue::STATUS_RETURNED)
        ->and((float) $sciStock->quantity_on_hand)->toBe(3.0)
        ->and((float) $sciStock->issued_out_quantity)->toBe(0.0);

    // Fixed Asset registration + update + tag print
    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/assets", [
            'asset_tag' => 'AST-LAB-001',
            'item_id' => $microscope->id,
            'store_id' => $sciStore->id,
            'serial_number' => 'SN-OLY-991',
            'purchase_date' => '2026-12-01',
            'purchase_cost' => 4500,
            'warranty_expiry' => now()->addDays(15)->toDateString(),
            'assigned_staff_id' => $staff->id,
            'assigned_location' => 'Biology Lab Table 2',
            'condition' => InventoryAsset::CONDITION_GOOD,
            'status' => InventoryAsset::STATUS_ASSIGNED,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $asset = InventoryAsset::where('asset_tag', 'AST-LAB-001')->firstOrFail();
    expect($asset->isWarrantyExpiringSoon())->toBeTrue();

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/inventory/assets/tags")
        ->assertOk()
        ->assertSee('AST-LAB-001');

    // Printable issue slip, barcodes, adjustments, and stock lookup JSON
    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/inventory/issues/{$issue->id}/print")
        ->assertOk()
        ->assertSee($issue->issue_number);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/inventory/items/barcodes")
        ->assertOk()
        ->assertSee('SKU-MICRO');

    $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/inventory/store-stock-lookup?store_id={$sciStore->id}")
        ->assertOk()
        ->assertJsonPath("stocks.{$microscope->id}.qty", 3);

    $this->actingAs($admin, 'tenant')
        ->post("http://{$domain}/inventory/adjustments", [
            'store_id' => $sciStore->id,
            'item_id' => $microscope->id,
            'movement_type' => InventoryStockMovement::TYPE_ADJUSTMENT_OUT,
            'quantity' => 1,
            'movement_date' => '2026-12-12',
            'notes' => 'Annual audit calibration adjustment',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect((float) $sciStock->fresh()->quantity_on_hand)->toBe(2.0);
});

test('purchase order and GRN printable pages render cleanly and staff permissions UI manages inventory abilities', function () {
    $tenant = createInventoryTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createInventoryUser('school_admin', 'admin');
    $accountant = createInventoryUser('accountant', 'acc');

    $service = app(InventoryService::class);
    $service->seedStarterCatalog();

    $store = InventoryStore::where('is_default', true)->firstOrFail();
    $cat = InventoryCategory::where('code', 'CAT-STAT')->firstOrFail();
    $vendor = InventoryVendor::create([
        'name' => 'Vidya Printers',
        'code' => 'VND-PRT',
        'is_active' => true,
    ]);
    $item = InventoryItem::create([
        'sku' => 'SKU-CHALK',
        'name' => 'Dustless Chalk Box',
        'category_id' => $cat->id,
        'item_type' => InventoryItem::TYPE_CONSUMABLE,
        'unit' => 'box',
        'reorder_level' => 5,
        'standard_cost' => 80,
        'tax_rate' => 0,
        'is_active' => true,
    ]);

    $po = $service->createPurchaseOrder([
        'vendor_id' => $vendor->id,
        'store_id' => $store->id,
        'order_date' => '2026-12-01',
        'status' => InventoryPurchaseOrder::STATUS_ORDERED,
        'items' => [
            ['item_id' => $item->id, 'ordered_qty' => 5, 'unit_price' => 80, 'tax_rate' => 0],
        ],
    ], $admin->id);

    $grn = $service->createGoodsReceipt([
        'purchase_order_id' => $po->id,
        'received_date' => '2026-12-03',
        'items' => [
            [
                'purchase_order_item_id' => $po->items()->firstOrFail()->id,
                'item_id' => $item->id,
                'quantity' => 5,
                'unit_cost' => 80,
                'tax_rate' => 0,
            ],
        ],
    ], $admin->id);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/inventory/purchase-orders/{$po->id}/print")
        ->assertOk()
        ->assertSee($po->po_number);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/inventory/grns/{$grn->id}/print")
        ->assertOk()
        ->assertSee($grn->grn_number);

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/staff-permissions/{$accountant->id}/edit")
        ->assertOk()
        ->assertSee('View Inventory &amp; Reports', false)
        ->assertSee('Manage Inventory &amp; Assets', false);

    $this->actingAs($admin, 'tenant')
        ->put("http://{$domain}/staff-permissions/{$accountant->id}", [
            'can_view_inventory' => '1',
            'can_manage_inventory' => '1',
        ])
        ->assertRedirect();

    $accountant->refresh();
    expect($accountant->hasPermission('can_view_inventory'))->toBeTrue()
        ->and($accountant->hasPermission('can_manage_inventory'))->toBeTrue();
});

test('all inventory web pages render without blade or view compilation errors', function () {
    $tenant = createInventoryTenant();
    $domain = $tenant->domains()->first()->domain;
    $admin = createInventoryUser('school_admin', 'admin');

    $service = app(InventoryService::class);
    $service->seedStarterCatalog();

    $store = InventoryStore::where('code', 'STR-MAIN')->firstOrFail();
    $sciStore = InventoryStore::where('code', 'STR-SCI')->firstOrFail();
    $cat = InventoryCategory::firstOrFail();
    $vendor = InventoryVendor::create([
        'name' => 'Vidya Suppliers',
        'code' => 'VND-SUP',
        'is_active' => true,
    ]);
    $item = InventoryItem::create([
        'sku' => 'SKU-RENDER',
        'name' => 'Render Check Paper (A4)',
        'category_id' => $cat->id,
        'item_type' => InventoryItem::TYPE_CONSUMABLE,
        'unit' => 'ream',
        'reorder_level' => 5,
        'standard_cost' => 250,
        'tax_rate' => 12,
        'is_active' => true,
    ]);

    $po = $service->createPurchaseOrder([
        'vendor_id' => $vendor->id,
        'store_id' => $store->id,
        'order_date' => '2026-12-01',
        'status' => InventoryPurchaseOrder::STATUS_ORDERED,
        'items' => [
            ['item_id' => $item->id, 'ordered_qty' => 10, 'unit_price' => 250, 'tax_rate' => 12],
        ],
    ], $admin->id);

    $grn = $service->createGoodsReceipt([
        'purchase_order_id' => $po->id,
        'received_date' => '2026-12-02',
        'items' => [
            [
                'purchase_order_item_id' => $po->items()->firstOrFail()->id,
                'item_id' => $item->id,
                'quantity' => 5,
                'unit_cost' => 250,
                'tax_rate' => 12,
            ],
        ],
    ], $admin->id);

    $issue = $service->createIssue([
        'store_id' => $store->id,
        'issue_date' => '2026-12-03',
        'issue_type' => 'returnable',
        'recipient_type' => 'department',
        'recipient_name' => 'Admin Office',
        'expected_return_date' => '2026-12-10',
        'items' => [
            ['item_id' => $item->id, 'quantity' => 1],
        ],
    ], $admin->id);

    $service->createTransfer([
        'from_store_id' => $store->id,
        'to_store_id' => $sciStore->id,
        'transfer_date' => '2026-12-04',
        'items' => [
            ['item_id' => $item->id, 'quantity' => 1],
        ],
    ], $admin->id);

    $routes = [
        '/inventory',
        '/inventory/items',
        '/inventory/items/barcodes',
        '/inventory/categories',
        '/inventory/stores',
        '/inventory/vendors',
        '/inventory/purchase-orders',
        "/inventory/purchase-orders/{$po->id}",
        "/inventory/purchase-orders/{$po->id}/print",
        '/inventory/grns',
        "/inventory/grns/{$grn->id}/print",
        '/inventory/issues',
        "/inventory/issues/{$issue->id}/print",
        '/inventory/transfers',
        '/inventory/adjustments',
        '/inventory/assets',
        '/inventory/assets/tags',
        '/inventory/reports',
    ];

    foreach ($routes as $path) {
        $this->actingAs($admin, 'tenant')
            ->get("http://{$domain}{$path}")
            ->assertOk();
    }
});
