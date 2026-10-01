<?php

namespace App\Console\Commands;

use App\Support\Setup\Backups;
use App\Support\Setup\Environment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppRestore extends Command
{
    protected $signature = 'app:restore
        {file? : A backup file (default: choose from the newest)}
        {--force : Skip the YES confirmation}';

    protected $description = 'Replace the database with a backup (asks you to type YES; backs up the current data first)';

    public function handle(Backups $backups, Environment $environment): int
    {
        $file = $this->argument('file');

        if (! $file) {
            $all = array_slice($backups->all(), 0, 10);

            if ($all === []) {
                $this->error(' There are no backups in the backups folder yet. ');

                return self::FAILURE;
            }

            $file = $this->choice('Which backup should be restored?', array_map('basename', $all), 0);
        }

        $path = is_file($file) ? $file : $backups->directory().DIRECTORY_SEPARATOR.basename($file);

        if (! is_file($path)) {
            $this->error(" Backup not found: {$file} ");

            return self::FAILURE;
        }

        $this->newLine();
        $this->warn('  This replaces ALL current data with the backup '.basename($path).'.');
        $this->line('  The current data is backed up first, so you can undo this.');

        if (! $this->option('force') && $this->ask('Type YES to restore') !== 'YES') {
            $this->line('  Nothing was changed.');

            return self::SUCCESS;
        }

        // After a MySQL reinstall or a fresh XAMPP data folder the database
        // may not exist yet: create it, and skip the safety backup when there
        // is nothing in it to save.
        if ($problem = $environment->ensureDatabaseExists()) {
            $this->line('  [FAIL] Cannot reach the database');
            foreach (explode("\n", $problem) as $line) {
                $this->line('         '.$line);
            }

            return self::FAILURE;
        }

        try {
            if (Schema::getTableListing(Schema::getConnection()->getDatabaseName()) === []) {
                $this->line('  The database is empty, so there is nothing to back up first.');
            } else {
                $safety = $backups->create();
                $this->line('  Current data saved to '.basename($safety));
            }
            $backups->restore($path);
        } catch (Throwable $e) {
            $this->error(' Restore failed: '.$e->getMessage().' ');

            return self::FAILURE;
        }

        // The backup may be older than the code: apply any newer table updates.
        $this->callSilently('migrate', ['--force' => true]);
        $this->callSilently('cache:clear');
        $this->info('  Restored '.basename($path).'. Restart start.bat if it is running.');

        return self::SUCCESS;
    }
}
