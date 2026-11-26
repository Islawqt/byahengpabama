<?php

use App\Models\Bus;
use App\Models\BusProblem;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    $this->route = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->first();
    $this->inspector = User::factory()->create();
});

function seenAt(BusRoute $route, string $number, string $code, int $minutesAgo): Bus
{
    $bus = Bus::factory()->create(['number' => $number]);
    CheckpointReport::create([
        'bus_id' => $bus->id,
        'bus_route_id' => $route->id,
        'checkpoint_id' => Checkpoint::where('code', $code)->value('id'),
        'reported_at' => now()->subMinutes($minutesAgo),
    ]);

    return $bus;
}

test('an inspector can mark a bus that broke down, and passengers see it as Stopped', function () {
    $broken = seenAt($this->route, '14', 'MLY', 6);

    $this->actingAs($this->inspector)->post('/inspector/problems', [
        'bus_id' => $broken->id,
        'kind' => 'breakdown',
    ])->assertRedirect(route('inspector'))->assertSessionHas('status', 'Bus 14 marked Stopped: Breakdown.');

    $problem = BusProblem::sole();
    expect($problem->user_id)->toBe($this->inspector->id)->and($problem->resolved_at)->toBeNull();

    $maramag = Checkpoint::where('code', 'MRG')->first();
    auth()->logout();
    $this->get("/passenger?route={$this->route->id}&from={$maramag->id}")
        ->assertOk()
        ->assertSee('Stopped')
        ->assertSee('Breakdown reported')
        ->assertDontSee('53 min');
});

test('a stopped bus has no arrival time and the next running bus comes first', function () {
    $broken = seenAt($this->route, '14', 'MLY', 6);   // nearer, but stopped
    $running = seenAt($this->route, '07', 'VLC', 50); // farther back, still running
    $broken->problems()->create(['kind' => 'flat_tire', 'reported_at' => now()]);

    $buses = app(BusTracker::class)->approaching($this->route, Checkpoint::where('code', 'MRG')->first());

    expect($buses->first()->bus->is($running))->toBeTrue()
        ->and($buses->last()->status)->toBe(BusPosition::STOPPED)
        ->and($buses->last()->etaMinutes)->toBeNull()
        ->and($buses->last()->problem->label())->toBe('Flat tire');
});

test('the problem clears by itself when the bus is reported at a checkpoint again', function () {
    $bus = seenAt($this->route, '14', 'MLY', 30);
    $bus->problems()->create(['kind' => 'breakdown', 'reported_at' => now()->subMinutes(20)]);

    $this->actingAs($this->inspector)->post('/inspector/reports', [
        'bus_id' => $bus->id,
        'bus_route_id' => $this->route->id,
        'checkpoint_id' => Checkpoint::where('code', 'VLC')->value('id'),
        'confirmed' => 1, // it got here quickly; the inspector says it is right
    ]);

    expect(BusProblem::sole()->resolved_by)->toBe('report')
        ->and(app(BusTracker::class)->positions()->first()->status)->not->toBe(BusPosition::STOPPED);
});

test('marking the same bus twice updates the open problem instead of adding another', function () {
    $bus = seenAt($this->route, '14', 'MLY', 6);
    $this->actingAs($this->inspector)->post('/inspector/problems', ['bus_id' => $bus->id, 'kind' => 'breakdown']);
    $this->actingAs($this->inspector)->post('/inspector/problems', ['bus_id' => $bus->id, 'kind' => 'flat_tire']);

    expect(BusProblem::count())->toBe(1)->and(BusProblem::sole()->kind)->toBe('flat_tire');
});

test('a problem needs a bus in service and a known reason', function () {
    $bus = seenAt($this->route, '14', 'MLY', 6);

    $this->actingAs($this->inspector)->post('/inspector/problems', ['bus_id' => $bus->id, 'kind' => 'aliens'])
        ->assertSessionHasErrors('kind');
    $this->actingAs($this->inspector)->post('/inspector/problems', ['kind' => 'breakdown'])
        ->assertSessionHasErrors('bus_id');

    expect(BusProblem::count())->toBe(0);
});

test('passengers cannot mark problems', function () {
    $bus = seenAt($this->route, '14', 'MLY', 6);
    $this->post('/inspector/problems', ['bus_id' => $bus->id, 'kind' => 'breakdown'])->assertRedirect('/login');
    expect(BusProblem::count())->toBe(0);
});

test('an admin sees the problem on the dashboard and can put the bus back on the road', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $bus = seenAt($this->route, '14', 'MLY', 6);
    $problem = $bus->problems()->create(['kind' => 'breakdown', 'reported_at' => now(), 'user_id' => $this->inspector->id]);

    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Stopped')->assertSee('Breakdown')->assertSee('Back on the road');

    $this->actingAs($admin)->patch(route('admin.problems.resolve', $problem))->assertRedirect();
    expect($problem->fresh()->resolved_by)->toBe('admin');
});

test('the inspector remote opens with the scanned bus picked, and installs as its own app', function () {
    $bus = seenAt($this->route, '14', 'MLY', 6);

    $html = $this->actingAs($this->inspector)->get('/inspector?bus=14&post='.Checkpoint::where('code', 'VLC')->value('id'))->assertOk()
        ->assertSee('Scan the bus QR')
        ->assertSee('inspector.webmanifest', false)
        ->getContent();

    expect($html)->toMatch('/value="'.$bus->id.'"[^>]*data-number="14"[^>]*checked/s');
    expect(file_exists(public_path('sw.js')))->toBeTrue()
        ->and(json_decode(file_get_contents(public_path('inspector.webmanifest')), true)['start_url'])->toBe('/inspector');
});

test('admins can print a QR sticker for every bus in service', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Bus::factory()->create(['number' => '14']);
    Bus::factory()->create(['number' => '99', 'is_active' => false]);

    $this->actingAs($admin)->get(route('admin.buses.qr'))->assertOk()
        ->assertSee('data-qr="'.route('inspector', ['bus' => '14']).'"', false)
        ->assertSee('Bus 14')
        ->assertDontSee('Bus 99');

    $this->actingAs($this->inspector)->get(route('admin.buses.qr'))->assertForbidden();
});
