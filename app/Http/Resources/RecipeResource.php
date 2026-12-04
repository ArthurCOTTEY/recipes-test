<?php

namespace App\Http\Resources;

use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\RecipeIngredient;
use App\Models\RecipeStep;
use App\Models\Tag;
use App\Services\Localization\Localizer;
use App\Services\Recipes\IngredientFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full recipe representation for the public recipe page.
 *
 * @mixin Recipe
 */
class RecipeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();
        $formatter = app(IngredientFormatter::class);
        $recipe = $this->resource;
        $translation = $recipe->translation($locale);

        return [
            'id' => $recipe->id,
            'title' => $translation?->title,
            'summary' => $translation?->summary,
            'intro' => $translation?->intro,
            'tips' => $translation?->tips,
            'difficulty' => $recipe->difficulty->value,
            'source' => $recipe->source->value,
            'prepMinutes' => $recipe->prep_minutes,
            'cookMinutes' => $recipe->cook_minutes,
            'restMinutes' => $recipe->rest_minutes,
            'totalMinutes' => $recipe->totalMinutes(),
            'servings' => $recipe->servings,
            'publishedAt' => $recipe->published_at?->toIso8601String(),
            'author' => [
                'name' => $recipe->author->name,
                'username' => $recipe->author->username,
                'url' => $recipe->author->username
                    ? app(Localizer::class)->route('cooks.show', ['username' => $recipe->author->username], absolute: false)
                    : null,
            ],
            'images' => $recipe->images->filter(fn (RecipeImage $image): bool => $image->isProcessed())->map(fn (RecipeImage $image): array => [
                'url' => $image->url(),
                'srcset' => $image->srcset(),
                'alt' => $image->translation($locale)->alt ?? $translation?->title,
                'width' => $image->width,
                'height' => $image->height,
                'isCover' => $image->is_cover,
            ])->values()->all(),
            'ingredients' => $recipe->ingredients->map(function (RecipeIngredient $line) use ($formatter, $locale): array {
                $lineTranslation = $line->translation($locale);

                return [
                    'id' => $line->id,
                    'quantity' => $line->quantity !== null ? (float) $line->quantity : null,
                    'unitForms' => $line->unit !== null ? $formatter->unitForms($line->unit, $locale) : null,
                    'name' => $formatter->name($line, $locale),
                    'note' => $lineTranslation?->note,
                    'group' => $lineTranslation?->group_label,
                    'isOptional' => (bool) $line->is_optional,
                ];
            })->values()->all(),
            'steps' => $recipe->steps->map(fn (RecipeStep $step): array => [
                'id' => $step->id,
                'position' => $step->position,
                'instruction' => $step->translation($locale)?->instruction,
                'durationMinutes' => $step->duration_minutes,
            ])->values()->all(),
            'tags' => $recipe->tags->map(fn (Tag $tag): array => [
                'name' => $tag->translation($locale)?->name,
                'type' => $tag->type->value,
            ])->filter(fn (array $tag): bool => $tag['name'] !== null)->values()->all(),
            'favoritesCount' => $recipe->favorites_count,
            'commentsCount' => $recipe->comments_count,
            'rating' => $recipe->ratings_count > 0
                ? ['average' => (float) $recipe->rating_avg, 'count' => $recipe->ratings_count]
                : null,
        ];
    }
}
