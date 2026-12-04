<?php

namespace App\Http\Middleware;

use App\Services\Localization\LocalizedAlternates;
use App\Services\Localization\Localizer;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $localizer = app(Localizer::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => fn (): string => $localizer->current(),
            'locales' => fn (): array => $localizer->options(),
            'translations' => fn (): array => $this->translations($localizer->current()),
            'alternates' => fn (): array => app(LocalizedAlternates::class)->resolve($request),
            'siteLinks' => fn (): array => $this->siteLinks($localizer, $localizer->current()),
            'siteLinksByLocale' => fn (): array => collect($localizer->codes())
                ->mapWithKeys(fn (string $locale): array => [$locale => $localizer->route('home', locale: $locale, absolute: false)])
                ->all(),
            'auth' => [
                'user' => $request->user(),
                'can' => [
                    'moderate' => (bool) $request->user()?->can('moderate-content'),
                    'manageAi' => (bool) $request->user()?->can('manage-ai'),
                    'manageContent' => (bool) $request->user()?->can('manage-content'),
                ],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Relative URLs of the main public sections in the given locale.
     *
     * @return array<string, string>
     */
    protected function siteLinks(Localizer $localizer, string $locale): array
    {
        $routes = [
            'home' => 'home',
            'recipes' => 'recipes.index',
            'categories' => 'categories.index',
            'search' => 'search',
        ];

        $links = [];

        foreach ($routes as $key => $name) {
            if ($localizer->hasLocalizedRoute($name, $locale)) {
                $links[$key] = $localizer->route($name, locale: $locale, absolute: false);
            }
        }

        return $links;
    }

    /**
     * Interface strings of the given locale (lang/{locale}.json).
     *
     * @return array<string, string>
     */
    protected function translations(string $locale): array
    {
        /** @var array<string, string> $lines */
        $lines = app('translator')->getLoader()->load($locale, '*', '*');

        return $lines;
    }
}
