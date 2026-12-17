<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_permissions', 'can_manage_banners')) {
                $table->boolean('can_manage_banners')
                    ->default(false)
                    ->after('can_manage_calendar');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            if (Schema::hasColumn('staff_permissions', 'can_manage_banners')) {
                $table->dropColumn('can_manage_banners');
            }
        });
    }
};
