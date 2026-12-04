<?php

namespace App\Actions\Community;

use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\RecipeStats;

/**
 * Records (or changes) a member's rating of a recipe, from 1 to 5.
 */
class RateRecipe
{
    public function __construct(private RecipeStats $stats) {}

    public function handle(User $user, Recipe $recipe, int $value): Rating
    {
        $rating = Rating::query()->updateOrCreate(
            ['user_id' => $user->id, 'recipe_id' => $recipe->id],
            ['value' => $value],
        );

        $this->stats->refresh($recipe);

        return $rating;
    }

    public function remove(User $user, Recipe $recipe): void
    {
        Rating::query()->where('user_id', $user->id)->where('recipe_id', $recipe->id)->delete();

        $this->stats->refresh($recipe);
    }
}
