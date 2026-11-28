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
            if (! Schema::hasColumn('staff_permissions', 'can_manage_students')) {
                $table->boolean('can_manage_students')->default(false)->after('can_view_students');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_manage_parents')) {
                $table->boolean('can_manage_parents')->default(false)->after('can_view_parents');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_promote_students')) {
                $table->boolean('can_promote_students')->default(false)->after('can_manage_students');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_manage_transfer_certificates')) {
                $table->boolean('can_manage_transfer_certificates')->default(false)->after('can_promote_students');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_manage_exams')) {
                $table->boolean('can_manage_exams')->default(false)->after('can_view_exams');
            }
            if (! Schema::hasColumn('staff_permissions', 'can_manage_fee_setup')) {
                $table->boolean('can_manage_fee_setup')->default(false)->after('can_view_fee_reports');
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
                'can_manage_students',
                'can_manage_parents',
                'can_promote_students',
                'can_manage_transfer_certificates',
                'can_manage_exams',
                'can_manage_fee_setup',
            ], static fn (string $column): bool => Schema::hasColumn('staff_permissions', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
