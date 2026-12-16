<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_permissions', 'can_view_payroll')) {
                $table->boolean('can_view_payroll')
                    ->default(false)
                    ->after('can_manage_fee_setup');
            }

            if (! Schema::hasColumn('staff_permissions', 'can_manage_payroll')) {
                $table->boolean('can_manage_payroll')
                    ->default(false)
                    ->after('can_view_payroll');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (Schema::hasColumn('staff_permissions', 'can_manage_payroll')) {
                $table->dropColumn('can_manage_payroll');
            }

            if (Schema::hasColumn('staff_permissions', 'can_view_payroll')) {
                $table->dropColumn('can_view_payroll');
            }
        });
    }
};
