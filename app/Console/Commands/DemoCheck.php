<?php

namespace App\Console\Commands;

use App\Support\Demo\CheckResult;
use App\Support\Demo\DemoEnvironment;
use Illuminate\Console\Command;

class DemoCheck extends Command
{
    protected $signature = 'demo:check {--port=8000 : The port demo.bat will serve on}';

    protected $description = 'Check that this computer is ready to run the demo';

    public function handle(DemoEnvironment $environment): int
    {
        $this->newLine();
        $this->line('Checking the ByahengPabama demo...');
        $this->newLine();

        $results = $environment->all();

        $port = (int) $this->option('port');
        $results[] = $environment->portIsFree($port)
            ? CheckResult::ok("Port {$port} is free")
            : CheckResult::warn("Port {$port} is in use",
                "If the demo is already running, that's fine. Otherwise close the other program, or run: demo.bat 8001");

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
            $this->error(" {$failed} problem(s) must be fixed before the demo. ");
            $this->newLine();

            return self::FAILURE;
        }

        $this->info($warnings > 0
            ? "Ready, with {$warnings} warning(s) worth fixing."
            : 'Everything is ready for the demo.');
        $this->newLine();

        return self::SUCCESS;
    }
}
