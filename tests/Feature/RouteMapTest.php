<?php

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use App\Services\RoadLine;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    $this->route = BusRoute::with('checkpoints')->where('name', 'CDO Agora Terminal → Kibawe')->first();
});

function pinAll(BusRoute $route): void
{
    foreach ($route->checkpoints as $i => $stop) {
        $stop->update(['latitude' => 8.5 - $i * 0.15, 'longitude' => 124.7 + $i * 0.05]);
    }
}

function osrmReply(int $points = 50): array
{
    $line = [];
    for ($i = 0; $i < $points; $i++) {
        // A wiggly road, so simplifying has something to keep.
        $line[] = [124.7 + $i * 0.01, 8.5 - $i * 0.02 + ($i % 2 ? 0.003 : 0)];
    }

    return ['code' => 'Ok', 'routes' => [['geometry' => ['type' => 'LineString', 'coordinates' => $line]]]];
}

test('the admin can refresh a route\'s road line', function () {
    pinAll($this->route);
    Http::fake(['router.project-osrm.org/*' => Http::response(osrmReply())]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.routes.road-line', $this->route))
        ->assertRedirect(route('admin.routes'))
        ->assertSessionHas('status');

    $route = $this->route->fresh();
    expect($route->road_line)->toBeArray()->not->toBeEmpty()
        ->and($route->road_line[0])->toBe([8.5, 124.7]) // [lat, lng] for the map
        ->and($route->road_line_updated_at)->not->toBeNull();

    // One request, with the stops in route order as lng,lat.
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '124.7,8.5;'));
});

test('the road line needs every stop\'s map pin', function () {
    Http::fake();
    $this->route->checkpoints->get(2)->update(['latitude' => null, 'longitude' => null]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.routes.road-line', $this->route))
        ->assertRedirect(route('admin.routes'))
        ->assertSessionHasErrors('road_line', null, 'route'.$this->route->id);

    Http::assertNothingSent();
    expect($this->route->fresh()->road_line)->toBeNull();
});

test('a routing failure is reported, not saved', function () {
    pinAll($this->route);
    Http::fake(['router.project-osrm.org/*' => Http::response(['code' => 'NoRoute'], 400)]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.routes.road-line', $this->route))
        ->assertSessionHasErrors('road_line', null, 'route'.$this->route->id);

    expect($this->route->fresh()->road_line)->toBeNull();
});

test('only admins can refresh a road line', function () {
    Http::fake();

    $this->post(route('admin.routes.road-line', $this->route))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post(route('admin.routes.road-line', $this->route))->assertForbidden();

    Http::assertNothingSent();
});

test('the simplified line keeps its ends and drops points on a straight road', function () {
    $straight = array_map(fn ($i) => [8.0 + $i * 0.001, 125.0], range(0, 100));

    expect(RoadLine::simplify($straight, 0.00014))->toBe([[8.0, 125.0], [8.1, 125.0]]);
});

test('passengers get the saved road line as a small cacheable file', function () {
    $this->route->forceFill(['road_line' => [[8.5, 124.7], [8.4, 124.8]], 'road_line_updated_at' => now()])->save();

    $this->get(route('passenger.road', $this->route))
        ->assertOk()
        ->assertExactJson(['points' => [[8.5, 124.7], [8.4, 124.8]]])
        ->assertHeader('ETag');

    // A route without one gives an empty line (the map then joins the stops).
    $other = BusRoute::whereKeyNot($this->route->id)->first();
    $this->get(route('passenger.road', $other))->assertOk()->assertExactJson(['points' => []]);
});

test('the track page has the map data, with each bus at its last reported stop', function () {
    pinAll($this->route);
    $bus = Bus::factory()->create(['number' => '31']);
    $valencia = Checkpoint::where('code', 'VLC')->first();
    CheckpointReport::create([
        'bus_id' => $bus->id,
        'bus_route_id' => $this->route->id,
        'checkpoint_id' => $valencia->id,
        'reported_at' => now()->subMinutes(5),
    ]);

    $html = $this->get('/passenger?route='.$this->route->id)->assertOk()->assertSee('data-route-map', false)->getContent();

    preg_match('/<script type="application\/json" data-route-map-data>(.*?)<\/script>/s', $html, $m);
    $data = json_decode($m[1], true);

    expect($data['route'])->toBe($this->route->id)
        ->and($data['stops'])->toHaveCount($this->route->checkpoints->count())
        ->and($data['stops'][0]['km'])->toEqual(0)
        ->and($data['buses'])->toHaveCount(1)
        ->and($data['buses'][0]['stop'])->toBe($valencia->id)
        ->and($data['buses'][0]['number'])->toBe('31')
        ->and($data['buses'][0]['at'])->toBeGreaterThanOrEqual(3)->toBeLessThan(4); // Valencia is the 4th stop
});

function mapData(string $html): array
{
    preg_match('/<script type="application\/json" data-route-map-data>(.*?)<\/script>/s', $html, $m);

    return json_decode($m[1], true);
}

test('home shows every bus on the map; track a bus with a stop shows only the next bus to it', function () {
    pinAll($this->route);
    $stops = $this->route->checkpoints;
    $near = Bus::factory()->create(['number' => '41']);
    $far = Bus::factory()->create(['number' => '42']);
    foreach ([[$near, 3, 5], [$far, 1, 10]] as [$bus, $at, $ago]) {
        CheckpointReport::create(['bus_id' => $bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => $stops[$at]->id, 'reported_at' => now()->subMinutes($ago)]);
    }

    $home = mapData($this->get('/?route='.$this->route->id)->assertOk()->getContent());
    expect($home['mode'])->toBe('all')
        ->and(collect($home['buses'])->pluck('number')->sort()->values()->all())->toBe(['41', '42']);

    $track = mapData($this->get('/passenger?route='.$this->route->id.'&from='.$stops[5]->id)->assertOk()->getContent());
    expect($track['mode'])->toBe('next')
        ->and($track['here'])->toBe($stops[5]->id)
        ->and($track['buses'])->toHaveCount(1)
        ->and($track['buses'][0]['number'])->toBe('41') // the closer one arrives first
        ->and($track['next']['eta'])->not->toBeEmpty()
        ->and($track['next']['seen'])->toBe($stops[3]->name);
});

test('the map uses CARTO\'s clean style when a key is set', function () {
    config(['services.carto.key' => 'test-key']);
    $html = $this->get('/passenger')->getContent();
    preg_match('/<script type="application\/json" data-route-map-data>(.*?)<\/script>/s', $html, $m);

    expect(json_decode($m[1], true)['tiles']['key'])->toBe('test-key');
});

test('the track page works before any map pins are set', function () {
    Checkpoint::query()->update(['latitude' => null, 'longitude' => null]);
    $this->get('/passenger')->assertOk()->assertSee('data-route-map', false);
});

test('the map pictures are allowed by the security policy', function () {
    expect($this->get('/passenger')->headers->get('Content-Security-Policy'))
        ->toContain('img-src \'self\' data: blob: https://basemaps.cartocdn.com https://tile.openstreetmap.org');
});

test('the phone tab bar marks the current tab', function () {
    $this->get('/passenger')->assertOk()->assertSee('<nav class="tabbar"', false)
        ->assertSeeInOrder(['class="tab" href="'.route('passenger').'"', 'aria-current="page"'], false);
    $this->get('/fares')->assertSeeInOrder(['class="tab" href="'.route('fares').'"', 'aria-current="page"'], false);
});
