<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')
                ->nullable()
                ->constrained('academic_years')
                ->nullOnDelete();
            $table->string('title');
            $table->string('title_hi')->nullable();
            $table->string('category', 30)->default('school_event');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('all_day')->default(true);
            $table->string('start_time', 8)->nullable();
            $table->string('end_time', 8)->nullable();
            $table->string('audience_type', 20)->default('all');
            $table->string('color', 20)->default('primary');
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_holiday')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['start_date', 'end_date']);
            $table->index(['category', 'is_published']);
            $table->index(['audience_type', 'is_published']);
        });

        Schema::create('school_event_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_event_id')
                ->constrained('school_events')
                ->cascadeOnDelete();
            $table->foreignId('class_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['school_event_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_event_classes');
        Schema::dropIfExists('school_events');
    }
};
