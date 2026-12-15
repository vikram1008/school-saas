<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreignId('plan_id')
                ->nullable()
                ->after('is_active')
                ->constrained('plans')
                ->nullOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('plan_id')
                ->nullable()
                ->after('tenant_id')
                ->constrained('plans')
                ->nullOnDelete();
            $table->string('plan_name_snapshot')->nullable()->after('plan_id');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn('plan_name_snapshot');
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
        });
    }
};
