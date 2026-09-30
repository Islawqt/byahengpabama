<?php

namespace App\Console\Commands;

use App\Support\Demo\DemoEnvironment;
use Illuminate\Console\Command;

class AppInstall extends Command
{
    protected $signature = 'app:install';

    protected $description = 'Finish setup after composer install: app key, database, demo data and caches';

    public function handle(DemoEnvironment $environment): int
    {
        if (! is_file(base_path('.env'))) {
            copy(base_path('.env.example'), base_path('.env'));
            $this->line('  Created .env from .env.example');

            // This process booted without .env, so run again to load it.
            passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg(base_path('artisan')).' app:install', $status);

            return $status;
        }

        if (! config('app.key')) {
            $this->callSilently('key:generate', ['--force' => true]);
            $this->line('  Generated APP_KEY');
        }

        $environment->ensureSqliteFile();

        $database = $environment->database();

        if ($database->failed()) {
            foreach ($database->lines() as $line) {
                $this->line($line);
            }

            return self::FAILURE;
        }

        $this->line('  Building the database and demo data...');

        if ($this->callSilently('migrate:fresh', ['--seed' => true, '--force' => true]) !== self::SUCCESS) {
            $this->error(' Could not build the database. Run "php artisan migrate:fresh --seed" to see the error. ');

            return self::FAILURE;
        }

        $this->line('  Caching settings, routes and views for speed...');
        $this->callSilently('optimize');

        $this->newLine();
        $this->info('  Setup complete. Start the demo with: demo.bat');
        $this->newLine();

        return self::SUCCESS;
    }
}
