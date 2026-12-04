<?php

namespace App\Http\Resources;

use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Localization\Localizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A recipe in the author's own list, with the actions they may take.
 *
 * @mixin Recipe
 */
class AccountRecipeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $recipe = $this->resource;
        $user = $request->user();
        $localizer = app(Localizer::class);

        /** @var RecipeTranslation|null $translation */
        $translation = $recipe->translation($localizer->current()) ?? $recipe->translation($recipe->original_locale);

        return [
            'id' => $recipe->id,
            'title' => $translation?->title,
            'status' => $recipe->status->value,
            'rejectionReason' => $recipe->rejection_reason,
            'locales' => $recipe->translations->pluck('locale')->values()->all(),
            'updatedAt' => $recipe->updated_at?->toIso8601String(),
            'publicUrl' => $recipe->isPublished() && $translation
                ? $localizer->route('recipes.show', ['slug' => $translation->slug], $translation->locale, absolute: false)
                : null,
            'can' => [
                'update' => (bool) $user?->can('update', $recipe),
                'submit' => (bool) $user?->can('submit', $recipe),
                'delete' => (bool) $user?->can('delete', $recipe),
            ],
        ];
    }
}
