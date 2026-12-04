<?php

namespace App\Actions\Recipes;

use App\Enums\RecipeStatus;
use App\Models\Recipe;

/**
 * Sends a submitted recipe back to its author with the reason for rejection.
 */
class RejectRecipe
{
    public function handle(Recipe $recipe, string $reason): Recipe
    {
        $recipe->status = RecipeStatus::Rejected;
        $recipe->rejection_reason = $reason;
        $recipe->save();

        return $recipe;
    }
}
