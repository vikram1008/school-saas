<?php

namespace App\Services;

use App\Models\InventoryAsset;
use App\Models\InventoryCategory;
use App\Models\InventoryGoodsReceipt;
use App\Models\InventoryIssue;
use App\Models\InventoryItem;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStore;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryAnalyticsService
{
    /**
     * Normalize analytics filters and populate dropdown lists.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function resolveFilters(array $input): array
    {
        $fromDate = $this->parseDate($input['from_date'] ?? null);
        $toDate = $this->parseDate($input['to_date'] ?? null);

        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $storeId = is_numeric($input['store_id'] ?? null) ? (int) $input['store_id'] : null;
        $categoryId = is_numeric($input['category_id'] ?? null) ? (int) $input['category_id'] : null;
        $itemType = in_array($input['item_type'] ?? '', [InventoryItem::TYPE_CONSUMABLE, InventoryItem::TYPE_FIXED_ASSET], true)
            ? (string) $input['item_type']
            : '';

        $stores = InventoryStore::active()->get();
        $categories = InventoryCategory::active()->get();

        if ($storeId && ! $stores->contains('id', $storeId)) {
            $storeId = null;
        }
        if ($categoryId && ! $categories->contains('id', $categoryId)) {
            $categoryId = null;
        }

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'store_id' => $storeId,
            'category_id' => $categoryId,
            'item_type' => $itemType,
            'stores' => $stores,
            'categories' => $categories,
            'store_label' => $storeId ? $stores->firstWhere('id', $storeId)?->localized('name') : __('inventory.filters.all_stores'),
            'category_label' => $categoryId ? $categories->firstWhere('id', $categoryId)?->localized('name') : __('inventory.filters.all_categories'),
        ];
    }

    /**
     * Build complete KPIs, ApexCharts payloads, and operational alert widgets.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDashboard(array $filters): array
    {
        $storeId = $filters['store_id'];
        $categoryId = $filters['category_id'];
        $itemType = $filters['item_type'];
        $fromDate = $filters['from_date'];
        $toDate = $filters['to_date'];

        // ── 1. Current Stock Snapshot & Item Health ──────────────────────
        $items = InventoryItem::query()
            ->with([
                'category',
                'preferredVendor',
                'stocks' => fn ($q) => $storeId ? $q->where('store_id', $storeId) : $q,
            ])
            ->where('is_active', true)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($itemType !== '', fn ($q) => $q->where('item_type', $itemType))
            ->get();

        $totalValuation = 0.0;
        $totalOnHandQty = 0.0;
        $lowStockItems = collect();
        $outOfStockCount = 0;
        $lowStockCount = 0;
        $healthyCount = 0;
        $itemValuations = [];

        foreach ($items as $item) {
            $qty = round((float) $item->stocks->sum('quantity_on_hand'), 2);
            $val = round((float) $item->stocks->sum(
                fn ($s): float => (float) $s->quantity_on_hand * (float) $s->avg_unit_cost
            ), 2);

            $totalOnHandQty += $qty;
            $totalValuation += $val;

            $itemValuations[] = [
                'id' => $item->id,
                'sku' => $item->sku,
                'name' => $item->localized('name'),
                'unit' => $item->unit,
                'qty' => $qty,
                'value' => $val,
            ];

            if ($qty <= 0) {
                $outOfStockCount++;
                $lowStockItems->push([
                    'id' => $item->id,
                    'sku' => $item->sku,
                    'name' => $item->localized('name'),
                    'category' => $item->category?->localized('name') ?? '—',
                    'unit' => $item->unit,
                    'qty' => $qty,
                    'reorder_level' => (float) $item->reorder_level,
                    'vendor' => $item->preferredVendor?->name ?? '—',
                    'status' => 'out_of_stock',
                ]);
            } elseif ((float) $item->reorder_level > 0 && $qty <= (float) $item->reorder_level) {
                $lowStockCount++;
                $lowStockItems->push([
                    'id' => $item->id,
                    'sku' => $item->sku,
                    'name' => $item->localized('name'),
                    'category' => $item->category?->localized('name') ?? '—',
                    'unit' => $item->unit,
                    'qty' => $qty,
                    'reorder_level' => (float) $item->reorder_level,
                    'vendor' => $item->preferredVendor?->name ?? '—',
                    'status' => 'low_stock',
                ]);
            } else {
                $healthyCount++;
            }
        }

        $lowStockItems = $lowStockItems->sortBy('qty')->take(8)->values();

        // ── 2. Period Movements (Inward vs Outward) ──────────────────────
        $movementBase = InventoryStockMovement::query()
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_stock_movements.item_id')
            ->when($storeId, fn ($q) => $q->where('inventory_stock_movements.store_id', $storeId))
            ->when($categoryId, fn ($q) => $q->where('inventory_items.category_id', $categoryId))
            ->when($itemType !== '', fn ($q) => $q->where('inventory_items.item_type', $itemType))
            ->when($fromDate, fn ($q) => $q->whereDate('inventory_stock_movements.movement_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('inventory_stock_movements.movement_date', '<=', $toDate));

        $movementStats = (clone $movementBase)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN inventory_stock_movements.direction = 'in' THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as inward_value,
                COUNT(CASE WHEN inventory_stock_movements.direction = 'in' THEN 1 END) as inward_count,
                COALESCE(SUM(CASE WHEN inventory_stock_movements.movement_type = 'issue_out' THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as issue_value,
                COUNT(CASE WHEN inventory_stock_movements.movement_type = 'issue_out' THEN 1 END) as issue_count,
                COALESCE(SUM(CASE WHEN inventory_stock_movements.movement_type IN ('damaged', 'lost') THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as writeoff_value
            ")
            ->first();

        // ── 3. Open Purchase Orders & Pending Returnables ────────────────
        $openPoStats = InventoryPurchaseOrder::query()
            ->whereIn('status', [
                InventoryPurchaseOrder::STATUS_DRAFT,
                InventoryPurchaseOrder::STATUS_ORDERED,
                InventoryPurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total_val')
            ->first();

        $pendingReturnablesQuery = InventoryIssue::query()
            ->with(['store', 'staff', 'schoolClass'])
            ->where('issue_type', InventoryIssue::TYPE_RETURNABLE)
            ->whereIn('status', [InventoryIssue::STATUS_ISSUED, InventoryIssue::STATUS_PARTIALLY_RETURNED])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId));

        $pendingReturnablesCount = (clone $pendingReturnablesQuery)->count();
        $overdueReturnablesCount = (clone $pendingReturnablesQuery)
            ->whereNotNull('expected_return_date')
            ->whereDate('expected_return_date', '<', today())
            ->count();

        $overdueReturnables = (clone $pendingReturnablesQuery)
            ->orderByRaw('CASE WHEN expected_return_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expected_return_date')
            ->take(6)
            ->get()
            ->map(fn (InventoryIssue $iss): array => [
                'id' => $iss->id,
                'issue_number' => $iss->issue_number,
                'recipient' => $iss->recipientDisplayName(),
                'store' => $iss->store?->localized('name') ?? '—',
                'expected_return_date' => $iss->expected_return_date?->format('d M Y') ?? '—',
                'is_overdue' => $iss->isOverdue(),
                'status' => $iss->status,
            ]);

        // ── 4. Fixed Assets Summary ──────────────────────────────────────
        $assetQuery = InventoryAsset::query()
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_assets.item_id')
            ->whereNull('inventory_assets.deleted_at')
            ->where('inventory_assets.status', '!=', InventoryAsset::STATUS_RETIRED)
            ->when($storeId, fn ($q) => $q->where('inventory_assets.store_id', $storeId))
            ->when($categoryId, fn ($q) => $q->where('inventory_items.category_id', $categoryId));

        $assetSummary = (clone $assetQuery)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(inventory_assets.purchase_cost), 0) as total_value')
            ->first();

        $warrantyExpiringCount = (clone $assetQuery)
            ->whereNotNull('inventory_assets.warranty_expiry')
            ->whereDate('inventory_assets.warranty_expiry', '>=', today())
            ->whereDate('inventory_assets.warranty_expiry', '<=', now()->addDays(30)->toDateString())
            ->count();

        // ── 5. Chart 1: Inward vs Outward Trend (Daily & Monthly) ────────
        $trendChart = $this->buildTrendChart($filters);

        // ── 6. Chart 2: Valuation by Category (Donut) ────────────────────
        $categoryChart = $this->buildCategoryValuationChart($items);

        // ── 7. Chart 3: Store-wise Stock Valuation & Qty (Bar) ───────────
        $storeChart = $this->buildStoreDistributionChart($filters);

        // ── 8. Chart 4: ABC Pareto & Top 10 Value Items ──────────────────
        $abcChart = $this->buildAbcAndTopItemsChart($itemValuations, $totalValuation);

        // ── 9. Chart 5: Top Vendor Procurement Spend (Horizontal Bar) ────
        $vendorChart = $this->buildVendorSpendChart($filters);

        // ── 10. Recent Movements Feed ────────────────────────────────────
        $recentMovements = (clone $movementBase)
            ->with(['item', 'store'])
            ->select('inventory_stock_movements.*')
            ->orderByDesc('inventory_stock_movements.movement_date')
            ->orderByDesc('inventory_stock_movements.id')
            ->take(8)
            ->get()
            ->map(fn (InventoryStockMovement $m): array => [
                'id' => $m->id,
                'movement_number' => $m->movement_number,
                'item' => $m->item?->localized('name') ?? '—',
                'store' => $m->store?->localized('name') ?? '—',
                'type_label' => InventoryStockMovement::typeLabels()[$m->movement_type] ?? $m->movement_type,
                'badge_color' => $m->badgeColor(),
                'direction' => $m->direction,
                'quantity' => (float) $m->quantity,
                'unit' => $m->item?->unit ?? '',
                'total_cost' => (float) $m->total_cost,
                'date' => $m->movement_date?->format('d M Y') ?? '—',
                'reference_code' => $m->reference_code ?? '—',
            ]);

        return [
            'filters' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'store_id' => $storeId,
                'category_id' => $categoryId,
                'item_type' => $itemType,
                'store_label' => $filters['store_label'],
                'category_label' => $filters['category_label'],
            ],
            'kpis' => [
                'total_valuation' => round($totalValuation, 2),
                'total_on_hand_qty' => round($totalOnHandQty, 2),
                'active_skus' => $items->count(),
                'healthy_count' => $healthyCount,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
                'alert_skus_count' => $lowStockCount + $outOfStockCount,
                'inward_value' => round((float) ($movementStats->inward_value ?? 0), 2),
                'inward_count' => (int) ($movementStats->inward_count ?? 0),
                'issue_value' => round((float) ($movementStats->issue_value ?? 0), 2),
                'issue_count' => (int) ($movementStats->issue_count ?? 0),
                'writeoff_value' => round((float) ($movementStats->writeoff_value ?? 0), 2),
                'open_po_count' => (int) ($openPoStats->cnt ?? 0),
                'open_po_value' => round((float) ($openPoStats->total_val ?? 0), 2),
                'pending_returnables_count' => $pendingReturnablesCount,
                'overdue_returnables_count' => $overdueReturnablesCount,
                'asset_total_count' => (int) ($assetSummary->total_count ?? 0),
                'asset_total_value' => round((float) ($assetSummary->total_value ?? 0), 2),
                'warranty_expiring_count' => $warrantyExpiringCount,
            ],
            'charts' => [
                'trend' => $trendChart,
                'category_valuation' => $categoryChart,
                'store_distribution' => $storeChart,
                'abc_top_items' => $abcChart,
                'vendor_spend' => $vendorChart,
                'stock_health' => [
                    'labels' => [
                        __('inventory.health.healthy'),
                        __('inventory.health.low_stock'),
                        __('inventory.health.out_of_stock'),
                    ],
                    'counts' => [$healthyCount, $lowStockCount, $outOfStockCount],
                ],
            ],
            'alerts' => [
                'low_stock_items' => $lowStockItems->all(),
                'overdue_returnables' => $overdueReturnables->all(),
                'recent_movements' => $recentMovements->all(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildTrendChart(array $filters): array
    {
        $end = $filters['to_date'] ? Carbon::parse($filters['to_date']) : today();
        $start = $filters['from_date'] ? Carbon::parse($filters['from_date']) : $end->copy()->subDays(29);

        // Cap daily series window to 60 days for clean chart readability
        $dailyStart = $start->copy();
        if ($dailyStart->diffInDays($end) > 60) {
            $dailyStart = $end->copy()->subDays(59);
        }

        $dailyRows = InventoryStockMovement::query()
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_stock_movements.item_id')
            ->whereDate('inventory_stock_movements.movement_date', '>=', $dailyStart->toDateString())
            ->whereDate('inventory_stock_movements.movement_date', '<=', $end->toDateString())
            ->when($filters['store_id'], fn ($q) => $q->where('inventory_stock_movements.store_id', $filters['store_id']))
            ->when($filters['category_id'], fn ($q) => $q->where('inventory_items.category_id', $filters['category_id']))
            ->when($filters['item_type'] !== '', fn ($q) => $q->where('inventory_items.item_type', $filters['item_type']))
            ->selectRaw("
                DATE(inventory_stock_movements.movement_date) as dt,
                COALESCE(SUM(CASE WHEN inventory_stock_movements.direction = 'in' THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as in_val,
                COALESCE(SUM(CASE WHEN inventory_stock_movements.direction = 'out' THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as out_val
            ")
            ->groupByRaw('DATE(inventory_stock_movements.movement_date)')
            ->get()
            ->keyBy('dt');

        $dailyLabels = [];
        $dailyIn = [];
        $dailyOut = [];

        foreach (CarbonPeriod::create($dailyStart, $end) as $day) {
            $key = $day->toDateString();
            $row = $dailyRows->get($key);
            $dailyLabels[] = $day->format('d M');
            $dailyIn[] = round((float) ($row->in_val ?? 0), 2);
            $dailyOut[] = round((float) ($row->out_val ?? 0), 2);
        }

        // Monthly series across last 6..12 months
        $monthEnd = $end->copy()->endOfMonth();
        $monthStart = $filters['from_date']
            ? Carbon::parse($filters['from_date'])->startOfMonth()
            : $monthEnd->copy()->subMonths(5)->startOfMonth();

        if ($monthStart->diffInMonths($monthEnd) > 12) {
            $monthStart = $monthEnd->copy()->subMonths(11)->startOfMonth();
        }

        $monthlyRaw = InventoryStockMovement::query()
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_stock_movements.item_id')
            ->whereDate('inventory_stock_movements.movement_date', '>=', $monthStart->toDateString())
            ->whereDate('inventory_stock_movements.movement_date', '<=', $monthEnd->toDateString())
            ->when($filters['store_id'], fn ($q) => $q->where('inventory_stock_movements.store_id', $filters['store_id']))
            ->when($filters['category_id'], fn ($q) => $q->where('inventory_items.category_id', $filters['category_id']))
            ->when($filters['item_type'] !== '', fn ($q) => $q->where('inventory_items.item_type', $filters['item_type']))
            ->selectRaw("
                DATE(inventory_stock_movements.movement_date) as dt,
                COALESCE(SUM(CASE WHEN inventory_stock_movements.direction = 'in' THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as in_val,
                COALESCE(SUM(CASE WHEN inventory_stock_movements.direction = 'out' THEN inventory_stock_movements.total_cost ELSE 0 END), 0) as out_val
            ")
            ->groupByRaw('DATE(inventory_stock_movements.movement_date)')
            ->get();

        $monthlyBuckets = [];
        foreach ($monthlyRaw as $r) {
            $ym = Carbon::parse($r->dt)->format('Y-m');
            if (! isset($monthlyBuckets[$ym])) {
                $monthlyBuckets[$ym] = ['in' => 0.0, 'out' => 0.0];
            }
            $monthlyBuckets[$ym]['in'] += (float) $r->in_val;
            $monthlyBuckets[$ym]['out'] += (float) $r->out_val;
        }

        $monthlyLabels = [];
        $monthlyIn = [];
        $monthlyOut = [];

        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $ym = $cursor->format('Y-m');
            $monthlyLabels[] = $cursor->format('M Y');
            $monthlyIn[] = round($monthlyBuckets[$ym]['in'] ?? 0.0, 2);
            $monthlyOut[] = round($monthlyBuckets[$ym]['out'] ?? 0.0, 2);
            $cursor->addMonth();
        }

        return [
            'daily' => [
                'period_label' => $dailyStart->format('d M Y').' – '.$end->format('d M Y'),
                'labels' => $dailyLabels,
                'inward' => $dailyIn,
                'outward' => $dailyOut,
            ],
            'monthly' => [
                'period_label' => $monthStart->format('M Y').' – '.$monthEnd->format('M Y'),
                'labels' => $monthlyLabels,
                'inward' => $monthlyIn,
                'outward' => $monthlyOut,
            ],
        ];
    }

    /**
     * @param  Collection<int, InventoryItem>  $items
     * @return array<string, mixed>
     */
    protected function buildCategoryValuationChart(Collection $items): array
    {
        $byCat = [];

        foreach ($items as $item) {
            $catName = $item->category?->localized('name') ?? __('inventory.labels.uncategorized');
            $val = (float) $item->stocks->sum(
                fn ($s): float => (float) $s->quantity_on_hand * (float) $s->avg_unit_cost
            );
            $qty = (float) $item->stocks->sum('quantity_on_hand');

            if (! isset($byCat[$catName])) {
                $byCat[$catName] = ['value' => 0.0, 'qty' => 0.0, 'skus' => 0];
            }
            $byCat[$catName]['value'] += $val;
            $byCat[$catName]['qty'] += $qty;
            $byCat[$catName]['skus']++;
        }

        uasort($byCat, static fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        $labels = [];
        $values = [];
        $skus = [];
        $total = 0.0;

        foreach ($byCat as $label => $entry) {
            if ($entry['value'] <= 0 && $entry['skus'] === 0) {
                continue;
            }
            $rounded = round($entry['value'], 2);
            $labels[] = $label;
            $values[] = $rounded;
            $skus[] = $entry['skus'];
            $total += $rounded;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'skus' => $skus,
            'total' => round($total, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildStoreDistributionChart(array $filters): array
    {
        $stores = InventoryStore::active()
            ->when($filters['store_id'], fn ($q) => $q->where('id', $filters['store_id']))
            ->get();

        $stockTotals = DB::connection('tenant')
            ->table('inventory_stocks')
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_stocks.item_id')
            ->whereNull('inventory_items.deleted_at')
            ->where('inventory_items.is_active', true)
            ->when($filters['category_id'], fn ($q) => $q->where('inventory_items.category_id', $filters['category_id']))
            ->when($filters['item_type'] !== '', fn ($q) => $q->where('inventory_items.item_type', $filters['item_type']))
            ->selectRaw('
                inventory_stocks.store_id,
                COALESCE(SUM(inventory_stocks.quantity_on_hand * inventory_stocks.avg_unit_cost), 0) as total_value,
                COALESCE(SUM(inventory_stocks.quantity_on_hand), 0) as total_qty
            ')
            ->groupBy('inventory_stocks.store_id')
            ->get()
            ->keyBy('store_id');

        $labels = [];
        $values = [];
        $quantities = [];

        foreach ($stores as $store) {
            $row = $stockTotals->get($store->id);
            $labels[] = $store->localized('name');
            $values[] = round((float) ($row->total_value ?? 0), 2);
            $quantities[] = round((float) ($row->total_qty ?? 0), 2);
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'quantities' => $quantities,
        ];
    }

    /**
     * Compute ABC Pareto classification and Top 10 highest-value items.
     *
     * @param  list<array<string, mixed>>  $itemValuations
     * @return array<string, mixed>
     */
    protected function buildAbcAndTopItemsChart(array $itemValuations, float $totalValuation): array
    {
        usort($itemValuations, static fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        $classes = [
            'A' => ['count' => 0, 'value' => 0.0],
            'B' => ['count' => 0, 'value' => 0.0],
            'C' => ['count' => 0, 'value' => 0.0],
        ];

        $running = 0.0;
        foreach ($itemValuations as $entry) {
            $val = (float) $entry['value'];
            if ($totalValuation <= 0 || $val <= 0) {
                $classes['C']['count']++;

                continue;
            }

            $pctBefore = ($running / $totalValuation) * 100;
            $running += $val;

            if ($pctBefore < 80.0) {
                $classes['A']['count']++;
                $classes['A']['value'] += $val;
            } elseif ($pctBefore < 95.0) {
                $classes['B']['count']++;
                $classes['B']['value'] += $val;
            } else {
                $classes['C']['count']++;
                $classes['C']['value'] += $val;
            }
        }

        $top = array_slice(array_filter($itemValuations, static fn (array $i): bool => $i['value'] > 0), 0, 8);

        return [
            'labels' => array_map(static fn (array $i): string => $i['name'], $top),
            'values' => array_map(static fn (array $i): float => round((float) $i['value'], 2), $top),
            'quantities' => array_map(static fn (array $i): float => round((float) $i['qty'], 2), $top),
            'abc_summary' => [
                'A' => ['count' => $classes['A']['count'], 'value' => round($classes['A']['value'], 2)],
                'B' => ['count' => $classes['B']['count'], 'value' => round($classes['B']['value'], 2)],
                'C' => ['count' => $classes['C']['count'], 'value' => round($classes['C']['value'], 2)],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildVendorSpendChart(array $filters): array
    {
        $rows = InventoryGoodsReceipt::query()
            ->join('inventory_vendors', 'inventory_vendors.id', '=', 'inventory_goods_receipts.vendor_id')
            ->whereNotNull('inventory_goods_receipts.vendor_id')
            ->when($filters['store_id'], fn ($q) => $q->where('inventory_goods_receipts.store_id', $filters['store_id']))
            ->when($filters['from_date'], fn ($q) => $q->whereDate('inventory_goods_receipts.received_date', '>=', $filters['from_date']))
            ->when($filters['to_date'], fn ($q) => $q->whereDate('inventory_goods_receipts.received_date', '<=', $filters['to_date']))
            ->selectRaw('inventory_vendors.name as vendor_name, COALESCE(SUM(inventory_goods_receipts.total_amount), 0) as spend, COUNT(*) as grn_count')
            ->groupBy('inventory_vendors.id', 'inventory_vendors.name')
            ->orderByDesc('spend')
            ->limit(7)
            ->get();

        return [
            'labels' => $rows->pluck('vendor_name')->all(),
            'values' => $rows->map(fn ($r): float => round((float) $r->spend, 2))->all(),
            'counts' => $rows->map(fn ($r): int => (int) $r->grn_count)->all(),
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
