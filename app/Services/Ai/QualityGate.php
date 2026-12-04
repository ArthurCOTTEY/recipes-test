<?php

namespace App\Services\Ai;

use App\Models\Recipe;
use App\Models\RecipeTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Automatic checks an AI recipe must pass before it may be published without
 * a human review.
 */
class QualityGate
{
    /**
     * @param  list<string>  $requiredLocales
     * @return array{passed: bool, checks: list<array{key: string, passed: bool, detail: string}>}
     */
    public function evaluate(Recipe $recipe, array $requiredLocales = []): array
    {
        $recipe->load(['translations', 'ingredients.translations', 'steps.translations']);
        /** @var array<string, mixed> $bounds */
        $bounds = config('ai.quality');
        $checks = [];

        $ingredients = $recipe->ingredients->count();
        $checks[] = $this->check('ingredients_count', $ingredients >= $bounds['min_ingredients'] && $ingredients <= $bounds['max_ingredients'], (string) $ingredients);

        $steps = $recipe->steps->count();
        $checks[] = $this->check('steps_count', $steps >= $bounds['min_steps'] && $steps <= $bounds['max_steps'], (string) $steps);

        $total = $recipe->totalMinutes();
        $checks[] = $this->check('total_time', $total > 0 && $total <= $bounds['max_total_minutes'], "{$total} min");

        $checks[] = $this->check('servings', $recipe->servings >= $bounds['min_servings'] && $recipe->servings <= $bounds['max_servings'], (string) $recipe->servings);

        $incoherent = $recipe->ingredients->filter(fn ($line): bool => $line->unit !== null && ($line->quantity === null || (float) $line->quantity <= 0))->count();
        $checks[] = $this->check('quantities', $incoherent === 0, "{$incoherent}");

        /** @var RecipeTranslation|null $source */
        $source = $recipe->translations->firstWhere('locale', $recipe->original_locale);
        $checks[] = $this->check('source_text_lengths', $source !== null
            && mb_strlen($source->title) <= 90
            && mb_strlen($source->summary) >= 30, $source ? mb_strlen($source->title).'/'.mb_strlen($source->summary) : 'missing');

        $duplicate = $source ? $this->duplicateOf($recipe, $source) : null;
        $checks[] = $this->check('unique_title', $duplicate === null, $duplicate ?? '');

        $forbidden = $this->forbiddenMatches($recipe, $bounds['forbidden_patterns']);
        $checks[] = $this->check('forbidden_content', $forbidden === [], implode(', ', $forbidden));

        $missing = array_values(array_filter($requiredLocales, fn (string $locale): bool => ! $this->isFullyTranslated($recipe, $locale)));
        $checks[] = $this->check('translations', $missing === [], implode(', ', $missing));

        return [
            'passed' => collect($checks)->every(fn (array $check): bool => $check['passed']),
            'checks' => $checks,
        ];
    }

    /**
     * @return array{key: string, passed: bool, detail: string}
     */
    private function check(string $key, bool $passed, string $detail): array
    {
        return ['key' => $key, 'passed' => $passed, 'detail' => $detail];
    }

    private function duplicateOf(Recipe $recipe, RecipeTranslation $source): ?string
    {
        $base = Str::slug($source->title, '-', $source->locale);
        $normalized = Str::lower(Str::ascii($source->title));

        $candidates = RecipeTranslation::query()
            ->where('locale', $source->locale)
            ->where('recipe_id', '!=', $recipe->id)
            ->where(fn ($query) => $query
                ->where('slug', $base)
                ->orWhere('slug', 'like', $base.'-%')
                ->orWhereFullText(['title', 'summary'], $source->title))
            ->limit(10)
            ->pluck('title');

        foreach ($candidates as $title) {
            similar_text($normalized, Str::lower(Str::ascii((string) $title)), $percent);

            if ($percent >= 85) {
                return (string) $title;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $patterns
     * @return list<string>
     */
    private function forbiddenMatches(Recipe $recipe, array $patterns): array
    {
        $texts = $recipe->translations
            ->flatMap(fn (RecipeTranslation $translation): array => [$translation->title, $translation->summary, $translation->intro, $translation->tips])
            ->merge($recipe->steps->flatMap(fn ($step) => $step->translations->pluck('instruction')))
            ->merge($recipe->ingredients->flatMap(fn ($line) => $line->translations->pluck('note')))
            ->filter()
            ->implode("\n");

        return array_values(array_filter($patterns, fn (string $pattern): bool => preg_match($pattern, $texts) === 1));
    }

    private function isFullyTranslated(Recipe $recipe, string $locale): bool
    {
        if (! $recipe->translations->contains('locale', $locale)) {
            return false;
        }

        $stepsDone = $recipe->steps->every(fn ($step): bool => $step->translations->contains('locale', $locale));
        $ingredientNames = DB::table('ingredient_translations')
            ->whereIn('ingredient_id', $recipe->ingredients->pluck('ingredient_id'))
            ->where('locale', $locale)
            ->distinct()
            ->count('ingredient_id');

        return $stepsDone && $ingredientNames === $recipe->ingredients->pluck('ingredient_id')->unique()->count();
    }
}
