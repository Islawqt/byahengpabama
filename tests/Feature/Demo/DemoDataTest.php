<?php

use App\Enums\Role;
use App\Models\Bus;
use App\Models\CheckpointReport;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\Demo\BusSimulator;
use App\Support\Demo\DemoEnvironment;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, DemoSeeder::class]);
});

test('demo data has one admin and two verified inspectors', function () {
    expect(User::where('role', Role::Admin)->count())->toBe(1)
        ->and(User::where('role', Role::Inspector)->count())->toBe(2)
        ->and(User::whereNull('email_verified_at')->count())->toBe(0);

    $this->post('/login', ['email' => 'admin@byahengpabama.test', 'password' => DemoSeeder::PASSWORD]);
    $this->assertAuthenticated();
});

test('demo buses cover every status, including stale ones for the alerts', function () {
    $statuses = app(BusTracker::class)->positions()->pluck('status')->unique();

    expect($statuses)->toContain(
        BusPosition::IN_TRANSIT,
        BusPosition::AT_TERMINAL,
        BusPosition::ARRIVED,
        BusPosition::NO_REPORT,
    );

    $stale = app(BusTracker::class)->positions()
        ->filter(fn (BusPosition $p) => $p->report?->isStale());

    expect($stale)->toHaveCount(2)
        ->and(Bus::where('is_active', false)->count())->toBe(1);
});

test('demo reports are timed relative to now', function () {
    expect(CheckpointReport::max('reported_at'))
        ->toBeGreaterThan(now()->subMinutes(5)->toDateTimeString())
        ->and(CheckpointReport::where('reported_at', '>', now())->count())->toBe(0);
});

test('the simulator moves the longest-waiting bus to its next checkpoint', function () {
    // Bus 52 finished its trip 15 minutes ago, the oldest live report, so it
    // turns around at Kibawe onto the northbound route.
    $report = app(BusSimulator::class)->step();

    expect($report->bus->number)->toBe('52')
        ->and($report->checkpoint->code)->toBe('KBW')
        ->and($report->busRoute->name)->toBe('Kibawe → CDO Agora Terminal')
        ->and($report->reported_at->diffInSeconds(now()))->toBeLessThan(5);

    // Next is Bus 31, last seen at Maramag heading north, so it reaches Valencia.
    $next = app(BusSimulator::class)->step();
    expect($next->bus->number)->toBe('31')->and($next->checkpoint->code)->toBe('VLC');
});

test('the simulator leaves stale and unreported buses alone', function () {
    foreach (range(1, 20) as $i) {
        app(BusSimulator::class)->step();
    }

    $untouched = Bus::whereIn('number', ['63', '70', '81'])->with('latestReport')->get();

    foreach ($untouched as $bus) {
        expect($bus->latestReport === null || $bus->latestReport->isStale())->toBeTrue();
    }
});

test('the demo check reports missing demo data with the fix', function () {
    User::query()->delete();

    $results = app(DemoEnvironment::class)->demoData();

    expect($results[0]->failed())->toBeTrue()
        ->and($results[0]->fix)->toContain('php artisan demo:reset');
});

test('demo:reset and demo:simulate refuse to run outside APP_ENV=local', function (string $command) {
    $this->artisan($command)->assertFailed();

    expect(User::count())->toBe(3);
})->with(['demo:reset', 'demo:simulate --once']);
