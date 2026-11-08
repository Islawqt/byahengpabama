<?php

use App\Enums\BusClass;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\FareSchedule;
use App\Support\Settings;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    $this->route = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->first();
});

/**
 * The "buses coming to your stop" part of the page (the route line below it
 * shows every bus on the road, including ones that have passed).
 */
function arrivals(TestResponse $response): string
{
    $html = $response->getContent();

    return substr($html, strpos($html, 'id="live"'), strpos($html, 'class="route-line"') - strpos($html, 'id="live"'));
}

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
    $this->get('/passenger')->assertOk()->assertSee('No buses on their way yet');
});

test('passengers see buses that have not passed their stop, with an ETA', function () {
    // Malaybalay → Maramag is 39 km: 58.5 min at 40 km/h, minus the 6 min since the report.
    reportAt($this->route, '14', 'MLY', 6);
    // Already past Valencia, so not coming to a passenger waiting there.
    reportAt($this->route, '07', 'MRG', 1);

    $maramag = Checkpoint::where('code', 'MRG')->first();
    $valencia = Checkpoint::where('code', 'VLC')->first();

    expect(arrivals($this->get("/passenger?route={$this->route->id}&from={$maramag->id}")->assertOk()))
        ->toContain('Bus 14', '53 min', 'Last seen at Malaybalay');

    $response = $this->get("/passenger?route={$this->route->id}&from={$valencia->id}")->assertOk();

    expect(arrivals($response))->toContain('Bus 14')->not->toContain('Bus 07');
});

test('a bus reported at the passenger\'s stop a while ago is treated as gone', function () {
    reportAt($this->route, '14', 'MLY', 10);
    reportAt($this->route, '22', 'MLY', 1);

    $malaybalay = Checkpoint::where('code', 'MLY')->first();

    $response = $this->get("/passenger?route={$this->route->id}&from={$malaybalay->id}")->assertOk();

    expect(arrivals($response))->toContain('Bus 22', 'Arriving now')->not->toContain('Bus 14');
});

test('stale reports and reports on the other direction are ignored', function () {
    reportAt($this->route, '14', 'MLY', app(Settings::class)->get('eta.stale_after_minutes') + 1);
    reportAt(BusRoute::where('name', 'Kibawe → CDO Agora Terminal')->first(), '31', 'VLC', 5);

    $this->get("/passenger?route={$this->route->id}")
        ->assertOk()
        ->assertDontSee('Bus 14')
        ->assertDontSee('Bus 31');
});

test('every bus in the list shows its class, not only the next bus', function () {
    // Bus 14 is the next bus to Valencia; Bus 22 is further back, in the "later buses" list.
    reportAt($this->route, '14', 'MLY', 6)->update(['class' => BusClass::Ordinary]);
    reportAt($this->route, '22', 'MFT', 3)->update(['class' => BusClass::Aircon]);

    $valencia = Checkpoint::where('code', 'VLC')->first();
    $html = arrivals($this->get("/passenger?route={$this->route->id}&from={$valencia->id}")->assertOk());
    $later = substr($html, strpos($html, 'bus-list'));

    expect($later)->toContain('Bus 22', 'Aircon')->not->toContain('Bus 14');
});

test('the fare is shown when the passenger picks a destination', function () {
    $cdo = Checkpoint::where('code', 'CDO')->first();
    $valencia = Checkpoint::where('code', 'VLC')->first();

    // ₱12 for the first 5 km + 103 km × ₱2.20 = ₱238.60, 20% off = ₱190.88
    $this->get("/passenger?route={$this->route->id}&from={$cdo->id}&to={$valencia->id}")
        ->assertOk()
        ->assertSee('₱238.60')
        ->assertSee('₱190.88');
});

test('no fare is shown when no fare schedule is in force', function () {
    FareSchedule::query()->delete();
    $cdo = Checkpoint::where('code', 'CDO')->first();
    $valencia = Checkpoint::where('code', 'VLC')->first();

    $this->get("/passenger?route={$this->route->id}&from={$cdo->id}&to={$valencia->id}")
        ->assertOk()
        ->assertDontSee('₱');
});

test('scheduled travel minutes are used for the ETA when both stops have them', function () {
    $this->route->checkpoints()->updateExistingPivot(Checkpoint::where('code', 'MLY')->value('id'), ['minutes_from_origin' => 150]);
    $this->route->checkpoints()->updateExistingPivot(Checkpoint::where('code', 'MRG')->value('id'), ['minutes_from_origin' => 210]);
    reportAt($this->route, '14', 'MLY', 6);

    // 210 - 150 = 60 scheduled minutes, minus the 6 since the report.
    $this->get("/passenger?route={$this->route->id}&from=".Checkpoint::where('code', 'MRG')->value('id'))
        ->assertSeeInOrder(['Bus 14', '54 min']);
});

test('the landing page shows the route', function () {
    reportAt($this->route, '14', 'MLY', 6);

    $bus = Bus::where('number', '14')->first();

    $this->get('/')->assertOk()->assertSee('Kibawe')->assertSee('data-bus="'.$bus->id.'"', false);
});
