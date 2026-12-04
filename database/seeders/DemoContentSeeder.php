<?php

namespace Database\Seeders;

use App\Enums\RecipeStatus;
use App\Enums\TagType;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Translated demo catalog and recipes (database/seeders/data).
 */
class DemoContentSeeder extends Seeder
{
    /** @var list<string> */
    private const LOCALES = ['fr', 'en', 'es', 'de', 'ru'];

    public function run(User $author): void
    {
        /** @var array{categories: array<string, list<array{0: string, 1: string}>>, tags: array<string, array{0: string, 1: list<string>}>, ingredients: array<string, array{0: string|null, 1: list<array{0: string, 1: string}>}>} $catalog */
        $catalog = require __DIR__.'/data/catalog.php';

        $categories = [];
        $position = 0;

        foreach ($catalog['categories'] as $key => $texts) {
            $category = Category::create(['position' => $position++]);

            foreach (self::LOCALES as $index => $locale) {
                $category->translations()->create([
                    'locale' => $locale,
                    'name' => $texts[$index][0],
                    'description' => $texts[$index][1],
                ]);
            }

            $categories[$key] = $category;
        }

        $tags = [];

        foreach ($catalog['tags'] as $key => [$type, $names]) {
            $tag = Tag::create(['type' => TagType::from($type)]);

            foreach (self::LOCALES as $index => $locale) {
                $tag->translations()->create(['locale' => $locale, 'name' => $names[$index]]);
            }

            $tags[$key] = $tag;
        }

        $ingredients = [];

        foreach ($catalog['ingredients'] as $key => [$unit, $names]) {
            $ingredient = Ingredient::create(['default_unit' => $unit !== null ? Unit::from($unit) : null]);

            foreach (self::LOCALES as $index => $locale) {
                $ingredient->translations()->create([
                    'locale' => $locale,
                    'name' => $names[$index][0],
                    'plural_name' => $names[$index][1],
                ]);
            }

            $ingredients[$key] = $ingredient;
        }

        /** @var list<array<string, mixed>> $recipes */
        $recipes = require __DIR__.'/data/recipes.php';

        foreach ($recipes as $offset => $data) {
            $recipe = new Recipe([
                'category_id' => $categories[$data['category']]->id,
                'original_locale' => $data['original_locale'],
                'difficulty' => $data['difficulty'],
                'prep_minutes' => $data['prep_minutes'],
                'cook_minutes' => $data['cook_minutes'],
                'rest_minutes' => $data['rest_minutes'],
                'servings' => $data['servings'],
            ]);
            $recipe->user_id = $author->id;
            $recipe->status = RecipeStatus::Published;
            $recipe->published_at = now()->subDays(count($recipes) - $offset);
            $recipe->save();

            foreach ($data['translations'] as $locale => $translation) {
                $recipe->translations()->create(['locale' => $locale, ...$translation]);
            }

            foreach ($data['ingredients'] as $index => $line) {
                [$key, $quantity, $unit] = $line;
                $notes = $line[3] ?? [];

                $recipeIngredient = $recipe->ingredients()->create([
                    'ingredient_id' => $ingredients[$key]->id,
                    'quantity' => $quantity,
                    'unit' => $unit !== null ? Unit::from($unit) : null,
                    'position' => $index + 1,
                    'is_optional' => $line[4] ?? false,
                ]);

                foreach (self::LOCALES as $locale) {
                    $recipeIngredient->translations()->create(['locale' => $locale, 'note' => $notes[$locale] ?? null]);
                }
            }

            foreach ($data['steps'] as $index => [$duration, $instructions]) {
                $step = $recipe->steps()->create(['position' => $index + 1, 'duration_minutes' => $duration]);

                foreach ($instructions as $locale => $instruction) {
                    $step->translations()->create(['locale' => $locale, 'instruction' => $instruction]);
                }
            }

            $recipe->tags()->attach(array_map(fn (string $tag): int => $tags[$tag]->id, $data['tags']));
        }
    }
}
