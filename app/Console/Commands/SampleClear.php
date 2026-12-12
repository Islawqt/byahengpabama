<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\CheckpointReport;
use App\Models\LostItemReport;
use App\Models\SampleRecord;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SampleClear extends Command
{
    protected $signature = 'sample:clear {--force : Do not ask for confirmation}';

    protected $description = 'Remove only sample/demo records (safe on any database: real records are never touched)';

    public function handle(): int
    {
        $count = SampleRecord::count();

        if ($count === 0) {
            $this->line('  There is no sample data to remove.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Remove the {$count} sample records? Real records are not touched.", true)) {
            return self::SUCCESS;
        }

        DB::transaction(function () {
            $buses = SampleRecord::idsFor(Bus::class);

            // Sample reports, plus anything filed against a sample bus during rehearsal.
            CheckpointReport::whereIn('id', SampleRecord::idsFor(CheckpointReport::class))
                ->orWhereIn('bus_id', $buses)
                ->delete();
            Announcement::whereIn('id', SampleRecord::idsFor(Announcement::class))->delete();
            LostItemReport::whereIn('id', SampleRecord::idsFor(LostItemReport::class))->delete();
            \App\Models\Complaint::whereIn('id', SampleRecord::idsFor(\App\Models\Complaint::class))->delete();
            Bus::whereIn('id', $buses)->delete();
            User::whereIn('id', SampleRecord::idsFor(User::class))->delete();
            SampleRecord::query()->delete();
        });

        $this->info("  Removed {$count} sample records.");

        return self::SUCCESS;
    }
}
