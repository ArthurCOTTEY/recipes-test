<?php

namespace App\Actions\Recipes;

use App\Enums\RecipeStatus;
use App\Events\RecipePublished;
use App\Models\Recipe;

/**
 * Makes a recipe public. The first publication date is kept on re-publication.
 */
class PublishRecipe
{
    public function handle(Recipe $recipe): Recipe
    {
        $recipe->status = RecipeStatus::Published;
        $recipe->published_at ??= now();
        $recipe->rejection_reason = null;
        $recipe->save();

        RecipePublished::dispatch($recipe);

        return $recipe;
    }
}
