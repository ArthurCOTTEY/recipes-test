<?php

use App\Enums\RecipeStatus;
use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.debug' => false]);
});

test('unknown pages render the localized 404 page', function (string $url, string $locale, string $title) {
    $html = $this->get($url)
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/error')
            ->where('status', 404)
            ->where('locale', $locale))
        ->getContent();

    expect($html)->toContain($title)->toContain('noindex');
})->with([
    ['/fr/recettes/nexiste-pas', 'fr', 'Cette page est introuvable'],
    ['/en/nowhere/at/all', 'en', 'This page cannot be found'],
    ['/de/rezepte/gibt-es-nicht', 'de', 'Diese Seite wurde nicht gefunden'],
]);

test('forbidden pages use the error page too', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.recipes.review'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('public/error')->where('status', 403));
});

test('server errors show the friendly page without details when debug is off', function () {
    Route::get('/fr/boom', fn () => throw new RuntimeException('secret detail'))->middleware('web');

    $html = $this->get('/fr/boom')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('public/error')->where('status', 500))
        ->getContent();

    expect($html)->not->toContain('secret detail');
});

test('JSON requests keep JSON errors', function () {
    $this->getJson('/fr/recettes/nexiste-pas')->assertNotFound()->assertJsonStructure(['message']);
});

test('an archived recipe renders the localized 410 page', function () {
    $recipe = Recipe::factory()->status(RecipeStatus::Archived)->translated(['fr'])->create();

    $this->get('/fr/recettes/'.$recipe->translation('fr')->slug)
        ->assertStatus(410)
        ->assertInertia(fn (Assert $page) => $page->component('public/error')->where('status', 410));
});
