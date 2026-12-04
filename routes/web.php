<?php

use App\Http\Controllers\Account\CollectionController;
use App\Http\Controllers\Account\CollectionRecipeController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\FavoriteController;
use App\Http\Controllers\Account\FollowController;
use App\Http\Controllers\Account\PreviewRecipeController;
use App\Http\Controllers\Account\RecipeAiController;
use App\Http\Controllers\Account\RecipeCommentController;
use App\Http\Controllers\Account\RecipeController as AccountRecipeController;
use App\Http\Controllers\Account\RecipeImageController;
use App\Http\Controllers\Account\RecipeRatingController;
use App\Http\Controllers\Account\SubmitRecipeController;
use App\Http\Controllers\Admin\AiController;
use App\Http\Controllers\Admin\AiGenerationRetryController;
use App\Http\Controllers\Admin\AiProductionPlanController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CommentModerationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\IngredientController;
use App\Http\Controllers\Admin\RecipeReviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\CookController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RecipeController;
use App\Http\Controllers\Public\RedirectToPreferredLocaleController;
use App\Http\Controllers\Public\SearchController;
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

        Route::get($segment('search'), SearchController::class)->middleware('throttle:search')->name('search');

        Route::get($segment('cooks').'/{username}', [CookController::class, 'show'])->name('cooks.show');
        Route::get($segment('cooks').'/{username}/'.$segment('collections').'/{slug}', [CookController::class, 'collection'])->name('cooks.collections.show');
    });
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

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
        Route::post('recipes/{recipe}/ai', [RecipeAiController::class, 'store'])->middleware('throttle:ai')->name('recipes.ai.store');

        Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites.index');
        Route::resource('collections', CollectionController::class)->only(['index', 'show', 'destroy']);

        Route::middleware('throttle:community')->group(function () {
            Route::put('recipes/{recipe}/rating', [RecipeRatingController::class, 'store'])->name('recipes.rating.store');
            Route::delete('recipes/{recipe}/rating', [RecipeRatingController::class, 'destroy'])->name('recipes.rating.destroy');
            Route::post('recipes/{recipe}/favorite', [FavoriteController::class, 'store'])->name('recipes.favorite.store');
            Route::delete('recipes/{recipe}/favorite', [FavoriteController::class, 'destroy'])->name('recipes.favorite.destroy');
            Route::post('collections', [CollectionController::class, 'store'])->name('collections.store');
            Route::put('collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
            Route::post('collections/{collection}/recipes/{recipe}', [CollectionRecipeController::class, 'store'])->name('collections.recipes.store');
            Route::delete('collections/{collection}/recipes/{recipe}', [CollectionRecipeController::class, 'destroy'])->name('collections.recipes.destroy');
            Route::post('cooks/{user:username}/follow', [FollowController::class, 'store'])->name('cooks.follow.store');
            Route::delete('cooks/{user:username}/follow', [FollowController::class, 'destroy'])->name('cooks.follow.destroy');
            Route::delete('comments/{comment}', [RecipeCommentController::class, 'destroy'])->name('comments.destroy');
        });

        Route::post('recipes/{recipe}/comments', [RecipeCommentController::class, 'store'])
            ->middleware('throttle:comments')
            ->name('recipes.comments.store');
    });

    Route::prefix('admin')->name('admin.')->middleware('can:access-admin')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
        Route::post('ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
        Route::put('ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
        Route::delete('ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

        Route::get('recipes/review', [RecipeReviewController::class, 'index'])->name('recipes.review');
        Route::post('recipes/{recipe}/publish', [RecipeReviewController::class, 'publish'])->name('recipes.publish');
        Route::post('recipes/{recipe}/reject', [RecipeReviewController::class, 'reject'])->name('recipes.reject');
        Route::get('comments', [CommentModerationController::class, 'index'])->name('comments.index');
        Route::patch('comments/{comment}', [CommentModerationController::class, 'update'])->name('comments.update');

        Route::get('ai', [AiController::class, 'index'])->name('ai.index');
        Route::middleware('throttle:ai')->group(function () {
            Route::post('ai/recipes', [AiController::class, 'store'])->name('ai.recipes.store');
            Route::post('ai/plans', [AiProductionPlanController::class, 'store'])->name('ai.plans.store');
            Route::put('ai/plans/{plan}', [AiProductionPlanController::class, 'update'])->name('ai.plans.update');
            Route::delete('ai/plans/{plan}', [AiProductionPlanController::class, 'destroy'])->name('ai.plans.destroy');
            Route::post('ai/generations/{generation}/retry', AiGenerationRetryController::class)->name('ai.generations.retry');
        });
    });
});

require __DIR__.'/settings.php';
