<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLocaleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;

class UpdateLocaleController extends Controller
{
    /**
     * Store the interface language of non-localized pages (account, admin).
     */
    public function __invoke(UpdateLocaleRequest $request): RedirectResponse
    {
        $locale = $request->string('locale')->toString();

        $request->user()?->forceFill(['locale' => $locale])->save();

        Cookie::queue((string) config('localization.cookie'), $locale, 60 * 24 * 365, httpOnly: false);

        return back();
    }
}
