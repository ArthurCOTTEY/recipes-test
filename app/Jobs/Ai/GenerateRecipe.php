<?php

namespace App\Jobs\Ai;

use App\Actions\Ai\CreateRecipeFromAi;
use App\Models\User;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiRecipeAssistant;
use App\Services\Ai\Exceptions\AiProviderException;
use App\Services\Ai\Tasks\RecipeGenerationTask;

/**
 * Writes a new recipe (draft, attributed to the editorial account) then
 * queues its translations, SEO, image and the final quality check.
 */
class GenerateRecipe extends AiJob
{
    protected function run(AiGateway $gateway): void
    {
        /** @var array{theme: string, locale: string, locales?: list<string>, image?: bool, auto_publish?: bool} $input */
        $input = $this->generation->input;

        $author = User::query()->where('username', config('ai.author_username'))->first();

        if ($author === null) {
            throw new AiProviderException('The editorial account configured in ai.author_username does not exist.');
        }

        $task = app(RecipeGenerationTask::class);
        $result = $gateway->structured($this->generation, $task->request($input));

        $recipe = app(CreateRecipeFromAi::class)->handle($author, $input['locale'], $task->validate($result->data));

        $this->generation->subject()->associate($recipe);

        app(AiRecipeAssistant::class)->queueFollowUps($recipe, $this->generation);
    }
}
