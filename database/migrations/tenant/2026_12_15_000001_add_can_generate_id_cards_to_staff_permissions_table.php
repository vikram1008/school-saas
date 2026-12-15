<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_permissions', 'can_generate_id_cards')) {
                $table->boolean('can_generate_id_cards')
                    ->default(false)
                    ->after('can_manage_transfer_certificates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table) {
            if (Schema::hasColumn('staff_permissions', 'can_generate_id_cards')) {
                $table->dropColumn('can_generate_id_cards');
            }
        });
    }
};
