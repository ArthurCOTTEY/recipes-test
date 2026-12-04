<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeCardResource;
use App\Models\Recipe;
use App\Services\Localization\Localizer;
use App\Services\Seo\SeoMeta;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Localizer $localizer): Response
    {
        $siteName = (string) config('app.name');

        $latestRecipes = Recipe::query()
            ->published()
            ->translatedIn()
            ->withCardRelations()
            ->latest('published_at')
            ->limit(6)
            ->get();

        return Inertia::render('public/home', [
            'latestRecipes' => RecipeCardResource::collection($latestRecipes)->resolve(),
            'seo' => SeoMeta::make(
                title: "{$siteName} — ".__('home.seo.title'),
                description: __('home.seo.description'),
                jsonLd: [[
                    '@type' => 'WebSite',
                    'name' => $siteName,
                    'url' => $localizer->route('home'),
                    'inLanguage' => $localizer->current(),
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => [
                            '@type' => 'EntryPoint',
                            'urlTemplate' => $localizer->route('search').'?q={search_term_string}',
                        ],
                        'query-input' => 'required name=search_term_string',
                    ],
                ]],
            )->withoutSiteName(),
        ]);
    }
}
