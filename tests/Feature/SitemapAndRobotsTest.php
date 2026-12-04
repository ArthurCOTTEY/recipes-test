<?php

use App\Actions\Recipes\PublishRecipe;
use App\Enums\RecipeStatus;
use App\Models\Recipe;
use App\Models\User;

test('robots.txt blocks everything outside production', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('Disallow: /')
        ->assertCookieMissing(config('session.cookie'));
});

test('robots.txt opens public pages and points to the sitemap in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $content = $this->get('/robots.txt')->assertOk()->getContent();

    expect($content)
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /account')
        ->toContain('Disallow: /fr/recherche?')
        ->toContain('Sitemap: '.url('/sitemap.xml'))
        ->not->toMatch('~^Disallow: /$~m');
});

test('the sitemap index lists one sitemap per locale', function () {
    $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent());

    $locations = [];

    foreach ($xml->sitemap as $sitemap) {
        $locations[] = (string) $sitemap->loc;
    }

    expect($locations)
        ->toBe(array_map(fn (string $locale) => url("/sitemaps/{$locale}.xml"), ['fr', 'en', 'es', 'de', 'ru']));
});

test('locale sitemaps list published recipes with their translated alternates', function () {
    $recipe = Recipe::factory()->published()->translated(['fr', 'en'])->create();
    $frenchOnly = Recipe::factory()->published()->translated(['fr'])->create();
    $draft = Recipe::factory()->translated(['en'])->create();

    $content = $this->get('/sitemaps/en.xml')->assertOk()->getContent();
    $english = url('/en/recipes/'.$recipe->translation('en')->slug);
    $french = url('/fr/recettes/'.$recipe->translation('fr')->slug);

    expect($content)
        ->toContain("<loc>{$english}</loc>")
        ->toContain('<xhtml:link rel="alternate" hreflang="fr" href="'.$french.'"/>')
        ->toContain('<xhtml:link rel="alternate" hreflang="x-default" href="'.$french.'"/>')
        ->not->toContain($frenchOnly->translation('fr')->slug)
        ->not->toContain($draft->translation('en')->slug)
        ->toContain('<loc>'.url('/en/cooks/'.$recipe->author->username).'</loc>');

    $this->get('/sitemaps/it.xml')->assertNotFound();
});

test('publishing a recipe refreshes the cached sitemaps', function () {
    $this->get('/sitemaps/fr.xml');
    $recipe = Recipe::factory()->status(RecipeStatus::PendingReview)->translated(['fr'])->create();

    app(PublishRecipe::class)->handle($recipe);

    expect($this->get('/sitemaps/fr.xml')->getContent())->toContain($recipe->translation('fr')->slug);
});

test('cooks without published recipes are left out', function () {
    $cook = User::factory()->create();

    expect($this->get('/sitemaps/fr.xml')->getContent())->not->toContain('/fr/chefs/'.$cook->username);
});
