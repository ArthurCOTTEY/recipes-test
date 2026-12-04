<?php

namespace App\Actions\Recipes;

use App\Models\RecipeImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes a photo and its files; the next photo becomes the cover if needed.
 */
class DeleteRecipeImage
{
    public function handle(RecipeImage $image): void
    {
        $disk = $image->disk;
        $paths = $image->storedPaths();

        DB::transaction(function () use ($image): void {
            $image->delete();

            if ($image->is_cover) {
                RecipeImage::query()
                    ->where('recipe_id', $image->recipe_id)
                    ->orderBy('position')
                    ->first()
                    ?->forceFill(['is_cover' => true])
                    ->save();
            }
        });

        DB::afterCommit(fn () => Storage::disk($disk)->delete($paths));
    }
}
