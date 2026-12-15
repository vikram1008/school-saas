<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homeworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')
                ->nullable()
                ->constrained('academic_years')
                ->nullOnDelete();
            $table->foreignId('class_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->foreignId('section_id')
                ->nullable()
                ->constrained('sections')
                ->nullOnDelete();
            $table->foreignId('class_subject_id')
                ->nullable()
                ->constrained('class_subjects')
                ->nullOnDelete();
            $table->string('subject_name', 120);
            $table->string('subject_name_hi', 120)->nullable();
            $table->string('type', 20)->default('homework'); // homework | classwork
            $table->string('title');
            $table->string('title_hi')->nullable();
            $table->longText('description')->nullable();
            $table->date('work_date');
            $table->date('due_date')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['class_id', 'section_id', 'work_date']);
            $table->index(['type', 'is_published', 'work_date']);
            $table->index(['academic_year_id', 'work_date']);
        });

        Schema::create('homework_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homework_id')
                ->constrained('homeworks')
                ->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('homework_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homework_id')
                ->constrained('homeworks')
                ->cascadeOnDelete();
            $table->foreignId('student_profile_id')
                ->constrained('student_profiles')
                ->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // pending | submitted | checked
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('checked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->unique(['homework_id', 'student_profile_id']);
            $table->index(['student_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homework_submissions');
        Schema::dropIfExists('homework_attachments');
        Schema::dropIfExists('homeworks');
    }
};
