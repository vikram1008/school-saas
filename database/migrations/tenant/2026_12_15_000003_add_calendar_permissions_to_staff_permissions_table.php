<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_permissions', 'can_view_calendar')) {
                $table->boolean('can_view_calendar')
                    ->default(true)
                    ->after('can_view_notices');
            }

            if (! Schema::hasColumn('staff_permissions', 'can_manage_calendar')) {
                $table->boolean('can_manage_calendar')
                    ->default(false)
                    ->after('can_view_calendar');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (Schema::hasColumn('staff_permissions', 'can_manage_calendar')) {
                $table->dropColumn('can_manage_calendar');
            }

            if (Schema::hasColumn('staff_permissions', 'can_view_calendar')) {
                $table->dropColumn('can_view_calendar');
            }
        });
    }
};
