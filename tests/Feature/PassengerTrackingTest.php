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

    // From the list heading to the end of the page (the map now comes first).
    $start = strpos($html, 'class="live-status"');

    // …up to the map card, which follows the list.
    return substr($html, $start, (strpos($html, 'data-tour="route"') ?: strlen($html)) - $start);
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
    // Ordinary is chosen until the passenger picks another type.
    $this->get('/passenger')->assertOk()->assertSee('No Ordinary buses on their way yet');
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
    $html = arrivals($this->get("/passenger?route={$this->route->id}&from={$valencia->id}&type=all")->assertOk());
    $row = fn (string $bus) => substr($html, strpos($html, $bus), 900);

    expect($row('Bus 14'))->toContain('Ordinary')
        ->and($row('Bus 22'))->toContain('Aircon');
});

test('the fare is shown when the passenger picks a destination', function () {
    $cdo = Checkpoint::where('code', 'CDO')->first();
    $valencia = Checkpoint::where('code', 'VLC')->first();

    // Ordinary from Sept 28, 2026: ₱12 for the first 5 km + 103 km × ₱2.20 = ₱238.60 → ₱238.50;
    // 20% off the exact fare = ₱190.88 → ₱191.00 (nearest 25 centavos)
    $this->get("/passenger?route={$this->route->id}&from={$cdo->id}&to={$valencia->id}")
        ->assertOk()
        ->assertSee('₱238.50')
        ->assertSee('₱191.00');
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

test('a bus that is overdue at its next checkpoint is marked Delayed, not "Arriving now"', function () {
    // Malaybalay → Valencia is 16 km: 24 minutes at 40 km/h, plus 15 minutes of grace.
    $bus = reportAt($this->route, '14', 'MLY', 45);
    reportAt($this->route, '22', 'MLY', 30);
    $valencia = Checkpoint::where('code', 'VLC')->value('id');

    $list = arrivals($this->get("/passenger?route={$this->route->id}&from={$valencia}"));

    // Bus 14 keeps a time (it still needs a minute or more), never "Arriving now".
    expect($list)->toContain('Delayed')->toContain('no new report yet')->toContain('min late');
    expect(substr_count($list, 'no new report yet'))->toBe(1); // Bus 22 is still on time

    // A new report further along clears it.
    CheckpointReport::create([
        'bus_id' => $bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => $valencia, 'reported_at' => now(),
    ]);

    expect(arrivals($this->get("/passenger?route={$this->route->id}&from={$valencia}")))->not->toContain('no new report yet');
});

test('the grace period before a bus is marked Delayed is an admin setting', function () {
    reportAt($this->route, '14', 'MLY', 45);
    app(Settings::class)->set('eta.delayed_after_minutes', 60);

    expect(arrivals($this->get('/passenger')))->not->toContain('Delayed');
});

test('a bus waiting at its terminal is never Delayed', function () {
    reportAt($this->route, '14', 'CDO', 180);

    expect(arrivals($this->get('/passenger')))->toContain('At Terminal')->not->toContain('Delayed');
});

test('arrival shows as a clock time, plus when the bus reaches where you are going', function () {
    $this->travelTo(now()->setTime(13, 28));
    // Manolo Fortich → Malaybalay is 64 km: 96 min, minus the 7 min since the report = 89 min.
    reportAt($this->route, '110', 'MFT', 7);
    $malaybalay = Checkpoint::where('code', 'MLY')->value('id');
    $maramag = Checkpoint::where('code', 'MRG')->value('id');

    $list = arrivals($this->get("/passenger?route={$this->route->id}&from={$malaybalay}&to={$maramag}"));

    // 13:28 + 89 min = 2:57 PM; Malaybalay → Maramag is 39 km (59 min) more = 3:56 PM.
    expect($list)->toContain('2:57 PM', 'in 1 hr 29 min', 'Reaches Maramag around 3:56 PM');
});

test('a delayed bus gets a later arrival time that keeps moving, with how late it is', function () {
    $this->travelTo(now()->setTime(14, 20));
    // Last seen at Malaybalay 45 min ago; it should have reached Valencia (24 min + 15 grace) by now.
    // To Maramag it still needs at least Valencia → Maramag (23 km, 35 min): 2:55 PM,
    // instead of the usual 59 min after the 1:35 PM report (2:34 PM): 21 min late.
    reportAt($this->route, '14', 'MLY', 45);
    $maramag = Checkpoint::where('code', 'MRG')->value('id');

    $list = arrivals($this->get("/passenger?route={$this->route->id}&from={$maramag}"));

    expect($list)->toContain('Delayed', '2:34 PM', '2:55 PM', '21 min late', 'Took longer than usual after Malaybalay');
});

test('a bus at its terminal shows when it would arrive if it left now', function () {
    $this->travelTo(now()->setTime(13, 28));
    reportAt($this->route, '103', 'CDO', 5);
    $malaybalay = Checkpoint::where('code', 'MLY')->value('id');

    // CDO → Malaybalay is 92 km: 138 min after it leaves = 3:46 PM.
    expect(arrivals($this->get("/passenger?route={$this->route->id}&from={$malaybalay}")))
        ->toContain('Not left yet', 'If it leaves now: about 3:46 PM');
});

test('a stopped bus shows no time until it moves again', function () {
    $bus = reportAt($this->route, '115', 'MFT', 10);
    $bus->problems()->create(['kind' => 'breakdown', 'reported_at' => now()]);

    expect(arrivals($this->get('/passenger')))->toContain('No time yet', 'A new time shows as soon as the bus moves again.');
});

test('the stop search lists every stop with its kind, km and next bus time', function () {
    $this->travelTo(now()->setTime(13, 28));
    reportAt($this->route, '110', 'MFT', 7);
    $valencia = Checkpoint::where('code', 'VLC')->value('id');
    $maramag = Checkpoint::where('code', 'MRG')->value('id');

    $html = $this->get("/passenger?route={$this->route->id}&from={$valencia}&to={$maramag}")->assertOk()->getContent();

    expect($html)->toContain('data-trip-search', 'Your location', 'Where to?', '"name":"Valencia"', '"kind":"checkpoint"', '"next":"3:21 PM"', 'Bagontaas')
        // The plain lists stay for phones without JavaScript.
        ->toContain('name="from"', 'name="to"');
});

test('the direction follows the stops picked, and a stop cannot be both From and To', function () {
    $back = BusRoute::where('name', 'Kibawe → CDO Agora Terminal')->first();
    $valencia = Checkpoint::where('code', 'VLC')->value('id');
    $malaybalay = Checkpoint::where('code', 'MLY')->value('id');
    $kibawe = Checkpoint::where('code', 'KBW')->value('id');

    // Valencia → Malaybalay goes toward CDO, even when asked on the CDO → Kibawe route.
    $this->get("/passenger?route={$this->route->id}&from={$valencia}&to={$malaybalay}")
        ->assertOk()->assertSee('To CDO')->assertSee('Buses coming to Valencia');
    // Waiting at Kibawe means leaving from it.
    $this->get("/passenger?route={$this->route->id}&from={$kibawe}")->assertSee('value="'.$back->id.'" checked', false);
    // The same stop twice: no destination.
    $this->get("/passenger?route={$this->route->id}&from={$valencia}&to={$valencia}")->assertDontSee('Reaches Valencia');
});

test('Ordinary is the bus type until the passenger picks another, and their pick is kept', function () {
    Bus::factory()->create(['number' => '8801', 'class' => BusClass::Ordinary]); // Pabama runs ordinary buses
    reportAt($this->route, '30', 'MLY', 5)->update(['class' => BusClass::Aircon]);
    $valencia = Checkpoint::where('code', 'VLC')->value('id');

    expect(arrivals($this->get("/passenger?route={$this->route->id}&from={$valencia}")))->not->toContain('Bus 30');
    $this->withUnencryptedCookie('bus_type', 'all')->get("/passenger?route={$this->route->id}&from={$valencia}")->assertSee('Bus 30');
});

test('only the bus types Pabama runs are offered, and a missing default falls back to all', function () {
    reportAt($this->route, '8814', 'MLY', 5)->update(['class' => BusClass::SuperDeluxe]);
    $valencia = Checkpoint::where('code', 'VLC')->value('id');
    $html = $this->get("/passenger?route={$this->route->id}&from={$valencia}")->assertOk()->getContent();

    // No ordinary bus: the page starts on "All", so the Super Deluxe bus shows.
    expect(arrivals($this->get("/passenger?route={$this->route->id}&from={$valencia}")))->toContain('Bus 8814')
        ->and($html)->toContain('value="super_deluxe"')
        ->and($html)->not->toContain('name="type" value="ordinary"')
        ->and($html)->not->toContain('name="type" value="luxury"');
});
