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

    protected $description = 'Move the demo buses by filing an inspector report every few seconds (demo mode only)';

    public function handle(BusSimulator $simulator): int
    {
        if (! config('app.demo')) {
            $this->error(' This only works in demo mode (demo.bat), on the demo database. ');
            $this->line('  Your real database was not changed.');

            return self::FAILURE;
        }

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
                : '  ['.now()->format('g:i:s A').'] No bus can move right now. Restart demo.bat for fresh data.');

            if ($this->option('once')) {
                break;
            }

            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }
}
