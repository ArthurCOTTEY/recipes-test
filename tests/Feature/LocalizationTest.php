<?php

use App\Models\User;
use App\Services\Localization\Localizer;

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

test('authentication and validation messages follow the visitor language', function (string $language, string $failed, string $required) {
    $this->withHeader('Accept-Language', $language)
        ->post(route('login.store'), ['email' => 'nobody@example.test', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => $failed]);

    $this->withHeader('Accept-Language', $language)
        ->post(route('register.store'), [])
        ->assertSessionHasErrors(['name' => $required]);
})->with([
    ['de', 'Diese Zugangsdaten stimmen nicht mit unseren Daten überein.', 'Das Feld Name ist erforderlich.'],
    ['ru', 'Неверный e-mail или пароль.', 'Поле «имя» обязательно.'],
    ['en', 'These credentials do not match our records.', 'The name field is required.'],
]);

test('every locale ships the server-side message files', function () {
    foreach (app(Localizer::class)->codes() as $locale) {
        if ($locale === 'en') {
            continue;
        }

        foreach (['validation', 'auth', 'passwords'] as $group) {
            expect(lang_path("{$locale}/{$group}.php"))->toBeFile();
        }
    }
});
