<?php

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Bus;
use App\Models\CheckpointReport;
use App\Models\SampleRecord;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\Sample\BusSimulator;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
});

function seedDemo(): void
{
    test()->seed(DemoSeeder::class);
}

test('demo accounts use demo1234 and are not forced to change it', function () {
    seedDemo();

    expect(User::where('role', Role::Admin)->pluck('email')->all())->toBe(['admin@demo.test'])
        ->and(User::where('role', Role::Inspector)->count())->toBe(3)
        ->and(User::where('must_change_password', true)->count())->toBe(0);

    $this->post('/login', ['email' => 'inspector1@demo.test', 'password' => 'demo1234']);
    $this->get('/inspector')->assertOk();
});

test('demo buses: 12 with LTO plates, ordinary and aircon, one in maintenance', function () {
    seedDemo();

    expect(Bus::count())->toBe(12)
        ->and(Bus::pluck('plate_number')->every(fn ($p) => preg_match('/^[A-Z]{3} \d{4}$/', $p)))->toBeTrue()
        ->and(Bus::where('class', 'aircon')->count())->toBeGreaterThan(0)
        ->and(Bus::where('is_active', false)->pluck('number')->all())->toBe(['8812']);
});

test('right now: every status, one bus running late and one silent for 45+ minutes', function () {
    seedDemo();

    $positions = app(BusTracker::class)->positions()->keyBy(fn ($p) => $p->bus->number);

    expect($positions->pluck('status')->unique()->values()->all())->toContain(
        BusPosition::IN_TRANSIT, BusPosition::AT_TERMINAL, BusPosition::ARRIVED,
    )
        // Seeding takes a moment, so allow a minute either way.
        ->and($positions['8801']->report->reported_at->diffInMinutes(now()))->toBeBetween(2, 4)
        ->and($positions['8808']->report->reported_at->diffInMinutes(now()))->toBeBetween(37, 39)
        ->and((int) $positions['8809']->report->reported_at->diffInMinutes(now()))->toBeGreaterThanOrEqual(45);
});

test('14 days of history, and nothing in the future', function () {
    seedDemo();

    expect(CheckpointReport::where('reported_at', '<', now()->subDays(12))->count())->toBeGreaterThan(100)
        ->and(CheckpointReport::where('reported_at', '>', now())->count())->toBe(0)
        ->and(CheckpointReport::where('reported_at', '>=', now()->subDay())->count())->toBeGreaterThan(30);
});

test('9 posts in English and Filipino: 1 pinned, 1 scheduled, 1 expired, 1 draft, 3 lost and found', function () {
    seedDemo();

    expect(Announcement::count())->toBe(9)
        ->and(Announcement::inCategory('Lost and Found')->whereNotNull('bus_number')->count())->toBe(3)
        ->and(Announcement::whereDoesntHave('translations', fn ($q) => $q->where('locale', 'fil')->whereNotNull('title'))->count())->toBe(0)
        ->and(Announcement::where('is_pinned', true)->count())->toBe(1)
        ->and(Announcement::where('published_at', '>', now())->count())->toBe(1)
        ->and(Announcement::where('expires_at', '<', now())->count())->toBe(1)
        ->and(Announcement::whereNull('published_at')->count())->toBe(1);
});

test('sample and demo commands refuse to run outside demo mode', function (string $command) {
    $this->artisan($command)->assertFailed();

    expect(Bus::count())->toBe(0);
})->with(['demo:reset', 'sample:load --force --no-backup', 'sample:simulate --once']);

test('demo:reset refuses a database whose name does not end in _demo, even in demo mode', function () {
    config(['app.demo' => true]);

    $this->artisan('demo:reset')->assertFailed();
});

test('in demo mode, sample:clear removes the demo records and the simulator moves buses', function () {
    config(['app.demo' => true]);
    $this->artisan('sample:load', ['--force' => true, '--no-backup' => true])->assertSuccessful();

    $report = app(BusSimulator::class)->step();
    expect($report)->not->toBeNull();

    $this->artisan('sample:clear', ['--force' => true])->assertSuccessful();
    expect(Bus::count())->toBe(0)->and(User::count())->toBe(0)->and(SampleRecord::count())->toBe(0);
});

