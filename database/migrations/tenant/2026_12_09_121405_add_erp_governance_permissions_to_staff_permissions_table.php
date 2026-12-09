<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_permissions', 'can_view_all_classes')) {
                $table->boolean('can_view_all_classes')->default(false)->after('can_view_students');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_view_staff_attendance_reports')) {
                $table->boolean('can_view_staff_attendance_reports')->default(false)->after('can_view_attendance_reports');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_view_staff_sensitive_info')) {
                $table->boolean('can_view_staff_sensitive_info')->default(false)->after('can_view_staff');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_waive_fees')) {
                $table->boolean('can_waive_fees')->default(false)->after('can_collect_fees');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'can_view_all_classes',
                'can_view_staff_attendance_reports',
                'can_view_staff_sensitive_info',
                'can_waive_fees',
            ], static fn (string $column): bool => Schema::hasColumn('staff_permissions', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
