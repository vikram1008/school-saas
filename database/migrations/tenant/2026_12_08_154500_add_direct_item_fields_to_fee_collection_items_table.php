<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropForeign(['fee_demand_id']);
        });

        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->unsignedBigInteger('fee_demand_id')->nullable()->change();
            $table->foreign('fee_demand_id')
                ->references('id')
                ->on('fee_demands')
                ->nullOnDelete();

            $table->foreignId('fee_head_id')
                ->nullable()
                ->after('fee_demand_id')
                ->constrained('fee_heads')
                ->nullOnDelete();
            $table->string('item_name')->nullable()->after('fee_head_id');
            $table->string('item_name_hi')->nullable()->after('item_name');
            $table->string('period_label')->nullable()->after('item_name_hi');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->dropForeign(['fee_head_id']);
            $table->dropForeign(['fee_demand_id']);
            $table->dropColumn(['fee_head_id', 'item_name', 'item_name_hi', 'period_label']);
        });

        Schema::table('fee_collection_items', function (Blueprint $table) {
            $table->unsignedBigInteger('fee_demand_id')->nullable(false)->change();
            $table->foreign('fee_demand_id')
                ->references('id')
                ->on('fee_demands')
                ->cascadeOnDelete();
        });
    }
};
