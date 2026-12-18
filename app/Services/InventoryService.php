<?php

namespace App\Services;

use App\Models\InventoryAsset;
use App\Models\InventoryCategory;
use App\Models\InventoryGoodsReceipt;
use App\Models\InventoryGoodsReceiptItem;
use App\Models\InventoryIssue;
use App\Models\InventoryIssueItem;
use App\Models\InventoryItem;
use App\Models\InventoryPurchaseOrder;
use App\Models\InventoryPurchaseOrderItem;
use App\Models\InventoryStock;
use App\Models\InventoryStockMovement;
use App\Models\InventoryStockTransfer;
use App\Models\InventoryStockTransferItem;
use App\Models\InventoryStore;
use App\Models\InventoryVendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Seed sensible starter stores and categories for a new school inventory setup.
     *
     * @return array{stores_created: int, categories_created: int}
     */
    public function seedStarterCatalog(): array
    {
        $storesCreated = 0;
        $categoriesCreated = 0;

        DB::connection('tenant')->transaction(function () use (&$storesCreated, &$categoriesCreated): void {
            $defaultStores = [
                [
                    'code' => 'STR-MAIN',
                    'name' => 'Central Store',
                    'name_hi' => 'केंद्रीय भंडार (सेंट्रल स्टोर)',
                    'location' => 'Admin Block — Ground Floor',
                    'is_default' => true,
                    'is_active' => true,
                ],
                [
                    'code' => 'STR-SCI',
                    'name' => 'Science Lab Store',
                    'name_hi' => 'विज्ञान प्रयोगशाला स्टोर',
                    'location' => 'Science Wing',
                    'is_default' => false,
                    'is_active' => true,
                ],
                [
                    'code' => 'STR-IT',
                    'name' => 'IT & Smart Class Store',
                    'name_hi' => 'आईटी एवं कंप्यूटर स्टोर',
                    'location' => 'Computer Lab Block',
                    'is_default' => false,
                    'is_active' => true,
                ],
                [
                    'code' => 'STR-SPT',
                    'name' => 'Sports & Activity Room',
                    'name_hi' => 'खेलकूद सामग्री कक्ष',
                    'location' => 'Sports Complex',
                    'is_default' => false,
                    'is_active' => true,
                ],
            ];

            $hasAnyDefault = InventoryStore::where('is_default', true)->exists();
            foreach ($defaultStores as $storeData) {
                $existing = InventoryStore::withTrashed()->where('code', $storeData['code'])->first();
                if (! $existing) {
                    if ($hasAnyDefault) {
                        $storeData['is_default'] = false;
                    }
                    InventoryStore::create($storeData);
                    if ($storeData['is_default']) {
                        $hasAnyDefault = true;
                    }
                    $storesCreated++;
                }
            }

            $defaultCategories = [
                ['code' => 'CAT-STAT', 'name' => 'Stationery & Office Supplies', 'name_hi' => 'स्टेशनरी एवं कार्यालय सामग्री', 'item_type' => InventoryCategory::TYPE_CONSUMABLE],
                ['code' => 'CAT-LABC', 'name' => 'Lab Chemicals & Consumables', 'name_hi' => 'प्रयोगशाला रसायन एवं सामग्री', 'item_type' => InventoryCategory::TYPE_CONSUMABLE],
                ['code' => 'CAT-CLN', 'name' => 'Housekeeping & Sanitation', 'name_hi' => 'सफाई एवं स्वच्छता सामग्री', 'item_type' => InventoryCategory::TYPE_CONSUMABLE],
                ['code' => 'CAT-MED', 'name' => 'Medical & First Aid', 'name_hi' => 'चिकित्सा एवं प्राथमिक उपचार', 'item_type' => InventoryCategory::TYPE_CONSUMABLE],
                ['code' => 'CAT-IT', 'name' => 'IT & AV Equipment', 'name_hi' => 'आईटी एवं कंप्यूटर उपकरण', 'item_type' => InventoryCategory::TYPE_FIXED_ASSET],
                ['code' => 'CAT-FURN', 'name' => 'Furniture & Fixtures', 'name_hi' => 'फर्नीचर एवं फिक्स्चर', 'item_type' => InventoryCategory::TYPE_FIXED_ASSET],
                ['code' => 'CAT-SPT', 'name' => 'Sports & Gym Gear', 'name_hi' => 'खेलकूद उपकरण', 'item_type' => InventoryCategory::TYPE_FIXED_ASSET],
                ['code' => 'CAT-LABA', 'name' => 'Lab Apparatus & Instruments', 'name_hi' => 'प्रयोगशाला यंत्र एवं उपकरण', 'item_type' => InventoryCategory::TYPE_FIXED_ASSET],
            ];

            foreach ($defaultCategories as $catData) {
                $existing = InventoryCategory::withTrashed()->where('code', $catData['code'])->first();
                if (! $existing) {
                    InventoryCategory::create($catData + ['is_active' => true]);
                    $categoriesCreated++;
                }
            }
        });

        return [
            'stores_created' => $storesCreated,
            'categories_created' => $categoriesCreated,
        ];
    }

    /**
     * Generate a unique sequential reference code with a prefix (e.g., PO-2026-0001).
     */
    public function nextCode(string $table, string $column, string $prefix, int $padLength = 4): string
    {
        $existingCodes = DB::connection('tenant')
            ->table($table)
            ->where($column, 'like', $prefix.'%')
            ->pluck($column);

        $maxNumber = 0;
        $prefixLen = strlen($prefix);

        foreach ($existingCodes as $code) {
            $suffix = substr((string) $code, $prefixLen);
            if (ctype_digit($suffix)) {
                $maxNumber = max($maxNumber, (int) $suffix);
            }
        }

        return $prefix.str_pad((string) ($maxNumber + 1), $padLength, '0', STR_PAD_LEFT);
    }

    public function nextItemSku(): string
    {
        return $this->nextCode('inventory_items', 'sku', 'SKU-', 4);
    }

    public function nextVendorCode(): string
    {
        return $this->nextCode('inventory_vendors', 'code', 'VND-', 4);
    }

    public function nextPoNumber(): string
    {
        return $this->nextCode('inventory_purchase_orders', 'po_number', 'PO-'.now()->format('Y').'-', 4);
    }

    public function nextGrnNumber(): string
    {
        return $this->nextCode('inventory_goods_receipts', 'grn_number', 'GRN-'.now()->format('Y').'-', 4);
    }

    public function nextIssueNumber(): string
    {
        return $this->nextCode('inventory_issues', 'issue_number', 'ISS-'.now()->format('Y').'-', 4);
    }

    public function nextTransferNumber(): string
    {
        return $this->nextCode('inventory_stock_transfers', 'transfer_number', 'TRF-'.now()->format('Y').'-', 4);
    }

    public function nextAssetTag(): string
    {
        return $this->nextCode('inventory_assets', 'asset_tag', 'AST-'.now()->format('Y').'-', 4);
    }

    /**
     * Create a Purchase Order with itemized pricing and tax calculations.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPurchaseOrder(array $data, int $userId): InventoryPurchaseOrder
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId): InventoryPurchaseOrder {
            $vendor = InventoryVendor::findOrFail((int) $data['vendor_id']);
            $store = InventoryStore::findOrFail((int) $data['store_id']);

            $status = ($data['status'] ?? InventoryPurchaseOrder::STATUS_DRAFT) === InventoryPurchaseOrder::STATUS_ORDERED
                ? InventoryPurchaseOrder::STATUS_ORDERED
                : InventoryPurchaseOrder::STATUS_DRAFT;

            $discountAmount = round(max(0, (float) ($data['discount_amount'] ?? 0)), 2);
            $subtotal = 0.0;
            $taxAmount = 0.0;
            $preparedLines = [];

            foreach ($data['items'] as $line) {
                $qty = round((float) $line['ordered_qty'], 2);
                $price = round((float) $line['unit_price'], 2);
                $taxRate = round(max(0, (float) ($line['tax_rate'] ?? 0)), 2);

                $lineBase = round($qty * $price, 2);
                $lineTax = round($lineBase * ($taxRate / 100), 2);
                $lineTotal = round($lineBase + $lineTax, 2);

                $subtotal += $lineBase;
                $taxAmount += $lineTax;

                $preparedLines[] = [
                    'item_id' => (int) $line['item_id'],
                    'ordered_qty' => $qty,
                    'received_qty' => 0,
                    'unit_price' => $price,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            $grandTotal = max(0.0, round($subtotal + $taxAmount - $discountAmount, 2));

            $po = InventoryPurchaseOrder::create([
                'po_number' => filled($data['po_number'] ?? null)
                    ? strtoupper(trim((string) $data['po_number']))
                    : $this->nextPoNumber(),
                'vendor_id' => $vendor->id,
                'store_id' => $store->id,
                'order_date' => $data['order_date'],
                'expected_date' => ($data['expected_date'] ?? null) ?: null,
                'status' => $status,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($taxAmount, 2),
                'discount_amount' => $discountAmount,
                'total_amount' => $grandTotal,
                'reference' => ($data['reference'] ?? null) ?: null,
                'notes' => ($data['notes'] ?? null) ?: null,
                'created_by' => $userId,
                'approved_by' => $status === InventoryPurchaseOrder::STATUS_ORDERED ? $userId : null,
                'approved_at' => $status === InventoryPurchaseOrder::STATUS_ORDERED ? now() : null,
            ]);

            foreach ($preparedLines as $linePayload) {
                $po->items()->create($linePayload);
            }

            ActivityLogger::log(
                action: 'inventory_po_created',
                description: "Created purchase order {$po->po_number} for {$vendor->name}",
                subject: $po,
                properties: ['total_amount' => $grandTotal, 'status' => $status]
            );

            return $po->fresh(['vendor', 'store', 'items.item']);
        });
    }

    public function approvePurchaseOrder(InventoryPurchaseOrder $po, int $userId): InventoryPurchaseOrder
    {
        if (! $po->canApprove()) {
            throw ValidationException::withMessages([
                'po' => __('inventory.messages.po_cannot_approve'),
            ]);
        }

        $po->update([
            'status' => InventoryPurchaseOrder::STATUS_ORDERED,
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);

        ActivityLogger::log(
            action: 'inventory_po_approved',
            description: "Approved purchase order {$po->po_number}",
            subject: $po
        );

        return $po->fresh();
    }

    public function cancelPurchaseOrder(InventoryPurchaseOrder $po): InventoryPurchaseOrder
    {
        if (! $po->canCancel()) {
            throw ValidationException::withMessages([
                'po' => __('inventory.messages.po_cannot_cancel'),
            ]);
        }

        $po->update(['status' => InventoryPurchaseOrder::STATUS_CANCELLED]);

        ActivityLogger::log(
            action: 'inventory_po_cancelled',
            description: "Cancelled purchase order {$po->po_number}",
            subject: $po
        );

        return $po->fresh();
    }

    /**
     * Record a Goods Receipt Note (GRN) from a PO or a Direct Stock-In entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function createGoodsReceipt(array $data, int $userId): InventoryGoodsReceipt
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId): InventoryGoodsReceipt {
            $po = null;
            if (! empty($data['purchase_order_id'])) {
                $po = InventoryPurchaseOrder::with('items')
                    ->lockForUpdate()
                    ->findOrFail((int) $data['purchase_order_id']);

                if (! $po->canReceive()) {
                    throw ValidationException::withMessages([
                        'purchase_order_id' => __('inventory.messages.po_not_receivable'),
                    ]);
                }
            }

            $storeId = $po ? $po->store_id : (int) $data['store_id'];
            $vendorId = $po ? $po->vendor_id : (! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null);
            $receiptType = $po
                ? InventoryGoodsReceipt::TYPE_PO_RECEIPT
                : (string) ($data['receipt_type'] ?? InventoryGoodsReceipt::TYPE_DIRECT_PURCHASE);

            $receivedDate = Carbon::parse((string) $data['received_date'])->toDateString();

            $subtotal = 0.0;
            $taxAmount = 0.0;
            $preparedLines = [];

            foreach ($data['items'] as $idx => $line) {
                $qty = round((float) $line['quantity'], 2);
                if ($qty <= 0) {
                    continue;
                }

                $unitCost = round(max(0, (float) $line['unit_cost']), 2);
                $taxRate = round(max(0, (float) ($line['tax_rate'] ?? 0)), 2);
                $poItem = null;

                if ($po !== null && ! empty($line['purchase_order_item_id'])) {
                    /** @var InventoryPurchaseOrderItem|null $poItem */
                    $poItem = $po->items->firstWhere('id', (int) $line['purchase_order_item_id']);
                    if (! $poItem) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.purchase_order_item_id" => __('inventory.messages.invalid_po_item'),
                        ]);
                    }
                    if ($qty > $poItem->pendingQty() + 0.0001) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.quantity" => __('inventory.messages.grn_exceeds_po_qty', [
                                'pending' => $poItem->pendingQty(),
                            ]),
                        ]);
                    }
                }

                $itemId = $poItem ? $poItem->item_id : (int) $line['item_id'];
                $lineBase = round($qty * $unitCost, 2);
                $lineTax = round($lineBase * ($taxRate / 100), 2);
                $lineTotal = round($lineBase + $lineTax, 2);

                $subtotal += $lineBase;
                $taxAmount += $lineTax;

                $preparedLines[] = [
                    'po_item' => $poItem,
                    'item_id' => $itemId,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            if ($preparedLines === []) {
                throw ValidationException::withMessages([
                    'items' => __('inventory.messages.at_least_one_item_required'),
                ]);
            }

            $grn = InventoryGoodsReceipt::create([
                'grn_number' => filled($data['grn_number'] ?? null)
                    ? strtoupper(trim((string) $data['grn_number']))
                    : $this->nextGrnNumber(),
                'purchase_order_id' => $po?->id,
                'vendor_id' => $vendorId,
                'store_id' => $storeId,
                'receipt_type' => $receiptType,
                'received_date' => $receivedDate,
                'invoice_number' => $data['invoice_number'] ?? null,
                'invoice_date' => ! empty($data['invoice_date']) ? $data['invoice_date'] : null,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($taxAmount, 2),
                'total_amount' => round($subtotal + $taxAmount, 2),
                'notes' => $data['notes'] ?? null,
                'received_by' => $userId,
            ]);

            $movementType = match ($receiptType) {
                InventoryGoodsReceipt::TYPE_PO_RECEIPT => InventoryStockMovement::TYPE_PURCHASE_GRN,
                InventoryGoodsReceipt::TYPE_OPENING_STOCK => InventoryStockMovement::TYPE_OPENING_STOCK,
                default => InventoryStockMovement::TYPE_DIRECT_IN,
            };

            foreach ($preparedLines as $line) {
                /** @var InventoryPurchaseOrderItem|null $poItem */
                $poItem = $line['po_item'];

                InventoryGoodsReceiptItem::create([
                    'goods_receipt_id' => $grn->id,
                    'purchase_order_item_id' => $poItem?->id,
                    'item_id' => $line['item_id'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'tax_rate' => $line['tax_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'line_total' => $line['line_total'],
                ]);

                if ($poItem !== null) {
                    $poItem->increment('received_qty', $line['quantity']);
                }

                // Effective inward unit cost includes tax if applied so valuation reflects landed cost
                $effectiveUnitCost = $line['quantity'] > 0
                    ? round($line['line_total'] / $line['quantity'], 2)
                    : $line['unit_cost'];

                $this->applyStockMovement(
                    itemId: $line['item_id'],
                    storeId: $storeId,
                    movementType: $movementType,
                    direction: InventoryStockMovement::DIRECTION_IN,
                    quantity: $line['quantity'],
                    unitCost: $effectiveUnitCost,
                    movementDate: $receivedDate,
                    referenceType: InventoryGoodsReceipt::class,
                    referenceId: $grn->id,
                    referenceCode: $grn->grn_number,
                    notes: $data['notes'] ?? null,
                    userId: $userId
                );

                if ($line['unit_cost'] > 0) {
                    InventoryItem::whereKey($line['item_id'])->update([
                        'standard_cost' => $line['unit_cost'],
                    ]);
                }
            }

            if ($po !== null) {
                $po->refresh()->load('items');
                $allReceived = $po->items->every(
                    static fn (InventoryPurchaseOrderItem $item): bool => (float) $item->received_qty >= (float) $item->ordered_qty - 0.0001
                );

                $po->update([
                    'status' => $allReceived
                        ? InventoryPurchaseOrder::STATUS_RECEIVED
                        : InventoryPurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                ]);
            }

            ActivityLogger::log(
                action: 'inventory_grn_created',
                description: "Recorded goods receipt {$grn->grn_number}",
                subject: $grn,
                properties: ['total_amount' => $grn->total_amount, 'receipt_type' => $receiptType]
            );

            return $grn->fresh(['purchaseOrder', 'vendor', 'store', 'items.item']);
        });
    }

    /**
     * Issue items from a store to a staff member, department, or classroom.
     *
     * @param  array<string, mixed>  $data
     */
    public function createIssue(array $data, int $userId): InventoryIssue
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId): InventoryIssue {
            $store = InventoryStore::findOrFail((int) $data['store_id']);
            $issueType = (string) $data['issue_type'];
            $isReturnable = $issueType === InventoryIssue::TYPE_RETURNABLE;
            $issueDate = Carbon::parse((string) $data['issue_date'])->toDateString();

            $issue = InventoryIssue::create([
                'issue_number' => $this->nextIssueNumber(),
                'store_id' => $store->id,
                'issue_date' => $issueDate,
                'issue_type' => $issueType,
                'recipient_type' => (string) $data['recipient_type'],
                'staff_id' => ! empty($data['staff_id']) ? (int) $data['staff_id'] : null,
                'class_id' => ! empty($data['class_id']) ? (int) $data['class_id'] : null,
                'recipient_name' => $data['recipient_name'] ?? null,
                'department_name' => $data['department_name'] ?? null,
                'expected_return_date' => $isReturnable && ! empty($data['expected_return_date'])
                    ? $data['expected_return_date']
                    : null,
                'status' => $isReturnable ? InventoryIssue::STATUS_ISSUED : InventoryIssue::STATUS_CONSUMED,
                'purpose' => $data['purpose'] ?? null,
                'notes' => $data['notes'] ?? null,
                'issued_by' => $userId,
            ]);

            foreach ($data['items'] as $line) {
                $itemId = (int) $line['item_id'];
                $qty = round((float) $line['quantity'], 2);
                if ($qty <= 0) {
                    continue;
                }

                $movement = $this->applyStockMovement(
                    itemId: $itemId,
                    storeId: $store->id,
                    movementType: InventoryStockMovement::TYPE_ISSUE_OUT,
                    direction: InventoryStockMovement::DIRECTION_OUT,
                    quantity: $qty,
                    unitCost: null, // uses current store weighted average cost
                    movementDate: $issueDate,
                    referenceType: InventoryIssue::class,
                    referenceId: $issue->id,
                    referenceCode: $issue->issue_number,
                    notes: $data['purpose'] ?? $data['notes'] ?? null,
                    userId: $userId,
                    issuedOutDelta: $isReturnable ? $qty : 0.0
                );

                InventoryIssueItem::create([
                    'issue_id' => $issue->id,
                    'item_id' => $itemId,
                    'quantity' => $qty,
                    'returned_qty' => 0,
                    'damaged_qty' => 0,
                    'lost_qty' => 0,
                    'unit_cost' => $movement->unit_cost,
                    'total_cost' => $movement->total_cost,
                ]);
            }

            ActivityLogger::log(
                action: 'inventory_issue_created',
                description: "Issued stock ({$issue->issue_number}) from {$store->name}",
                subject: $issue,
                properties: ['issue_type' => $issueType, 'recipient_type' => $issue->recipient_type]
            );

            return $issue->fresh(['store', 'staff', 'schoolClass', 'items.item']);
        });
    }

    /**
     * Record returned, damaged, or lost quantities on a returnable stock issue.
     *
     * @param  array<int|string, array<string, mixed>>  $returnLines  Keyed by InventoryIssueItem ID
     */
    public function recordIssueReturn(InventoryIssue $issue, array $returnLines, string $returnDate, int $userId): InventoryIssue
    {
        if (! $issue->isReturnable()) {
            throw ValidationException::withMessages([
                'issue' => __('inventory.messages.issue_not_returnable'),
            ]);
        }

        return DB::connection('tenant')->transaction(function () use ($issue, $returnLines, $returnDate, $userId): InventoryIssue {
            $issue->loadMissing('items');
            $resolvedDate = Carbon::parse($returnDate)->toDateString();
            $anyProcessed = false;

            foreach ($issue->items as $issueItem) {
                $payload = $returnLines[$issueItem->id] ?? null;
                if (! is_array($payload)) {
                    continue;
                }

                $returnedNow = round(max(0, (float) ($payload['returned_qty'] ?? 0)), 2);
                $damagedNow = round(max(0, (float) ($payload['damaged_qty'] ?? 0)), 2);
                $lostNow = round(max(0, (float) ($payload['lost_qty'] ?? 0)), 2);
                $totalNow = round($returnedNow + $damagedNow + $lostNow, 2);

                if ($totalNow <= 0) {
                    continue;
                }

                $pending = $issueItem->pendingReturnQty();
                if ($totalNow > $pending + 0.0001) {
                    throw ValidationException::withMessages([
                        "items.{$issueItem->id}" => __('inventory.messages.return_exceeds_pending', [
                            'pending' => $pending,
                        ]),
                    ]);
                }

                $anyProcessed = true;
                $unitCost = (float) $issueItem->unit_cost;

                if ($returnedNow > 0) {
                    $this->applyStockMovement(
                        itemId: $issueItem->item_id,
                        storeId: $issue->store_id,
                        movementType: InventoryStockMovement::TYPE_RETURN_IN,
                        direction: InventoryStockMovement::DIRECTION_IN,
                        quantity: $returnedNow,
                        unitCost: $unitCost,
                        movementDate: $resolvedDate,
                        referenceType: InventoryIssue::class,
                        referenceId: $issue->id,
                        referenceCode: $issue->issue_number,
                        notes: $payload['return_notes'] ?? 'Returned in good condition',
                        userId: $userId,
                        issuedOutDelta: -$returnedNow
                    );
                }

                if ($damagedNow > 0) {
                    $this->recordNonStockWriteoff(
                        itemId: $issueItem->item_id,
                        storeId: $issue->store_id,
                        movementType: InventoryStockMovement::TYPE_DAMAGED,
                        quantity: $damagedNow,
                        unitCost: $unitCost,
                        movementDate: $resolvedDate,
                        referenceType: InventoryIssue::class,
                        referenceId: $issue->id,
                        referenceCode: $issue->issue_number,
                        notes: $payload['return_notes'] ?? 'Returned damaged',
                        userId: $userId
                    );
                }

                if ($lostNow > 0) {
                    $this->recordNonStockWriteoff(
                        itemId: $issueItem->item_id,
                        storeId: $issue->store_id,
                        movementType: InventoryStockMovement::TYPE_LOST,
                        quantity: $lostNow,
                        unitCost: $unitCost,
                        movementDate: $resolvedDate,
                        referenceType: InventoryIssue::class,
                        referenceId: $issue->id,
                        referenceCode: $issue->issue_number,
                        notes: $payload['return_notes'] ?? 'Reported lost during return',
                        userId: $userId
                    );
                }

                $issueItem->update([
                    'returned_qty' => round((float) $issueItem->returned_qty + $returnedNow, 2),
                    'damaged_qty' => round((float) $issueItem->damaged_qty + $damagedNow, 2),
                    'lost_qty' => round((float) $issueItem->lost_qty + $lostNow, 2),
                    'last_returned_at' => $resolvedDate,
                    'return_notes' => $payload['return_notes'] ?? $issueItem->return_notes,
                ]);
            }

            if (! $anyProcessed) {
                throw ValidationException::withMessages([
                    'items' => __('inventory.messages.at_least_one_return_qty'),
                ]);
            }

            $issue->refresh()->load('items');
            $allSettled = $issue->items->every(
                static fn (InventoryIssueItem $item): bool => $item->pendingReturnQty() <= 0.0001
            );

            $issue->update([
                'status' => $allSettled ? InventoryIssue::STATUS_RETURNED : InventoryIssue::STATUS_PARTIALLY_RETURNED,
            ]);

            ActivityLogger::log(
                action: 'inventory_issue_returned',
                description: "Processed return for issue {$issue->issue_number}",
                subject: $issue
            );

            return $issue->fresh(['store', 'staff', 'schoolClass', 'items.item']);
        });
    }

    /**
     * Transfer stock between two stores cleanly inside a single transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTransfer(array $data, int $userId): InventoryStockTransfer
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId): InventoryStockTransfer {
            $fromStoreId = (int) $data['from_store_id'];
            $toStoreId = (int) $data['to_store_id'];

            if ($fromStoreId === $toStoreId) {
                throw ValidationException::withMessages([
                    'to_store_id' => __('inventory.messages.transfer_same_store'),
                ]);
            }

            $fromStore = InventoryStore::findOrFail($fromStoreId);
            $toStore = InventoryStore::findOrFail($toStoreId);
            $transferDate = Carbon::parse((string) $data['transfer_date'])->toDateString();

            $transfer = InventoryStockTransfer::create([
                'transfer_number' => $this->nextTransferNumber(),
                'from_store_id' => $fromStore->id,
                'to_store_id' => $toStore->id,
                'transfer_date' => $transferDate,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($data['items'] as $line) {
                $itemId = (int) $line['item_id'];
                $qty = round((float) $line['quantity'], 2);
                if ($qty <= 0) {
                    continue;
                }

                $outMovement = $this->applyStockMovement(
                    itemId: $itemId,
                    storeId: $fromStore->id,
                    movementType: InventoryStockMovement::TYPE_TRANSFER_OUT,
                    direction: InventoryStockMovement::DIRECTION_OUT,
                    quantity: $qty,
                    unitCost: null,
                    movementDate: $transferDate,
                    referenceType: InventoryStockTransfer::class,
                    referenceId: $transfer->id,
                    referenceCode: $transfer->transfer_number,
                    notes: "Transferred to {$toStore->name}",
                    userId: $userId
                );

                $this->applyStockMovement(
                    itemId: $itemId,
                    storeId: $toStore->id,
                    movementType: InventoryStockMovement::TYPE_TRANSFER_IN,
                    direction: InventoryStockMovement::DIRECTION_IN,
                    quantity: $qty,
                    unitCost: (float) $outMovement->unit_cost,
                    movementDate: $transferDate,
                    referenceType: InventoryStockTransfer::class,
                    referenceId: $transfer->id,
                    referenceCode: $transfer->transfer_number,
                    notes: "Received from {$fromStore->name}",
                    userId: $userId
                );

                InventoryStockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id' => $itemId,
                    'quantity' => $qty,
                    'unit_cost' => $outMovement->unit_cost,
                    'total_cost' => $outMovement->total_cost,
                ]);
            }

            ActivityLogger::log(
                action: 'inventory_stock_transferred',
                description: "Transferred stock ({$transfer->transfer_number}) from {$fromStore->name} to {$toStore->name}",
                subject: $transfer
            );

            return $transfer->fresh(['fromStore', 'toStore', 'items.item']);
        });
    }

    /**
     * Record a manual physical stock adjustment, opening balance, damage, or loss write-off.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordAdjustment(array $data, int $userId): InventoryStockMovement
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId): InventoryStockMovement {
            $item = InventoryItem::findOrFail((int) $data['item_id']);
            $store = InventoryStore::findOrFail((int) $data['store_id']);
            $movementType = (string) $data['movement_type'];
            $qty = round((float) $data['quantity'], 2);
            $movementDate = Carbon::parse((string) $data['movement_date'])->toDateString();

            $isInward = in_array($movementType, [
                InventoryStockMovement::TYPE_OPENING_STOCK,
                InventoryStockMovement::TYPE_ADJUSTMENT_IN,
            ], true);

            $unitCost = $isInward
                ? round(max(0, (float) ($data['unit_cost'] ?? $item->standard_cost)), 2)
                : null;

            $movement = $this->applyStockMovement(
                itemId: $item->id,
                storeId: $store->id,
                movementType: $movementType,
                direction: $isInward ? InventoryStockMovement::DIRECTION_IN : InventoryStockMovement::DIRECTION_OUT,
                quantity: $qty,
                unitCost: $unitCost,
                movementDate: $movementDate,
                referenceType: null,
                referenceId: null,
                referenceCode: 'ADJ-'.now()->format('Ymd'),
                notes: (string) $data['notes'],
                userId: $userId
            );

            ActivityLogger::log(
                action: 'inventory_stock_adjusted',
                description: "Adjusted {$item->name} ({$movementType} {$qty} {$item->unit}) in {$store->name}",
                subject: $movement,
                properties: ['movement_type' => $movementType, 'quantity' => $qty]
            );

            return $movement;
        });
    }

    /**
     * Create a serialized fixed asset record.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAsset(array $data): InventoryAsset
    {
        $asset = InventoryAsset::create([
            'asset_tag' => filled($data['asset_tag'] ?? null)
                ? strtoupper(trim((string) $data['asset_tag']))
                : $this->nextAssetTag(),
            'item_id' => (int) $data['item_id'],
            'store_id' => (int) $data['store_id'],
            'serial_number' => $data['serial_number'] ?? null,
            'purchase_date' => ! empty($data['purchase_date']) ? $data['purchase_date'] : null,
            'purchase_cost' => round(max(0, (float) ($data['purchase_cost'] ?? 0)), 2),
            'warranty_expiry' => ! empty($data['warranty_expiry']) ? $data['warranty_expiry'] : null,
            'assigned_staff_id' => ! empty($data['assigned_staff_id']) ? (int) $data['assigned_staff_id'] : null,
            'assigned_location' => $data['assigned_location'] ?? null,
            'condition' => (string) ($data['condition'] ?? InventoryAsset::CONDITION_GOOD),
            'status' => (string) ($data['status'] ?? InventoryAsset::STATUS_AVAILABLE),
            'notes' => $data['notes'] ?? null,
        ]);

        ActivityLogger::log(
            action: 'inventory_asset_created',
            description: "Registered fixed asset {$asset->asset_tag}",
            subject: $asset
        );

        return $asset;
    }

    /**
     * Update an existing serialized fixed asset record.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAsset(InventoryAsset $asset, array $data): InventoryAsset
    {
        $asset->update([
            'store_id' => (int) $data['store_id'],
            'serial_number' => $data['serial_number'] ?? null,
            'purchase_date' => ! empty($data['purchase_date']) ? $data['purchase_date'] : null,
            'purchase_cost' => round(max(0, (float) ($data['purchase_cost'] ?? 0)), 2),
            'warranty_expiry' => ! empty($data['warranty_expiry']) ? $data['warranty_expiry'] : null,
            'assigned_staff_id' => ! empty($data['assigned_staff_id']) ? (int) $data['assigned_staff_id'] : null,
            'assigned_location' => $data['assigned_location'] ?? null,
            'condition' => (string) $data['condition'],
            'status' => (string) $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        ActivityLogger::log(
            action: 'inventory_asset_updated',
            description: "Updated fixed asset {$asset->asset_tag} ({$asset->status})",
            subject: $asset
        );

        return $asset->fresh();
    }

    /**
     * Apply an atomic stock movement with pessimistic locking and weighted average cost tracking.
     */
    protected function applyStockMovement(
        int $itemId,
        int $storeId,
        string $movementType,
        string $direction,
        float $quantity,
        ?float $unitCost,
        string $movementDate,
        ?string $referenceType,
        ?int $referenceId,
        ?string $referenceCode,
        ?string $notes,
        int $userId,
        float $issuedOutDelta = 0.0
    ): InventoryStockMovement {
        $stock = InventoryStock::where('item_id', $itemId)
            ->where('store_id', $storeId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            $stock = InventoryStock::create([
                'item_id' => $itemId,
                'store_id' => $storeId,
                'quantity_on_hand' => 0,
                'issued_out_quantity' => 0,
                'avg_unit_cost' => 0,
            ]);
        }

        $currentQty = (float) $stock->quantity_on_hand;
        $currentAvg = (float) $stock->avg_unit_cost;

        if ($direction === InventoryStockMovement::DIRECTION_IN) {
            $resolvedUnitCost = $unitCost !== null ? round(max(0, $unitCost), 2) : $currentAvg;
            $newQty = round($currentQty + $quantity, 2);

            if ($currentQty <= 0) {
                $newAvg = $resolvedUnitCost;
            } else {
                $totalValue = ($currentQty * $currentAvg) + ($quantity * $resolvedUnitCost);
                $newAvg = $newQty > 0 ? round($totalValue / $newQty, 2) : $resolvedUnitCost;
            }
        } else {
            if ($currentQty + 0.0001 < $quantity) {
                $item = InventoryItem::find($itemId);
                throw ValidationException::withMessages([
                    'items' => __('inventory.messages.insufficient_stock', [
                        'item' => $item?->localized('name') ?? "#{$itemId}",
                        'available' => number_format($currentQty, 2),
                        'requested' => number_format($quantity, 2),
                    ]),
                ]);
            }

            $resolvedUnitCost = $unitCost !== null ? round($unitCost, 2) : $currentAvg;
            $newQty = max(0.0, round($currentQty - $quantity, 2));
            $newAvg = $currentAvg;
        }

        $newIssuedOut = max(0.0, round((float) $stock->issued_out_quantity + $issuedOutDelta, 2));

        $stock->update([
            'quantity_on_hand' => $newQty,
            'issued_out_quantity' => $newIssuedOut,
            'avg_unit_cost' => $newAvg,
            'last_movement_at' => now(),
        ]);

        return InventoryStockMovement::create([
            'movement_number' => $this->nextCode('inventory_stock_movements', 'movement_number', 'MOV-'.now()->format('Y').'-', 5),
            'item_id' => $itemId,
            'store_id' => $storeId,
            'movement_type' => $movementType,
            'direction' => $direction,
            'quantity' => $quantity,
            'unit_cost' => $resolvedUnitCost,
            'total_cost' => round($quantity * $resolvedUnitCost, 2),
            'balance_after' => $newQty,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reference_code' => $referenceCode,
            'movement_date' => $movementDate,
            'notes' => $notes,
            'created_by' => $userId,
        ]);
    }

    /**
     * Record a damaged/lost write-off for already-issued returnable stock (reduces issued_out_quantity without touching on-hand).
     */
    protected function recordNonStockWriteoff(
        int $itemId,
        int $storeId,
        string $movementType,
        float $quantity,
        float $unitCost,
        string $movementDate,
        string $referenceType,
        int $referenceId,
        string $referenceCode,
        string $notes,
        int $userId
    ): InventoryStockMovement {
        $stock = InventoryStock::where('item_id', $itemId)
            ->where('store_id', $storeId)
            ->lockForUpdate()
            ->first();

        $balance = $stock ? (float) $stock->quantity_on_hand : 0.0;
        if ($stock) {
            $stock->update([
                'issued_out_quantity' => max(0.0, round((float) $stock->issued_out_quantity - $quantity, 2)),
                'last_movement_at' => now(),
            ]);
        }

        return InventoryStockMovement::create([
            'movement_number' => $this->nextCode('inventory_stock_movements', 'movement_number', 'MOV-'.now()->format('Y').'-', 5),
            'item_id' => $itemId,
            'store_id' => $storeId,
            'movement_type' => $movementType,
            'direction' => InventoryStockMovement::DIRECTION_OUT,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => round($quantity * $unitCost, 2),
            'balance_after' => $balance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reference_code' => $referenceCode,
            'movement_date' => $movementDate,
            'notes' => $notes,
            'created_by' => $userId,
        ]);
    }
}
