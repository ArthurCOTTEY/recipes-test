<?php

use App\Http\Controllers\Account\PreviewRecipeController;
use App\Http\Controllers\Account\RecipeController as AccountRecipeController;
use App\Http\Controllers\Account\RecipeImageController;
use App\Http\Controllers\Account\SubmitRecipeController;
use App\Http\Controllers\Admin\RecipeReviewController;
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

    Route::prefix('account')->name('account.')->group(function () {
        Route::resource('recipes', AccountRecipeController::class)->only(['index', 'create', 'edit', 'destroy']);
        Route::middleware('throttle:recipe-writes')->group(function () {
            Route::post('recipes', [AccountRecipeController::class, 'store'])->name('recipes.store');
            Route::put('recipes/{recipe}', [AccountRecipeController::class, 'update'])->name('recipes.update');
            Route::post('recipes/{recipe}/submit', SubmitRecipeController::class)->name('recipes.submit');
            Route::post('recipes/{recipe}/images', [RecipeImageController::class, 'store'])->name('recipes.images.store');
        });
        Route::scopeBindings()->group(function () {
            Route::patch('recipes/{recipe}/images/{image}', [RecipeImageController::class, 'update'])->name('recipes.images.update');
            Route::delete('recipes/{recipe}/images/{image}', [RecipeImageController::class, 'destroy'])->name('recipes.images.destroy');
        });
        Route::get('recipes/{recipe}/preview', PreviewRecipeController::class)->name('recipes.preview');
    });

    Route::prefix('admin')->name('admin.')->middleware('can:access-admin')->group(function () {
        Route::get('recipes/review', [RecipeReviewController::class, 'index'])->name('recipes.review');
        Route::post('recipes/{recipe}/publish', [RecipeReviewController::class, 'publish'])->name('recipes.publish');
        Route::post('recipes/{recipe}/reject', [RecipeReviewController::class, 'reject'])->name('recipes.reject');
    });
});

require __DIR__.'/settings.php';
