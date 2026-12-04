<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Localization\Localizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectToPreferredLocaleController extends Controller
{
    /**
     * Send visitors of "/" to the home page of their preferred language.
     */
    public function __invoke(Request $request, Localizer $localizer): RedirectResponse
    {
        return redirect()
            ->to($localizer->route('home', locale: $localizer->negotiate($request)))
            ->header('Vary', 'Accept-Language, Cookie');
    }
}
