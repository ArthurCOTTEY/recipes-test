<?php

namespace App\Services\Recipes;

use App\Enums\CommentStatus;
use App\Models\Recipe;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes the denormalized counters of a recipe from their source tables,
 * without touching its "updated_at".
 */
class RecipeStats
{
    public function refresh(Recipe $recipe): void
    {
        $ratings = DB::table('ratings')
            ->where('recipe_id', $recipe->id)
            ->selectRaw('count(*) as total, coalesce(avg(value), 0) as average')
            ->first();

        $values = [
            'ratings_count' => (int) ($ratings->total ?? 0),
            'rating_avg' => round((float) ($ratings->average ?? 0), 2),
            'favorites_count' => DB::table('favorites')->where('recipe_id', $recipe->id)->count(),
            'comments_count' => DB::table('comments')
                ->where('recipe_id', $recipe->id)
                ->where('status', CommentStatus::Visible->value)
                ->whereNull('deleted_at')
                ->count(),
        ];

        DB::table('recipes')->where('id', $recipe->id)->update($values);

        $recipe->forceFill($values)->syncOriginalAttributes(array_keys($values));
    }
}
