<?php

use App\Enums\Role;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use App\Services\BusTracker;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;
use Database\Seeders\SampleShedSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class, SampleShedSeeder::class]);
    $this->south = BusRoute::with('checkpoints')->where('name', 'CDO Agora Terminal → Kibawe')->first();
    $this->north = BusRoute::with('checkpoints')->where('name', 'Kibawe → CDO Agora Terminal')->first();
});

function shedBus(BusRoute $route, string $code, int $minutesAgo): Bus
{
    $bus = Bus::factory()->create();
    CheckpointReport::create(['bus_id' => $bus->id, 'bus_route_id' => $route->id,
        'checkpoint_id' => Checkpoint::where('code', $code)->value('id'), 'reported_at' => now()->subMinutes($minutesAgo)]);

    return $bus;
}

test('sample sheds sit in km order on both directions', function () {
    $names = fn (BusRoute $r) => $r->checkpoints->pluck('name')->all();

    expect($this->south->checkpoints)->toHaveCount(15)
        ->and($names($this->south))->toBe(array_reverse($names($this->north)))
        ->and(array_slice($names($this->south), 6, 3))->toBe(['Aglayan Waiting Shed', 'Valencia', 'Lumbo Waiting Shed'])
        // Lumbo is 115 km from CDO, so 63 km from Kibawe.
        ->and((float) $this->north->stop(Checkpoint::where('code', 'S-LMBO')->value('id'))->pivot->km_from_origin)->toBe(63.0);
});

test('a shed gets arrival times from the road, and a bus is only late once overdue at the next checkpoint', function () {
    // At Valencia 10 min ago; Lumbo shed is 7 km on (about 11 min), Maramag 23 km (35 min).
    shedBus($this->south, 'VLC', 10);
    $lumbo = Checkpoint::where('code', 'S-LMBO')->first();

    $coming = app(BusTracker::class)->approaching($this->south, $lumbo);
    expect($coming)->toHaveCount(1)->and($coming->first()->etaMinutes)->toBe(1);

    // 30 min later it's past Lumbo's time but not overdue at Maramag: not delayed.
    $this->travel(30)->minutes();
    $position = app(BusTracker::class)->positions()->first();
    expect($position->status)->not->toBe(\App\Services\BusPosition::DELAYED);
});

test('on the route line the bus moves past sheds toward the next checkpoint', function () {
    shedBus($this->south, 'VLC', 20);
    $tracker = app(BusTracker::class);
    $at = $tracker->progress($tracker->positions()->first());

    // Stops: … 7 Valencia (index 7), 8 Lumbo shed, 9 CMU shed, 10 Maramag. 20 of 35 min → past Lumbo.
    expect($at)->toBeGreaterThan(8.0)->toBeLessThan(10.0);
});

test('Line Inspectors never get a shed as their post, and a report from a shed is refused', function () {
    $inspector = User::factory()->create(['role' => Role::Inspector]);
    $this->actingAs($inspector)->get('/inspector')->assertOk()->assertDontSee('Lumbo Waiting Shed');

    $bus = Bus::factory()->create();
    $this->post('/inspector/reports', ['bus_id' => $bus->id, 'bus_route_id' => $this->south->id,
        'checkpoint_id' => Checkpoint::where('code', 'S-LMBO')->value('id')])->assertSessionHasErrors();
    expect(CheckpointReport::count())->toBe(0);
});

test('passengers can pick a shed as their stop', function () {
    shedBus($this->south, 'VLC', 5);
    $lumbo = Checkpoint::where('code', 'S-LMBO')->value('id');

    $this->get("/passenger?route={$this->south->id}&from={$lumbo}")->assertOk()->assertSee('Buses coming to Lumbo Waiting Shed');
});
