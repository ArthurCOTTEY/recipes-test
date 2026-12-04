<?php

/**
 * Requires a running SSR server: `npm run build:ssr && php artisan inertia:start-ssr`.
 * Run with `php artisan test --group=ssr` (excluded from the default run).
 */
beforeEach(function () {
    config(['inertia.ssr.enabled' => true]);
});

test('public pages are rendered on the server for crawlers', function () {
    $html = $this->get('/de')->assertOk()->getContent();

    expect($html)
        ->toContain('Der Geschmack der Reisen, in deiner Küche.')
        ->toContain('<title data-inertia>Mijote — Rezepte aus aller Welt, erprobt und übersetzt</title>')
        ->toContain('<link rel="canonical" href="'.url('/de').'" data-inertia>')
        ->toContain('hrefLang="x-default"')
        ->toContain('<script type="application/ld+json" data-inertia>');
})->group('ssr');
