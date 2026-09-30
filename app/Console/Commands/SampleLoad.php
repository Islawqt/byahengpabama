<?php

namespace App\Console\Commands;

use App\Models\SampleRecord;
use App\Support\Setup\Backups;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Throwable;

class SampleLoad extends Command
{
    protected $signature = 'sample:load
        {--force : Skip the YES confirmation}
        {--no-backup : Skip the backup (tests only)}';

    protected $description = 'Add the demo data to the demo database (demo mode only; demo.bat does this for you)';

    public function handle(Backups $backups): int
    {
        if (! config('app.demo')) {
            $this->error(' This only works in demo mode (demo.bat), on the demo database. ');
            $this->line('  Your real database was not changed.');

            return self::FAILURE;
        }

        if (SampleRecord::exists()) {
            $this->error(' Sample data is already loaded. Remove it first with: php artisan sample:clear ');

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('  This adds the demo accounts, 12 buses, 14 days of trips and 7 posts');
        $this->line('  to the demo database. Remove them with: php artisan sample:clear');
        $this->newLine();

        if (! $this->option('force') && $this->ask('Type YES to add the sample data') !== 'YES') {
            $this->line('  Nothing was added.');

            return self::SUCCESS;
        }

        if (! $this->option('no-backup')) {
            try {
                $this->line('  Backing up first: '.basename($backups->create()));
            } catch (Throwable $e) {
                $this->error(' Backup failed, so nothing was added: '.$e->getMessage().' ');

                return self::FAILURE;
            }
        }

        $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $this->info('  Demo data added. Make buses move with: php artisan sample:simulate');

        return self::SUCCESS;
    }
}
