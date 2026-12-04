<?php

use App\Enums\AiGenerationStatus;
use App\Enums\AiGenerationType;
use App\Enums\RecipeSource;
use App\Enums\RecipeStatus;
use App\Jobs\Ai\TranslateRecipe;
use App\Models\AiGeneration;
use App\Models\AiProductionPlan;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Ai\AiRecipeAssistant;
use App\Services\Ai\QualityGate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->editorial = User::factory()->editor()->create(['username' => 'mijote']);
});

test('a generated recipe is translated, described and sent to review', function () {
    $generation = app(AiRecipeAssistant::class)->generateRecipe('soupe de potiron', 'fr', ['fr', 'en', 'de']);

    $recipe = Recipe::query()->with(['translations', 'ingredients.translations', 'steps.translations'])->sole();

    expect($recipe)
        ->source->toBe(RecipeSource::Ai)
        ->status->toBe(RecipeStatus::PendingReview)
        ->user_id->toBe($this->editorial->id)
        ->original_locale->toBe('fr')
        ->and($recipe->translations->pluck('locale')->sort()->values()->all())->toBe(['de', 'en', 'fr'])
        ->and($recipe->translations->every(fn ($translation) => $translation->origin === 'ai' && filled($translation->seo_title)))->toBeTrue();

    $generation->refresh();
    expect($generation->status)->toBe(AiGenerationStatus::Succeeded)
        ->and($generation->subject_id)->toBe($recipe->id)
        ->and($generation->quality_report['passed'])->toBeTrue();

    expect(AiGeneration::query()->where('type', AiGenerationType::Translation)->count())->toBe(2)
        ->and(AiGeneration::query()->where('type', AiGenerationType::Seo)->count())->toBe(3);
});

test('translations never change quantities, units or durations', function () {
    app(AiRecipeAssistant::class)->generateRecipe('soupe de potiron', 'fr', ['en']);
    $recipe = Recipe::query()->with(['ingredients', 'steps'])->sole();
    $before = [$recipe->ingredients->map->only(['quantity', 'unit'])->all(), $recipe->steps->pluck('duration_minutes')->all(), $recipe->servings];

    $english = $recipe->translations()->where('locale', 'en')->sole();
    expect($english->title)->toStartWith('[EN]');

    $recipe = $recipe->fresh(['ingredients', 'steps']);
    expect([$recipe->ingredients->map->only(['quantity', 'unit'])->all(), $recipe->steps->pluck('duration_minutes')->all(), $recipe->servings])->toBe($before);
});

test('a human translation is never overwritten', function () {
    $recipe = Recipe::factory()->published()->translated(['fr', 'en'])->withContent()->create();
    $title = $recipe->translation('en')->title;

    $generation = app(AiRecipeAssistant::class)->translate($recipe, 'en');

    expect($generation->fresh()->status)->toBe(AiGenerationStatus::Failed)
        ->and($recipe->translation('en')->fresh()->title)->toBe($title);
});

test('recipes are published automatically only when allowed and every check passes', function (bool $globalSwitch, bool $requested, RecipeStatus $expected) {
    config(['ai.auto_publish' => $globalSwitch]);

    app(AiRecipeAssistant::class)->generateRecipe('soupe de potiron', 'fr', ['en'], autoPublish: $requested);

    expect(Recipe::query()->sole()->status)->toBe($expected);
})->with([
    'enabled' => [true, true, RecipeStatus::Published],
    'globally disabled' => [false, true, RecipeStatus::PendingReview],
    'not requested' => [true, false, RecipeStatus::PendingReview],
]);

test('a recipe failing a check stays in review even with auto publication', function () {
    config(['ai.auto_publish' => true]);
    Recipe::factory()->published()->translated(['fr'])->create()
        ->translations()->update(['title' => 'Soupe de potiron', 'slug' => 'soupe-de-potiron']);

    $generation = app(AiRecipeAssistant::class)->generateRecipe('soupe de potiron', 'fr', autoPublish: true);

    $report = collect($generation->fresh()->quality_report['checks'])->keyBy('key');
    expect($report['unique_title']['passed'])->toBeFalse()
        ->and(Recipe::query()->where('source', 'ai')->sole()->status)->toBe(RecipeStatus::PendingReview);
});

test('the quality gate rejects forbidden content and missing translations', function () {
    $recipe = Recipe::factory()->translated(['fr'])->withContent(3, 3)->create();
    $recipe->translations()->update(['summary' => 'Une soupe à 250 kcal, voir https://example.com pour les détails.']);

    $report = app(QualityGate::class)->evaluate($recipe, ['en']);
    $checks = collect($report['checks'])->keyBy('key');

    expect($report['passed'])->toBeFalse()
        ->and($checks['forbidden_content']['passed'])->toBeFalse()
        ->and($checks['translations']['passed'])->toBeFalse()
        ->and($checks['translations']['detail'])->toBe('en');
});

test('generated images become processed WebP covers', function () {
    Storage::fake('local');
    Storage::fake('public');

    app(AiRecipeAssistant::class)->generateRecipe('soupe de potiron', 'fr', withImage: true);

    $image = Recipe::query()->sole()->images()->sole();
    expect($image->source)->toBe('ai')
        ->and($image->is_cover)->toBeTrue()
        ->and($image->processed_at)->not->toBeNull()
        ->and($image->translations()->where('locale', 'fr')->value('alt'))->toBe('Soupe de potiron');
});

test('enrichment fills empty texts only', function () {
    $recipe = Recipe::factory()->translated(['fr'])->withContent()->create();
    $recipe->translations()->update(['intro' => 'Mon introduction.', 'tips' => null]);

    app(AiRecipeAssistant::class)->enrich($recipe, 'fr');

    $translation = $recipe->translations()->sole();
    expect($translation->intro)->toBe('Mon introduction.')
        ->and($translation->tips)->toContain('simulé');
});

test('active production plans queue their daily recipes once a day', function () {
    Queue::fake();
    AiProductionPlan::factory()->create(['recipes_per_run' => 2, 'themes' => ['a', 'b', 'c']]);
    AiProductionPlan::factory()->inactive()->create();

    $this->artisan('ai:run-plans')->assertSuccessful();
    $this->artisan('ai:run-plans')->assertSuccessful();

    expect(AiGeneration::query()->where('type', AiGenerationType::Recipe)->pluck('input')->pluck('theme')->all())->toBe(['a', 'b']);
});

test('an editorial account is required', function () {
    $this->editorial->delete();

    $generation = app(AiRecipeAssistant::class)->generateRecipe('soupe de potiron', 'fr');

    expect($generation->fresh()->status)->toBe(AiGenerationStatus::Failed)
        ->and(Recipe::query()->count())->toBe(0);
});

test('translation jobs run on the ai queue', function () {
    Queue::fake();
    $recipe = Recipe::factory()->translated(['fr'])->withContent()->create();

    app(AiRecipeAssistant::class)->translate($recipe, 'es');

    Queue::assertPushedOn('ai', TranslateRecipe::class);
});
