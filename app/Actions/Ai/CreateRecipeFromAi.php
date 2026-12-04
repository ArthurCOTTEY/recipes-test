<?php

namespace App\Actions\Ai;

use App\Actions\Recipes\RecipeInput;
use App\Actions\Recipes\SaveRecipe;
use App\Enums\Difficulty;
use App\Enums\RecipeSource;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\IngredientTranslation;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stores a validated AI recipe as a draft attributed to the editorial account,
 * reusing catalogue ingredients, categories and tags when they exist.
 */
class CreateRecipeFromAi
{
    public function __construct(private SaveRecipe $saveRecipe) {}

    /**
     * @param  array{title: string, summary: string, intro: string, tips: string, difficulty: string, prep_minutes: int, cook_minutes: int, rest_minutes: int, servings: int, category: string, tags: list<string>, ingredients: list<array{name: string, plural_name: string, quantity: float|int|null, unit: string|null, note: string, optional: bool}>, steps: list<array{instruction: string, duration_minutes: int|null}>}  $data
     */
    public function handle(User $author, string $locale, array $data): Recipe
    {
        return DB::transaction(function () use ($author, $locale, $data): Recipe {
            $input = new RecipeInput(
                locale: $locale,
                title: $data['title'],
                summary: $data['summary'],
                intro: filled($data['intro']) ? $data['intro'] : null,
                tips: filled($data['tips']) ? $data['tips'] : null,
                categoryId: $this->categoryId($locale, $data['category']),
                difficulty: Difficulty::from($data['difficulty']),
                prepMinutes: $data['prep_minutes'],
                cookMinutes: $data['cook_minutes'],
                restMinutes: $data['rest_minutes'],
                servings: $data['servings'],
                tags: $this->tagIds($locale, $data['tags']),
                ingredients: array_map(fn (array $line): array => [
                    'id' => null,
                    'ingredient_id' => $this->ingredientId($locale, $line['name'], $line['plural_name'], $line['unit']),
                    'quantity' => $line['quantity'] === null ? null : (string) round((float) $line['quantity'], 3),
                    'unit' => $line['unit'] === null ? null : Unit::from($line['unit']),
                    'note' => filled($line['note']) ? $line['note'] : null,
                    'is_optional' => $line['optional'],
                ], $data['ingredients']),
                steps: array_map(fn (array $step): array => [
                    'id' => null,
                    'instruction' => $step['instruction'],
                    'duration_minutes' => $step['duration_minutes'],
                ], $data['steps']),
            );

            $recipe = $this->saveRecipe->handle($author, $input);
            $recipe->forceFill(['source' => RecipeSource::Ai])->save();
            $recipe->translations()->where('locale', $locale)->update(['origin' => RecipeSource::Ai->value]);

            return $recipe;
        });
    }

    private function categoryId(string $locale, string $slug): ?int
    {
        if ($slug === '') {
            return null;
        }

        return Category::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale)->where('slug', $slug))
            ->value('id');
    }

    /**
     * @param  list<string>  $slugs
     * @return list<int>
     */
    private function tagIds(string $locale, array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        return array_values(Tag::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale)->whereIn('slug', $slugs))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    private function ingredientId(string $locale, string $name, string $pluralName, ?string $unit): int
    {
        $name = Str::lower($name);
        $slug = Str::slug($name, '-', $locale);

        $existing = IngredientTranslation::query()
            ->where('locale', $locale)
            ->where(fn ($query) => $query->where('slug', $slug)->orWhere('name', $name))
            ->value('ingredient_id');

        if ($existing !== null) {
            return (int) $existing;
        }

        $ingredient = Ingredient::query()->create(['default_unit' => $unit]);
        $ingredient->translations()->create([
            'locale' => $locale,
            'name' => $name,
            'plural_name' => filled($pluralName) ? Str::lower($pluralName) : null,
        ]);

        return $ingredient->id;
    }
}
