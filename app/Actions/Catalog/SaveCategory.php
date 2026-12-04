<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a category and its translations. Existing slugs are kept
 * when a name changes so that public URLs stay stable; a translation left
 * empty is removed (the default language is always required).
 */
class SaveCategory
{
    /**
     * @param  array{position: int, translations: array<string, array{name?: string|null, description?: string|null}|null>}  $data
     */
    public function handle(Category $category, array $data): Category
    {
        DB::transaction(function () use ($category, $data): void {
            $category->position = $data['position'];
            $category->save();

            $existing = $category->translations()->get()->keyBy('locale');

            foreach ($data['translations'] as $locale => $values) {
                $name = trim((string) ($values['name'] ?? ''));
                $translation = $existing->get($locale);

                if ($name === '') {
                    $translation?->delete();

                    continue;
                }

                $translation ??= $category->translations()->make(['locale' => $locale]);
                $translation->fill([
                    'name' => $name,
                    'description' => filled($values['description'] ?? null) ? trim((string) $values['description']) : null,
                ])->save();
            }
        });

        SitemapBuilder::forget();

        return $category;
    }
}
