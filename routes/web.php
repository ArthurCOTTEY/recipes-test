<?php

use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RecipeController;
use App\Http\Controllers\Public\RedirectToPreferredLocaleController;
use App\Http\Controllers\UpdateLocaleController;
use App\Services\Localization\Localizer;
use Illuminate\Support\Facades\Route;

Route::get('/', RedirectToPreferredLocaleController::class)->name('home');

Route::put('locale', UpdateLocaleController::class)
    ->middleware('throttle:30,1')
    ->name('locale.update');

/*
|--------------------------------------------------------------------------
| Localized public routes
|--------------------------------------------------------------------------
|
| Registered once per supported locale as "{locale}.{name}" under the
| "/{locale}" prefix, with translated URL segments (config/localization.php).
|
*/

foreach (app(Localizer::class)->codes() as $locale) {
    $segment = fn (string $key): string => app(Localizer::class)->segment($key, $locale);

    Route::prefix($locale)->name("{$locale}.")->group(function () use ($segment) {
        Route::get('/', HomeController::class)->name('home');

        Route::get($segment('recipes'), [RecipeController::class, 'index'])->name('recipes.index');
        Route::get($segment('recipes').'/{slug}', [RecipeController::class, 'show'])->name('recipes.show');

        Route::get($segment('categories'), [CategoryController::class, 'index'])->name('categories.index');
        Route::get($segment('categories').'/{slug}', [CategoryController::class, 'show'])->name('categories.show');
    });
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
