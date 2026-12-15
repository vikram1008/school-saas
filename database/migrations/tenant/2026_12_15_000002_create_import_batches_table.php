<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->string('type', 40);
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('original_filename');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('status', 30)->default('staged');
            $table->json('options')->nullable();

            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('collision_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);

            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('excluded_count')->default(0);

            $table->timestamp('committed_at')->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index(['created_by', 'created_at']);
        });

        Schema::create('import_batch_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_batch_id')
                ->constrained('import_batches')
                ->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw_data');
            $table->json('normalized_data');

            $table->string('validation_status', 20)->default('valid');
            $table->json('errors')->nullable();
            $table->json('collisions')->nullable();

            $table->string('matched_model_type', 60)->nullable();
            $table->unsignedBigInteger('matched_model_id')->nullable();
            $table->boolean('can_update')->default(false);
            $table->boolean('can_create_on_collision')->default(false);

            $table->string('resolution', 20)->default('create');
            $table->string('execution_status', 20)->default('pending');
            $table->text('execution_message')->nullable();
            $table->unsignedBigInteger('created_record_id')->nullable();
            $table->json('created_credentials')->nullable();
            $table->timestamps();

            $table->index(['import_batch_id', 'validation_status']);
            $table->index(['import_batch_id', 'resolution']);
            $table->index(['import_batch_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_rows');
        Schema::dropIfExists('import_batches');
    }
};
