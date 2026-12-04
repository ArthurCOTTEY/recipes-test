<?php

namespace App\Services\Ai;

use App\Enums\AiGenerationStatus;
use App\Enums\AiGenerationType;
use App\Jobs\Ai\EnrichRecipe;
use App\Jobs\Ai\FinalizeAiRecipe;
use App\Jobs\Ai\GenerateRecipe;
use App\Jobs\Ai\GenerateRecipeImage;
use App\Jobs\Ai\GenerateRecipeSeo;
use App\Jobs\Ai\TranslateRecipe;
use App\Models\AiGeneration;
use App\Models\AiProductionPlan;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Tasks\RecipeEnrichmentTask;
use App\Services\Ai\Tasks\RecipeGenerationTask;
use App\Services\Ai\Tasks\RecipeSeoTask;
use App\Services\Ai\Tasks\RecipeTranslationTask;
use Illuminate\Support\Facades\Bus;

/**
 * Entry point of every AI operation: records a pending generation, then
 * queues the job that performs it.
 */
class AiRecipeAssistant
{
    public function __construct(private AiProvider $provider) {}

    /**
     * @param  list<string>  $locales  Translations required before publication.
     */
    public function generateRecipe(
        string $theme,
        string $locale,
        array $locales = [],
        bool $withImage = false,
        bool $autoPublish = false,
        ?User $requester = null,
        ?AiProductionPlan $plan = null,
    ): AiGeneration {
        $generation = $this->record(AiGenerationType::Recipe, RecipeGenerationTask::PROMPT_VERSION, $locale, [
            'theme' => $theme,
            'locale' => $locale,
            'locales' => array_values(array_diff($locales, [$locale])),
            'image' => $withImage,
            'auto_publish' => $autoPublish,
        ], requester: $requester, plan: $plan);

        GenerateRecipe::dispatch($generation);

        return $generation;
    }

    /**
     * Translations, SEO for every language, image, then the quality gate.
     */
    public function queueFollowUps(Recipe $recipe, AiGeneration $recipeGeneration): void
    {
        /** @var array{locales?: list<string>, image?: bool, auto_publish?: bool} $input */
        $input = $recipeGeneration->input;
        $locales = $input['locales'] ?? [];
        $recipeGeneration->loadMissing(['requester', 'productionPlan']);
        $context = ['requester' => $recipeGeneration->requester, 'plan' => $recipeGeneration->productionPlan];
        $jobs = [];

        foreach ($locales as $locale) {
            $jobs[] = new TranslateRecipe($this->record(AiGenerationType::Translation, RecipeTranslationTask::PROMPT_VERSION, $locale, [], $recipe, ...$context));
        }

        foreach ([$recipe->original_locale, ...$locales] as $locale) {
            $jobs[] = new GenerateRecipeSeo($this->record(AiGenerationType::Seo, RecipeSeoTask::PROMPT_VERSION, $locale, [], $recipe, ...$context));
        }

        if ($input['image'] ?? false) {
            $jobs[] = new GenerateRecipeImage($this->record(AiGenerationType::Image, GenerateRecipeImage::PROMPT_VERSION, null, [], $recipe, ...$context));
        }

        $finalize = new FinalizeAiRecipe($recipe, $recipeGeneration, $locales, (bool) ($input['auto_publish'] ?? false));

        Bus::chain([...$jobs, $finalize])
            ->onQueue('ai')
            ->catch(function () use ($finalize): void {
                dispatch($finalize);
            })
            ->dispatch();
    }

    public function translate(Recipe $recipe, string $locale, ?User $requester = null): AiGeneration
    {
        $generation = $this->record(AiGenerationType::Translation, RecipeTranslationTask::PROMPT_VERSION, $locale, [], $recipe, $requester);
        TranslateRecipe::dispatch($generation);

        return $generation;
    }

    public function seo(Recipe $recipe, string $locale, ?User $requester = null): AiGeneration
    {
        $generation = $this->record(AiGenerationType::Seo, RecipeSeoTask::PROMPT_VERSION, $locale, [], $recipe, $requester);
        GenerateRecipeSeo::dispatch($generation);

        return $generation;
    }

    public function enrich(Recipe $recipe, string $locale, ?User $requester = null): AiGeneration
    {
        $generation = $this->record(AiGenerationType::Enrichment, RecipeEnrichmentTask::PROMPT_VERSION, $locale, [], $recipe, $requester);
        EnrichRecipe::dispatch($generation);

        return $generation;
    }

    public function image(Recipe $recipe, ?User $requester = null): AiGeneration
    {
        $generation = $this->record(AiGenerationType::Image, GenerateRecipeImage::PROMPT_VERSION, null, [], $recipe, $requester);
        GenerateRecipeImage::dispatch($generation);

        return $generation;
    }

    /**
     * Start a fresh generation equivalent to a failed or skipped one.
     * Returns null when the generation cannot be retried (still running,
     * succeeded, or its recipe no longer exists).
     */
    public function retry(AiGeneration $generation, ?User $requester = null): ?AiGeneration
    {
        if (! $generation->status->isRetryable()) {
            return null;
        }

        if ($generation->type === AiGenerationType::Recipe) {
            /** @var array{theme?: string, locale?: string, locales?: list<string>, image?: bool, auto_publish?: bool} $input */
            $input = $generation->input ?? [];
            $locale = $input['locale'] ?? $generation->locale;

            if (! isset($input['theme']) || $locale === null) {
                return null;
            }

            return $this->generateRecipe(
                theme: $input['theme'],
                locale: $locale,
                locales: $input['locales'] ?? [],
                withImage: $input['image'] ?? false,
                autoPublish: $input['auto_publish'] ?? false,
                requester: $requester,
                plan: $generation->productionPlan,
            );
        }

        $recipe = $generation->subject;

        if (! $recipe instanceof Recipe) {
            return null;
        }

        return match ($generation->type) {
            AiGenerationType::Translation => $generation->locale ? $this->translate($recipe, $generation->locale, $requester) : null,
            AiGenerationType::Seo => $generation->locale ? $this->seo($recipe, $generation->locale, $requester) : null,
            AiGenerationType::Enrichment => $generation->locale ? $this->enrich($recipe, $generation->locale, $requester) : null,
            AiGenerationType::Image => $this->image($recipe, $requester),
        };
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function record(
        AiGenerationType $type,
        string $promptVersion,
        ?string $locale,
        array $input,
        ?Recipe $recipe = null,
        ?User $requester = null,
        ?AiProductionPlan $plan = null,
    ): AiGeneration {
        $generation = new AiGeneration([
            'type' => $type,
            'status' => AiGenerationStatus::Pending,
            'provider' => $this->provider->name(),
            'locale' => $locale,
            'prompt_version' => $promptVersion,
            'input' => $input,
            'requested_by' => $requester?->id,
            'production_plan_id' => $plan?->id,
        ]);

        if ($recipe !== null) {
            $generation->subject()->associate($recipe);
        }

        $generation->save();

        return $generation;
    }
}