test('sample:clear never removes real records', function () {
    $real = Bus::factory()->create(['number' => '999']);
    $admin = User::factory()->admin()->create();

    $this->artisan('sample:clear', ['--force' => true])->assertSuccessful();

    expect($real->fresh())->not->toBeNull()->and($admin->fresh())->not->toBeNull();
});

test('demo:tick drives 3 live GPS buses by day and rests at night', function () {
    config(['app.demo' => true]);
    seedDemo();

    $this->travelTo(now()->setTime(10, 0));
    $this->artisan('demo:tick')->assertSuccessful();
    expect(\App\Models\BusLocation::count())->toBe(3)
        ->and(\App\Models\GpsDevice::count())->toBe(3);

    $live = app(BusTracker::class)->positions()->filter(fn (BusPosition $p) => $p->isLive());
    expect($live->map(fn ($p) => $p->bus->number)->sort()->values()->all())->toBe(['8803', '8806', '8810']);

    // A minute later the GPS buses have moved forward.
    $before = \App\Models\BusLocation::where('bus_id', Bus::where('number', '8803')->value('id'))->value('km_along');
    $this->travel(1)->minutes();
    $this->artisan('demo:tick')->assertSuccessful();
    $after = \App\Models\BusLocation::where('bus_id', Bus::where('number', '8803')->value('id'))->latest('id')->value('km_along');
    expect((float) $after)->toBeGreaterThan((float) $before);

    $count = \App\Models\BusLocation::count();
    $this->travelTo(now()->setTime(22, 0));
    $this->artisan('demo:tick')->assertSuccessful();
    expect(\App\Models\BusLocation::count())->toBe($count);
});

test('demo:tick sends idle buses out from each terminal, one every 15 minutes', function () {
    config(['app.demo' => true]);
    seedDemo();

    $this->travel(1)->days(); // every report is old now
    $this->travelTo(now()->setTime(6, 0));
    $out = fn () => app(BusTracker::class)->positions()->filter(fn (BusPosition $p) => $p->route !== null && ! $p->isLive())->count();

    $this->artisan('demo:tick')->assertSuccessful();
    expect($out())->toBe(2); // one from each end

    $this->travel(5)->minutes();
    $this->artisan('demo:tick')->assertSuccessful();
    expect($out())->toBe(2);

    $this->travel(11)->minutes();
    $this->artisan('demo:tick')->assertSuccessful();
    expect($out())->toBe(4);
});

test('demo:tick never runs on the real site', function () {
    config(['app.demo' => false]);
    $this->artisan('demo:tick')->assertFailed();
});

test('4 sample lost item reports, every stage plus one overdue, with no contact details', function () {
    seedDemo();

    expect(\App\Models\LostItemReport::orderBy('created_at')->pluck('status')->all())->toBe(['looking', 'claimed', 'found', 'looking'])
        ->and(\App\Models\LostItemReport::whereNotNull('contact')->count())->toBe(0)
        ->and(\App\Models\LostItemReport::whereNotNull('bus_id')->count())->toBe(3);
});

test('demo admin bell has new and overdue items that match the demo data, with no contact details', function () {
    seedDemo();
    $admin = User::where('email', 'admin@demo.test')->first();
    $u = \App\Support\AdminUpdates::for($admin);

    expect($u['overdue'])->toBe(3)   // 2 complaints + 1 lost item past 3 days
        ->and($u['unread'])->toBeGreaterThanOrEqual(4)
        ->and(\App\Models\Complaint::whereNotNull('contact')->count())->toBe(0)
        ->and(SampleRecord::idsFor(\App\Models\Complaint::class))->toHaveCount(6);

    // Old ones get handled by the tick, so the overdue list never grows forever.
    \App\Models\Complaint::query()->update(['created_at' => now()->subDays(8)]);
    \App\Support\Sample\DemoInbox::tick();
    expect(\App\Models\Complaint::whereIn('status', ['new', 'in_progress'])->count())->toBe(0);

    // sample:clear removes them.
    $this->artisan('sample:clear', ['--force' => true]);
    expect(\App\Models\Complaint::count())->toBe(0);
});
