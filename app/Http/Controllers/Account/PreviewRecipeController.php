<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use App\Services\Localization\Localizer;
use App\Services\Seo\SeoMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Private preview of a recipe, whatever its status, rendered with the public
 * recipe page and never indexed.
 */
class PreviewRecipeController extends Controller
{
    public function __invoke(Request $request, Recipe $recipe, Localizer $localizer): Response
    {
        Gate::authorize('view', $recipe);

        $locale = $request->query('locale');
        $locale = is_string($locale) && $recipe->translations()->where('locale', $locale)->exists()
            ? $locale
            : $recipe->original_locale;

        app()->setLocale($locale);

        $recipe->load([
            'translations', 'author', 'category.translations',
            'images' => fn ($images) => $images->whereNotNull('processed_at'), 'images.translations',
            'ingredients.translations', 'ingredients.ingredient.translations', 'steps.translations', 'tags.translations',
        ]);

        $title = (string) $recipe->translation($locale)?->title;

        return Inertia::render('public/recipes/show', [
            'recipe' => (new RecipeResource($recipe))->resolve(),
            'breadcrumbs' => [
                ['name' => __('account.recipes.title'), 'url' => route('account.recipes.index')],
                ['name' => $title, 'url' => $request->fullUrl()],
            ],
            'preview' => ['status' => $recipe->status->value],
            'seo' => SeoMeta::make($title, (string) $recipe->translation($locale)?->summary)->noindex(),
        ]);
    }
}
