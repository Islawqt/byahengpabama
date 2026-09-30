<?php

namespace App\Console\Commands;

use App\Support\Setup\Backups;
use Illuminate\Console\Command;
use Throwable;

class AppRestore extends Command
{
    protected $signature = 'app:restore
        {file? : A backup file (default: choose from the newest)}
        {--force : Skip the YES confirmation}';

    protected $description = 'Replace the database with a backup (asks you to type YES; backs up the current data first)';

    public function handle(Backups $backups): int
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

        try {
            $safety = $backups->create();
            $this->line('  Current data saved to '.basename($safety));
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
