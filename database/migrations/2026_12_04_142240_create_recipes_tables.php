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
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('source', 10)->default('human');
            $table->string('original_locale', 5);
            $table->string('difficulty', 10)->default('easy');
            $table->unsignedSmallInteger('prep_minutes')->default(0);
            $table->unsignedSmallInteger('cook_minutes')->default(0);
            $table->unsignedSmallInteger('rest_minutes')->default(0);
            $table->unsignedSmallInteger('servings')->default(4);
            $table->timestamp('published_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('ratings_count')->default(0);
            $table->unsignedInteger('favorites_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });

        Schema::create('recipe_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title', 160);
            $table->string('slug', 180);
            $table->string('summary', 300);
            $table->text('intro')->nullable();
            $table->text('tips')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->string('origin', 10)->default('human');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['recipe_id', 'locale']);
            $table->unique(['locale', 'slug']);
            $table->fullText(['title', 'summary']);
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 10, 3)->nullable();
            $table->string('unit', 10)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_optional')->default(false);
            $table->timestamps();

            $table->index(['recipe_id', 'position']);
        });

        Schema::create('recipe_ingredient_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_ingredient_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('note', 160)->nullable();
            $table->string('group_label', 80)->nullable();
            $table->timestamps();

            $table->unique(['recipe_ingredient_id', 'locale'], 'recipe_ingredient_translations_unique');
        });

        Schema::create('recipe_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->timestamps();

            $table->index(['recipe_id', 'position']);
        });

        Schema::create('recipe_step_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_step_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->text('instruction');
            $table->timestamps();

            $table->unique(['recipe_step_id', 'locale']);
        });

        Schema::create('recipe_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 20)->default('public');
            $table->string('path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->boolean('is_cover')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('source', 10)->default('upload');
            $table->timestamps();
        });

        Schema::create('recipe_image_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_image_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('alt', 200);
            $table->timestamps();

            $table->unique(['recipe_image_id', 'locale']);
        });

        Schema::create('recipe_tag', function (Blueprint $table) {
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['recipe_id', 'tag_id']);
        });

        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 60);
            $table->unsignedBigInteger('model_id');
            $table->string('locale', 5);
            $table->string('old_slug', 180);
            $table->timestamps();

            $table->unique(['model_type', 'locale', 'old_slug']);
            $table->index(['model_type', 'model_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
        Schema::dropIfExists('recipe_tag');
        Schema::dropIfExists('recipe_image_translations');
        Schema::dropIfExists('recipe_images');
        Schema::dropIfExists('recipe_step_translations');
        Schema::dropIfExists('recipe_steps');
        Schema::dropIfExists('recipe_ingredient_translations');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipe_translations');
        Schema::dropIfExists('recipes');
    }
};
