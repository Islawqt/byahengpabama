<?php

namespace App\Console\Commands;

use App\Support\Sample\BusSimulator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SampleSimulate extends Command
{
    protected $signature = 'sample:simulate
        {--interval=20 : Seconds between reports}
        {--once : File one report and stop}';

    protected $description = 'Move the sample buses by filing an inspector report every few seconds (never touches real buses)';

    public function handle(BusSimulator $simulator): int
    {
        $interval = max(1, (int) $this->option('interval'));

        if (! $this->option('once')) {
            $this->info("Moving sample buses every {$interval} seconds. Press Ctrl+C to stop.");
        }

        do {
            $report = $simulator->step();

            $this->line($report
                ? sprintf('  [%s] Bus %s marked at %s, heading to %s',
                    now()->format('g:i:s A'),
                    $report->bus->number,
                    Str::ascii($report->checkpoint->name),
                    Str::ascii($report->busRoute->load('checkpoints')->destination()->name))
                : '  ['.now()->format('g:i:s A').'] No sample bus can move. Load samples with: php artisan sample:load');

            if ($this->option('once')) {
                break;
            }

            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }
}
