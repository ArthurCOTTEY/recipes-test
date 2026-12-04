<?php

namespace App\Jobs\Ai;

use App\Actions\Recipes\PublishRecipe;
use App\Actions\Recipes\SubmitRecipe;
use App\Enums\RecipeStatus;
use App\Models\AiGeneration;
use App\Models\Recipe;
use App\Services\Ai\QualityGate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Runs the quality gate on a freshly generated recipe: published only if every
 * check passes AND auto-publication is enabled (globally and for the request);
 * otherwise sent to the moderation queue with the report.
 */
class FinalizeAiRecipe implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $requiredLocales
     */
    public function __construct(
        public Recipe $recipe,
        public AiGeneration $generation,
        public array $requiredLocales,
        public bool $autoPublish,
    ) {
        $this->onQueue('ai');
    }

    public function handle(QualityGate $gate, PublishRecipe $publish, SubmitRecipe $submit): void
    {
        $recipe = $this->recipe->fresh();

        if ($recipe === null || $recipe->status !== RecipeStatus::Draft) {
            return;
        }

        $report = $gate->evaluate($recipe, $this->requiredLocales);
        $this->generation->forceFill(['quality_report' => $report])->save();

        if ($report['passed'] && $this->autoPublish && config('ai.auto_publish')) {
            $publish->handle($recipe);

            return;
        }

        $submit->handle($recipe);
    }
}
