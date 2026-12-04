<?php

namespace App\Jobs\Ai;

use App\Actions\Ai\ApplyRecipeTranslation;
use App\Enums\RecipeSource;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Exceptions\AiProviderException;
use App\Services\Ai\Tasks\RecipeTranslationTask;

class TranslateRecipe extends AiJob
{
    protected function run(AiGateway $gateway): void
    {
        $recipe = $this->recipe();
        $locale = (string) $this->generation->locale;
        $task = app(RecipeTranslationTask::class);

        if ($recipe->translations()->where('locale', $locale)->where('origin', '!=', RecipeSource::Ai->value)->exists()) {
            throw new AiProviderException("A human translation already exists in {$locale}.");
        }

        $result = $gateway->structured($this->generation, $task->request($recipe, $locale));

        app(ApplyRecipeTranslation::class)->handle($recipe, $locale, $task->validate($recipe, $result->data));
    }
}
