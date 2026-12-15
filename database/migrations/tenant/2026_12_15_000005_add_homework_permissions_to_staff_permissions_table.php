<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_permissions', 'can_view_homework')) {
                $table->boolean('can_view_homework')
                    ->default(false)
                    ->after('can_view_timetable');
            }

            if (! Schema::hasColumn('staff_permissions', 'can_manage_homework')) {
                $table->boolean('can_manage_homework')
                    ->default(false)
                    ->after('can_view_homework');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (Schema::hasColumn('staff_permissions', 'can_manage_homework')) {
                $table->dropColumn('can_manage_homework');
            }

            if (Schema::hasColumn('staff_permissions', 'can_view_homework')) {
                $table->dropColumn('can_view_homework');
            }
        });
    }
};
