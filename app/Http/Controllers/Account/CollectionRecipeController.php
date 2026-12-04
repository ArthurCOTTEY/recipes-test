<?php

namespace App\Http\Controllers\Account;

use App\Actions\Community\AddRecipeToCollection;
use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CollectionRecipeController extends Controller
{
    public function store(Collection $collection, Recipe $recipe, AddRecipeToCollection $addRecipe): RedirectResponse
    {
        Gate::authorize('update', $collection);
        Gate::authorize('interact', $recipe);

        $addRecipe->handle($collection, $recipe);

        return back();
    }

    public function destroy(Collection $collection, Recipe $recipe): RedirectResponse
    {
        Gate::authorize('update', $collection);

        $collection->recipes()->detach($recipe->id);

        return back();
    }
}
