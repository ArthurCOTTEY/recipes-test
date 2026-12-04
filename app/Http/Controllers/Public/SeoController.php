<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Localization\Localizer;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\Response;

/**
 * robots.txt and XML sitemaps, served without session or cookies.
 */
class SeoController extends Controller
{
    public function __construct(private Localizer $localizer) {}

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (! app()->isProduction()) {
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/account', '/admin', '/dashboard', '/settings', '/login', '/register', '/forgot-password', '/reset-password', '/two-factor-challenge', '/email'] as $path) {
                $lines[] = "Disallow: {$path}";
            }

            foreach ($this->localizer->codes() as $locale) {
                $lines[] = 'Disallow: '.$this->localizer->route('search', locale: $locale, absolute: false).'?';
            }

            $lines[] = '';
            $lines[] = 'Sitemap: '.route('sitemaps.index');
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function index(SitemapBuilder $builder): Response
    {
        return $this->xml($builder->index());
    }

    public function locale(string $locale, SitemapBuilder $builder): Response
    {
        abort_unless($this->localizer->isSupported($locale), 404);

        return $this->xml($builder->forLocale($locale));
    }

    private function xml(string $content): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
