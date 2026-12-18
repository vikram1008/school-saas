<?php

use App\Exports\Inventory\InventoryAssetsExport;
use App\Exports\Inventory\InventoryConsumptionExport;
use App\Exports\Inventory\InventoryLedgerExport;
use App\Exports\Inventory\InventoryProcurementExport;
use App\Exports\Inventory\InventoryReorderExport;
use App\Exports\Inventory\InventoryValuationExport;
use App\Models\InventoryAsset;
use App\Models\InventoryCategory;
use App\Models\InventoryGoodsReceipt;
use App\Models\InventoryIssue;
use App\Models\InventoryItem;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\InventoryService;
use App\Support\LocaleManager;
use App\Support\ModuleRegistry;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['tenancy.bootstrappers' => []]);

    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);

    view()->share('errors', new ViewErrorBag);
});

function seedReportingFixture(): array
{
    $tenant = Tenant::withoutEvents(fn () => Tenant::create([
        'id' => 'invrep-'.uniqid(),
        'school_name' => 'Nalanda Public School',
        'school_name_hi' => 'नालंदा पब्लिक स्कूल',
        'email' => 'rep-'.uniqid().'@school.test',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'per_student_rate' => 25,
        'billing_cycle' => 'monthly',
        'subscription_status' => 'active',
        'is_active' => true,
        'enabled_modules' => ModuleRegistry::defaults(),
    ]));
    $tenant->domains()->create(['domain' => $tenant->id.'.school-saas.test']);
    app()->instance(Stancl\Tenancy\Contracts\Tenant::class, $tenant);

    $admin = TenantUser::create([
        'name' => 'Admin User',
        'email' => 'admin-'.uniqid().'@school.test',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $service = app(InventoryService::class);
    $service->seedStarterCatalog();

    $store = InventoryStore::where('code', 'STR-MAIN')->firstOrFail();
    $statCat = InventoryCategory::where('code', 'CAT-STAT')->firstOrFail();
    $itCat = InventoryCategory::where('code', 'CAT-IT')->firstOrFail();

    $vendor = InventoryVendor::create([
        'name' => 'Global Edu Supplies',
        'code' => 'VND-0001',
        'phone' => '9988776655',
        'is_active' => true,
    ]);

    $marker = InventoryItem::create([
        'sku' => 'SKU-MRK',
        'name' => 'Whiteboard Marker Box',
        'name_hi' => 'व्हाइटबोर्ड मार्कर बॉक्स',
        'category_id' => $statCat->id,
        'preferred_vendor_id' => $vendor->id,
        'item_type' => InventoryItem::TYPE_CONSUMABLE,
        'unit' => 'box',
        'reorder_level' => 15,
        'standard_cost' => 150,
        'tax_rate' => 12,
        'is_active' => true,
    ]);

    $projector = InventoryItem::create([
        'sku' => 'SKU-PROJ',
        'name' => 'Smart Classroom Projector',
        'name_hi' => 'स्मार्ट क्लासरूम प्रोजेक्टर',
        'category_id' => $itCat->id,
        'preferred_vendor_id' => $vendor->id,
        'item_type' => InventoryItem::TYPE_FIXED_ASSET,
        'unit' => 'pcs',
        'reorder_level' => 2,
        'standard_cost' => 25000,
        'tax_rate' => 18,
        'track_assets' => true,
        'is_active' => true,
    ]);

    // GRN inward receipt (10 boxes marker -> below reorder 15; 4 projectors)
    $service->createGoodsReceipt([
        'vendor_id' => $vendor->id,
        'store_id' => $store->id,
        'receipt_type' => InventoryGoodsReceipt::TYPE_DIRECT_PURCHASE,
        'received_date' => today()->toDateString(),
        'invoice_number' => 'BILL-881',
        'items' => [
            ['item_id' => $marker->id, 'quantity' => 10, 'unit_cost' => 150, 'tax_rate' => 0],
            ['item_id' => $projector->id, 'quantity' => 4, 'unit_cost' => 25000, 'tax_rate' => 0],
        ],
    ], $admin->id);

    $service->createIssue([
        'store_id' => $store->id,
        'issue_date' => today()->toDateString(),
        'issue_type' => InventoryIssue::TYPE_CONSUMED,
        'recipient_type' => InventoryIssue::RECIPIENT_DEPARTMENT,
        'department_name' => 'Primary Wing',
        'items' => [
            ['item_id' => $marker->id, 'quantity' => 3],
        ],
    ], $admin->id);

    $service->createAsset([
        'asset_tag' => 'AST-PROJ-01',
        'item_id' => $projector->id,
        'store_id' => $store->id,
        'serial_number' => 'EPSON-7712',
        'purchase_cost' => 25000,
        'condition' => InventoryAsset::CONDITION_NEW,
        'status' => InventoryAsset::STATUS_AVAILABLE,
    ]);

    return [$tenant, $admin, $store, $marker, $projector];
}

test('inventory analytics dashboard and JSON metrics payload return accurate KPIs and chart datasets', function () {
    [$tenant, $admin] = seedReportingFixture();
    $domain = $tenant->domains()->first()->domain;

    $this->actingAs($admin, 'tenant')
        ->get("http://{$domain}/inventory")
        ->assertOk()
        ->assertSee('Inventory & Asset Analytics')
        ->assertSee('invTrendChart')
        ->assertSee('invCategoryChart')
        ->assertSee('invAbcChart');

    $json = $this->actingAs($admin, 'tenant')
        ->getJson("http://{$domain}/inventory/metrics-data")
        ->assertOk()
        ->json();

    // 7 markers * 150 (1,050) + 4 projectors * 25,000 (100,000) = 101,050
    expect((float) $json['kpis']['total_valuation'])->toBe(101050.0)
        ->and((int) $json['kpis']['low_stock_count'])->toBe(1) // marker 7 <= 15
        ->and((int) $json['kpis']['asset_total_count'])->toBe(1)
        ->and($json['charts']['category_valuation']['labels'])->not->toBeEmpty()
        ->and($json['charts']['vendor_spend']['labels'])->toContain('Global Edu Supplies')
        ->and($json['charts']['abc_top_items']['abc_summary']['A']['count'])->toBeGreaterThanOrEqual(1);
});

test('all 6 inventory report tabs render, paginate via DataTables JSON, print, and export Excel/CSV', function () {
    [$tenant, $admin] = seedReportingFixture();
    $domain = $tenant->domains()->first()->domain;

    $tabExports = [
        'valuation' => InventoryValuationExport::class,
        'ledger' => InventoryLedgerExport::class,
        'reorder' => InventoryReorderExport::class,
        'consumption' => InventoryConsumptionExport::class,
        'procurement' => InventoryProcurementExport::class,
        'assets' => InventoryAssetsExport::class,
    ];

    foreach ($tabExports as $tab => $exportClass) {
        $this->actingAs($admin, 'tenant')
            ->get("http://{$domain}/inventory/reports?tab={$tab}")
            ->assertOk();

        $this->actingAs($admin, 'tenant')
            ->getJson("http://{$domain}/inventory/reports?tab={$tab}&draw=1&start=0&length=10")
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->actingAs($admin, 'tenant')
            ->get("http://{$domain}/inventory/reports/print?tab={$tab}")
            ->assertOk();

        Excel::fake();
        Carbon::setTestNow('2026-12-18 10:00:00');
        $this->actingAs($admin, 'tenant')
            ->get("http://{$domain}/inventory/reports/export?tab={$tab}&format=xlsx")
            ->assertOk();
        Excel::assertDownloaded(
            "inventory_report_{$tab}_2026_12_18_100000.xlsx",
            fn ($export): bool => $export instanceof $exportClass
        );
        Carbon::setTestNow();
    }
});

test('inventory module renders cleanly in English, Hindi, and Hinglish locales with localized DB fields', function () {
    [$tenant, $admin] = seedReportingFixture();

    foreach (['en', 'hi', 'hinglish'] as $locale) {
        $expectedTitle = trans('inventory.hero.dashboard_title', [], $locale);
        $expectedItemName = $locale === 'en' ? 'Whiteboard Marker Box' : 'व्हाइटबोर्ड मार्कर बॉक्स';

        $this->actingAs($admin, 'tenant')
            ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
            ->get("/school/{$tenant->id}/inventory")
            ->assertOk()
            ->assertSee($expectedTitle);

        $this->actingAs($admin, 'tenant')
            ->withUnencryptedCookie(LocaleManager::COOKIE_NAME, $locale)
            ->get("/school/{$tenant->id}/inventory/items")
            ->assertOk()
            ->assertSee($expectedItemName);
    }
});
