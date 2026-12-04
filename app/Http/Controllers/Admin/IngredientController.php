<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveIngredient;
use App\Enums\Unit;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveIngredientRequest;
use App\Models\Ingredient;
use App\Models\IngredientTranslation;
use App\Services\Localization\Localizer;
use App\Services\Recipes\IngredientFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ingredient catalog: names per language, default unit, usage.
 */
class IngredientController extends Controller
{
    public function index(Request $request, Localizer $localizer, IngredientFormatter $formatter): Response
    {
        Gate::authorize('manage-content');

        $search = trim((string) $request->query('q'));
        $missing = $localizer->isSupported($request->query('missing')) ? (string) $request->query('missing') : null;

        $ingredients = Ingredient::query()
            ->with('translations')
            ->withCount('recipeIngredients')
            ->when($search !== '', fn (Builder $query) => $query->whereHas('translations', fn (Builder $translations) => $translations
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->when($missing, fn (Builder $query) => $query->whereDoesntHave('translations', fn (Builder $translations) => $translations
                ->where('locale', $missing)))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/ingredients/index', [
            'filters' => ['q' => $search, 'missing' => $missing],
            'locales' => $localizer->options(),
            'units' => array_map(function (Unit $unit) use ($formatter, $localizer): array {
                $forms = $formatter->unitForms($unit, $localizer->current());

                return ['value' => $unit->value, 'label' => $forms['one'] ?? $forms['other']];
            }, Unit::cases()),
            'ingredients' => JsonResource::collection($ingredients->through(fn (Ingredient $ingredient): array => [
                'id' => $ingredient->id,
                'defaultUnit' => $ingredient->default_unit?->value,
                'usageCount' => (int) $ingredient->recipe_ingredients_count,
                'translations' => $ingredient->translations->mapWithKeys(fn (IngredientTranslation $translation): array => [
                    $translation->locale => ['name' => $translation->name, 'plural_name' => $translation->plural_name],
                ]),
            ])),
        ]);
    }

    public function store(SaveIngredientRequest $request, SaveIngredient $save): RedirectResponse
    {
        Gate::authorize('manage-content');

        $save->handle(new Ingredient, $this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.ingredients.saved')]);

        return back();
    }

    public function update(SaveIngredientRequest $request, Ingredient $ingredient, SaveIngredient $save): RedirectResponse
    {
        Gate::authorize('manage-content');

        $save->handle($ingredient, $this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.ingredients.saved')]);

        return back();
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        Gate::authorize('manage-content');

        if ($ingredient->recipeIngredients()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('admin.ingredients.in_use')]);

            return back();
        }

        $ingredient->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.ingredients.deleted')]);

        return back();
    }

    /**
     * @return array{default_unit: string|null, translations: array<string, array{name?: string|null, plural_name?: string|null}|null>}
     */
    private function payload(SaveIngredientRequest $request): array
    {
        /** @var array<string, array{name?: string|null, plural_name?: string|null}|null> $translations */
        $translations = $request->validated('translations');

        return ['default_unit' => $request->validated('default_unit'), 'translations' => $translations];
    }
}
