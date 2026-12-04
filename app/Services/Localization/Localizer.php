<?php

namespace App\Services\Localization;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

class Localizer
{
    /**
     * @return list<string>
     */
    public function codes(): array
    {
        /** @var array<string, array{native: string, regional: string}> $supported */
        $supported = config('localization.supported');

        return array_keys($supported);
    }

    public function isSupported(?string $locale): bool
    {
        return $locale !== null && in_array($locale, $this->codes(), true);
    }

    public function default(): string
    {
        /** @var string $default */
        $default = config('localization.default');

        return $this->isSupported($default) ? $default : $this->codes()[0];
    }

    public function current(): string
    {
        $locale = app()->getLocale();

        return $this->isSupported($locale) ? $locale : $this->default();
    }

    public function regional(string $locale): string
    {
        /** @var string $regional */
        $regional = config("localization.supported.{$locale}.regional");

        return $regional;
    }

    /**
     * @return list<array{code: string, native: string}>
     */
    public function options(): array
    {
        /** @var array<string, array{native: string, regional: string}> $supported */
        $supported = config('localization.supported');

        return array_map(
            fn (string $code, array $locale): array => ['code' => $code, 'native' => $locale['native']],
            array_keys($supported),
            $supported,
        );
    }

    /**
     * Translated URL segment (e.g. "recipes" → "recettes" in French).
     */
    public function segment(string $key, string $locale): string
    {
        $segment = config("localization.segments.{$key}.{$locale}");

        if (! is_string($segment)) {
            throw new InvalidArgumentException("Missing URL segment [{$key}] for locale [{$locale}].");
        }

        return $segment;
    }

    /**
     * URL of a localized route (registered as "{locale}.{name}").
     *
     * @param  array<string, mixed>  $parameters
     */
    public function route(string $name, array $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return route(($locale ?? $this->current()).'.'.$name, $parameters, $absolute);
    }

    /**
     * Locale prefix of a localized route name ("fr.recipes.show" → "fr").
     */
    public function localeFromRouteName(?string $routeName): ?string
    {
        if ($routeName === null || ! str_contains($routeName, '.')) {
            return null;
        }

        $prefix = explode('.', $routeName, 2)[0];

        return $this->isSupported($prefix) ? $prefix : null;
    }

    /**
     * Route name without its locale prefix ("fr.recipes.show" → "recipes.show").
     */
    public function baseRouteName(string $routeName): string
    {
        return $this->localeFromRouteName($routeName) !== null
            ? explode('.', $routeName, 2)[1]
            : $routeName;
    }

    public function hasLocalizedRoute(string $name, string $locale): bool
    {
        return Route::has("{$locale}.{$name}");
    }

    /**
     * Preferred locale for a request without a locale prefix.
     */
    public function negotiate(Request $request): string
    {
        $userLocale = $request->user()?->locale;

        if (is_string($userLocale) && $this->isSupported($userLocale)) {
            return $userLocale;
        }

        $cookie = $request->cookie(config('localization.cookie'));

        if (is_string($cookie) && $this->isSupported($cookie)) {
            return $cookie;
        }

        return $request->getPreferredLanguage($this->codes()) ?? $this->default();
    }
}
