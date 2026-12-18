<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Http\Requests\Tenant\Inventory\RecordIssueReturnRequest;
use App\Http\Requests\Tenant\Inventory\SaveInventoryAssetRequest;
use App\Http\Requests\Tenant\Inventory\StoreStockAdjustmentRequest;
use App\Http\Requests\Tenant\Inventory\StoreStockIssueRequest;
use App\Http\Requests\Tenant\Inventory\StoreStockTransferRequest;
use App\Models\AcademicYear;
use App\Models\InventoryAsset;
use App\Models\InventoryIssue;
use App\Models\InventoryItem;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStockTransfer;
use App\Models\InventoryStore;
use App\Models\SchoolClass;
use App\Models\StaffProfile;
use App\Services\BarcodeGenerator;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryOperationsController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected InventoryService $inventoryService,
        protected BarcodeGenerator $barcodeGenerator
    ) {}

    // ── STOCK ISSUES & RETURNABLES ───────────────────────────────────────────

    public function issues(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $status = $request->string('status')->toString();
        $issueType = $request->string('issue_type')->toString();

        $issues = InventoryIssue::query()
            ->with(['store', 'staff', 'schoolClass', 'items.item', 'issuer'])
            ->when($status !== '', function ($q) use ($status): void {
                if ($status === 'overdue') {
                    $q->where('issue_type', InventoryIssue::TYPE_RETURNABLE)
                        ->whereIn('status', [InventoryIssue::STATUS_ISSUED, InventoryIssue::STATUS_PARTIALLY_RETURNED])
                        ->whereNotNull('expected_return_date')
                        ->whereDate('expected_return_date', '<', today());
                } else {
                    $q->where('status', $status);
                }
            })
            ->when($issueType !== '', fn ($q) => $q->where('issue_type', $issueType))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        $activeYear = AcademicYear::active();
        $classes = SchoolClass::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('order')
            ->get(['id', 'name']);

        return view('tenant.inventory.operations.issues', [
            'issues' => $issues,
            'stores' => InventoryStore::active()->get(),
            'items' => InventoryItem::active()->with('stocks')->get(),
            'staffList' => StaffProfile::whereIn('status', ['active', 'on_leave'])->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'employee_code', 'department']),
            'classes' => $classes,
            'statusLabels' => InventoryIssue::statusLabels(),
            'filters' => ['status' => $status, 'issue_type' => $issueType],
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeIssue(StoreStockIssueRequest $request): RedirectResponse
    {
        $issue = $this->inventoryService->createIssue(
            $request->validated(),
            (int) $this->tenantUser()->id
        );

        return redirect()
            ->route('tenant.inventory.issues.index')
            ->with('success', __('inventory.messages.issue_created', ['number' => $issue->issue_number]));
    }

    public function returnIssue(RecordIssueReturnRequest $request, InventoryIssue $issue): RedirectResponse
    {
        $validated = $request->validated();

        $this->inventoryService->recordIssueReturn(
            issue: $issue,
            returnLines: $validated['items'],
            returnDate: $validated['return_date'],
            userId: (int) $this->tenantUser()->id
        );

        return redirect()
            ->route('tenant.inventory.issues.index')
            ->with('success', __('inventory.messages.issue_returned'));
    }

    public function printIssue(InventoryIssue $issue): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $issue->load(['store', 'staff', 'schoolClass', 'items.item', 'issuer']);

        return view('tenant.inventory.operations.issue-print', [
            'issue' => $issue,
        ]);
    }

    // ── INTER-STORE TRANSFERS ────────────────────────────────────────────────

    public function transfers(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $transfers = InventoryStockTransfer::query()
            ->with(['fromStore', 'toStore', 'items.item', 'creator'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->get();

        return view('tenant.inventory.operations.transfers', [
            'transfers' => $transfers,
            'stores' => InventoryStore::active()->get(),
            'items' => InventoryItem::active()->get(),
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeTransfer(StoreStockTransferRequest $request): RedirectResponse
    {
        $transfer = $this->inventoryService->createTransfer(
            $request->validated(),
            (int) $this->tenantUser()->id
        );

        return redirect()
            ->route('tenant.inventory.transfers.index')
            ->with('success', __('inventory.messages.transfer_created', ['number' => $transfer->transfer_number]));
    }

    // ── STOCK ADJUSTMENTS & AUDIT ────────────────────────────────────────────

    public function adjustments(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $adjustments = InventoryStockMovement::query()
            ->with(['item', 'store', 'creator'])
            ->whereIn('movement_type', [
                InventoryStockMovement::TYPE_OPENING_STOCK,
                InventoryStockMovement::TYPE_ADJUSTMENT_IN,
                InventoryStockMovement::TYPE_ADJUSTMENT_OUT,
                InventoryStockMovement::TYPE_DAMAGED,
                InventoryStockMovement::TYPE_LOST,
            ])
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->get();

        return view('tenant.inventory.operations.adjustments', [
            'adjustments' => $adjustments,
            'stores' => InventoryStore::active()->get(),
            'items' => InventoryItem::active()->get(),
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeAdjustment(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        $this->inventoryService->recordAdjustment(
            $request->validated(),
            (int) $this->tenantUser()->id
        );

        return redirect()
            ->route('tenant.inventory.adjustments.index')
            ->with('success', __('inventory.messages.adjustment_recorded'));
    }

    // ── FIXED ASSET REGISTER ─────────────────────────────────────────────────

    public function assets(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $status = $request->string('status')->toString();
        $storeId = $request->integer('store_id');

        $assets = InventoryAsset::query()
            ->with(['item.category', 'store', 'assignedStaff'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($storeId > 0, fn ($q) => $q->where('store_id', $storeId))
            ->orderByDesc('id')
            ->get();

        $fixedAssetItems = InventoryItem::active()
            ->where(function ($q): void {
                $q->where('item_type', InventoryItem::TYPE_FIXED_ASSET)
                    ->orWhere('track_assets', true);
            })
            ->get();

        if ($fixedAssetItems->isEmpty()) {
            $fixedAssetItems = InventoryItem::active()->get();
        }

        return view('tenant.inventory.assets.index', [
            'assets' => $assets,
            'assetItems' => $fixedAssetItems,
            'stores' => InventoryStore::active()->get(),
            'staffList' => StaffProfile::whereIn('status', ['active', 'on_leave'])->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'employee_code']),
            'conditions' => InventoryAsset::conditionLabels(),
            'statuses' => InventoryAsset::statusLabels(),
            'nextAssetTag' => $this->inventoryService->nextAssetTag(),
            'filters' => ['status' => $status, 'store_id' => $storeId],
            'canManage' => $user->hasPermission('can_manage_inventory'),
        ]);
    }

    public function storeAsset(SaveInventoryAssetRequest $request): RedirectResponse
    {
        $asset = $this->inventoryService->createAsset($request->validated());

        return redirect()
            ->route('tenant.inventory.assets.index')
            ->with('success', __('inventory.messages.asset_created', ['tag' => $asset->asset_tag]));
    }

    public function updateAsset(SaveInventoryAssetRequest $request, InventoryAsset $asset): RedirectResponse
    {
        $this->inventoryService->updateAsset($asset, $request->validated());

        return redirect()
            ->route('tenant.inventory.assets.index')
            ->with('success', __('inventory.messages.asset_updated'));
    }

    public function destroyAsset(InventoryAsset $asset): RedirectResponse
    {
        $this->tenantUser()->authorizePermission('can_manage_inventory');

        $asset->delete();

        return redirect()
            ->route('tenant.inventory.assets.index')
            ->with('success', __('inventory.messages.asset_deleted'));
    }

    public function printAssetTags(Request $request): View
    {
        $this->tenantUser()->authorizeAnyPermission('can_view_inventory', 'can_manage_inventory');

        $ids = collect(explode(',', (string) $request->input('ids', '')))
            ->filter(fn (string $v): bool => is_numeric(trim($v)))
            ->map(fn (string $v): int => (int) trim($v))
            ->values();

        $assets = InventoryAsset::query()
            ->with(['item', 'store', 'assignedStaff'])
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('asset_tag')
            ->get()
            ->map(fn (InventoryAsset $asset): array => [
                'asset' => $asset,
                'svg' => $this->barcodeGenerator->code128Svg($asset->asset_tag, height: 36, showHumanReadable: true),
            ]);

        return view('tenant.inventory.assets.tags-print', [
            'tags' => $assets,
        ]);
    }
}
