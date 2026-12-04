<?php

namespace App\Actions\Recipes;

use App\Enums\RecipeStatus;
use App\Enums\Unit;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Models\SlugRedirect;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a recipe from content written in one locale.
 *
 * Shared data (quantities, units, durations, servings) is written on the
 * main tables; texts only on the translation of the given locale, so the
 * other translations keep their own wording. A changed title on a published
 * recipe keeps its former URL alive through a 301 redirect.
 */
class SaveRecipe
{
    public function handle(User $author, RecipeInput $input, ?Recipe $recipe = null): Recipe
    {
        return DB::transaction(function () use ($author, $input, $recipe): Recipe {
            $recipe ??= new Recipe([
                'original_locale' => $input->locale,
            ]);

            if (! $recipe->exists) {
                $recipe->user_id = $author->id;
                $recipe->status = RecipeStatus::Draft;
            }

            $recipe->fill([
                'category_id' => $input->categoryId,
                'difficulty' => $input->difficulty,
                'prep_minutes' => $input->prepMinutes,
                'cook_minutes' => $input->cookMinutes,
                'rest_minutes' => $input->restMinutes,
                'servings' => $input->servings,
            ])->save();

            $this->saveTranslation($recipe, $input);
            $this->syncIngredients($recipe, $input->locale, $input->ingredients);
            $this->syncSteps($recipe, $input->locale, $input->steps);
            $recipe->tags()->sync($input->tags);

            return $recipe;
        });
    }

    private function saveTranslation(Recipe $recipe, RecipeInput $input): void
    {
        $locale = $input->locale;

        /** @var RecipeTranslation $translation */
        $translation = $recipe->translations()->firstOrNew(['locale' => $locale]);
        $formerSlug = $translation->exists ? $translation->slug : null;

        $translation->fill([
            'title' => $input->title,
            'summary' => $input->summary,
            'intro' => $input->intro,
            'tips' => $input->tips,
        ]);

        if ($translation->isDirty('title')) {
            $translation->slug = $translation->uniqueSlug($input->title);
        }

        $translation->save();

        if ($formerSlug !== null && $formerSlug !== $translation->slug && $recipe->published_at !== null) {
            SlugRedirect::query()->updateOrCreate(
                ['model_type' => 'recipe', 'locale' => $locale, 'old_slug' => $formerSlug],
                ['model_id' => $recipe->id],
            );
        }

        SlugRedirect::query()
            ->where(['model_type' => 'recipe', 'locale' => $locale, 'old_slug' => $translation->slug])
            ->delete();
    }

    /**
     * @param  list<array{id: int|null, ingredient_id: int, quantity: string|null, unit: Unit|null, note: string|null, is_optional: bool}>  $lines
     */
    private function syncIngredients(Recipe $recipe, string $locale, array $lines): void
    {
        $existing = $recipe->ingredients()->get()->keyBy('id');
        $kept = [];

        foreach ($lines as $index => $line) {
            $model = $existing->get($line['id'] ?? 0) ?? $recipe->ingredients()->make();

            $model->fill([
                'ingredient_id' => $line['ingredient_id'],
                'quantity' => $line['quantity'],
                'unit' => $line['unit'],
                'position' => $index + 1,
                'is_optional' => $line['is_optional'],
            ])->save();

            $model->translations()->updateOrCreate(['locale' => $locale], ['note' => $line['note']]);
            $kept[] = $model->id;
        }

        $recipe->ingredients()->whereKeyNot($kept)->delete();
    }

    /**
     * @param  list<array{id: int|null, instruction: string, duration_minutes: int|null}>  $steps
     */
    private function syncSteps(Recipe $recipe, string $locale, array $steps): void
    {
        $existing = $recipe->steps()->get()->keyBy('id');
        $kept = [];

        foreach ($steps as $index => $step) {
            $model = $existing->get($step['id'] ?? 0) ?? $recipe->steps()->make();

            $model->fill([
                'position' => $index + 1,
                'duration_minutes' => $step['duration_minutes'],
            ])->save();

            $model->translations()->updateOrCreate(['locale' => $locale], ['instruction' => $step['instruction']]);
            $kept[] = $model->id;
        }

        $recipe->steps()->whereKeyNot($kept)->delete();
    }
}
