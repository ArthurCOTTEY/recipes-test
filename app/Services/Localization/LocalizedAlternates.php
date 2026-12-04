<?php

namespace App\Services\Localization;

use Illuminate\Http\Request;

/**
 * Equivalent URLs of the current page in every supported locale.
 *
 * Controllers whose URLs contain translated slugs register them explicitly
 * with set(); otherwise they are derived from the current localized route.
 */
class LocalizedAlternates
{
    /**
     * @var array<string, string>|null
     */
    private ?array $explicit = null;

    public function __construct(private Localizer $localizer) {}

    /**
     * @param  array<string, string>  $urls  locale => absolute URL
     */
    public function set(array $urls): void
    {
        $this->explicit = $urls;
    }

    /**
     * @return array<string, string> locale => absolute URL
     */
    public function resolve(Request $request): array
    {
        if ($this->explicit !== null) {
            return $this->explicit;
        }

        $route = $request->route();
        $routeName = $route?->getName();

        if ($route === null || $this->localizer->localeFromRouteName($routeName) === null) {
            return [];
        }

        $baseName = $this->localizer->baseRouteName((string) $routeName);
        $query = array_filter(['page' => $request->query('page')]);
        $urls = [];

        foreach ($this->localizer->codes() as $locale) {
            if ($this->localizer->hasLocalizedRoute($baseName, $locale)) {
                $urls[$locale] = $this->localizer->route($baseName, [...$route->parameters(), ...$query], $locale);
            }
        }

        return $urls;
    }
}
