<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Services\Localization\Localizer;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Categories and their translations, in every site language.
 */
class CategoryController extends Controller
{
    public function index(Localizer $localizer): Response
    {
        Gate::authorize('manage-content');

        $categories = Category::query()
            ->with('translations')
            ->withCount('recipes')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'position' => $category->position,
                'recipesCount' => (int) $category->recipes_count,
                'translations' => $category->translations
                    ->mapWithKeys(fn (CategoryTranslation $translation): array => [
                        $translation->locale => [
                            'name' => $translation->name,
                            'description' => $translation->description,
                            'url' => $localizer->hasLocalizedRoute('categories.show', $translation->locale)
                                ? $localizer->route('categories.show', ['slug' => $translation->slug], $translation->locale, absolute: false)
                                : null,
                        ],
                    ]),
            ]);

        return Inertia::render('admin/categories/index', [
            'categories' => $categories,
            'locales' => $localizer->options(),
            'defaultLocale' => $localizer->default(),
        ]);
    }

    public function store(SaveCategoryRequest $request, SaveCategory $save): RedirectResponse
    {
        Gate::authorize('manage-content');

        $save->handle(new Category, $this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.categories.saved')]);

        return to_route('admin.categories.index');
    }

    public function update(SaveCategoryRequest $request, Category $category, SaveCategory $save): RedirectResponse
    {
        Gate::authorize('manage-content');

        $save->handle($category, $this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.categories.saved')]);

        return to_route('admin.categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('manage-content');

        if ($category->recipes()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('admin.categories.in_use')]);

            return back();
        }

        $category->delete();
        SitemapBuilder::forget();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.categories.deleted')]);

        return to_route('admin.categories.index');
    }

    /**
     * @return array{position: int, translations: array<string, array{name?: string|null, description?: string|null}|null>}
     */
    private function payload(SaveCategoryRequest $request): array
    {
        /** @var array<string, array{name?: string|null, description?: string|null}|null> $translations */
        $translations = $request->validated('translations');

        return ['position' => $request->integer('position'), 'translations' => $translations];
    }
}
