<?php

namespace App\Actions\Recipes;

use App\Models\RecipeImage;
use Illuminate\Support\Facades\DB;

/**
 * Updates the alternative text of a photo in one locale and, when asked,
 * makes it the only cover of its recipe.
 */
class UpdateRecipeImage
{
    public function handle(RecipeImage $image, string $locale, ?string $alt, bool $makeCover): RecipeImage
    {
        DB::transaction(function () use ($image, $locale, $alt, $makeCover): void {
            if (filled($alt)) {
                $image->translations()->updateOrCreate(['locale' => $locale], ['alt' => $alt]);
            } else {
                $image->translations()->where('locale', $locale)->delete();
            }

            if ($makeCover && ! $image->is_cover) {
                RecipeImage::query()->where('recipe_id', $image->recipe_id)->update(['is_cover' => false]);
                $image->forceFill(['is_cover' => true])->save();
            }
        });

        return $image;
    }
}
