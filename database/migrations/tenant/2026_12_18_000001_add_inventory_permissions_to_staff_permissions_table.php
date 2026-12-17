<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_permissions', 'can_view_inventory')) {
                $table->boolean('can_view_inventory')
                    ->default(false)
                    ->after('can_manage_library');
            }

            if (! Schema::hasColumn('staff_permissions', 'can_manage_inventory')) {
                $table->boolean('can_manage_inventory')
                    ->default(false)
                    ->after('can_view_inventory');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (Schema::hasColumn('staff_permissions', 'can_manage_inventory')) {
                $table->dropColumn('can_manage_inventory');
            }

            if (Schema::hasColumn('staff_permissions', 'can_view_inventory')) {
                $table->dropColumn('can_view_inventory');
            }
        });
    }
};
