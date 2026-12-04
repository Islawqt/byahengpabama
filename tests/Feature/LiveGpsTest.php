<?php

use App\Enums\Role;
use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\GpsDevice;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\RouteGeometry;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    RouteGeometry::forget();
    $this->south = BusRoute::with('checkpoints')->where('name', 'CDO Agora Terminal → Kibawe')->first();
    $this->north = BusRoute::with('checkpoints')->where('name', 'Kibawe → CDO Agora Terminal')->first();
});

/** A GPS fix for a bus at the given km along the route, made $secondsAgo. */
function fixAt(Bus $bus, BusRoute $route, float $km, int $secondsAgo = 10, float $speed = 40, bool $end = false): BusLocation
{
    [$lat, $lng] = RouteGeometry::pointAt($route, $km);

    return BusLocation::create(['bus_id' => $bus->id, 'bus_route_id' => $route->id, 'latitude' => $lat, 'longitude' => $lng,
        'speed_kph' => $speed, 'km_along' => $km, 'trip_ended' => $end, 'recorded_at' => now()->subSeconds($secondsAgo)]);
}

function stopOn(BusRoute $route, string $code): Checkpoint
{
    return $route->stop(Checkpoint::where('code', $code)->value('id'));
}

test('a point on the road maps back to the same km from the route start', function () {
    $maramag = stopOn($this->south, 'MRG');
    [$lat, $lng] = RouteGeometry::pointAt($this->south, 120.0);
    $place = RouteGeometry::locate($this->south, $lat, $lng);

    expect($place['km'])->toEqualWithDelta(120.0, 0.5)
        ->and($place['off'])->toBeLessThan(0.1)
        // A stop's own pin lands on its own km.
        ->and(RouteGeometry::locate($this->south, (float) $maramag->latitude, (float) $maramag->longitude)['km'])
        ->toEqualWithDelta((float) $maramag->pivot->km_from_origin, 0.5);
});

test('a bus with a fresh GPS fix is live, placed by km, and timed by its speed', function () {
    $bus = Bus::factory()->create();
    $maramag = stopOn($this->south, 'MRG'); // 131 km from CDO
    fixAt($bus, $this->south, 111.0, speed: 40); // 20 km before Maramag

    $p = app(BusTracker::class)->approaching($this->south, $maramag)->first();

    expect($p->isLive())->toBeTrue()
        ->and($p->km)->toBe(111.0)
        ->and($p->checkpoint->code)->toBe('VLC') // Valencia (108 km) is the last stop passed
        ->and($p->etaMinutes)->toBe(30); // 20 km at 40 km/h
});

test('a slow crawl uses the usual speed so the time does not jump to hours', function () {
    $bus = Bus::factory()->create();
    fixAt($bus, $this->south, 111.0, speed: 4);

    $p = app(BusTracker::class)->approaching($this->south, stopOn($this->south, 'MRG'))->first();

    expect($p->speedKph)->toBe(40.0)->and($p->etaMinutes)->toBe(30);
});

test('a bus past the stop is no longer coming, and the route line places it between stops', function () {
    $bus = Bus::factory()->create();
    fixAt($bus, $this->south, 140.0);
    $tracker = app(BusTracker::class);

    expect($tracker->approaching($this->south, stopOn($this->south, 'MRG')))->toBeEmpty();

    // Maramag (131, index 4) → Don Carlos (150, index 5): 9 of 19 km.
    expect($tracker->progress($tracker->positions()->first()))->toEqualWithDelta(4 + 9 / 19, 0.01);
});

test('lost signal: estimated for a while, then checkpoint reports take over', function () {
    $bus = Bus::factory()->create();
    fixAt($bus, $this->south, 111.0, secondsAgo: 5 * 60);

    $p = app(BusTracker::class)->positions()->first();
    expect($p->isGps())->toBeTrue()->and($p->signalLost)->toBeTrue()->and($p->isLive())->toBeFalse()
        // Moved on at the usual 40 km/h for 5 minutes.
        ->and($p->km)->toEqualWithDelta(111 + 40 * 5 / 60, 0.05);

    // After 15 minutes without GPS, the bus falls back to its checkpoint report.
    $this->travel(20)->minutes();
    CheckpointReport::create(['bus_id' => $bus->id, 'bus_route_id' => $this->south->id,
        'checkpoint_id' => stopOn($this->south, 'VLC')->id, 'reported_at' => now()->subMinutes(30)]);
    $p = app(BusTracker::class)->positions()->first();
    expect($p->isGps())->toBeFalse()->and($p->checkpoint->code)->toBe('VLC');
});

test('a newer checkpoint report wins over a lost signal, and an ended trip is ignored', function () {
    $bus = Bus::factory()->create();
    fixAt($bus, $this->south, 111.0, secondsAgo: 6 * 60);
    CheckpointReport::create(['bus_id' => $bus->id, 'bus_route_id' => $this->south->id,
        'checkpoint_id' => stopOn($this->south, 'MRG')->id, 'reported_at' => now()->subMinute()]);

    expect(app(BusTracker::class)->positions()->first()->isGps())->toBeFalse();

    $other = Bus::factory()->create();
    fixAt($other, $this->south, 178.0, speed: 0, end: true);
    expect(app(BusTracker::class)->positions()->firstWhere('bus.id', $other->id)->isGps())->toBeFalse();
});

