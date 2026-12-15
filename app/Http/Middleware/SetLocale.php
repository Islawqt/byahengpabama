<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'bp_lang';

    public const LOCALES = ['en' => 'English', 'fil' => 'Tagalog', 'ceb' => 'Cebuano'];

    /**
     * English, Tagalog (code fil) or Bisaya (code ceb), from the language switch
     * (remembered per device).
     * Admin pages stay in English for now.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);

        // Ally answers in the language the passenger chats in, which can
        // differ from the page's: its requests say so in X-Chat-Lang.
        $chat = $request->header('X-Chat-Lang');
        if ($request->is('helper/*') && isset(self::LOCALES[$chat])) {
            $locale = $chat;
        }

        if (! isset(self::LOCALES[$locale]) || $request->is('admin', 'admin/*')) {
            $locale = 'en';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
