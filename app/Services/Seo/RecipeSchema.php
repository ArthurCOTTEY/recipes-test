<?php

namespace App\Services\Seo;

use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\RecipeIngredient;
use App\Models\RecipeStep;
use App\Services\Recipes\IngredientFormatter;

/**
 * Schema.org "Recipe" and "BreadcrumbList" graphs. Ratings are only
 * exposed when real ratings exist; nutrition is never invented.
 */
class RecipeSchema
{
    public function __construct(private IngredientFormatter $formatter) {}

    /**
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @return list<array<string, mixed>>
     */
    public function graphs(Recipe $recipe, string $locale, string $url, array $breadcrumbs): array
    {
        $translation = $recipe->translation($locale);
        $images = $recipe->images->filter(fn (RecipeImage $image): bool => $image->isProcessed())->map(fn (RecipeImage $image): string => $image->url())->values()->all();

        $schema = array_filter([
            '@type' => 'Recipe',
            'name' => $translation?->title,
            'description' => $translation?->summary,
            'url' => $url,
            'inLanguage' => $locale,
            'image' => $images ?: null,
            'author' => ['@type' => 'Person', 'name' => $recipe->author->name],
            'datePublished' => $recipe->published_at?->toDateString(),
            'prepTime' => $this->duration($recipe->prep_minutes),
            'cookTime' => $this->duration($recipe->cook_minutes),
            'totalTime' => $this->duration($recipe->totalMinutes()),
            'recipeYield' => (string) $recipe->servings,
            'recipeCategory' => $recipe->category?->translation($locale)?->name,
            'recipeCuisine' => $recipe->tags->where('type.value', 'cuisine')->map(fn ($tag) => $tag->translation($locale)?->name)->filter()->first(),
            'keywords' => $recipe->tags->map(fn ($tag) => $tag->translation($locale)?->name)->filter()->implode(', ') ?: null,
            'recipeIngredient' => $recipe->ingredients
                ->map(fn (RecipeIngredient $line): string => $this->formatter->line($line, $locale))
                ->values()->all(),
            'recipeInstructions' => $recipe->steps
                ->map(fn (RecipeStep $step): array => [
                    '@type' => 'HowToStep',
                    'position' => $step->position,
                    'text' => $step->translation($locale)?->instruction,
                ])->values()->all(),
            'aggregateRating' => $recipe->ratings_count > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $recipe->rating_avg,
                'ratingCount' => $recipe->ratings_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
        ], fn ($value) => $value !== null);

        return [$schema, $this->breadcrumbs($breadcrumbs)];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], $items, array_keys($items)),
        ];
    }

    private function duration(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return 'PT'.($hours > 0 ? "{$hours}H" : '').($rest > 0 ? "{$rest}M" : '');
    }
}
