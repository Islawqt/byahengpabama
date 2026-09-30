<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'bp_lang';

    public const LOCALES = ['en' => 'English', 'fil' => 'Filipino'];

    /**
     * English or Filipino, from the EN | FIL switch (remembered per device).
     * Admin pages stay in English for now.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);

        if (! isset(self::LOCALES[$locale]) || $request->is('admin', 'admin/*')) {
            $locale = 'en';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
