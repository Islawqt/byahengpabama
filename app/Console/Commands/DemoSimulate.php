<?php

namespace App\Console\Commands;

use App\Support\Demo\BusSimulator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DemoSimulate extends Command
{
    protected $signature = 'demo:simulate
        {--interval=20 : Seconds between reports}
        {--once : File one report and stop}';

    protected $description = 'Move demo buses along the corridor by filing an inspector report every few seconds (APP_ENV=local only)';

    public function handle(BusSimulator $simulator): int
    {
        if (! app()->environment('local')) {
            $this->error(' demo:simulate only runs when APP_ENV=local. ');

            return self::FAILURE;
        }

        $interval = max(1, (int) $this->option('interval'));

        if (! $this->option('once')) {
            $this->info("Moving buses every {$interval} seconds. Press Ctrl+C to stop.");
        }

        do {
            $report = $simulator->step();

            $this->line($report
                ? sprintf('  [%s] Bus %s marked at %s, heading to %s',
                    now()->format('g:i:s A'),
                    $report->bus->number,
                    Str::ascii($report->checkpoint->name),
                    Str::ascii($report->busRoute->load('checkpoints')->destination()->name))
                : '  ['.now()->format('g:i:s A').'] No bus can move right now. Run php artisan demo:reset.');

            if ($this->option('once')) {
                break;
            }

            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }
}
