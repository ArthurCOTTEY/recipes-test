<?php

namespace App\Http\Controllers\Account;

use App\Actions\Community\RateRecipe;
use App\Http\Controllers\Controller;
use App\Http\Requests\RateRecipeRequest;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RecipeRatingController extends Controller
{
    public function store(RateRecipeRequest $request, Recipe $recipe, RateRecipe $rateRecipe): RedirectResponse
    {
        Gate::authorize('rate', $recipe);

        $rateRecipe->handle($request->user(), $recipe, $request->integer('value'));

        return back();
    }

    public function destroy(Request $request, Recipe $recipe, RateRecipe $rateRecipe): RedirectResponse
    {
        $rateRecipe->remove($request->user(), $recipe);

        return back();
    }
}
