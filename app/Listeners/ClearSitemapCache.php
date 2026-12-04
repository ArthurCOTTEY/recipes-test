<?php

namespace App\Listeners;

use App\Events\RecipePublished;
use App\Services\Seo\SitemapBuilder;

/**
 * A newly published recipe must appear in the sitemaps without waiting for the cache to expire.
 */
class ClearSitemapCache
{
    public function handle(RecipePublished $event): void
    {
        SitemapBuilder::forget();
    }
}
