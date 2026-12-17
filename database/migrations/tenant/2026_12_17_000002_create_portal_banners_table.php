<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_banners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')
                ->nullable()
                ->constrained('academic_years')
                ->nullOnDelete();
            $table->string('category', 30)->default('occasion');
            $table->string('title');
            $table->string('title_hi')->nullable();
            $table->text('message')->nullable();
            $table->text('message_hi')->nullable();
            $table->string('cta_label', 100)->nullable();
            $table->string('cta_label_hi', 100)->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->string('display_mode', 20)->default('theme');
            $table->string('theme_preset', 30)->default('indigo');
            $table->string('icon', 60)->nullable();
            $table->string('image_path')->nullable();
            $table->json('portal_audiences');
            $table->string('target_scope', 20)->default('all');
            $table->json('target_staff_roles')->nullable();
            $table->boolean('is_dismissible')->default(true);
            $table->unsignedSmallInteger('priority')->default(10);
            $table->boolean('is_published')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'starts_at', 'expires_at']);
            $table->index(['category', 'is_published']);
            $table->index(['target_scope', 'is_published']);
        });

        Schema::create('portal_banner_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portal_banner_id')
                ->constrained('portal_banners')
                ->cascadeOnDelete();
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->timestamps();

            $table->unique(['portal_banner_id', 'target_type', 'target_id'], 'portal_banner_targets_unique');
            $table->index(['target_type', 'target_id']);
        });

        Schema::create('portal_banner_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('student_birthday_enabled')->default(true);
            $table->boolean('parent_child_birthday_enabled')->default(true);
            $table->boolean('staff_birthday_enabled')->default(true);
            $table->string('student_birthday_title')->nullable();
            $table->string('student_birthday_title_hi')->nullable();
            $table->text('student_birthday_message')->nullable();
            $table->text('student_birthday_message_hi')->nullable();
            $table->string('staff_birthday_title')->nullable();
            $table->string('staff_birthday_title_hi')->nullable();
            $table->text('staff_birthday_message')->nullable();
            $table->text('staff_birthday_message_hi')->nullable();
            $table->string('birthday_theme', 30)->default('soft_warning');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_banner_settings');
        Schema::dropIfExists('portal_banner_targets');
        Schema::dropIfExists('portal_banners');
    }
};
