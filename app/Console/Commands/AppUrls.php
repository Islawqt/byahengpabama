<?php

namespace App\Console\Commands;

use App\Support\Setup\Environment;
use Illuminate\Console\Command;

class AppUrls extends Command
{
    protected $signature = 'app:urls {--port=8000} {--check-port : Fail if the port is already in use}';

    protected $description = 'Print the addresses to open ByahengPabama on this laptop and on phones';

    public function handle(Environment $environment): int
    {
        $port = (int) $this->option('port');

        if ($this->option('check-port') && ! $environment->portIsFree($port)) {
            $this->error(" Port {$port} is already in use. ");
            $this->line('  Is ByahengPabama already running in another window? Close it with Ctrl+C,');
            $this->line('  or start on another port: start.bat 8001');

            return self::FAILURE;
        }

        $problems = collect($environment->essentials())->filter->failed();

        if ($problems->isNotEmpty()) {
            foreach ($problems as $problem) {
                foreach ($problem->lines() as $line) {
                    $this->line($line);
                }
            }
            $this->line('  For a full check, run: php artisan app:check');

            return self::FAILURE;
        }

        $addresses = $environment->lanAddresses();

        $this->newLine();
        $this->info('  ByahengPabama is starting');
        $this->newLine();
        $this->line("  On this laptop:            http://localhost:{$port}");

        foreach ($addresses as $index => $address) {
            $this->line(sprintf('  %-26s http://%s:%d', $index === 0 ? 'On phones (same Wi-Fi):' : '  or try:', $address, $port));
        }

        if ($addresses === []) {
            $this->line('  On phones:                 no network found; connect to Wi-Fi or a hotspot first');
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
