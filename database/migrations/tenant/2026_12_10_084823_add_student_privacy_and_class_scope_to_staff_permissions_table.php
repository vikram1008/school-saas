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
            if (! Schema::hasColumn('staff_permissions', 'can_view_student_contact_info')) {
                $table->boolean('can_view_student_contact_info')->default(false)->after('can_view_students');
            }
            if (! Schema::hasColumn('staff_permissions', 'allowed_class_ids')) {
                $table->json('allowed_class_ids')->nullable()->after('can_view_all_classes');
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
                'can_view_student_contact_info',
                'allowed_class_ids',
            ], static fn (string $column): bool => Schema::hasColumn('staff_permissions', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
