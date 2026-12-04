<?php

namespace App\Actions\Catalog;

use App\Enums\Unit;
use App\Models\Ingredient;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a catalog ingredient and its names per language.
 * Recipes reference the ingredient, so a rename is visible everywhere.
 */
class SaveIngredient
{
    /**
     * @param  array{default_unit?: string|null, translations: array<string, array{name?: string|null, plural_name?: string|null}|null>}  $data
     */
    public function handle(Ingredient $ingredient, array $data): Ingredient
    {
        DB::transaction(function () use ($ingredient, $data): void {
            $ingredient->default_unit = filled($data['default_unit'] ?? null) ? Unit::from((string) $data['default_unit']) : null;
            $ingredient->save();

            $existing = $ingredient->translations()->get()->keyBy('locale');

            foreach ($data['translations'] as $locale => $values) {
                $name = trim((string) ($values['name'] ?? ''));
                $translation = $existing->get($locale);

                if ($name === '') {
                    $translation?->delete();

                    continue;
                }

                $translation ??= $ingredient->translations()->make(['locale' => $locale]);
                $translation->fill([
                    'name' => $name,
                    'plural_name' => filled($values['plural_name'] ?? null) ? trim((string) $values['plural_name']) : null,
                ])->save();
            }
        });

        return $ingredient;
    }
}
