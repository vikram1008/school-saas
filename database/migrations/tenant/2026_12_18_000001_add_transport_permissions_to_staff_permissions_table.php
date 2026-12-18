<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_permissions', 'can_view_transport')) {
                $table->boolean('can_view_transport')
                    ->default(false)
                    ->after('can_manage_library');
            }

            if (! Schema::hasColumn('staff_permissions', 'can_manage_transport')) {
                $table->boolean('can_manage_transport')
                    ->default(false)
                    ->after('can_view_transport');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (Schema::hasColumn('staff_permissions', 'can_manage_transport')) {
                $table->dropColumn('can_manage_transport');
            }

            if (Schema::hasColumn('staff_permissions', 'can_view_transport')) {
                $table->dropColumn('can_view_transport');
            }
        });
    }
};
