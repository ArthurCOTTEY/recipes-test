<?php

namespace App\Http\Controllers\Public;

use App\Enums\RecipeStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeCardResource;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Models\SlugRedirect;
use App\Services\Community\RecipeCommunityData;
use App\Services\Localization\LocalizedAlternates;
use App\Services\Localization\Localizer;
use App\Services\Seo\RecipeSchema;
use App\Services\Seo\SeoMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecipeController extends Controller
{
    public function __construct(private Localizer $localizer) {}

    public function index(Request $request, RecipeSchema $schema): Response
    {
        $recipes = Recipe::query()
            ->published()
            ->translatedIn()
            ->withCardRelations()
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        $page = $recipes->currentPage();
        $title = __('recipes.index.title').($page > 1 ? ' — '.__('pagination.page', ['page' => $page]) : '');

        return Inertia::render('public/recipes/index', [
            'recipes' => RecipeCardResource::collection($recipes),
            'seo' => SeoMeta::make($title, __('recipes.index.description'), [
                $schema->breadcrumbs($this->breadcrumbs()),
            ]),
            'breadcrumbs' => $this->breadcrumbs(),
        ]);
    }

    public function show(Request $request, string $slug, RecipeSchema $schema, LocalizedAlternates $alternates, RecipeCommunityData $community): Response|RedirectResponse
    {
        $locale = $this->localizer->current();

        $translation = RecipeTranslation::query()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->first();

        if ($translation === null) {
            return $this->redirectFromFormerSlug($slug, $locale);
        }

        $recipe = Recipe::query()
            ->published()
            ->withPageRelations($locale)
            ->find($translation->recipe_id);

        if ($recipe === null) {
            $isArchived = Recipe::query()
                ->whereKey($translation->recipe_id)
                ->where('status', RecipeStatus::Archived)
                ->exists();

            abort($isArchived ? 410 : 404);
        }

        $urls = $recipe->translations
            ->mapWithKeys(fn (RecipeTranslation $item): array => [
                $item->locale => $this->localizer->route('recipes.show', ['slug' => $item->slug], $item->locale),
            ])
            ->only($this->localizer->codes())
            ->all();

        $alternates->set($urls);

        $category = $recipe->category?->translation($locale);
        $breadcrumbs = [
            ...$this->breadcrumbs(),
            ...($category ? [['name' => $category->name, 'url' => $this->localizer->route('categories.show', ['slug' => $category->slug])]] : []),
            ['name' => $translation->title, 'url' => $urls[$locale]],
        ];

        $cover = $recipe->images->firstWhere('is_cover', true) ?? $recipe->images->first();

        return Inertia::render('public/recipes/show', [
            'recipe' => (new RecipeResource($recipe))->resolve(),
            'breadcrumbs' => $breadcrumbs,
            'comments' => $community->comments($recipe, $request->user()),
            'viewer' => $community->viewer($recipe, $request->user()),
            'seo' => SeoMeta::make(
                $translation->seo_title ?: $translation->title,
                $translation->seo_description ?: $translation->summary,
                $schema->graphs($recipe, $locale, $urls[$locale], $breadcrumbs),
            )->withType('article')->withImage($cover?->url()),
        ]);
    }

    /**
     * Permanent redirect for a slug that was changed, otherwise 404.
     */
    private function redirectFromFormerSlug(string $slug, string $locale): RedirectResponse
    {
        $redirect = SlugRedirect::query()
            ->where('model_type', 'recipe')
            ->where('locale', $locale)
            ->where('old_slug', $slug)
            ->first();

        $current = $redirect
            ? RecipeTranslation::query()->where('recipe_id', $redirect->model_id)->where('locale', $locale)->value('slug')
            : null;

        abort_if($current === null, 404);

        return redirect()->to($this->localizer->route('recipes.show', ['slug' => $current]), 301);
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function breadcrumbs(): array
    {
        return [
            ['name' => __('nav.home'), 'url' => $this->localizer->route('home')],
            ['name' => __('nav.recipes'), 'url' => $this->localizer->route('recipes.index')],
        ];
    }
}
