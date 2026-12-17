<?php

namespace App\Services;

use App\Helpers\Helpers;
use App\Models\InventoryAsset;
use App\Models\InventoryCategory;
use App\Models\InventoryGoodsReceipt;
use App\Models\InventoryIssue;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class InventoryReportService
{
    public const VALID_TABS = [
        'valuation',
        'ledger',
        'reorder',
        'consumption',
        'procurement',
        'assets',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function resolveFilters(array $input): array
    {
        $tab = (string) ($input['tab'] ?? 'valuation');
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'valuation';
        }

        $fromDate = $this->parseDate($input['from_date'] ?? null);
        $toDate = $this->parseDate($input['to_date'] ?? null);
        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $storeId = is_numeric($input['store_id'] ?? null) ? (int) $input['store_id'] : null;
        $categoryId = is_numeric($input['category_id'] ?? null) ? (int) $input['category_id'] : null;
        $vendorId = is_numeric($input['vendor_id'] ?? null) ? (int) $input['vendor_id'] : null;
        $movementType = (string) ($input['movement_type'] ?? '');
        $itemType = in_array($input['item_type'] ?? '', [InventoryItem::TYPE_CONSUMABLE, InventoryItem::TYPE_FIXED_ASSET], true)
            ? (string) $input['item_type']
            : '';

        return [
            'tab' => $tab,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'store_id' => $storeId,
            'category_id' => $categoryId,
            'vendor_id' => $vendorId,
            'movement_type' => $movementType,
            'item_type' => $itemType,
            'stores' => InventoryStore::active()->get(),
            'categories' => InventoryCategory::active()->get(),
            'vendors' => InventoryVendor::active()->get(),
        ];
    }

    /**
     * Build full (unpaginated) report payload for summary KPIs, print views, and Excel exports.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildReport(array $filters): array
    {
        return match ($filters['tab']) {
            'ledger' => $this->buildLedgerReport($filters),
            'reorder' => $this->buildReorderReport($filters),
            'consumption' => $this->buildConsumptionReport($filters),
            'procurement' => $this->buildProcurementReport($filters),
            'assets' => $this->buildAssetsReport($filters),
            default => $this->buildValuationReport($filters),
        };
    }

    /**
     * Serve server-side DataTables JSON payload for the active report tab.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dtParams
     * @return array{recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>}
     */
    public function paginateDataTable(array $filters, array $dtParams): array
    {
        $report = $this->buildReport($filters);
        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $report['rows'];
        $total = $rows->count();

        $search = strtolower(trim((string) ($dtParams['search'] ?? '')));
        if ($search !== '') {
            $rows = $rows->filter(function (array $row) use ($search): bool {
                foreach ($row as $val) {
                    if (is_scalar($val) && str_contains(strtolower((string) $val), $search)) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        $filtered = $rows->count();

        $orderCol = (string) ($dtParams['order_col'] ?? '');
        $orderDir = strtolower((string) ($dtParams['order_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($orderCol !== '' && $rows->isNotEmpty() && array_key_exists($orderCol, $rows->first())) {
            $rows = $orderDir === 'asc'
                ? $rows->sortBy($orderCol, SORT_NATURAL | SORT_FLAG_CASE)->values()
                : $rows->sortByDesc($orderCol, SORT_NATURAL | SORT_FLAG_CASE)->values();
        }

        $start = max(0, (int) ($dtParams['start'] ?? 0));
        $length = max(1, min(100, (int) ($dtParams['length'] ?? 20)));
        $paged = $rows->slice($start, $length)->values()->all();

        return [
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $paged,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildValuationReport(array $filters): array
    {
        $stocks = InventoryStock::query()
            ->with(['item.category', 'store'])
            ->whereHas('item', function ($q) use ($filters): void {
                $q->where('is_active', true)
                    ->when($filters['category_id'], fn ($sq) => $sq->where('category_id', $filters['category_id']))
                    ->when($filters['item_type'] !== '', fn ($sq) => $sq->where('item_type', $filters['item_type']));
            })
            ->when($filters['store_id'], fn ($q) => $q->where('store_id', $filters['store_id']))
            ->get();

        $rows = $stocks->map(function (InventoryStock $stock): array {
            $item = $stock->item;
            $qty = round((float) $stock->quantity_on_hand, 2);
            $avgCost = round((float) $stock->avg_unit_cost, 2);
            $value = round($qty * $avgCost, 2);

            $statusKey = $qty <= 0
                ? 'out_of_stock'
                : (((float) $item->reorder_level > 0 && $qty <= (float) $item->reorder_level) ? 'low_stock' : 'healthy');

            return [
                'sku' => $item->sku,
                'item_name' => $item->localized('name'),
                'category_name' => $item->category?->localized('name') ?? '—',
                'store_name' => $stock->store?->localized('name') ?? '—',
                'item_type_label' => InventoryCategory::itemTypeLabels()[$item->item_type] ?? $item->item_type,
                'unit' => $item->unit,
                'quantity_on_hand' => $qty,
                'issued_out_quantity' => round((float) $stock->issued_out_quantity, 2),
                'avg_unit_cost' => $avgCost,
                'avg_unit_cost_formatted' => Helpers::formatCurrency($avgCost, 2),
                'total_value' => $value,
                'total_value_formatted' => Helpers::formatCurrency($value, 2),
                'status_key' => $statusKey,
                'status_label' => __('inventory.health.'.$statusKey),
            ];
        })->sortByDesc('total_value')->values();

        return [
            'rows' => $rows,
            'summary' => [
                'total_rows' => $rows->count(),
                'total_qty' => round((float) $rows->sum('quantity_on_hand'), 2),
                'total_issued_out' => round((float) $rows->sum('issued_out_quantity'), 2),
                'total_value' => round((float) $rows->sum('total_value'), 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildLedgerReport(array $filters): array
    {
        $movements = InventoryStockMovement::query()
            ->with(['item.category', 'store', 'creator'])
            ->whereHas('item', function ($q) use ($filters): void {
                $q->when($filters['category_id'], fn ($sq) => $sq->where('category_id', $filters['category_id']))
                    ->when($filters['item_type'] !== '', fn ($sq) => $sq->where('item_type', $filters['item_type']));
            })
            ->when($filters['store_id'], fn ($q) => $q->where('store_id', $filters['store_id']))
            ->when($filters['movement_type'] !== '', fn ($q) => $q->where('movement_type', $filters['movement_type']))
            ->when($filters['from_date'], fn ($q) => $q->whereDate('movement_date', '>=', $filters['from_date']))
            ->when($filters['to_date'], fn ($q) => $q->whereDate('movement_date', '<=', $filters['to_date']))
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->get();

        $typeLabels = InventoryStockMovement::typeLabels();

        $rows = $movements->map(fn (InventoryStockMovement $m): array => [
            'movement_number' => $m->movement_number,
            'movement_date' => $m->movement_date?->format('Y-m-d') ?? '',
            'movement_date_formatted' => $m->movement_date?->format('d M Y') ?? '—',
            'sku' => $m->item?->sku ?? '—',
            'item_name' => $m->item?->localized('name') ?? '—',
            'store_name' => $m->store?->localized('name') ?? '—',
            'movement_type' => $m->movement_type,
            'movement_type_label' => $typeLabels[$m->movement_type] ?? $m->movement_type,
            'badge_color' => $m->badgeColor(),
            'direction' => $m->direction,
            'quantity' => round((float) $m->quantity, 2),
            'unit' => $m->item?->unit ?? '',
            'unit_cost' => round((float) $m->unit_cost, 2),
            'unit_cost_formatted' => Helpers::formatCurrency($m->unit_cost, 2),
            'total_cost' => round((float) $m->total_cost, 2),
            'total_cost_formatted' => Helpers::formatCurrency($m->total_cost, 2),
            'balance_after' => round((float) $m->balance_after, 2),
            'reference_code' => $m->reference_code ?? '—',
            'created_by_name' => $m->creator?->name ?? '—',
            'notes' => $m->notes ?? '',
        ])->values();

        return [
            'rows' => $rows,
            'summary' => [
                'total_movements' => $rows->count(),
                'inward_value' => round((float) $rows->where('direction', 'in')->sum('total_cost'), 2),
                'outward_value' => round((float) $rows->where('direction', 'out')->sum('total_cost'), 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildReorderReport(array $filters): array
    {
        $items = InventoryItem::query()
            ->with([
                'category',
                'preferredVendor',
                'stocks' => fn ($q) => $filters['store_id'] ? $q->where('store_id', $filters['store_id']) : $q,
            ])
            ->where('is_active', true)
            ->when($filters['category_id'], fn ($q) => $q->where('category_id', $filters['category_id']))
            ->when($filters['vendor_id'], fn ($q) => $q->where('preferred_vendor_id', $filters['vendor_id']))
            ->when($filters['item_type'] !== '', fn ($q) => $q->where('item_type', $filters['item_type']))
            ->get();

        $rows = $items->map(function (InventoryItem $item): ?array {
            $onHand = round((float) $item->stocks->sum('quantity_on_hand'), 2);
            $reorderLevel = round((float) $item->reorder_level, 2);

            if ($onHand > 0 && ($reorderLevel <= 0 || $onHand > $reorderLevel)) {
                return null;
            }

            $deficit = max(0.0, round($reorderLevel - $onHand, 2));
            $suggestedOrderQty = $deficit > 0 ? $deficit : max(1.0, $reorderLevel > 0 ? $reorderLevel : 5.0);
            $estCost = round($suggestedOrderQty * (float) $item->standard_cost, 2);
            $statusKey = $onHand <= 0 ? 'out_of_stock' : 'low_stock';

            return [
                'sku' => $item->sku,
                'item_name' => $item->localized('name'),
                'category_name' => $item->category?->localized('name') ?? '—',
                'unit' => $item->unit,
                'on_hand' => $onHand,
                'reorder_level' => $reorderLevel,
                'deficit' => $suggestedOrderQty,
                'standard_cost' => round((float) $item->standard_cost, 2),
                'estimated_cost' => $estCost,
                'estimated_cost_formatted' => Helpers::formatCurrency($estCost, 2),
                'vendor_name' => $item->preferredVendor?->name ?? '—',
                'vendor_phone' => $item->preferredVendor?->phone ?? '—',
                'status_key' => $statusKey,
                'status_label' => __('inventory.health.'.$statusKey),
            ];
        })->filter()->sortBy('on_hand')->values();

        return [
            'rows' => $rows,
            'summary' => [
                'alert_items' => $rows->count(),
                'out_of_stock_count' => $rows->where('status_key', 'out_of_stock')->count(),
                'estimated_reorder_budget' => round((float) $rows->sum('estimated_cost'), 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildConsumptionReport(array $filters): array
    {
        $issues = InventoryIssue::query()
            ->with(['store', 'staff', 'schoolClass', 'items.item'])
            ->when($filters['store_id'], fn ($q) => $q->where('store_id', $filters['store_id']))
            ->when($filters['from_date'], fn ($q) => $q->whereDate('issue_date', '>=', $filters['from_date']))
            ->when($filters['to_date'], fn ($q) => $q->whereDate('issue_date', '<=', $filters['to_date']))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        $rows = $issues->map(function (InventoryIssue $issue): array {
            $totalQty = round((float) $issue->items->sum('quantity'), 2);
            $pendingReturn = round((float) $issue->items->sum(fn ($li): float => $li->pendingReturnQty()), 2);
            $totalValue = round((float) $issue->items->sum('total_cost'), 2);

            $itemsSummary = $issue->items
                ->map(fn ($li): string => ($li->item?->localized('name') ?? 'Item').' ('.(float) $li->quantity.')')
                ->implode(', ');

            return [
                'issue_number' => $issue->issue_number,
                'issue_date' => $issue->issue_date?->format('Y-m-d') ?? '',
                'issue_date_formatted' => $issue->issue_date?->format('d M Y') ?? '—',
                'store_name' => $issue->store?->localized('name') ?? '—',
                'recipient' => $issue->recipientDisplayName(),
                'issue_type' => $issue->issue_type,
                'issue_type_label' => __('inventory.issue_types.'.$issue->issue_type),
                'items_summary' => $itemsSummary ?: '—',
                'total_qty' => $totalQty,
                'pending_return_qty' => $pendingReturn,
                'total_value' => $totalValue,
                'total_value_formatted' => Helpers::formatCurrency($totalValue, 2),
                'expected_return_date' => $issue->expected_return_date?->format('d M Y') ?? '—',
                'is_overdue' => $issue->isOverdue(),
                'status' => $issue->status,
                'status_label' => $issue->isOverdue()
                    ? __('inventory.issue_statuses.overdue')
                    : (InventoryIssue::statusLabels()[$issue->status] ?? $issue->status),
                'badge_color' => $issue->statusBadgeColor(),
            ];
        })->values();

        return [
            'rows' => $rows,
            'summary' => [
                'total_issues' => $rows->count(),
                'returnable_pending' => $rows->where('pending_return_qty', '>', 0)->count(),
                'total_value' => round((float) $rows->sum('total_value'), 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildProcurementReport(array $filters): array
    {
        $grns = InventoryGoodsReceipt::query()
            ->with(['vendor', 'store', 'purchaseOrder', 'items'])
            ->when($filters['store_id'], fn ($q) => $q->where('store_id', $filters['store_id']))
            ->when($filters['vendor_id'], fn ($q) => $q->where('vendor_id', $filters['vendor_id']))
            ->when($filters['from_date'], fn ($q) => $q->whereDate('received_date', '>=', $filters['from_date']))
            ->when($filters['to_date'], fn ($q) => $q->whereDate('received_date', '<=', $filters['to_date']))
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get();

        $typeLabels = InventoryGoodsReceipt::receiptTypeLabels();

        $rows = $grns->map(fn (InventoryGoodsReceipt $grn): array => [
            'grn_number' => $grn->grn_number,
            'received_date' => $grn->received_date?->format('Y-m-d') ?? '',
            'received_date_formatted' => $grn->received_date?->format('d M Y') ?? '—',
            'receipt_type' => $grn->receipt_type,
            'receipt_type_label' => $typeLabels[$grn->receipt_type] ?? $grn->receipt_type,
            'po_number' => $grn->purchaseOrder?->po_number ?? '—',
            'vendor_name' => $grn->vendor?->name ?? '—',
            'store_name' => $grn->store?->localized('name') ?? '—',
            'invoice_number' => $grn->invoice_number ?: '—',
            'items_count' => $grn->items->count(),
            'subtotal' => round((float) $grn->subtotal, 2),
            'tax_amount' => round((float) $grn->tax_amount, 2),
            'total_amount' => round((float) $grn->total_amount, 2),
            'total_amount_formatted' => Helpers::formatCurrency($grn->total_amount, 2),
        ])->values();

        return [
            'rows' => $rows,
            'summary' => [
                'total_grns' => $rows->count(),
                'total_tax' => round((float) $rows->sum('tax_amount'), 2),
                'total_spend' => round((float) $rows->sum('total_amount'), 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildAssetsReport(array $filters): array
    {
        $assets = InventoryAsset::query()
            ->with(['item.category', 'store', 'assignedStaff'])
            ->when($filters['store_id'], fn ($q) => $q->where('store_id', $filters['store_id']))
            ->when($filters['category_id'], fn ($q) => $q->whereHas('item', fn ($iq) => $iq->where('category_id', $filters['category_id'])))
            ->orderByDesc('id')
            ->get();

        $conditionLabels = InventoryAsset::conditionLabels();
        $statusLabels = InventoryAsset::statusLabels();

        $rows = $assets->map(function (InventoryAsset $asset) use ($conditionLabels, $statusLabels): array {
            $custodian = $asset->assignedStaff
                ? $asset->assignedStaff->full_name
                : ($asset->assigned_location ?: '—');

            return [
                'asset_tag' => $asset->asset_tag,
                'item_name' => $asset->item?->localized('name') ?? '—',
                'category_name' => $asset->item?->category?->localized('name') ?? '—',
                'store_name' => $asset->store?->localized('name') ?? '—',
                'serial_number' => $asset->serial_number ?: '—',
                'purchase_date' => $asset->purchase_date?->format('d M Y') ?? '—',
                'purchase_cost' => round((float) $asset->purchase_cost, 2),
                'purchase_cost_formatted' => Helpers::formatCurrency($asset->purchase_cost, 2),
                'warranty_expiry' => $asset->warranty_expiry?->format('d M Y') ?? '—',
                'warranty_expiring' => $asset->isWarrantyExpiringSoon(),
                'warranty_expired' => $asset->isWarrantyExpired(),
                'custodian' => $custodian,
                'condition_label' => $conditionLabels[$asset->condition] ?? $asset->condition,
                'status' => $asset->status,
                'status_label' => $statusLabels[$asset->status] ?? $asset->status,
                'badge_color' => $asset->statusBadgeColor(),
            ];
        })->values();

        return [
            'rows' => $rows,
            'summary' => [
                'total_assets' => $rows->count(),
                'assigned_count' => $rows->where('status', InventoryAsset::STATUS_ASSIGNED)->count(),
                'total_value' => round((float) $rows->sum('purchase_cost'), 2),
            ],
        ];
    }

    protected function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
