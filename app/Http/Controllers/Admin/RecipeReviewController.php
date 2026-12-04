<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Recipes\PublishRecipe;
use App\Actions\Recipes\RejectRecipe;
use App\Enums\AiGenerationType;
use App\Enums\RecipeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectRecipeRequest;
use App\Http\Resources\ReviewRecipeResource;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Moderation queue of recipes submitted by members.
 */
class RecipeReviewController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('moderate-content');

        $recipes = Recipe::query()
            ->where('status', RecipeStatus::PendingReview)
            ->with([
                'translations',
                'author',
                'aiGenerations' => fn ($query) => $query->where('type', AiGenerationType::Recipe),
            ])
            ->oldest('updated_at')
            ->paginate(20);

        return Inertia::render('admin/recipes/review', [
            'recipes' => ReviewRecipeResource::collection($recipes),
        ]);
    }

    public function publish(Recipe $recipe, PublishRecipe $publishRecipe): RedirectResponse
    {
        Gate::authorize('review', $recipe);

        $publishRecipe->handle($recipe);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.review.published')]);

        return to_route('admin.recipes.review');
    }

    public function reject(RejectRecipeRequest $request, Recipe $recipe, RejectRecipe $rejectRecipe): RedirectResponse
    {
        Gate::authorize('review', $recipe);

        $rejectRecipe->handle($recipe, $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.review.rejected')]);

        return to_route('admin.recipes.review');
    }
}
