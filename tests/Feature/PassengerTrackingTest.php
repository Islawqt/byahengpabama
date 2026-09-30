<?php

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use Database\Seeders\CorridorSeeder;

beforeEach(function () {
    $this->seed(CorridorSeeder::class);
    $this->route = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->first();
});

function reportAt(BusRoute $route, string $busNumber, string $code, int $minutesAgo): Bus
{
    $bus = Bus::factory()->create(['number' => $busNumber]);

    CheckpointReport::create([
        'bus_id' => $bus->id,
        'bus_route_id' => $route->id,
        'checkpoint_id' => Checkpoint::where('code', $code)->value('id'),
        'reported_at' => now()->subMinutes($minutesAgo),
    ]);

    return $bus;
}

test('the passenger page works with no data', function () {
    $this->get('/passenger')->assertOk()->assertSee('No buses are on their way');
});

test('passengers see buses that have not passed their stop, with an ETA', function () {
    // Malaybalay → Maramag is 39 km: 58.5 min at 40 km/h, minus the 6 min since the report.
    reportAt($this->route, '14', 'MLY', 6);
    // Already past Valencia, so not coming to a passenger waiting there.
    reportAt($this->route, '07', 'MRG', 1);

    $maramag = Checkpoint::where('code', 'MRG')->first();
    $valencia = Checkpoint::where('code', 'VLC')->first();

    $this->get("/passenger?route={$this->route->id}&from={$maramag->id}")
        ->assertOk()
        ->assertSeeInOrder(['Bus 14', 'Last seen at', 'Malaybalay', '53']);

    $this->get("/passenger?route={$this->route->id}&from={$valencia->id}")
        ->assertOk()
        ->assertSee('Bus 14')
        ->assertDontSee('Bus 07');
});

test('a bus reported at the passenger\'s stop a while ago is treated as gone', function () {
    reportAt($this->route, '14', 'MLY', 10);
    reportAt($this->route, '22', 'MLY', 1);

    $malaybalay = Checkpoint::where('code', 'MLY')->first();

    $this->get("/passenger?route={$this->route->id}&from={$malaybalay->id}")
        ->assertOk()
        ->assertSee('Bus 22')
        ->assertSee('Due now')
        ->assertDontSee('Bus 14');
});

test('stale reports and reports on the other direction are ignored', function () {
    reportAt($this->route, '14', 'MLY', config('byahe.stale_after_minutes') + 1);
    reportAt(BusRoute::where('name', 'Kibawe → CDO Agora Terminal')->first(), '31', 'VLC', 5);

    $this->get("/passenger?route={$this->route->id}")
        ->assertOk()
        ->assertDontSee('Bus 14')
        ->assertDontSee('Bus 31');
});

test('the fare is shown when the passenger picks a destination', function () {
    $cdo = Checkpoint::where('code', 'CDO')->first();
    $valencia = Checkpoint::where('code', 'VLC')->first();

    // 108 km × ₱2.45 = ₱264.60, 20% off = ₱211.68
    $this->get("/passenger?route={$this->route->id}&from={$cdo->id}&to={$valencia->id}")
        ->assertOk()
        ->assertSee('₱264.60')
        ->assertSee('₱211.68');
});

test('the landing page shows the route', function () {
    reportAt($this->route, '14', 'MLY', 6);

    $this->get('/')->assertOk()->assertSee('Kibawe')->assertSee('Bus 14 here');
});
