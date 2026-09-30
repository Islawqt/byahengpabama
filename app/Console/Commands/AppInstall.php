<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\Setup\Environment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AppInstall extends Command
{
    protected $signature = 'app:install
        {--admin-name= : First admin\'s name (asked if left out)}
        {--admin-email= : First admin\'s email}
        {--admin-password= : First admin\'s password}
        {--skip-import : Don\'t offer to copy records from the old SQLite database}';

    protected $description = 'Set up or update ByahengPabama without deleting any data';

    public function handle(Environment $environment): int
    {
        if (! is_file(base_path('.env'))) {
            $this->error(' .env is missing. Run setup.bat (it creates .env first). ');

            return self::FAILURE;
        }

        if (! config('app.key')) {
            $this->callSilently('key:generate', ['--force' => true]);

            if (! preg_match('/^APP_KEY=base64:.+$/m', (string) file_get_contents(base_path('.env')))) {
                $this->error(' Could not save APP_KEY to .env. Add a line "APP_KEY=" to .env, then run setup.bat again. ');

                return self::FAILURE;
            }

            $this->line('  Generated APP_KEY');
        }

        // 1. Database: create it if XAMPP has none yet.
        if ($problem = $environment->ensureDatabaseExists()) {
            $this->line('  [FAIL] Cannot reach the database');
            foreach (explode("\n", $problem) as $line) {
                $this->line('         '.$line);
            }

            return self::FAILURE;
        }

        // 2. Apply new migrations only. Never migrate:fresh: existing data is kept.
        $this->line('  Updating database tables (existing records are kept)...');

        try {
            $this->callSilently('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            $this->error(' Database update failed: '.$e->getMessage().' ');

            return self::FAILURE;
        }

        // 3. A one-time copy from the old SQLite database, if it has records.
        if (! $this->option('skip-import') && $this->shouldOfferImport()) {
            $this->newLine();
            $this->line('  Found an older SQLite database (database\\database.sqlite) with records.');
            $this->line('  If it has real records, copy them over now. If it only has old demo data, say no.');

            if ($this->confirm('Copy the records from SQLite into MySQL?', false)) {
                if ($this->call('app:import-sqlite', ['--force' => true]) !== self::SUCCESS) {
                    return self::FAILURE;
                }
            }
        }

        // 4. Reference data: the route, checkpoints, km and fare. Adds only what's missing.
        $this->line('  Adding reference data (route, checkpoints, fare) where missing...');
        $this->callSilently('db:seed', ['--force' => true]);

        // 5. The first admin.
        if (! User::where('role', Role::Admin)->exists()) {
            $status = $this->call('app:create-admin', array_filter([
                '--name' => $this->option('admin-name'),
                '--email' => $this->option('admin-email'),
                '--password' => $this->option('admin-password'),
            ]));

            if ($status !== self::SUCCESS) {
                $this->line('  Create the admin later with: php artisan app:create-admin');

                return self::FAILURE;
            }
        } else {
            $this->line('  Admin account already exists; skipping.');
        }

        // 6. Cache settings, routes and views for speed (not inside tests,
        // where cached config would point them at the real database).
        if (! app()->runningUnitTests()) {
            $this->line('  Caching settings, routes and views for speed...');
            $this->callSilently('optimize');
        }

        $this->newLine();
        $this->info('  Setup complete. Start ByahengPabama with: start.bat');
        $this->newLine();

        return self::SUCCESS;
    }

    private function shouldOfferImport(): bool
    {
        $path = database_path('database.sqlite');

        if (config('database.default') === 'sqlite' || ! is_file($path) || filesize($path) === 0) {
            return false;
        }

        if (User::exists()) {
            return false;
        }

        try {
            config(['database.connections.sqlite_probe' => ['driver' => 'sqlite', 'database' => $path, 'prefix' => '']]);
            $probe = DB::connection('sqlite_probe');

            return $probe->getSchemaBuilder()->hasTable('users') && $probe->table('users')->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
