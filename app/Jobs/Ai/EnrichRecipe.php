<?php

namespace App\Jobs\Ai;

use App\Services\Ai\AiGateway;
use App\Services\Ai\Tasks\RecipeEnrichmentTask;

/**
 * Fills the introduction and tips of a translation when they are empty:
 * text written by a person is never replaced.
 */
class EnrichRecipe extends AiJob
{
    protected function run(AiGateway $gateway): void
    {
        $recipe = $this->recipe();
        $locale = (string) $this->generation->locale;
        $task = app(RecipeEnrichmentTask::class);

        $result = $gateway->structured($this->generation, $task->request($recipe, $locale));
        $data = $task->validate($result->data);

        $translation = $recipe->translations()->where('locale', $locale)->firstOrFail();
        $translation->fill(array_filter([
            'intro' => blank($translation->intro) ? $data['intro'] : null,
            'tips' => blank($translation->tips) ? $data['tips'] : null,
        ]))->save();
    }
}
