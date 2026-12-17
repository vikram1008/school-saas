<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('name_hi', 120)->nullable();
            $table->string('code', 40)->unique();
            $table->string('item_type', 24)->default('consumable'); // consumable | fixed_asset
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['item_type', 'is_active']);
        });

        Schema::create('inventory_stores', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('name_hi', 120)->nullable();
            $table->string('code', 40)->unique();
            $table->string('location', 180)->nullable();
            $table->foreignId('in_charge_staff_id')
                ->nullable()
                ->constrained('staff_profiles')
                ->nullOnDelete();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'is_default']);
        });

        Schema::create('inventory_vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('code', 40)->unique();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->string('pan_number', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('payment_terms', 120)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'name']);
        });

        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('barcode', 80)->nullable();
            $table->string('name', 180);
            $table->string('name_hi', 180)->nullable();
            $table->foreignId('category_id')
                ->constrained('inventory_categories')
                ->restrictOnDelete();
            $table->foreignId('preferred_vendor_id')
                ->nullable()
                ->constrained('inventory_vendors')
                ->nullOnDelete();
            $table->string('item_type', 24)->default('consumable'); // consumable | fixed_asset
            $table->string('unit', 30)->default('pcs');
            $table->decimal('reorder_level', 12, 2)->default(0);
            $table->decimal('standard_cost', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->boolean('track_assets')->default(false);
            $table->string('rack_location', 80)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('barcode');
            $table->index(['category_id', 'item_type', 'is_active']);
        });

        Schema::create('inventory_stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->cascadeOnDelete();
            $table->foreignId('store_id')
                ->constrained('inventory_stores')
                ->cascadeOnDelete();
            $table->decimal('quantity_on_hand', 12, 2)->default(0);
            $table->decimal('issued_out_quantity', 12, 2)->default(0);
            $table->decimal('avg_unit_cost', 12, 2)->default(0);
            $table->timestamp('last_movement_at')->nullable();
            $table->timestamps();

            $table->unique(['item_id', 'store_id']);
            $table->index(['store_id', 'quantity_on_hand']);
        });

        Schema::create('inventory_purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('po_number', 50)->unique();
            $table->foreignId('vendor_id')
                ->constrained('inventory_vendors')
                ->restrictOnDelete();
            $table->foreignId('store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->string('status', 30)->default('draft'); // draft | ordered | partially_received | received | cancelled
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'order_date']);
            $table->index(['vendor_id', 'order_date']);
        });

        Schema::create('inventory_purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')
                ->constrained('inventory_purchase_orders')
                ->cascadeOnDelete();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->decimal('ordered_qty', 12, 2);
            $table->decimal('received_qty', 12, 2)->default(0);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();

            $table->index(['purchase_order_id', 'item_id']);
        });

        Schema::create('inventory_goods_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('grn_number', 50)->unique();
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->constrained('inventory_purchase_orders')
                ->nullOnDelete();
            $table->foreignId('vendor_id')
                ->nullable()
                ->constrained('inventory_vendors')
                ->nullOnDelete();
            $table->foreignId('store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->string('receipt_type', 30)->default('po_receipt'); // po_receipt | direct_purchase | opening_stock | donation
            $table->date('received_date');
            $table->string('invoice_number', 80)->nullable();
            $table->date('invoice_date')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['received_date', 'store_id']);
            $table->index('receipt_type');
        });

        Schema::create('inventory_goods_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goods_receipt_id')
                ->constrained('inventory_goods_receipts')
                ->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')
                ->nullable()
                ->constrained('inventory_purchase_order_items')
                ->nullOnDelete();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('inventory_issues', function (Blueprint $table): void {
            $table->id();
            $table->string('issue_number', 50)->unique();
            $table->foreignId('store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->date('issue_date');
            $table->string('issue_type', 24)->default('consumed'); // consumed | returnable
            $table->string('recipient_type', 24)->default('staff'); // staff | department | class | other
            $table->foreignId('staff_id')
                ->nullable()
                ->constrained('staff_profiles')
                ->nullOnDelete();
            $table->foreignId('class_id')
                ->nullable()
                ->constrained('classes')
                ->nullOnDelete();
            $table->string('recipient_name', 150)->nullable();
            $table->string('department_name', 120)->nullable();
            $table->date('expected_return_date')->nullable();
            $table->string('status', 30)->default('consumed'); // consumed | issued | partially_returned | returned
            $table->string('purpose', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['issue_date', 'status']);
            $table->index(['issue_type', 'expected_return_date']);
        });

        Schema::create('inventory_issue_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('issue_id')
                ->constrained('inventory_issues')
                ->cascadeOnDelete();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('returned_qty', 12, 2)->default(0);
            $table->decimal('damaged_qty', 12, 2)->default(0);
            $table->decimal('lost_qty', 12, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->date('last_returned_at')->nullable();
            $table->string('return_notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_stock_transfers', function (Blueprint $table): void {
            $table->id();
            $table->string('transfer_number', 50)->unique();
            $table->foreignId('from_store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->foreignId('to_store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->date('transfer_date');
            $table->string('status', 24)->default('completed');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('transfer_date');
        });

        Schema::create('inventory_stock_transfer_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_transfer_id')
                ->constrained('inventory_stock_transfers')
                ->cascadeOnDelete();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->string('movement_number', 50)->unique();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->foreignId('store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->string('movement_type', 30);
            $table->string('direction', 8); // in | out
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->decimal('balance_after', 12, 2)->default(0);
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_code', 60)->nullable();
            $table->date('movement_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['movement_date', 'movement_type']);
            $table->index(['item_id', 'store_id', 'movement_date']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('inventory_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('asset_tag', 60)->unique();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();
            $table->foreignId('store_id')
                ->constrained('inventory_stores')
                ->restrictOnDelete();
            $table->string('serial_number', 120)->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_cost', 12, 2)->default(0);
            $table->date('warranty_expiry')->nullable();
            $table->foreignId('assigned_staff_id')
                ->nullable()
                ->constrained('staff_profiles')
                ->nullOnDelete();
            $table->string('assigned_location', 180)->nullable();
            $table->string('condition', 24)->default('good'); // new | good | fair | under_repair | damaged | retired
            $table->string('status', 24)->default('available'); // available | assigned | maintenance | lost | retired
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['item_id', 'status']);
            $table->index(['status', 'warranty_expiry']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_assets');
        Schema::dropIfExists('inventory_stock_movements');
        Schema::dropIfExists('inventory_stock_transfer_items');
        Schema::dropIfExists('inventory_stock_transfers');
        Schema::dropIfExists('inventory_issue_items');
        Schema::dropIfExists('inventory_issues');
        Schema::dropIfExists('inventory_goods_receipt_items');
        Schema::dropIfExists('inventory_goods_receipts');
        Schema::dropIfExists('inventory_purchase_order_items');
        Schema::dropIfExists('inventory_purchase_orders');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_vendors');
        Schema::dropIfExists('inventory_stores');
        Schema::dropIfExists('inventory_categories');
    }
};
