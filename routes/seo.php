<?php

use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Crawler files
|--------------------------------------------------------------------------
|
| Registered outside the "web" group: no session, no cookies, cacheable.
|
*/

Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'index'])->name('sitemaps.index');
Route::get('sitemaps/{locale}.xml', [SeoController::class, 'locale'])
    ->where('locale', '[a-z]{2}')
    ->name('sitemaps.locale');
