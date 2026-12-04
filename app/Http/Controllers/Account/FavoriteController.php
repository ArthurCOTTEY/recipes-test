<?php

namespace App\Http\Controllers\Account;

use App\Actions\Community\ToggleFavorite;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeCardResource;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends Controller
{
    public function index(Request $request): Response
    {
        $recipes = $request->user()->favoriteRecipes()
            ->published()
            ->withCardRelations(withFallback: true)
            ->orderByPivot('created_at', 'desc')
            ->paginate(12);

        return Inertia::render('account/favorites', [
            'recipes' => RecipeCardResource::collection($recipes),
        ]);
    }

    public function store(Request $request, Recipe $recipe, ToggleFavorite $toggleFavorite): RedirectResponse
    {
        Gate::authorize('interact', $recipe);

        $toggleFavorite->handle($request->user(), $recipe, true);

        return back();
    }

    public function destroy(Request $request, Recipe $recipe, ToggleFavorite $toggleFavorite): RedirectResponse
    {
        $toggleFavorite->handle($request->user(), $recipe, false);

        return back();
    }
}
