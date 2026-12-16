<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('leave_types')) {
            return;
        }

        Schema::table('leave_types', function (Blueprint $table): void {
            if (! Schema::hasColumn('leave_types', 'is_paid')) {
                $table->boolean('is_paid')
                    ->default(true)
                    ->after('max_days_per_year');
            }
        });

        $hasLop = DB::table('leave_types')
            ->whereIn('name', ['Loss of Pay (LOP)', 'Unpaid Leave', 'Leave Without Pay'])
            ->exists();

        if (! $hasLop) {
            DB::table('leave_types')->insert([
                'name' => 'Loss of Pay (LOP)',
                'name_hi' => 'अवैतनिक अवकाश',
                'max_days_per_year' => 90,
                'is_paid' => false,
                'requires_document' => false,
                'applicable_to_students' => false,
                'applicable_to_staff' => true,
                'is_active' => true,
                'sort_order' => ((int) DB::table('leave_types')->max('sort_order')) + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('leave_types')) {
            return;
        }

        DB::table('leave_types')->where('name', 'Loss of Pay (LOP)')->delete();

        Schema::table('leave_types', function (Blueprint $table): void {
            if (Schema::hasColumn('leave_types', 'is_paid')) {
                $table->dropColumn('is_paid');
            }
        });
    }
};
