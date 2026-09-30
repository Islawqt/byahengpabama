<?php

namespace App\Console\Commands;

use App\Support\Demo\DemoEnvironment;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class DemoReset extends Command
{
    protected $signature = 'demo:reset
        {--port=8000 : The port the demo will be served on}
        {--check-port : Stop if the port is already in use}';

    protected $description = 'Wipe the database and load fresh demo data timed relative to now (APP_ENV=local only)';

    public function handle(DemoEnvironment $environment): int
    {
        if (! app()->environment('local')) {
            $this->error(' demo:reset deletes all data, so it only runs when APP_ENV=local. ');
            $this->line('  Your .env has APP_ENV='.app()->environment().'.');

            return self::FAILURE;
        }

        $port = (int) $this->option('port');

        if ($this->option('check-port') && ! $environment->portIsFree($port)) {
            $this->error(" Port {$port} is already in use. ");
            $this->line('  Is the demo already running in another window? Close it with Ctrl+C,');
            $this->line('  or start on another port: demo.bat 8001');

            return self::FAILURE;
        }

        $environment->ensureSqliteFile();

        $problems = collect($environment->essentials())->filter->failed();

        if ($problems->isNotEmpty()) {
            $this->newLine();
            foreach ($problems as $problem) {
                foreach ($problem->lines() as $line) {
                    $this->line($line);
                }
            }
            $this->newLine();

            return self::FAILURE;
        }

        $this->line('Resetting the demo data...');

        $status = $this->callSilently('migrate:fresh', ['--seed' => true, '--force' => true]);

        if ($status !== self::SUCCESS) {
            $this->error(' Could not rebuild the database. Run "php artisan migrate:fresh --seed" to see the error. ');

            return self::FAILURE;
        }

        $this->banner($environment, $port);

        return self::SUCCESS;
    }

    private function banner(DemoEnvironment $environment, int $port): void
    {
        $addresses = $environment->lanAddresses();

        $this->newLine();
        $this->info('  ByahengPabama demo is ready (data reset at '.now()->format('g:i A').')');
        $this->newLine();
        $this->line("  On this laptop:            http://localhost:{$port}");

        foreach ($addresses as $index => $address) {
            $label = $index === 0 ? 'On phones (same Wi-Fi):' : '  or try:';
            $this->line(sprintf('  %-26s http://%s:%d', $label, $address, $port));
        }

        if ($addresses === []) {
            $this->line('  On phones:                 no network found; connect to Wi-Fi or a hotspot first');
        }

        $this->newLine();
        $this->line('  Logins (password for all: '.DemoSeeder::PASSWORD.')');

        foreach (DemoSeeder::ACCOUNTS as $account) {
            $this->line(sprintf('    %-16s %s', $account['role']->label(), $account['email']));
        }

        $this->newLine();
    }
}
