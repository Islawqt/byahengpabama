<?php

use App\Http\Middleware\DemoGuard;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// demo.bat runs with APP_ENV=demo, which loads .env.demo. Give it its own
// config cache so the demo and the real app can never read each other's.
if ((getenv('APP_ENV') ?: ($_SERVER['APP_ENV'] ?? null)) === 'demo' && ! getenv('APP_CONFIG_CACHE')) {
    putenv('APP_CONFIG_CACHE=bootstrap/cache/config-demo.php');
    $_SERVER['APP_CONFIG_CACHE'] = $_ENV['APP_CONFIG_CACHE'] = 'bootstrap/cache/config-demo.php';
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsurePasswordIsChanged::class,
            DemoGuard::class,
            \App\Http\Middleware\LiveNotModified::class,
        ]);

        // Global, so error pages for unknown addresses (404) follow the
        // language too. The language choice is not a secret; keep it readable.
        $middleware->append(SetLocale::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->encryptCookies(except: ['bp_lang', 'bus_type', 'bp_consent']);
        // GPS devices sign in with their own key, not a session.
        $middleware->validateCsrfTokens(except: ['gps/*']);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
