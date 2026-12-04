<?php

namespace App\Http\Middleware;

use App\Services\Localization\Localizer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the application locale from the URL prefix of localized routes,
 * or from the visitor's preferences on non-localized routes.
 */
class SetLocale
{
    public function __construct(private Localizer $localizer) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $urlLocale = $this->localizer->localeFromRouteName($request->route()?->getName());
        $locale = $urlLocale ?? $this->localizer->negotiate($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $cookieName = (string) config('localization.cookie');

        if ($urlLocale !== null && $request->cookie($cookieName) !== $urlLocale) {
            Cookie::queue($cookieName, $urlLocale, 60 * 24 * 365, httpOnly: false);
        }

        return $next($request);
    }
}
