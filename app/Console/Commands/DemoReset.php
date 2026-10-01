<?php

namespace App\Console\Commands;

use App\Support\Setup\Environment;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Throwable;

class DemoReset extends Command
{
    protected $signature = 'demo:reset
        {--port=8001 : The port demo.bat serves on}
        {--check-port : Stop if the port is already in use}';

    protected $description = 'Refresh the demo database (demo.bat only; never touches the real database)';

    public function handle(Environment $environment): int
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! config('app.demo') || ! str_ends_with($database, '_demo')) {
            $this->error(' demo:reset only runs through demo.bat, on the "_demo" database. ');
            $this->line("  Current database: {$database}. Nothing was changed.");

            return self::FAILURE;
        }

        $port = (int) $this->option('port');

        if ($this->option('check-port') && ! $environment->portIsFree($port)) {
            $this->error(" Port {$port} is already in use. Is the demo already running in another window? ");

            return self::FAILURE;
        }

        if ($problem = $environment->ensureDatabaseExists()) {
            $this->line('  [FAIL] Cannot reach the database');
            foreach (explode("\n", $problem) as $line) {
                $this->line('         '.$line);
            }

            return self::FAILURE;
        }

        $this->line("  Refreshing the demo database ({$database})...");

        try {
            // Each step can take a while on a Windows laptop, so say what's happening.
            $this->step('Creating the tables', fn () => $this->callSilently('migrate:fresh', ['--force' => true]));
            $this->step('Adding the route, checkpoints and fare', fn () => $this->callSilently('db:seed', ['--force' => true]));
            $this->step('Adding demo buses, 14 days of reports and bulletins', fn () => $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]));
        } catch (Throwable $e) {
            $this->error(' Could not build the demo data: '.$e->getMessage().' ');

            return self::FAILURE;
        }

        if (! app()->runningUnitTests()) {
            $this->callSilently('optimize'); // writes bootstrap/cache/config-demo.php
        }

        $addresses = $environment->lanAddresses();

        $this->newLine();
        $this->info('  ByahengPabama DEMO is ready (data refreshed at '.now()->format('g:i A').')');
        $this->newLine();
        $this->line("  On this laptop:            http://localhost:{$port}");
        foreach ($addresses as $i => $address) {
            $this->line(sprintf('  %-26s http://%s:%d', $i === 0 ? 'On phones (same Wi-Fi):' : '  or try:', $address, $port));
        }
        $this->newLine();
        $this->line('  Demo logins (password for all: '.DemoSeeder::PASSWORD.')');
        foreach (DemoSeeder::ACCOUNTS as [$name, $email, $role]) {
            $this->line(sprintf('    %-16s %s', $role->label(), $email));
        }
        $this->newLine();

        return self::SUCCESS;
    }

    private function step(string $label, callable $run): void
    {
        $this->getOutput()->write("    {$label}... ");
        $started = microtime(true);
        $run();
        $this->getOutput()->writeln(sprintf('done (%.0f s)', microtime(true) - $started));
    }
}
