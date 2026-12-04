<?php

namespace App\Http\Resources;

use App\Enums\RecipeSource;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Localization\Localizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A recipe waiting in the moderation queue.
 *
 * @mixin Recipe
 */
class ReviewRecipeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $recipe = $this->resource;

        /** @var RecipeTranslation|null $translation */
        $translation = $recipe->translation(app(Localizer::class)->current()) ?? $recipe->translation($recipe->original_locale);

        return [
            'id' => $recipe->id,
            'title' => $translation?->title,
            'summary' => $translation?->summary,
            'author' => $recipe->author->name,
            'source' => $recipe->source->value,
            'originalLocale' => $recipe->original_locale,
            'submittedAt' => $recipe->updated_at?->toIso8601String(),
            'previewUrl' => route('account.recipes.preview', $recipe, absolute: false),
            'quality' => $recipe->source === RecipeSource::Ai
                ? $recipe->aiGenerations->sortByDesc('id')->first()?->quality_report
                : null,
        ];
    }
}