test('a GPS bus with a reported breakdown is stopped and has no arrival time', function () {
    $bus = Bus::factory()->create();
    fixAt($bus, $this->south, 111.0);
    $bus->problems()->create(['kind' => 'breakdown', 'checkpoint_id' => stopOn($this->south, 'VLC')->id, 'reported_at' => now()]);

    $p = app(BusTracker::class)->approaching($this->south, stopOn($this->south, 'MRG'))->first();

    expect($p->status)->toBe(BusPosition::STOPPED)->and($p->etaMinutes)->toBeNull();
});

test('devices send points with their own key; unknown keys and unlinked devices are refused', function () {
    $bus = Bus::factory()->create();
    $device = new GpsDevice(['name' => 'Phone on '.$bus->label(), 'bus_id' => $bus->id]);
    $key = $device->issueKey();
    $device->save();
    [$lat, $lng] = RouteGeometry::pointAt($this->south, 50);
    $body = ['route' => $this->south->id, 'points' => [['lat' => $lat, 'lng' => $lng, 'speed' => 42.5, 'at' => now()->getTimestampMs()]]];

    $this->postJson('/gps/points', $body)->assertUnauthorized();
    $this->postJson('/gps/points', $body, ['Authorization' => 'Bearer bpd_wrong'])->assertUnauthorized();

    $this->postJson('/gps/points', $body, ['Authorization' => "Bearer {$key}"])->assertOk()->assertJson(['saved' => 1, 'off_route' => 0]);
    $fix = BusLocation::first();
    expect($fix->bus_id)->toBe($bus->id)->and($fix->km_along)->toEqualWithDelta(50, 0.5)->and($fix->speed_kph)->toBe(42.5)
        ->and($device->fresh()->last_seen_at)->not->toBeNull()
        ->and(GpsDevice::first()->token_hash)->not->toContain($key);

    // Off the road (Manila): kept, but not placed on the route.
    $this->postJson('/gps/points', ['route' => $this->south->id, 'points' => [['lat' => 14.6, 'lng' => 121.0, 'at' => now()->getTimestampMs()]]], ['Authorization' => "Bearer {$key}"])
        ->assertJson(['off_route' => 1]);
    expect(BusLocation::latest('id')->first()->km_along)->toBeNull();

    $device->update(['bus_id' => null]);
    $this->postJson('/gps/points', $body, ['Authorization' => "Bearer {$key}"])->assertStatus(409);
    $this->getJson('/gps/me', ['Authorization' => "Bearer {$key}"])->assertOk()->assertJsonPath('bus', null)->assertJsonCount(2, 'routes');
});

test('admin adds a device, sees its link once, links it to a bus and removes it', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $bus = Bus::factory()->create();

    $this->actingAs($admin)->post('/admin/devices', ['name' => 'Phone A', 'bus_id' => $bus->id])->assertRedirect()->assertSessionHas('device_key');
    $device = GpsDevice::firstWhere('name', 'Phone A');
    expect($device->bus_id)->toBe($bus->id);

    $this->actingAs($admin)->get('/admin/devices')->assertOk()->assertSee('Phone A')->assertSee('Never used');
    $this->actingAs($admin)->patch("/admin/devices/{$device->id}", ['bus_id' => null])->assertRedirect();
    expect($device->fresh()->bus_id)->toBeNull();
    $this->actingAs($admin)->delete("/admin/devices/{$device->id}")->assertRedirect();
    expect(GpsDevice::count())->toBe(0);

    $inspector = User::factory()->create(['role' => Role::Inspector]);
    $this->actingAs($inspector)->get('/admin/devices')->assertForbidden();
});

test('the tracker page opens without signing in and passengers see Live on a GPS bus', function () {
    $this->get('/tracker')->assertOk()->assertSee('Bus GPS tracker')->assertSee('Start trip');

    $bus = Bus::factory()->create();
    fixAt($bus, $this->south, 111.0);
    $cdo = Checkpoint::where('code', 'CDO')->value('id');
    $this->get('/passenger?from='.stopOn($this->south, 'MRG')->id.'&to='.Checkpoint::where('code', 'KBW')->value('id'))
        ->assertOk()->assertSee('bus-live', false)->assertSee('Live GPS')->assertSee('km away at')->assertSee('km/h');
});

test('the simulator drives a bus along the road', function () {
    $bus = Bus::factory()->create(['number' => '901']);
    $this->artisan('gps:simulate', ['--bus' => '901', '--route' => $this->south->id, '--restart' => true])->assertSuccessful();
    $this->travel(10)->minutes();
    $this->artisan('gps:simulate', ['--bus' => '901', '--route' => $this->south->id, '--speed' => 60])->assertSuccessful();

    $kms = $bus->locations()->orderBy('id')->pluck('km_along')->all();
    expect($kms[0])->toEqualWithDelta(0.5, 0.01)->and($kms[1])->toEqualWithDelta(10.5, 0.1);
});
