<?php

namespace App\Http\Controllers\Account;

use App\Actions\Recipes\SaveRecipe;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveRecipeRequest;
use App\Http\Resources\AccountRecipeResource;
use App\Models\Recipe;
use App\Services\Localization\Localizer;
use App\Services\Recipes\RecipeEditorData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Recipes written by the signed-in member.
 */
class RecipeController extends Controller
{
    public function __construct(private Localizer $localizer) {}

    public function index(Request $request): Response
    {
        $recipes = $request->user()->recipes()
            ->with('translations')
            ->latest('updated_at')
            ->paginate(20);

        return Inertia::render('account/recipes/index', [
            'recipes' => AccountRecipeResource::collection($recipes),
        ]);
    }

    public function create(RecipeEditorData $editor): Response
    {
        Gate::authorize('create', Recipe::class);

        return Inertia::render('account/recipes/edit', [
            'recipe' => null,
            'form' => $editor->blank($this->localizer->current()),
            'options' => $editor->options(),
        ]);
    }

    public function store(SaveRecipeRequest $request, SaveRecipe $saveRecipe): RedirectResponse
    {
        Gate::authorize('create', Recipe::class);

        $recipe = $saveRecipe->handle($request->user(), $request->toInput());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('account.recipes.saved')]);

        return to_route('account.recipes.edit', ['recipe' => $recipe, 'locale' => $recipe->original_locale]);
    }

    public function edit(Request $request, Recipe $recipe, RecipeEditorData $editor): Response
    {
        Gate::authorize('update', $recipe);

        $locale = $request->query('locale');
        $locale = is_string($locale) && $this->localizer->isSupported($locale) ? $locale : $recipe->original_locale;

        return Inertia::render('account/recipes/edit', [
            'recipe' => [
                'id' => $recipe->id,
                'status' => $recipe->status->value,
                'originalLocale' => $recipe->original_locale,
                'rejectionReason' => $recipe->rejection_reason,
                'translatedLocales' => $recipe->translations()->pluck('locale')->all(),
                'canSubmit' => $request->user()->can('submit', $recipe),
            ],
            'form' => $editor->form($recipe, $locale),
            'images' => $editor->images($recipe, $locale),
            'options' => $editor->options(),
            'ai' => $request->user()->can('manage-ai') ? $editor->ai($recipe) : null,
        ]);
    }

    public function update(SaveRecipeRequest $request, Recipe $recipe, SaveRecipe $saveRecipe): RedirectResponse
    {
        Gate::authorize('update', $recipe);

        $saveRecipe->handle($request->user(), $request->toInput(), $recipe);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('account.recipes.saved')]);

        return to_route('account.recipes.edit', ['recipe' => $recipe, 'locale' => $request->validated('locale')]);
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        Gate::authorize('delete', $recipe);

        $recipe->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('account.recipes.deleted')]);

        return to_route('account.recipes.index');
    }
}
