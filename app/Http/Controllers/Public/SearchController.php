<?php

namespace App\Http\Controllers\Public;

use App\Enums\Difficulty;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRecipesRequest;
use App\Http\Resources\RecipeCardResource;
use App\Models\Category;
use App\Models\Tag;
use App\Services\Localization\Localizer;
use App\Services\Search\RecipeSearch;
use App\Services\Seo\RecipeSchema;
use App\Services\Seo\SeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Localized recipe search. Result pages are never indexed: only the bare
 * search page is, with a canonical URL without parameters.
 */
class SearchController extends Controller
{
    public function __invoke(SearchRecipesRequest $request, RecipeSearch $search, Localizer $localizer, RecipeSchema $schema): Response
    {
        $locale = $localizer->current();
        $filters = $request->filters();
        $recipes = $search->search($locale, $filters);

        $url = $localizer->route('search');
        $breadcrumbs = [
            ['name' => __('nav.home'), 'url' => $localizer->route('home')],
            ['name' => __('search.title'), 'url' => $url],
        ];

        $hasCriteria = collect($filters)->except('sort')->filter()->isNotEmpty() || $request->query->count() > 0;

        $seo = SeoMeta::make(
            $filters['q'] !== '' ? __('search.results_for', ['query' => $filters['q']]) : __('search.title'),
            __('search.description'),
            [$schema->breadcrumbs($breadcrumbs)],
        );
        $seo->canonical = $url;

        return Inertia::render('public/search', [
            'filters' => [
                'q' => $filters['q'],
                'category' => $filters['category'],
                'tag' => $filters['tag'],
                'difficulty' => $filters['difficulty']?->value,
                'time' => $filters['time'],
                'sort' => $filters['sort'],
            ],
            'options' => [
                'categories' => $this->options(Category::query(), $locale),
                'tags' => $this->options(Tag::query(), $locale),
                'difficulties' => array_column(Difficulty::cases(), 'value'),
                'times' => SearchRecipesRequest::MAX_MINUTES,
                'sorts' => SearchRecipesRequest::SORTS,
            ],
            'action' => $localizer->route('search', absolute: false),
            'recipes' => RecipeCardResource::collection($recipes),
            'breadcrumbs' => $breadcrumbs,
            'seo' => $seo->noindex($hasCriteria),
        ]);
    }

    /**
     * @template TModel of Category|Tag
     *
     * @param  Builder<TModel>  $query
     * @return list<array{value: string, label: string}>
     */
    private function options($query, string $locale): array
    {
        return array_values($query
            ->translatedIn($locale)
            ->withTranslation($locale)
            ->get()
            ->map(function (Category|Tag $model) use ($locale): ?array {
                $translation = $model->translation($locale);

                return $translation ? ['value' => $translation->slug, 'label' => $translation->name] : null;
            })
            ->filter()
            ->sortBy('label')
            ->all());
    }
}
