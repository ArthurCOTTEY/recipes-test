<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecipeAiActionRequest;
use App\Models\Recipe;
use App\Services\Ai\AiRecipeAssistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * AI assistance from the recipe editor (editors and admins).
 */
class RecipeAiController extends Controller
{
    public function store(RecipeAiActionRequest $request, Recipe $recipe, AiRecipeAssistant $assistant): RedirectResponse
    {
        Gate::authorize('manage-ai');
        Gate::authorize('update', $recipe);

        $user = $request->user();
        $locale = (string) $request->string('locale');

        if (in_array($request->string('action')->toString(), ['seo', 'enrich'], true)
            && ! $recipe->translations()->where('locale', $locale)->exists()) {
            return back()->withErrors(['locale' => __('ai.errors.missing_translation')]);
        }

        if ($request->string('action')->toString() === 'translate' && $locale === $recipe->original_locale) {
            return back()->withErrors(['locale' => __('ai.errors.source_locale')]);
        }

        match ($request->string('action')->toString()) {
            'translate' => $assistant->translate($recipe, $locale, $user),
            'seo' => $assistant->seo($recipe, $locale, $user),
            'enrich' => $assistant->enrich($recipe, $locale, $user),
            default => $assistant->image($recipe, $user),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ai.queued')]);

        return back();
    }
}
