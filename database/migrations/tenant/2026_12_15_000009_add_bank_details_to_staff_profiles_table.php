<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_profiles')) {
            return;
        }

        Schema::table('staff_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('staff_profiles', 'bank_name')) {
                $table->string('bank_name', 120)->nullable()->after('salary');
            }
            if (! Schema::hasColumn('staff_profiles', 'bank_account_number')) {
                $table->string('bank_account_number', 40)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('staff_profiles', 'ifsc_code')) {
                $table->string('ifsc_code', 20)->nullable()->after('bank_account_number');
            }
            if (! Schema::hasColumn('staff_profiles', 'uan_number')) {
                $table->string('uan_number', 30)->nullable()->after('ifsc_code');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('staff_profiles')) {
            return;
        }

        Schema::table('staff_profiles', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['bank_name', 'bank_account_number', 'ifsc_code', 'uan_number'],
                static fn (string $col): bool => Schema::hasColumn('staff_profiles', $col)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
