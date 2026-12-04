<?php

namespace App\Actions\Community;

use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\RecipeStats;

class ToggleFavorite
{
    public function __construct(private RecipeStats $stats) {}

    public function handle(User $user, Recipe $recipe, bool $favorite): void
    {
        if ($favorite) {
            $user->favoriteRecipes()->syncWithoutDetaching([$recipe->id => ['created_at' => now()]]);
        } else {
            $user->favoriteRecipes()->detach($recipe->id);
        }

        $this->stats->refresh($recipe);
    }
}
