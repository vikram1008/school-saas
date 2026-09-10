<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transfer_certificates')) {
            Schema::create('transfer_certificates', function (Blueprint $table) {
                $table->id();
                $table->string('tc_number')->unique();
                $table->foreignId('student_profile_id')
                    ->constrained('student_profiles')
                    ->cascadeOnDelete();
                $table->foreignId('academic_year_id')
                    ->constrained('academic_years')
                    ->cascadeOnDelete();

                $table->string('admission_number');
                $table->string('student_name');
                $table->string('student_name_hi')->nullable();
                $table->string('father_name')->nullable();
                $table->string('mother_name')->nullable();
                $table->date('dob')->nullable();
                $table->string('dob_words')->nullable();
                $table->string('nationality')->default('Indian');
                $table->string('caste_category')->nullable(); // General, OBC, SC, ST

                $table->date('date_of_admission')->nullable();
                $table->string('class_admitted')->nullable();
                $table->string('class_left');
                $table->string('exam_last_taken')->nullable();
                $table->string('exam_result')->nullable(); // Passed, Failed, Detained
                $table->string('whether_failed')->nullable();
                $table->text('subjects_studied')->nullable();
                $table->string('promoted_to_class')->nullable();

                $table->string('fee_paid_up_to_month')->nullable();
                $table->string('concessions_details')->nullable();
                $table->unsignedInteger('working_days_total')->default(0);
                $table->unsignedInteger('working_days_present')->default(0);
                $table->string('general_conduct')->default('Good');

                $table->date('application_date');
                $table->date('issue_date');
                $table->string('reason_for_leaving');
                $table->text('remarks')->nullable();

                $table->enum('status', ['draft', 'issued', 'cancelled'])->default('issued');
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->string('cancelled_reason')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['student_profile_id', 'status']);
                $table->index(['academic_year_id', 'issue_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_certificates');
    }
};
