<?php

namespace App\Actions\Recipes;

use App\Enums\RecipeStatus;
use App\Models\Recipe;

/**
 * Sends a draft (or a rejected recipe) to the moderation queue.
 */
class SubmitRecipe
{
    public function handle(Recipe $recipe): Recipe
    {
        $recipe->status = RecipeStatus::PendingReview;
        $recipe->rejection_reason = null;
        $recipe->save();

        return $recipe;
    }
}
