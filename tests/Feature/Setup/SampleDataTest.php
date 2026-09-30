<?php

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\SampleRecord;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\Sample\BusSimulator;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
});

function loadSamples(): void
{
    test()->artisan('sample:load', ['--force' => true, '--no-backup' => true])->assertSuccessful();
}

test('sample data asks the admin to type YES', function () {
    $this->artisan('sample:load', ['--no-backup' => true])
        ->expectsQuestion('Type YES to add the sample data', 'yes')
        ->assertSuccessful();

    expect(SampleRecord::count())->toBe(0)->and(Bus::count())->toBe(0);
});

test('sample data covers every bus status, including stale ones for the alerts', function () {
    loadSamples();

    $positions = app(BusTracker::class)->positions();

    expect($positions->pluck('status')->unique())->toContain(
        BusPosition::IN_TRANSIT, BusPosition::AT_TERMINAL, BusPosition::ARRIVED, BusPosition::NO_REPORT,
    )
        ->and($positions->filter(fn ($p) => $p->report?->isStale()))->toHaveCount(2)
        ->and(User::where('role', 'admin')->count())->toBe(0);
});

test('sample:clear removes only sample records', function () {
    $realBus = Bus::factory()->create(['number' => '101']);
    $inspector = User::factory()->create();
    loadSamples();

    $this->artisan('sample:clear', ['--force' => true])->assertSuccessful();

    expect(Bus::pluck('number')->all())->toBe(['101'])
        ->and(User::pluck('id')->all())->toBe([$inspector->id])
        ->and(CheckpointReport::count())->toBe(0)
        ->and(SampleRecord::count())->toBe(0);
});

test('sample data cannot be loaded twice', function () {
    loadSamples();

    $this->artisan('sample:load', ['--force' => true, '--no-backup' => true])->assertFailed();
});

test('the simulator only moves sample buses and records its reports as samples', function () {
    loadSamples();
    $real = Bus::factory()->create(['number' => '101']);
    CheckpointReport::create([
        'bus_id' => $real->id,
        'bus_route_id' => BusRoute::first()->id,
        'checkpoint_id' => Checkpoint::where('code', 'CDO')->value('id'),
        'reported_at' => now()->subHour(),
    ]);

    foreach (range(1, 15) as $i) {
        $report = app(BusSimulator::class)->step();
        expect($report->bus_id)->not->toBe($real->id);
    }

    expect($real->reports()->count())->toBe(1)
        ->and(SampleRecord::where('record_type', (new CheckpointReport)->getMorphClass())->count())
        ->toBe(CheckpointReport::where('bus_id', '!=', $real->id)->count());
});
