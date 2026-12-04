<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default locale
    |--------------------------------------------------------------------------
    |
    | Used when no preference can be negotiated (cookie, user, browser).
    |
    */

    'default' => env('APP_LOCALE', 'fr'),

    /*
    |--------------------------------------------------------------------------
    | Supported locales
    |--------------------------------------------------------------------------
    |
    | Every public URL is prefixed with one of these codes. Adding a locale
    | requires a lang/{code}.json file and URL segments below.
    |
    */

    'supported' => [
        'fr' => ['native' => 'Français', 'regional' => 'fr_FR'],
        'en' => ['native' => 'English', 'regional' => 'en_GB'],
        'es' => ['native' => 'Español', 'regional' => 'es_ES'],
        'de' => ['native' => 'Deutsch', 'regional' => 'de_DE'],
        'ru' => ['native' => 'Русский', 'regional' => 'ru_RU'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Translated URL segments
    |--------------------------------------------------------------------------
    */

    'segments' => [
        'recipes' => ['fr' => 'recettes', 'en' => 'recipes', 'es' => 'recetas', 'de' => 'rezepte', 'ru' => 'recepty'],
        'categories' => ['fr' => 'categories', 'en' => 'categories', 'es' => 'categorias', 'de' => 'kategorien', 'ru' => 'kategorii'],
        'search' => ['fr' => 'recherche', 'en' => 'search', 'es' => 'buscar', 'de' => 'suche', 'ru' => 'poisk'],
        'cooks' => ['fr' => 'chefs', 'en' => 'cooks', 'es' => 'cocineros', 'de' => 'koeche', 'ru' => 'povara'],
        'collections' => ['fr' => 'collections', 'en' => 'collections', 'es' => 'colecciones', 'de' => 'sammlungen', 'ru' => 'kollektsii'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preference cookie
    |--------------------------------------------------------------------------
    */

    'cookie' => 'locale',

];
