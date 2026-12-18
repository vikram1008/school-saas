<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Http\Requests\Tenant\Inventory\SaveInventoryCategoryRequest;
use App\Http\Requests\Tenant\Inventory\SaveInventoryItemRequest;
use App\Http\Requests\Tenant\Inventory\SaveInventoryStoreRequest;
use App\Http\Requests\Tenant\Inventory\SaveInventoryVendorRequest;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use App\Models\StaffProfile;
use App\Services\ActivityLogger;
use App\Services\BarcodeGenerator;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryCatalogController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected InventoryService $inventoryService,
        protected BarcodeGenerator $barcodeGenerator
    ) {}

    public function items(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $categoryId = $request->integer('category_id');
        $storeId = $request->integer('store_id');
        $itemType = $request->string('item_type')->toString();
        $health = $request->string('health')->toString();

        $items = InventoryItem::query()
            ->with([
                'category',
                'preferredVendor',
                'stocks' => fn ($q) => $storeId ? $q->where('store_id', $storeId)->with('store') : $q->with('store'),
            ])
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($itemType !== '', fn ($q) => $q->where('item_type', $itemType))
            ->orderBy('name')
            ->get();

        if ($health !== '') {
            $items = $items->filter(fn (InventoryItem $i): bool => $i->stockHealthStatus() === $health)->values();
        }

        return view('tenant.inventory.items.index', [
            'items' => $items,
            'categories' => InventoryCategory::active()->get(),
            'stores' => InventoryStore::active()->get(),
            'vendors' => InventoryVendor::active()->get(),
            'units' => InventoryItem::unitOptions(),
            'nextSku' => $this->inventoryService->nextItemSku(),
            'filters' => [
                'category_id' => $categoryId,
                'store_id' => $storeId,
                'item_type' => $itemType,
                'health' => $health,
            ],
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeItem(SaveInventoryItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userId = (int) $this->tenantUser()->id;

        $item = DB::connection('tenant')->transaction(function () use ($validated, $userId): InventoryItem {
            $item = InventoryItem::create([
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'] ?: $validated['sku'],
                'name' => trim($validated['name']),
                'name_hi' => filled($validated['name_hi'] ?? null) ? trim((string) $validated['name_hi']) : null,
                'category_id' => $validated['category_id'],
                'preferred_vendor_id' => $validated['preferred_vendor_id'],
                'item_type' => $validated['item_type'],
                'unit' => $validated['unit'],
                'reorder_level' => $validated['reorder_level'],
                'standard_cost' => $validated['standard_cost'],
                'tax_rate' => $validated['tax_rate'],
                'track_assets' => $validated['track_assets'],
                'rack_location' => $validated['rack_location'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            if (! empty($validated['opening_qty']) && (float) $validated['opening_qty'] > 0 && ! empty($validated['opening_store_id'])) {
                $this->inventoryService->recordAdjustment([
                    'item_id' => $item->id,
                    'store_id' => (int) $validated['opening_store_id'],
                    'movement_type' => InventoryStockMovement::TYPE_OPENING_STOCK,
                    'quantity' => (float) $validated['opening_qty'],
                    'unit_cost' => (float) $validated['standard_cost'],
                    'movement_date' => today()->toDateString(),
                    'notes' => 'Opening stock recorded on item creation',
                ], $userId);
            }

            return $item;
        });

        ActivityLogger::log(
            action: 'inventory_item_created',
            description: "Created inventory item {$item->name} ({$item->sku})",
            subject: $item
        );

        return redirect()
            ->route('tenant.inventory.items.index')
            ->with('success', __('inventory.messages.item_created'));
    }

    public function updateItem(SaveInventoryItemRequest $request, InventoryItem $item): RedirectResponse
    {
        $validated = $request->validated();

        $item->update([
            'sku' => $validated['sku'],
            'barcode' => $validated['barcode'] ?: $validated['sku'],
            'name' => trim($validated['name']),
            'name_hi' => filled($validated['name_hi'] ?? null) ? trim((string) $validated['name_hi']) : null,
            'category_id' => $validated['category_id'],
            'preferred_vendor_id' => $validated['preferred_vendor_id'],
            'item_type' => $validated['item_type'],
            'unit' => $validated['unit'],
            'reorder_level' => $validated['reorder_level'],
            'standard_cost' => $validated['standard_cost'],
            'tax_rate' => $validated['tax_rate'],
            'track_assets' => $validated['track_assets'],
            'rack_location' => $validated['rack_location'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        ActivityLogger::log(
            action: 'inventory_item_updated',
            description: "Updated inventory item {$item->name} ({$item->sku})",
            subject: $item
        );

        return redirect()
            ->route('tenant.inventory.items.index')
            ->with('success', __('inventory.messages.item_updated'));
    }

    public function destroyItem(InventoryItem $item): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        if ($item->totalQuantity() > 0 || $item->movements()->exists()) {
            return back()->withErrors(['error' => __('inventory.messages.item_in_use')]);
        }

        $item->delete();

        return redirect()
            ->route('tenant.inventory.items.index')
            ->with('success', __('inventory.messages.item_deleted'));
    }

    public function printBarcodes(Request $request): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $ids = collect(explode(',', (string) $request->input('ids', '')))
            ->filter(fn (string $v): bool => is_numeric(trim($v)))
            ->map(fn (string $v): int => (int) trim($v))
            ->values();

        $items = InventoryItem::query()
            ->with('category')
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->where('is_active', true)
            ->orderBy('sku')
            ->get()
            ->map(function (InventoryItem $item): array {
                return [
                    'item' => $item,
                    'svg' => $this->barcodeGenerator->code128Svg($item->barcodeValue(), height: 38, showHumanReadable: true),
                ];
            });

        return view('tenant.inventory.items.barcodes-print', [
            'labels' => $items,
        ]);
    }

    public function storeStockLookup(Request $request): JsonResponse
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $storeId = $request->integer('store_id');
        if ($storeId <= 0) {
            return response()->json(['stocks' => []]);
        }

        $stocks = InventoryStock::where('store_id', $storeId)
            ->get(['item_id', 'quantity_on_hand', 'avg_unit_cost'])
            ->keyBy('item_id')
            ->map(fn (InventoryStock $s): array => [
                'qty' => round((float) $s->quantity_on_hand, 2),
                'avg_cost' => round((float) $s->avg_unit_cost, 2),
            ]);

        return response()->json(['stocks' => $stocks]);
    }

    // ── CATEGORIES ───────────────────────────────────────────────────────────

    public function categories(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $categories = InventoryCategory::withCount('items')
            ->orderBy('item_type')
            ->orderBy('name')
            ->get();

        return view('tenant.inventory.setup.categories', [
            'categories' => $categories,
            'nextCode' => $this->inventoryService->nextCode('inventory_categories', 'code', 'CAT-', 3),
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeCategory(SaveInventoryCategoryRequest $request): RedirectResponse
    {
        $category = InventoryCategory::create($request->validated());

        ActivityLogger::log(
            action: 'inventory_category_created',
            description: "Created inventory category {$category->name} ({$category->code})",
            subject: $category
        );

        return back()->with('success', __('inventory.messages.category_created'));
    }

    public function updateCategory(SaveInventoryCategoryRequest $request, InventoryCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', __('inventory.messages.category_updated'));
    }

    public function destroyCategory(InventoryCategory $category): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        if ($category->items()->exists()) {
            return back()->withErrors(['error' => __('inventory.messages.category_in_use')]);
        }

        $category->delete();

        return back()->with('success', __('inventory.messages.category_deleted'));
    }

    // ── STORES / WAREHOUSES ──────────────────────────────────────────────────

    public function stores(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $stores = InventoryStore::with('inChargeStaff')
            ->withCount(['stocks as active_sku_count' => fn ($q) => $q->where('quantity_on_hand', '>', 0)])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $storeValues = InventoryStock::query()
            ->selectRaw('store_id, COALESCE(SUM(quantity_on_hand * avg_unit_cost), 0) as total_val')
            ->groupBy('store_id')
            ->pluck('total_val', 'store_id');

        $staffList = StaffProfile::whereIn('status', ['active', 'on_leave'])
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code']);

        return view('tenant.inventory.setup.stores', [
            'stores' => $stores,
            'storeValues' => $storeValues,
            'staffList' => $staffList,
            'nextCode' => $this->inventoryService->nextCode('inventory_stores', 'code', 'STR-', 3),
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeStore(SaveInventoryStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $store = DB::connection('tenant')->transaction(function () use ($validated): InventoryStore {
            if ($validated['is_default']) {
                InventoryStore::query()->update(['is_default' => false]);
            }

            return InventoryStore::create($validated);
        });

        ActivityLogger::log(
            action: 'inventory_store_created',
            description: "Created inventory store {$store->name} ({$store->code})",
            subject: $store
        );

        return back()->with('success', __('inventory.messages.store_created'));
    }

    public function updateStore(SaveInventoryStoreRequest $request, InventoryStore $store): RedirectResponse
    {
        $validated = $request->validated();

        DB::connection('tenant')->transaction(function () use ($store, $validated): void {
            if ($validated['is_default']) {
                InventoryStore::whereKeyNot($store->id)->update(['is_default' => false]);
            }

            $store->update($validated);
        });

        return back()->with('success', __('inventory.messages.store_updated'));
    }

    public function destroyStore(InventoryStore $store): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        if ($store->stocks()->where('quantity_on_hand', '>', 0)->exists() || $store->movements()->exists()) {
            return back()->withErrors(['error' => __('inventory.messages.store_in_use')]);
        }

        $store->delete();

        return back()->with('success', __('inventory.messages.store_deleted'));
    }

    // ── VENDORS ──────────────────────────────────────────────────────────────

    public function vendors(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $vendors = InventoryVendor::withCount(['purchaseOrders', 'goodsReceipts'])
            ->withSum('goodsReceipts', 'total_amount')
            ->orderBy('name')
            ->get();

        return view('tenant.inventory.vendors.index', [
            'vendors' => $vendors,
            'nextCode' => $this->inventoryService->nextVendorCode(),
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeVendor(SaveInventoryVendorRequest $request): RedirectResponse
    {
        $vendor = InventoryVendor::create($request->validated());

        ActivityLogger::log(
            action: 'inventory_vendor_created',
            description: "Added inventory vendor {$vendor->name} ({$vendor->code})",
            subject: $vendor
        );

        return back()->with('success', __('inventory.messages.vendor_created'));
    }

    public function updateVendor(SaveInventoryVendorRequest $request, InventoryVendor $vendor): RedirectResponse
    {
        $vendor->update($request->validated());

        return back()->with('success', __('inventory.messages.vendor_updated'));
    }

    public function destroyVendor(InventoryVendor $vendor): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        if ($vendor->purchaseOrders()->exists() || $vendor->goodsReceipts()->exists()) {
            return back()->withErrors(['error' => __('inventory.messages.vendor_in_use')]);
        }

        $vendor->delete();

        return back()->with('success', __('inventory.messages.vendor_deleted'));
    }
}
