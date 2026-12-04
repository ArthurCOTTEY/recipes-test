<?php

namespace App\Services\Recipes;

use App\Enums\Difficulty;
use App\Enums\Unit;
use App\Models\AiGeneration;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\RecipeIngredient;
use App\Models\RecipeStep;
use App\Models\Tag;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Localization\Localizer;

/**
 * Props of the recipe editor: catalog options labelled in the interface
 * locale and the recipe content in the locale being edited.
 */
class RecipeEditorData
{
    public function __construct(
        private Localizer $localizer,
        private IngredientFormatter $formatter,
    ) {}

    /**
     * @return array{
     *     categories: array<int, array{value: int, label: string}>,
     *     tags: array<int, array{value: int, label: string, type: string}>,
     *     ingredients: array<int, array{value: int, label: string}>,
     *     units: list<array{value: string, label: string}>,
     *     difficulties: list<string>,
     *     locales: list<array{code: string, native: string}>,
     * }
     */
    public function options(): array
    {
        $locale = $this->localizer->current();
        $label = fn ($model): string => (string) $model->translationOrFallback($locale)?->name;

        return [
            'categories' => Category::query()->with('translations')->orderBy('position')->get()
                ->map(fn (Category $category): array => ['value' => $category->id, 'label' => $label($category)])
                ->values()->all(),
            'tags' => Tag::query()->with('translations')->get()
                ->map(fn (Tag $tag): array => ['value' => $tag->id, 'label' => $label($tag), 'type' => $tag->type->value])
                ->sortBy('label')->values()->all(),
            'ingredients' => Ingredient::query()->with('translations')->get()
                ->map(fn (Ingredient $ingredient): array => ['value' => $ingredient->id, 'label' => $label($ingredient)])
                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
            'units' => array_map(function (Unit $unit) use ($locale): array {
                $forms = $this->formatter->unitForms($unit, $locale);

                return ['value' => $unit->value, 'label' => $forms['one'] ?? $forms['other']];
            }, Unit::cases()),
            'difficulties' => array_map(fn (Difficulty $difficulty): string => $difficulty->value, Difficulty::cases()),
            'locales' => $this->localizer->options(),
        ];
    }

    /**
     * Editable content of a recipe in one locale. Texts are empty when the
     * translation does not exist yet; shared data is always filled.
     *
     * @return array<string, mixed>
     */
    public function form(Recipe $recipe, string $locale): array
    {
        $recipe->loadMissing(['translations', 'tags', 'ingredients.translations', 'steps.translations']);
        $translation = $recipe->translation($locale);

        return [
            'locale' => $locale,
            'title' => $translation->title ?? '',
            'summary' => $translation->summary ?? '',
            'intro' => $translation->intro ?? '',
            'tips' => $translation->tips ?? '',
            'category_id' => $recipe->category_id,
            'difficulty' => $recipe->difficulty->value,
            'prep_minutes' => $recipe->prep_minutes,
            'cook_minutes' => $recipe->cook_minutes,
            'rest_minutes' => $recipe->rest_minutes,
            'servings' => $recipe->servings,
            'tags' => $recipe->tags->pluck('id')->all(),
            'ingredients' => $recipe->ingredients->map(fn (RecipeIngredient $line): array => [
                'id' => $line->id,
                'ingredient_id' => $line->ingredient_id,
                'quantity' => $line->quantity !== null ? (float) $line->quantity : null,
                'unit' => $line->unit?->value,
                'note' => $line->translation($locale)->note ?? '',
                'is_optional' => (bool) $line->is_optional,
            ])->values()->all(),
            'steps' => $recipe->steps->map(fn (RecipeStep $step): array => [
                'id' => $step->id,
                'instruction' => $step->translation($locale)->instruction ?? '',
                'duration_minutes' => $step->duration_minutes,
            ])->values()->all(),
        ];
    }

    /**
     * Photos of the recipe with their alternative text in the edited locale.
     *
     * @return array<int, array{id: int, url: string|null, alt: string, isCover: bool, processing: bool}>
     */
    public function images(Recipe $recipe, string $locale): array
    {
        return $recipe->images()->with('translations')->get()
            ->map(fn (RecipeImage $image): array => [
                'id' => $image->id,
                'url' => $image->isProcessed() ? $image->url() : null,
                'alt' => (string) $image->translation($locale)?->alt,
                'isCover' => $image->is_cover,
                'processing' => ! $image->isProcessed(),
            ])->values()->all();
    }

    /**
     * Empty form for a new recipe written in the given locale.
     *
     * @return array<string, mixed>
     */
    public function blank(string $locale): array
    {
        return [
            'locale' => $locale,
            'title' => '',
            'summary' => '',
            'intro' => '',
            'tips' => '',
            'category_id' => null,
            'difficulty' => Difficulty::Easy->value,
            'prep_minutes' => 15,
            'cook_minutes' => 0,
            'rest_minutes' => 0,
            'servings' => 4,
            'tags' => [],
            'ingredients' => [],
            'steps' => [],
        ];
    }

    /**
     * AI assistance state of the recipe (editors only).
     *
     * @return array{unavailableReason: string|null, generations: list<array{id: int, type: string, status: string, locale: string|null, error: string|null, createdAt: string|null}>}
     */
    public function ai(Recipe $recipe): array
    {
        return [
            'unavailableReason' => app(AiProvider::class)->unavailableReason(),
            'generations' => array_values(AiGeneration::query()
                ->whereMorphedTo('subject', $recipe)
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(fn (AiGeneration $generation): array => [
                    'id' => $generation->id,
                    'type' => $generation->type->value,
                    'status' => $generation->status->value,
                    'locale' => $generation->locale,
                    'error' => $generation->error,
                    'createdAt' => $generation->created_at?->toIso8601String(),
                ])
                ->all()),
        ];
    }
}
