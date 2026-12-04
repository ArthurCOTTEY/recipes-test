<?php

namespace App\Actions\Ai;

use App\Enums\RecipeSource;
use App\Models\IngredientTranslation;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Writes a validated AI translation. Never overwrites a human translation,
 * and only adds catalogue ingredient names that are missing.
 */
class ApplyRecipeTranslation
{
    /**
     * @param  array{title: string, summary: string, intro: string, tips: string, ingredients: list<array{id: int, name: string, plural_name: string, note: string}>, steps: list<array{id: int, instruction: string}>}  $data
     */
    public function handle(Recipe $recipe, string $locale, array $data): RecipeTranslation
    {
        return DB::transaction(function () use ($recipe, $locale, $data): RecipeTranslation {
            /** @var RecipeTranslation $translation */
            $translation = $recipe->translations()->lockForUpdate()->firstOrNew(['locale' => $locale]);

            if ($translation->exists && $translation->origin !== RecipeSource::Ai->value) {
                throw new RuntimeException("A human translation already exists in {$locale}.");
            }

            $translation->fill([
                'title' => $data['title'],
                'summary' => $data['summary'],
                'intro' => filled($data['intro']) ? $data['intro'] : null,
                'tips' => filled($data['tips']) ? $data['tips'] : null,
                'origin' => RecipeSource::Ai->value,
            ]);

            if ($translation->isDirty('title')) {
                $translation->slug = $translation->uniqueSlug($data['title']);
            }

            $translation->save();

            $lines = $recipe->ingredients()->get()->keyBy('id');

            foreach ($data['ingredients'] as $item) {
                $line = $lines->get($item['id']);

                if ($line === null) {
                    continue;
                }

                $line->translations()->updateOrCreate(['locale' => $locale], ['note' => filled($item['note']) ? $item['note'] : null]);

                $hasName = IngredientTranslation::query()
                    ->where('ingredient_id', $line->ingredient_id)
                    ->where('locale', $locale)
                    ->exists();

                if (! $hasName) {
                    IngredientTranslation::query()->forceCreate([
                        'ingredient_id' => $line->ingredient_id,
                        'locale' => $locale,
                        'name' => Str::lower($item['name']),
                        'plural_name' => filled($item['plural_name']) ? Str::lower($item['plural_name']) : null,
                    ]);
                }
            }

            $steps = $recipe->steps()->get()->keyBy('id');

            foreach ($data['steps'] as $item) {
                $steps->get($item['id'])?->translations()->updateOrCreate(['locale' => $locale], ['instruction' => $item['instruction']]);
            }

            return $translation;
        });
    }
}
