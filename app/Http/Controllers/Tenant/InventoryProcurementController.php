<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Http\Requests\Tenant\Inventory\StoreGoodsReceiptRequest;
use App\Http\Requests\Tenant\Inventory\StorePurchaseOrderRequest;
use App\Models\InventoryGoodsReceipt;
use App\Models\InventoryItem;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryProcurementController extends Controller
{
    use TenantAuthorization;

    public function __construct(protected InventoryService $inventoryService) {}

    public function purchaseOrders(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $status = $request->string('status')->toString();
        $vendorId = $request->integer('vendor_id');

        $orders = InventoryPurchaseOrder::query()
            ->with(['vendor', 'store', 'creator'])
            ->withCount('items')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($vendorId > 0, fn ($q) => $q->where('vendor_id', $vendorId))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        return view('tenant.inventory.procurement.purchase-orders', [
            'orders' => $orders,
            'vendors' => InventoryVendor::active()->get(),
            'stores' => InventoryStore::active()->get(),
            'items' => InventoryItem::active()->with('category')->get(),
            'statusLabels' => InventoryPurchaseOrder::statusLabels(),
            'filters' => ['status' => $status, 'vendor_id' => $vendorId],
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storePurchaseOrder(StorePurchaseOrderRequest $request): RedirectResponse
    {
        $po = $this->inventoryService->createPurchaseOrder(
            $request->validated(),
            (int) $this->tenantUser()->id
        );

        return redirect()
            ->route('tenant.inventory.purchase-orders.show', $po)
            ->with('success', __('inventory.messages.po_created', ['number' => $po->po_number]));
    }

    public function showPurchaseOrder(InventoryPurchaseOrder $purchaseOrder): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $purchaseOrder->load(['vendor', 'store', 'items.item', 'goodsReceipts.receiver', 'creator', 'approver']);

        return view('tenant.inventory.procurement.purchase-order-show', [
            'po' => $purchaseOrder,
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function approvePurchaseOrder(InventoryPurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        $this->inventoryService->approvePurchaseOrder($purchaseOrder, (int) $this->tenantUser()->id);

        return back()->with('success', __('inventory.messages.po_approved'));
    }

    public function cancelPurchaseOrder(InventoryPurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        $this->inventoryService->cancelPurchaseOrder($purchaseOrder);

        return back()->with('success', __('inventory.messages.po_cancelled'));
    }

    public function printPurchaseOrder(InventoryPurchaseOrder $purchaseOrder): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $purchaseOrder->load(['vendor', 'store', 'items.item', 'creator', 'approver']);

        return view('tenant.inventory.procurement.purchase-order-print', [
            'po' => $purchaseOrder,
        ]);
    }

    public function goodsReceipts(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $receipts = InventoryGoodsReceipt::query()
            ->with(['vendor', 'store', 'purchaseOrder', 'receiver'])
            ->withCount('items')
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get();

        $receivableOrders = InventoryPurchaseOrder::query()
            ->with(['vendor', 'store', 'items.item'])
            ->whereIn('status', [
                InventoryPurchaseOrder::STATUS_ORDERED,
                InventoryPurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ])
            ->orderByDesc('order_date')
            ->get();

        $preselectedPoId = $request->integer('po_id');

        return view('tenant.inventory.procurement.goods-receipts', [
            'receipts' => $receipts,
            'receivableOrders' => $receivableOrders,
            'vendors' => InventoryVendor::active()->get(),
            'stores' => InventoryStore::active()->get(),
            'items' => InventoryItem::active()->get(),
            'receiptTypes' => InventoryGoodsReceipt::receiptTypeLabels(),
            'preselectedPoId' => $preselectedPoId,
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeGoodsReceipt(StoreGoodsReceiptRequest $request): RedirectResponse
    {
        $grn = $this->inventoryService->createGoodsReceipt(
            $request->validated(),
            (int) $this->tenantUser()->id
        );

        return redirect()
            ->route('tenant.inventory.grns.index')
            ->with('success', __('inventory.messages.grn_created', ['number' => $grn->grn_number]));
    }

    public function printGoodsReceipt(InventoryGoodsReceipt $goodsReceipt): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $goodsReceipt->load(['vendor', 'store', 'purchaseOrder', 'items.item', 'receiver']);

        return view('tenant.inventory.procurement.goods-receipt-print', [
            'grn' => $goodsReceipt,
        ]);
    }
}
