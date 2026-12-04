<?php

namespace App\Http\Controllers\Account;

use App\Actions\Recipes\SubmitRecipe;
use App\Http\Controllers\Controller;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SubmitRecipeController extends Controller
{
    public function __invoke(Recipe $recipe, SubmitRecipe $submitRecipe): RedirectResponse
    {
        Gate::authorize('submit', $recipe);

        $submitRecipe->handle($recipe);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('account.recipes.submitted')]);

        return to_route('account.recipes.index');
    }
}
