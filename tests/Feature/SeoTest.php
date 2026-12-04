<?php

use App\Services\Seo\SeoMeta;

test('public pages render seo metadata in the server html', function () {
    $html = $this->get('/en')->assertOk()->getContent();

    expect($html)
        ->toContain('<title>Mijote — Recipes from around the world, tested and translated</title>')
        ->toContain('<meta name="description" content="Discover recipes from around the world')
        ->toContain('<link rel="canonical" href="'.url('/en').'">')
        ->toContain('<meta property="og:locale" content="en_GB">')
        ->toContain('"@type":"WebSite"');

    foreach (['fr', 'en', 'es', 'de', 'ru'] as $locale) {
        expect($html)->toContain('<link rel="alternate" hreflang="'.$locale.'" href="'.url("/{$locale}").'">');
    }

    expect($html)->toContain('<link rel="alternate" hreflang="x-default" href="'.url('/fr').'">');
});

test('json-ld cannot break out of its script tag', function () {
    $json = (new SeoMeta('t', 'd', jsonLd: [['name' => '</script><script>alert(1)</script>']]))
        ->toArray()['jsonLd'][0];

    expect($json)->not->toContain('</script>');
    expect($json)->toContain(trim(json_encode('</script>', JSON_HEX_TAG | JSON_UNESCAPED_SLASHES), '"'));
});
