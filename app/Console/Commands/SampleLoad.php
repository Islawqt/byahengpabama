<?php

namespace App\Console\Commands;

use App\Models\SampleRecord;
use App\Support\Setup\Backups;
use Database\Seeders\SampleSeeder;
use Illuminate\Console\Command;
use Throwable;

class SampleLoad extends Command
{
    protected $signature = 'sample:load
        {--force : Skip the YES confirmation}
        {--no-backup : Skip the backup (tests only)}';

    protected $description = 'Add sample buses and reports for rehearsing the defense (backs up first; remove with sample:clear)';

    public function handle(Backups $backups): int
    {
        if (SampleRecord::exists()) {
            $this->error(' Sample data is already loaded. Remove it first with: php artisan sample:clear ');

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('  This adds SAMPLE records to your real database, for rehearsing:');
        $this->line('    - 11 sample buses (numbered S07, S14, ...) with recent checkpoint reports');
        $this->line('    - 2 sample inspectors who "filed" those reports (nobody can log in as them)');
        $this->line('  Your real records are not changed. Remove the samples later with: php artisan sample:clear');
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

        $this->callSilently('db:seed', ['--class' => SampleSeeder::class, '--force' => true]);

        $this->info('  Sample data added ('.SampleRecord::count().' records). Make buses move with: php artisan sample:simulate');

        return self::SUCCESS;
    }
}
