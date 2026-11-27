<?php

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\Complaint;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    $this->route = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->first();
});

it('gives the app its settings and the routes with stops in order', function () {
    $this->getJson('/api/v1/app')->assertOk()->assertJsonStructure(['minVersion', 'demo', 'serverTime', 'contacts', 'onTheRoad', 'latestReport', 'fareFrom']);

    $stops = $this->getJson('/api/v1/routes')->assertOk()
        ->assertJsonStructure(['routes' => [['id', 'name', 'from', 'to', 'stops' => [['id', 'code', 'name', 'sequence', 'km', 'lat', 'lng']]]]])
        ->json('routes.0.stops');
    $this->getJson("/api/v1/routes/{$this->route->id}/road")->assertOk()->assertJsonStructure(['points', 'updatedAt']);
    $this->getJson('/api/v1/routes/999999/road')->assertNotFound();
    expect(collect($stops)->pluck('sequence')->all())->toBe(collect($stops)->pluck('sequence')->sort()->values()->all());
});

it('lists the buses coming to a stop the same way the website does', function () {
    $bus = Bus::factory()->create(['number' => '111']);
    CheckpointReport::create([
        'bus_id' => $bus->id, 'bus_route_id' => $this->route->id,
        'checkpoint_id' => Checkpoint::where('code', 'MLY')->value('id'), 'reported_at' => now()->subMinutes(5),
    ]);
    $valencia = $this->route->checkpoints->firstWhere('code', 'VLC');

    $json = $this->getJson("/api/v1/buses?route={$this->route->id}&from={$valencia->id}")->assertOk()
        ->assertJsonPath('stop.name', $valencia->name)
        ->assertJsonStructure(['updatedAt', 'buses' => [['number', 'class', 'status', 'statusLabel', 'etaMinutes', 'etaLabel', 'lastSeen' => ['stop', 'at', 'ago']]], 'onRoute'])
        ->json();
    expect($json['buses'][0]['number'])->toBe('111');

    $this->getJson("/api/v1/buses?route={$this->route->id}&from=999999")->assertNotFound();
    $this->getJson('/api/v1/buses?route=999999')->assertNotFound();
    $this->getJson("/api/v1/buses?route={$this->route->id}&type=bus")->assertUnprocessable();
});

it('answers in the language the app asks for', function () {
    $valencia = $this->route->checkpoints->firstWhere('code', 'VLC');
    $bus = Bus::factory()->create(['number' => '112']);
    CheckpointReport::create([
        'bus_id' => $bus->id, 'bus_route_id' => $this->route->id,
        'checkpoint_id' => Checkpoint::where('code', 'MLY')->value('id'), 'reported_at' => now(),
    ]);

    $en = $this->getJson("/api/v1/buses?route={$this->route->id}&from={$valencia->id}&lang=en")->json('buses.0.statusLabel');
    $ceb = $this->getJson("/api/v1/buses?route={$this->route->id}&from={$valencia->id}&lang=ceb")->json('buses.0.statusLabel');
    expect($en)->toBeIn(['In Transit', 'Incoming', 'Delayed']);
    expect($ceb)->toBe(trans($en, [], 'ceb'));
});

it('works out a fare and refuses a trip that goes backwards', function () {
    $stops = $this->route->checkpoints;
    $first = $stops->first();
    $last = $stops->last();

    $this->getJson("/api/v1/fares?route={$this->route->id}&from={$first->id}&to={$last->id}")->assertOk()
        ->assertJsonStructure(['from', 'to', 'km', 'fares' => [['class', 'classLabel', 'regular', 'discounted']]]);
    $this->getJson("/api/v1/fares?route={$this->route->id}&from={$last->id}&to={$first->id}")->assertStatus(422);
    $this->getJson('/api/v1/fares/matrix')->assertOk()->assertJsonStructure(['classes', 'routes' => [['id', 'stops', 'fares']]]);
});

it('shows only published news, pinned first', function () {
    $live = Announcement::create(['title' => 'Road repair near Maramag', 'body' => 'Expect delays.', 'category' => Announcement::categories()[0], 'published_at' => now()->subHour()]);
    $pinned = Announcement::create(['title' => 'Holiday trips', 'body' => 'Extra buses.', 'category' => Announcement::categories()[0], 'is_pinned' => true, 'published_at' => now()->subDay()]);
    $draft = Announcement::create(['title' => 'Draft post', 'body' => 'Not yet.', 'category' => Announcement::categories()[0]]);

    $posts = $this->getJson('/api/v1/news')->assertOk()->json('posts');
    expect(collect($posts)->pluck('id')->all())->toBe([$pinned->id, $live->id]);

    $this->getJson("/api/v1/news/{$live->id}")->assertOk()->assertJsonPath('body', 'Expect delays.');
    $this->getJson("/api/v1/news/{$draft->id}")->assertNotFound();
});

it('files a complaint and shows only its status, with no cookies or form token', function () {
    $response = $this->postJson('/api/v1/complaints', [
        'category' => 'overcharging', 'bus_number' => '105', 'details' => 'Charged more than the matrix.', 'contact' => '0917 000 0000',
    ])->assertCreated();
    expect($response->headers->getCookies())->toBeEmpty();
    $ticket = $response->json('ticket');

    $this->getJson('/api/v1/complaints/'.strtolower($ticket))->assertOk()
        ->assertJson(['ticket' => $ticket, 'status' => 'new'])
        ->assertJsonMissingPath('details')
        ->assertJsonMissingPath('contact');

    $this->postJson('/api/v1/complaints', ['category' => 'nope', 'details' => 'Something'])->assertUnprocessable();
    expect(Complaint::count())->toBe(1);
});

it('limits how fast one phone can file complaints', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/complaints', ['category' => 'other', 'details' => "Complaint number {$i}"])->assertCreated();
    }
    $this->postJson('/api/v1/complaints', ['category' => 'other', 'details' => 'One too many'])->assertTooManyRequests();
});
