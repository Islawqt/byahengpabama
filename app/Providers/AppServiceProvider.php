<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One copy per request, so the settings table is read once however
        // many parts of a page ask for a setting.
        $this->app->scoped(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Demo mode must never touch the real database, e.g. if .env.demo
        // is missing and Laravel falls back to .env.
        if ($this->app->environment('demo') || config('app.demo')) {
            $database = (string) config('database.connections.'.config('database.default').'.database');

            if (! config('app.demo') || ! str_ends_with($database, '_demo')) {
                throw new RuntimeException("Demo mode refuses to use the database \"{$database}\". Run demo.bat, which creates .env.demo.");
            }
        }

        // Separate counters per kind of request, so chatting never uses up
        // the complaint allowance (and a whole shared Wi-Fi is not one person).
        RateLimiter::for('helper', fn (Request $r) => Limit::perMinute(60)->by('helper|'.$r->ip()));
        RateLimiter::for('understand', fn (Request $r) => [
            Limit::perMinute(20)->by('understand|'.$r->ip()),
            Limit::perDay(2000)->by('understand-all'), // cap on AI calls for the whole site
        ]);
        // The mobile app (routes/api.php): generous for refreshing bus times,
        // but a script still can't hammer the server.
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by('api|'.$r->ip()));
        RateLimiter::for('complaints', fn (Request $r) => Limit::perMinutes(10, 5)->by('complaints|'.$r->ip()));
        RateLimiter::for('inspector', fn (Request $r) => Limit::perMinute(30)->by('inspector|'.($r->user()?->id ?: $r->ip())));
        RateLimiter::for('password-check', fn (Request $r) => Limit::perMinute(6)->by('pw|'.($r->user()?->id ?: $r->ip())));

        // Staff passwords: at least 10 characters; on the live site also not
        // one found in known data breaches.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->uncompromised()
            : Password::min(10));

        // Who signed in, and failed sign-ins (by the email typed).
        Event::listen(Login::class, fn (Login $e) => $e->user instanceof User ? AuditLog::record('login', null, $e->user) : null);
        Event::listen(Failed::class, fn (Failed $e) => AuditLog::record('login.failed', (string) ($e->credentials['email'] ?? ''), $e->user instanceof User ? $e->user : null));

        // Carbon has no Bisaya: give it the words for "5 min ago" and the like.
        Carbon::getTranslator()->setMessages('ceb', [
            'year' => ':count ka tuig', 'y' => ':count ka tuig',
            'month' => ':count ka bulan', 'm' => ':count ka bulan',
            'week' => ':count ka semana', 'w' => ':count ka semana',
            'day' => ':count ka adlaw', 'd' => ':count ka adlaw',
            'hour' => ':count ka oras', 'h' => ':count ka oras',
            'minute' => ':count ka minuto', 'min' => ':count ka minuto',
            'second' => ':count ka segundo', 's' => ':count ka segundo',
            'ago' => ':time na ang milabay',
            'from_now' => 'sulod sa :time',
            'after' => ':time human',
            'before' => ':time sa wala pa',
        ]);

        // The real database can't be wiped by migrate:fresh, db:wipe and the like.
        DB::prohibitDestructiveCommands(! $this->app->runningUnitTests() && ! config('app.demo'));
    }
}
