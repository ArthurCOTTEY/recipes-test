<?php

use App\Models\User;

test('the root url redirects to the browser preferred language', function () {
    $this->get('/', ['Accept-Language' => 'de-DE,de;q=0.9,en;q=0.5'])
        ->assertRedirect(route('de.home'));
});

test('the root url falls back to the default language for unsupported languages', function () {
    $this->get('/', ['Accept-Language' => 'ja-JP'])
        ->assertRedirect(route('fr.home'));
});

test('the locale cookie takes precedence over the browser language', function () {
    $this->withUnencryptedCookie('locale', 'ru')
        ->get('/', ['Accept-Language' => 'en'])
        ->assertRedirect(route('ru.home'));
});

test('a signed-in user is redirected to their preferred language', function () {
    $this->actingAs(User::factory()->create(['locale' => 'es']))
        ->get('/', ['Accept-Language' => 'en'])
        ->assertRedirect(route('es.home'));
});

test('every supported language has a home page rendered in that language', function (string $locale) {
    $this->get("/{$locale}")
        ->assertOk()
        ->assertSee("<html lang=\"{$locale}\"", false)
        ->assertInertia(fn ($page) => $page
            ->component('public/home')
            ->where('locale', $locale)
            ->where('translations', fn ($translations) => $translations['nav.recipes'] === trans('nav.recipes', locale: $locale)),
        );
})->with(['fr', 'en', 'es', 'de', 'ru']);

test('visiting a localized page remembers the language in a cookie', function () {
    $this->get('/en')->assertCookie('locale', 'en', encrypted: false);
});

test('unsupported language prefixes are not found', function () {
    $this->get('/it')->assertNotFound();
});

test('the language switcher receives the equivalent url in every language', function () {
    $this->get('/es')->assertInertia(fn ($page) => $page
        ->where('alternates', [
            'fr' => url('/fr'),
            'en' => url('/en'),
            'es' => url('/es'),
            'de' => url('/de'),
            'ru' => url('/ru'),
        ]),
    );
});

test('users can change the interface language of non localized pages', function () {
    $user = User::factory()->create(['locale' => 'fr']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('locale.update'), ['locale' => 'de'])
        ->assertRedirect(route('dashboard'))
        ->assertCookie('locale', 'de', encrypted: false);

    expect($user->refresh()->locale)->toBe('de');
});

test('non localized pages use the preferred language of the user', function () {
    $this->actingAs(User::factory()->create(['locale' => 'ru']))
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('locale', 'ru'));
});

test('changing the language rejects unsupported languages', function () {
    $this->put(route('locale.update'), ['locale' => 'it'])
        ->assertSessionHasErrors('locale');
});
