<?php

namespace App\Services\Search;

use App\Enums\Difficulty;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Multilingual recipe search: MySQL FULLTEXT on the translation of the
 * current locale (boolean mode, prefix matching) with a LIKE fallback for
 * short words, plus ingredient names; structured filters on the main table.
 */
class RecipeSearch
{
    /**
     * @param  array{q: string, category: string|null, tag: string|null, difficulty: Difficulty|null, time: int|null, sort: string}  $filters
     * @return LengthAwarePaginator<int, Recipe>
     */
    public function search(string $locale, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $words = $this->words($filters['q']);
        $boolean = $this->booleanQuery($words);

        $query = Recipe::query()
            ->published()
            ->translatedIn($locale)
            ->withCardRelations($locale)
            ->when($words !== [], fn (Builder $query) => $query->where(function (Builder $query) use ($words, $boolean, $locale): void {
                $query->whereHas('translations', function (Builder $translations) use ($words, $boolean, $locale): void {
                    $translations->where('locale', $locale)->where(function (Builder $match) use ($words, $boolean): void {
                        if ($boolean !== '') {
                            $match->whereFullText(['title', 'summary'], $boolean, ['mode' => 'boolean']);
                        }

                        $match->orWhere(function (Builder $like) use ($words): void {
                            foreach ($words as $word) {
                                $like->where('title', 'like', '%'.$this->escapeLike($word).'%');
                            }
                        });
                    });
                })->orWhereHas('ingredients.ingredient.translations', fn (Builder $ingredients) => $ingredients
                    ->where('locale', $locale)
                    ->where(fn (Builder $names) => $names
                        ->where('name', 'like', '%'.$this->escapeLike(implode(' ', $words)).'%')
                        ->orWhere('plural_name', 'like', '%'.$this->escapeLike(implode(' ', $words)).'%')));
            }))
            ->when($filters['category'], fn (Builder $query, string $slug) => $query->whereHas(
                'category.translations',
                fn (Builder $translations) => $translations->where('locale', $locale)->where('slug', $slug),
            ))
            ->when($filters['tag'], fn (Builder $query, string $slug) => $query->whereHas(
                'tags.translations',
                fn (Builder $translations) => $translations->where('locale', $locale)->where('slug', $slug),
            ))
            ->when($filters['difficulty'], fn (Builder $query, Difficulty $difficulty) => $query->where('difficulty', $difficulty))
            ->when($filters['time'], fn (Builder $query, int $minutes) => $query->whereRaw('(prep_minutes + cook_minutes + rest_minutes) <= ?', [$minutes]));

        match ($filters['sort']) {
            'relevance' => $boolean !== ''
                ? $query->orderByDesc(RecipeTranslation::query()
                    ->selectRaw('MATCH(title, summary) AGAINST (? IN BOOLEAN MODE)', [$boolean])
                    ->whereColumn('recipe_id', 'recipes.id')
                    ->where('locale', $locale)
                    ->limit(1))
                : $query->latest('published_at'),
            'rating' => $query->orderByDesc('ratings_count')->orderByDesc('rating_avg'),
            'quickest' => $query->orderByRaw('(prep_minutes + cook_minutes + rest_minutes) asc'),
            default => $query->latest('published_at'),
        };

        return $query->orderByDesc('recipes.id')->paginate($perPage)->withQueryString();
    }

    /**
     * @return list<string>
     */
    private function words(string $query): array
    {
        $clean = (string) preg_replace('/[^\p{L}\p{N}\s\'’-]+/u', ' ', $query);

        return array_slice(array_values(array_filter(preg_split('/[\s\'’-]+/u', $clean) ?: [], fn (string $word): bool => mb_strlen($word) >= 2)), 0, 8);
    }

    /**
     * "+word*" for every word long enough for the FULLTEXT index (InnoDB: 3).
     *
     * @param  list<string>  $words
     */
    private function booleanQuery(array $words): string
    {
        return implode(' ', array_map(
            fn (string $word): string => '+'.$word.'*',
            array_filter($words, fn (string $word): bool => mb_strlen($word) >= 3),
        ));
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
