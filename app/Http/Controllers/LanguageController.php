<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /**
     * Remember the language on this device for a year and go back.
     */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(isset(SetLocale::LOCALES[$locale]), 404);

        $back = url()->previous();
        // Only back to a page on this same site (same host, not a look-alike).
        $sameSite = parse_url($back, PHP_URL_HOST) === parse_url(url('/'), PHP_URL_HOST);
        $target = $sameSite && ! str_contains($back, '/lang/') ? $back : route('welcome');

        return redirect($target)->withCookie(cookie()->forever(SetLocale::COOKIE, $locale, httpOnly: false));
    }
}
