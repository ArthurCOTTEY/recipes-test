<?php

namespace App\Actions\Community;

use App\Models\Collection;
use App\Models\Recipe;

class AddRecipeToCollection
{
    public function handle(Collection $collection, Recipe $recipe): void
    {
        if ($collection->recipes()->whereKey($recipe->id)->exists()) {
            return;
        }

        $position = (int) $collection->recipes()->max('collection_recipe.position') + 1;

        $collection->recipes()->attach($recipe->id, ['position' => $position, 'created_at' => now()]);
        $collection->touch();
    }
}
