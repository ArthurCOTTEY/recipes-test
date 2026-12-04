<?php

namespace App\Services\Seo;

use App\Services\Localization\LocalizedAlternates;
use App\Services\Localization\Localizer;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;

/**
 * Metadata of a public page, rendered both by the React <Seo> component
 * (SSR + client navigations) and by the Blade fallback of the root view.
 *
 * @implements Arrayable<string, mixed>
 */
final class SeoMeta implements Arrayable
{
    /**
     * @param  list<array<string, mixed>>  $jsonLd  Schema.org graphs
     */
    public function __construct(
        public string $title,
        public string $description,
        public ?string $canonical = null,
        public ?string $image = null,
        public string $type = 'website',
        public array $jsonLd = [],
        public bool $noindex = false,
        public bool $appendSiteName = true,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $jsonLd
     */
    public static function make(string $title, string $description, array $jsonLd = []): self
    {
        return new self($title, $description, jsonLd: $jsonLd);
    }

    public function withImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function withType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(bool $noindex = true): self
    {
        $this->noindex = $noindex;

        return $this;
    }

    public function withoutSiteName(): self
    {
        $this->appendSiteName = false;

        return $this;
    }

    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     canonical: string,
     *     image: string|null,
     *     type: string,
     *     siteName: string,
     *     locale: string,
     *     alternateLocales: list<string>,
     *     alternates: list<array{hreflang: string, href: string}>,
     *     robots: string,
     *     jsonLd: list<string>
     * }
     */
    public function toArray(): array
    {
        $localizer = app(Localizer::class);
        $request = request();
        $siteName = (string) config('app.name');
        $urls = app(LocalizedAlternates::class)->resolve($request);
        $current = $localizer->current();

        $alternates = [];

        foreach ($urls as $locale => $url) {
            $alternates[] = ['hreflang' => $locale, 'href' => $url];
        }

        $default = $urls[$localizer->default()] ?? null;

        if ($default !== null) {
            $alternates[] = ['hreflang' => 'x-default', 'href' => $default];
        }

        return [
            'title' => $this->appendSiteName ? "{$this->title} — {$siteName}" : $this->title,
            'description' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $this->description)), 160),
            'canonical' => $this->canonical ?? $urls[$current] ?? $request->url(),
            'image' => $this->image,
            'type' => $this->type,
            'siteName' => $siteName,
            'locale' => $localizer->regional($current),
            'alternateLocales' => array_values(array_map(
                fn (string $locale): string => $localizer->regional($locale),
                array_filter(array_keys($urls), fn (string $locale): bool => $locale !== $current),
            )),
            'alternates' => $alternates,
            'robots' => $this->noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large',
            'jsonLd' => array_map(
                fn (array $graph): string => (string) json_encode(
                    ['@context' => 'https://schema.org', ...$graph],
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP,
                ),
                $this->jsonLd,
            ),
        ];
    }
}
