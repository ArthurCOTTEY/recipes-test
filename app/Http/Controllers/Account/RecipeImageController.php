<?php

namespace App\Http\Controllers\Account;

use App\Actions\Recipes\DeleteRecipeImage;
use App\Actions\Recipes\StoreRecipeImage;
use App\Actions\Recipes\UpdateRecipeImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipeImageRequest;
use App\Http\Requests\UpdateRecipeImageRequest;
use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Photos of a recipe, managed by whoever may edit the recipe.
 */
class RecipeImageController extends Controller
{
    public function store(StoreRecipeImageRequest $request, Recipe $recipe, StoreRecipeImage $storeImage): RedirectResponse
    {
        Gate::authorize('update', $recipe);

        $storeImage->handle(
            $recipe,
            $request->file('image'),
            $request->string('locale')->toString(),
            $request->filled('alt') ? $request->string('alt')->trim()->toString() : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('editor.images.uploaded')]);

        return back();
    }

    public function update(UpdateRecipeImageRequest $request, Recipe $recipe, RecipeImage $image, UpdateRecipeImage $updateImage): RedirectResponse
    {
        Gate::authorize('update', $recipe);

        $updateImage->handle(
            $image,
            $request->string('locale')->toString(),
            $request->filled('alt') ? $request->string('alt')->trim()->toString() : null,
            $request->boolean('is_cover'),
        );

        return back();
    }

    public function destroy(Recipe $recipe, RecipeImage $image, DeleteRecipeImage $deleteImage): RedirectResponse
    {
        Gate::authorize('update', $recipe);

        $deleteImage->handle($image);

        return back();
    }
}
