<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (! Schema::hasIndex('student_profiles', 'idx_student_profiles_class_status')) {
                $table->index(['class_id', 'status'], 'idx_student_profiles_class_status');
            }
            if (! Schema::hasIndex('student_profiles', 'idx_student_profiles_status')) {
                $table->index('status', 'idx_student_profiles_status');
            }
        });

        Schema::table('student_attendance', function (Blueprint $table) {
            if (! Schema::hasIndex('student_attendance', 'idx_student_attendance_date_class')) {
                $table->index(['date', 'class_id'], 'idx_student_attendance_date_class');
            }
        });

        Schema::table('fee_demands', function (Blueprint $table) {
            if (! Schema::hasIndex('fee_demands', 'idx_fee_demands_student_status')) {
                $table->index(['student_profile_id', 'status'], 'idx_fee_demands_student_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropIndex('idx_student_profiles_class_status');
            $table->dropIndex('idx_student_profiles_status');
        });

        Schema::table('student_attendance', function (Blueprint $table) {
            $table->dropIndex('idx_student_attendance_date_class');
        });

        Schema::table('fee_demands', function (Blueprint $table) {
            $table->dropIndex('idx_fee_demands_student_status');
        });
    }
};
