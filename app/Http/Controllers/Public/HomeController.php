<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Localization\Localizer;
use App\Services\Seo\SeoMeta;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Localizer $localizer): Response
    {
        $siteName = (string) config('app.name');

        return Inertia::render('public/home', [
            'seo' => SeoMeta::make(
                title: "{$siteName} — ".__('home.seo.title'),
                description: __('home.seo.description'),
                jsonLd: [[
                    '@type' => 'WebSite',
                    'name' => $siteName,
                    'url' => $localizer->route('home'),
                    'inLanguage' => $localizer->current(),
                ]],
            )->withoutSiteName(),
        ]);
    }
}
