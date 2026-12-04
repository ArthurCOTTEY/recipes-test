<?php

namespace App\Actions\Recipes;

use App\Jobs\ProcessRecipeImage;
use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Keeps an uploaded photo privately under a random name and queues its
 * re-encoding. The first photo of a recipe becomes its cover.
 */
class StoreRecipeImage
{
    public function handle(Recipe $recipe, UploadedFile $file, string $locale, ?string $alt = null): RecipeImage
    {
        $path = $file->storeAs('recipe-uploads', Str::random(40), 'local');

        $image = DB::transaction(function () use ($recipe, $path, $locale, $alt): RecipeImage {
            $image = $recipe->images()->create([
                'disk' => 'local',
                'path' => $path,
                'source' => 'upload',
                'position' => (int) $recipe->images()->max('position') + 1,
                'is_cover' => ! $recipe->images()->where('is_cover', true)->exists(),
            ]);

            if (filled($alt)) {
                $image->translations()->create(['locale' => $locale, 'alt' => $alt]);
            }

            return $image;
        });

        ProcessRecipeImage::dispatch($image);

        return $image;
    }
}
