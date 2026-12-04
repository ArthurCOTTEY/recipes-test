<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_production_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(false);
            $table->unsignedTinyInteger('recipes_per_run')->default(1);
            $table->string('source_locale', 5);
            $table->json('locales');
            $table->json('themes');
            $table->boolean('auto_publish')->default(false);
            $table->boolean('with_image')->default(false);
            $table->unsignedInteger('runs_count')->default(0);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('status', 20)->default('pending');
            $table->string('provider', 20);
            $table->string('model', 60)->nullable();
            $table->nullableMorphs('subject');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('production_plan_id')->nullable()->constrained('ai_production_plans')->nullOnDelete();
            $table->string('locale', 5)->nullable();
            $table->string('prompt_version', 20);
            $table->json('input');
            $table->json('output')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedSmallInteger('images_count')->default(0);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->json('quality_report')->nullable();
            $table->string('error', 1000)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generations');
        Schema::dropIfExists('ai_production_plans');
    }
};
