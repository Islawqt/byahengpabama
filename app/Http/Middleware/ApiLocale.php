<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * The mobile app sends its language as ?lang=en|fil|ceb (or Accept-Language),
 * since it has no language cookie. Labels such as "Arriving now" and news in
 * Tagalog or Bisaya then come back in that language.
 */
class ApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $asked = $request->query('lang') ?: substr((string) $request->header('Accept-Language'), 0, 3);
        $locale = match (true) {
            isset(SetLocale::LOCALES[$asked]) => $asked,
            str_starts_with((string) $asked, 'tl') => 'fil',
            default => 'en',
        };

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
