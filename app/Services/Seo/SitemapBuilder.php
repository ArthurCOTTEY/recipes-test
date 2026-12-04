<?php

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Models\User;
use App\Services\Localization\Localizer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use XMLWriter;

/**
 * XML sitemaps: an index plus one sitemap per locale, each URL listing its
 * translated alternates (hreflang + x-default). Cached, cleared on publication.
 */
class SitemapBuilder
{
    public const CACHE_TTL = 3600;

    public function __construct(private Localizer $localizer) {}

    public static function cacheKey(string $locale): string
    {
        return "sitemap.{$locale}";
    }

    public static function forget(): void
    {
        foreach (app(Localizer::class)->codes() as $locale) {
            Cache::forget(self::cacheKey($locale));
        }
    }

    public function index(): string
    {
        $xml = $this->document();
        $xml->startElement('sitemapindex');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $lastModified = Recipe::query()->published()->max('updated_at');

        foreach ($this->localizer->codes() as $locale) {
            $xml->startElement('sitemap');
            $xml->writeElement('loc', route('sitemaps.locale', ['locale' => $locale]));

            if (is_string($lastModified)) {
                $xml->writeElement('lastmod', date(DATE_ATOM, (int) strtotime($lastModified)));
            }

            $xml->endElement();
        }

        $xml->endElement();

        return $xml->outputMemory();
    }

    public function forLocale(string $locale): string
    {
        return Cache::remember(self::cacheKey($locale), self::CACHE_TTL, fn (): string => $this->build($locale));
    }

    private function build(string $locale): string
    {
        $xml = $this->document();
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');

        foreach (['home', 'recipes.index', 'categories.index'] as $name) {
            $this->url($xml, $locale, $this->allLocales($name));
        }

        Recipe::query()
            ->published()
            ->translatedIn($locale)
            ->with(['translations', 'coverImage'])
            ->orderBy('id')
            ->chunk(500, function ($recipes) use ($xml, $locale): void {
                foreach ($recipes as $recipe) {
                    $urls = $recipe->translations
                        ->filter(fn (RecipeTranslation $translation): bool => $this->localizer->isSupported($translation->locale))
                        ->mapWithKeys(fn (RecipeTranslation $translation): array => [
                            $translation->locale => $this->localizer->route('recipes.show', ['slug' => $translation->slug], $translation->locale),
                        ])
                        ->all();

                    $translation = $recipe->translation($locale);
                    $modified = collect([$recipe->updated_at, $translation?->updated_at])->filter()->max();

                    $this->url($xml, $locale, $urls, $modified, $recipe->coverImage?->url());
                }
            });

        Category::query()
            ->translatedIn($locale)
            ->whereHas('recipes', fn ($recipes) => $recipes->published()->translatedIn($locale))
            ->with('translations')
            ->orderBy('position')
            ->get()
            ->each(function (Category $category) use ($xml, $locale): void {
                $urls = $category->translations
                    ->filter(fn (CategoryTranslation $translation): bool => $this->localizer->isSupported($translation->locale))
                    ->mapWithKeys(fn (CategoryTranslation $translation): array => [
                        $translation->locale => $this->localizer->route('categories.show', ['slug' => $translation->slug], $translation->locale),
                    ])
                    ->all();

                $this->url($xml, $locale, $urls);
            });

        User::query()
            ->whereNull('banned_at')
            ->whereNotNull('username')
            ->whereHas('recipes', fn ($recipes) => $recipes->published()->translatedIn($locale))
            ->orderBy('id')
            ->select(['id', 'username'])
            ->chunk(500, function ($cooks) use ($xml, $locale): void {
                foreach ($cooks as $cook) {
                    $this->url($xml, $locale, $this->allLocales('cooks.show', ['username' => $cook->username]));
                }
            });

        $xml->endElement();

        return $xml->outputMemory();
    }

    /**
     * @param  array<string, string>  $urls  Absolute URL per locale (must contain $locale).
     */
    private function url(XMLWriter $xml, string $locale, array $urls, ?CarbonInterface $modified = null, ?string $image = null): void
    {
        if (! isset($urls[$locale])) {
            return;
        }

        $xml->startElement('url');
        $xml->writeElement('loc', $urls[$locale]);

        if ($modified !== null) {
            $xml->writeElement('lastmod', $modified->toAtomString());
        }

        if (count($urls) > 1) {
            foreach ($urls as $alternateLocale => $href) {
                $this->alternate($xml, $alternateLocale, $href);
            }

            $default = $urls[$this->localizer->default()] ?? null;

            if ($default !== null) {
                $this->alternate($xml, 'x-default', $default);
            }
        }

        if ($image !== null) {
            $xml->startElement('image:image');
            $xml->writeElement('image:loc', url($image));
            $xml->endElement();
        }

        $xml->endElement();
    }

    private function alternate(XMLWriter $xml, string $hreflang, string $href): void
    {
        $xml->startElement('xhtml:link');
        $xml->writeAttribute('rel', 'alternate');
        $xml->writeAttribute('hreflang', $hreflang);
        $xml->writeAttribute('href', $href);
        $xml->endElement();
    }

    /**
     * @param  array<string, string>  $parameters
     * @return array<string, string>
     */
    private function allLocales(string $name, array $parameters = []): array
    {
        return collect($this->localizer->codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => $this->localizer->route($name, $parameters, $locale)])
            ->all();
    }

    private function document(): XMLWriter
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');

        return $xml;
    }
}
