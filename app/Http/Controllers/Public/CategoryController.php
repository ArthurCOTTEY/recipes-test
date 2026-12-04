<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeCardResource;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Recipe;
use App\Services\Localization\LocalizedAlternates;
use App\Services\Localization\Localizer;
use App\Services\Seo\RecipeSchema;
use App\Services\Seo\SeoMeta;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private Localizer $localizer) {}

    public function index(RecipeSchema $schema): Response
    {
        $locale = $this->localizer->current();

        $recipeCounts = Recipe::query()
            ->published()
            ->translatedIn($locale)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        $categories = Category::query()
            ->translatedIn($locale)
            ->withTranslation($locale)
            ->orderBy('position')
            ->get()
            ->map(function (Category $category) use ($locale, $recipeCounts): array {
                $translation = $category->translation($locale);

                return [
                    'id' => $category->id,
                    'name' => $translation?->name,
                    'description' => $translation?->description,
                    'url' => $this->localizer->route('categories.show', ['slug' => $translation?->slug], absolute: false),
                    'recipesCount' => (int) ($recipeCounts[$category->id] ?? 0),
                ];
            });

        $breadcrumbs = $this->breadcrumbs();

        return Inertia::render('public/categories/index', [
            'categories' => $categories,
            'breadcrumbs' => $breadcrumbs,
            'seo' => SeoMeta::make(__('categories.index.title'), __('categories.index.description'), [
                $schema->breadcrumbs($breadcrumbs),
            ]),
        ]);
    }

    public function show(string $slug, RecipeSchema $schema, LocalizedAlternates $alternates): Response
    {
        $locale = $this->localizer->current();

        $translation = CategoryTranslation::query()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->firstOrFail();

        $category = Category::query()->with('translations')->findOrFail($translation->category_id);

        $alternates->set($category->translations
            ->mapWithKeys(fn (CategoryTranslation $item): array => [
                $item->locale => $this->localizer->route('categories.show', ['slug' => $item->slug, ...request()->only('page')], $item->locale),
            ])
            ->only($this->localizer->codes())
            ->all());

        $recipes = Recipe::query()
            ->published()
            ->translatedIn($locale)
            ->where('category_id', $category->id)
            ->withCardRelations($locale)
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        $breadcrumbs = [
            ...$this->breadcrumbs(),
            ['name' => $translation->name, 'url' => $this->localizer->route('categories.show', ['slug' => $translation->slug])],
        ];

        $page = $recipes->currentPage();

        return Inertia::render('public/categories/show', [
            'category' => [
                'name' => $translation->name,
                'description' => $translation->description,
            ],
            'recipes' => RecipeCardResource::collection($recipes),
            'breadcrumbs' => $breadcrumbs,
            'seo' => SeoMeta::make(
                $translation->name.($page > 1 ? ' — '.__('pagination.page', ['page' => $page]) : ''),
                $translation->description ?: __('categories.show.description', ['category' => $translation->name]),
                [$schema->breadcrumbs($breadcrumbs)],
            ),
        ]);
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function breadcrumbs(): array
    {
        return [
            ['name' => __('nav.home'), 'url' => $this->localizer->route('home')],
            ['name' => __('nav.categories'), 'url' => $this->localizer->route('categories.index')],
        ];
    }
}
