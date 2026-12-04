<?php

use App\Http\Controllers\Public\HomeController;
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
    Route::prefix($locale)->name("{$locale}.")->group(function () {
        Route::get('/', HomeController::class)->name('home');
    });
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
