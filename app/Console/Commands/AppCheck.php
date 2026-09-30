<?php

namespace App\Console\Commands;

use App\Support\Setup\CheckResult;
use App\Support\Setup\Environment;
use Illuminate\Console\Command;

class AppCheck extends Command
{
    protected $signature = 'app:check {--port=8000 : The port start.bat serves on}';

    protected $description = 'Check that this computer is ready to run ByahengPabama';

    public function handle(Environment $environment): int
    {
        $this->newLine();
        $this->line('Checking ByahengPabama...');
        $this->newLine();

        $results = $environment->all();
        $port = (int) $this->option('port');

        $results[] = $environment->portIsFree($port)
            ? CheckResult::ok("Port {$port} is free")
            : CheckResult::warn("Port {$port} is in use",
                "If ByahengPabama is already running, that's fine. Otherwise close the other program, or run: start.bat 8001");

        $addresses = $environment->lanAddresses();
        $results[] = $addresses
            ? CheckResult::ok("Phones on the same Wi-Fi: http://{$addresses[0]}:{$port}")
            : CheckResult::warn('No network connection found, so phones cannot connect',
                'Connect the laptop to Wi-Fi or a phone hotspot. The laptop alone still works: http://localhost:'.$port);

        foreach ($results as $result) {
            foreach ($result->lines() as $line) {
                $this->line($line);
            }
        }

        $failed = collect($results)->filter->failed()->count();
        $warnings = collect($results)->where('status', CheckResult::WARN)->count();

        $this->newLine();

        if ($failed > 0) {
            $this->error(" {$failed} problem(s) must be fixed. ");
            $this->newLine();

            return self::FAILURE;
        }

        $this->info($warnings > 0 ? "Ready, with {$warnings} warning(s) worth fixing." : 'Everything is ready.');
        $this->newLine();

        return self::SUCCESS;
    }
}
