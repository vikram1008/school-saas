<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('badge_label', 50)->nullable();
            $table->string('badge_color', 30)->default('primary');
            $table->decimal('monthly_price', 10, 2)->default(0);
            $table->decimal('annual_price', 10, 2)->default(0);
            $table->unsignedInteger('per_student_rate')->default(10);
            $table->json('included_modules');
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->timestamps();
        });

        $now = now();

        DB::table('plans')->insert([
            [
                'name' => 'Essential',
                'slug' => 'essential',
                'description' => 'Core school administration with student attendance, notices, and school calendar.',
                'badge_label' => 'Core',
                'badge_color' => 'secondary',
                'monthly_price' => 1999.00,
                'annual_price' => 19990.00,
                'per_student_rate' => 10,
                'included_modules' => json_encode([
                    'student_attendance',
                    'notices',
                    'school_calendar',
                ]),
                'display_order' => 1,
                'is_active' => true,
                'is_popular' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Essential tools plus fee management, staff attendance, timetable, and leave workflows.',
                'badge_label' => 'Starter',
                'badge_color' => 'info',
                'monthly_price' => 3499.00,
                'annual_price' => 34990.00,
                'per_student_rate' => 20,
                'included_modules' => json_encode([
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'timetable',
                    'notices',
                    'school_calendar',
                    'leave',
                ]),
                'display_order' => 2,
                'is_active' => true,
                'is_popular' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'Complete academic lifecycle with exams, report cards, promotions, transfer certificates, and ID cards.',
                'badge_label' => 'Growing Schools',
                'badge_color' => 'primary',
                'monthly_price' => 4999.00,
                'annual_price' => 49990.00,
                'per_student_rate' => 30,
                'included_modules' => json_encode([
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'timetable',
                    'exams_results',
                    'notices',
                    'school_calendar',
                    'leave',
                    'student_promotion',
                    'transfer_certificates',
                    'id_cards',
                ]),
                'display_order' => 3,
                'is_active' => true,
                'is_popular' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Advanced',
                'slug' => 'advanced',
                'description' => 'Full-featured campus ERP with library management and dedicated student & parent portals.',
                'badge_label' => 'Best Value',
                'badge_color' => 'warning',
                'monthly_price' => 6999.00,
                'annual_price' => 69990.00,
                'per_student_rate' => 40,
                'included_modules' => json_encode([
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'timetable',
                    'exams_results',
                    'library',
                    'notices',
                    'school_calendar',
                    'leave',
                    'student_promotion',
                    'transfer_certificates',
                    'id_cards',
                    'parent_portal',
                    'student_portal',
                ]),
                'display_order' => 4,
                'is_active' => true,
                'is_popular' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Complete enterprise suite including audit activity logs, public school website, and all platform modules.',
                'badge_label' => 'All-Inclusive',
                'badge_color' => 'success',
                'monthly_price' => 9999.00,
                'annual_price' => 99990.00,
                'per_student_rate' => 50,
                'included_modules' => json_encode([
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'timetable',
                    'exams_results',
                    'library',
                    'notices',
                    'school_calendar',
                    'leave',
                    'student_promotion',
                    'transfer_certificates',
                    'id_cards',
                    'activity_logs',
                    'parent_portal',
                    'student_portal',
                    'public_website',
                ]),
                'display_order' => 5,
                'is_active' => true,
                'is_popular' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
