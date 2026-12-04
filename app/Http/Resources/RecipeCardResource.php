<?php

namespace App\Http\Resources;

use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Localization\Localizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Compact recipe representation for listings.
 *
 * @mixin Recipe
 */
class RecipeCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();
        /** @var RecipeTranslation|null $translation */
        $translation = $this->resource->translationOrFallback($locale);
        $cover = $this->resource->coverImage;

        return [
            'id' => $this->resource->id,
            'title' => $translation?->title,
            'summary' => $translation?->summary,
            'url' => app(Localizer::class)->route('recipes.show', ['slug' => $translation?->slug], $translation?->locale, absolute: false),
            'image' => $cover ? [
                'url' => $cover->url(),
                'srcset' => $cover->srcset(),
                'alt' => $cover->translation($locale)->alt ?? $translation?->title,
                'width' => $cover->width,
                'height' => $cover->height,
            ] : null,
            'totalMinutes' => $this->resource->totalMinutes(),
            'difficulty' => $this->resource->difficulty->value,
            'category' => $this->resource->category?->translation($locale)?->name,
            'rating' => $this->resource->ratings_count > 0
                ? ['average' => (float) $this->resource->rating_avg, 'count' => $this->resource->ratings_count]
                : null,
        ];
    }
}
