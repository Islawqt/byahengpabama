<?php

namespace App\Console\Commands;

use App\Support\Setup\Backups;
use Illuminate\Console\Command;
use Throwable;

class AppBackup extends Command
{
    protected $signature = 'app:backup';

    protected $description = 'Back up the database to the backups folder (keeps the newest 30)';

    public function handle(Backups $backups): int
    {
        try {
            $path = $backups->create();
        } catch (Throwable $e) {
            $this->error(' Backup failed. ');
            $this->line('  '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('  Backup saved: '.$path);
        $this->line('  ('.count($backups->all()).' backups kept, newest '.Backups::KEEP.' at most.)');

        return self::SUCCESS;
    }
}
