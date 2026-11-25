<?php

namespace App\Providers;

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
