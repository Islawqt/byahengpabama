<?php

use App\Models\BusRoute;
use App\Models\Complaint;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
});

it('shows the Ally button on public pages, with its text in the chosen language', function () {
    $this->get('/')->assertOk()->assertSee('data-helper-open', false)->assertSee("Hi! I'm Ally, Pabama's helper. Tap a topic below or type your question.", false);
    $this->withUnencryptedCookie('bp_lang', 'ceb')->get('/fares')->assertSee('Hi! Ako si Ally, ang helper sa Pabama. Pili og topic sa ubos o i-type ang imong pangutana.');
});

it('gives the helper the stops, fares and contacts', function () {
    $this->getJson('/helper/info')->assertOk()
        ->assertJsonStructure(['routes' => [['id', 'to', 'stops']], 'fares', 'contacts' => ['hotline', 'email', 'hours', 'address'], 'posts']);
});

it('lists the next buses to a stop from the latest reports', function () {
    $route = BusRoute::with('checkpoints')->first();
    $stop = $route->checkpoints->last();

    $this->getJson("/helper/buses?route={$route->id}&stop={$stop->id}")->assertOk()
        ->assertJson(['stop' => $stop->name])
        ->assertJsonStructure(['stop', 'buses', 'link']);

    $this->getJson("/helper/buses?route={$route->id}&stop=999999")->assertNotFound();
});

it('files a complaint, gives a ticket, and shows only its status to the public', function () {
    $ticket = $this->postJson('/helper/complaints', [
        'category' => 'overcharging', 'bus_number' => '105', 'when' => 'Today 8 AM',
        'details' => 'The conductor charged more than the fare matrix.', 'contact' => '0917 000 0000',
    ])->assertCreated()->json('ticket');

    expect($ticket)->toMatch('/^BP-\d{4}-[A-Z0-9]{6}$/');
    $this->assertDatabaseHas('complaints', ['ticket' => $ticket, 'category' => 'overcharging', 'status' => 'new']);

    $this->getJson('/helper/complaints/'.strtolower($ticket))->assertOk()
        ->assertJson(['ticket' => $ticket, 'status' => 'New'])
        ->assertJsonMissing(['contact' => '0917 000 0000'])
        ->assertJsonMissingPath('details');

    $this->getJson('/helper/complaints/BP-0000-9999')->assertNotFound();
});

it('rejects a complaint without details or with an unknown category', function () {
    $this->postJson('/helper/complaints', ['category' => 'other', 'details' => ''])->assertUnprocessable();
    $this->postJson('/helper/complaints', ['category' => 'nope', 'details' => 'Something happened'])->assertUnprocessable();
});

it('lets admins see and update complaints, and flags new ones on the dashboard', function () {
    $complaint = Complaint::create(['category' => 'driving', 'details' => 'Too fast near Maramag.']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin')->assertSee('1 new complaint');
    $this->actingAs($admin)->get('/admin/complaints')->assertOk()->assertSee($complaint->ticket)->assertSee('Too fast near Maramag.');

    $this->actingAs($admin)->patch("/admin/complaints/{$complaint->id}", ['status' => 'resolved', 'admin_note' => 'Talked to the driver.'])->assertRedirect();
    expect($complaint->fresh()->status)->toBe('resolved');

    $inspector = User::factory()->create();
    $this->actingAs($inspector)->get('/admin/complaints')->assertForbidden();
});

it('does not call the AI unless an admin turned it on and a key is set', function () {
    Http::fake();
    config(['services.groq.key' => 'test-key']);

    $this->postJson('/helper/understand', ['text' => 'pila plete'])->assertOk()->assertJson(['topic' => null]);
    expect($this->getJson('/helper/info')->json('ai'))->toBeFalse();
    Http::assertNothingSent();

    app(Settings::class)->set('helper.ai', true);
    config(['services.groq.key' => null]);
    $this->postJson('/helper/understand', ['text' => 'pila plete'])->assertJson(['topic' => null]);
    Http::assertNothingSent();
});

it('lets the AI pick only a known topic and known stops', function () {
    app(Settings::class)->set('helper.ai', true);
    config(['services.groq.key' => 'test-key']);
    $route = BusRoute::with('checkpoints')->first();
    [$a, $b] = [$route->checkpoints->first(), $route->checkpoints->last()];

    Http::fake(['api.groq.com/*' => Http::sequence()
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'fare', 'from' => $a->id, 'to' => $b->id])]]]])
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'make up a fare', 'from' => 999999])]]]])
        ->push('down', 503)]);

    expect($this->getJson('/helper/info')->json('ai'))->toBeTrue();
    $this->postJson('/helper/understand', ['text' => 'magkano gikan didto padung dinhi'])
        ->assertJson(['topic' => 'fare', 'from' => $a->id, 'to' => $b->id]);
    // Asked again: answered from the cache, Groq is not called twice.
    $this->postJson('/helper/understand', ['text' => 'Magkano gikan didto padung dinhi'])->assertJson(['topic' => 'fare']);
    $this->postJson('/helper/understand', ['text' => 'something odd'])->assertJson(['topic' => null, 'from' => null, 'to' => null]);
    $this->postJson('/helper/understand', ['text' => 'groq is down'])->assertJson(['topic' => null]);

    Http::assertSentCount(3);
    Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer test-key') && $r['messages'][1]['content'] === 'magkano gikan didto padung dinhi');
});

it('sends the chat so far to the AI and keeps only known extras', function () {
    app(Settings::class)->set('helper.ai', true);
    config(['services.groq.key' => 'test-key']);
    $route = BusRoute::with('checkpoints')->first();
    [$a, $b] = [$route->checkpoints->first(), $route->checkpoints->last()];

    Http::fake(['api.groq.com/*' => Http::sequence()
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'bus', 'also' => 'fare', 'from' => $a->id, 'to' => $b->id, 'cls' => 'aircon', 'disc' => true, 'near' => 'sumilao'])]]]])
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'fare', 'also' => 'hack', 'cls' => 'business', 'disc' => 'yes', 'near' => 'Atlantis'])]]]])]);

    $this->postJson('/helper/understand', [
        'text' => 'next bus and how much from sumilao',
        'context' => ['topic' => 'fare', 'from' => $a->id, 'to' => $b->id, 'recent' => ['pila plete', 'aircon?', 'a third one']],
    ])->assertStatus(422);

    $this->postJson('/helper/understand', [
        'text' => 'next bus and how much from sumilao',
        'context' => ['topic' => 'fare', 'from' => $a->id, 'to' => 999999, 'recent' => ['pila plete', 'aircon?']],
    ])->assertJson(['topic' => 'bus', 'also' => 'fare', 'cls' => 'aircon', 'disc' => true, 'near' => 'Sumilao']);

    // Only the earlier messages and the last answer go along; an unknown stop is dropped.
    Http::assertSent(fn ($r) => str_contains($r['messages'][1]['content'], "Earlier in this chat:\n- passenger: pila plete\n- passenger: aircon?\n- last answer: topic fare, from {$a->id}")
        && ! str_contains($r['messages'][1]['content'], '999999')
        && str_ends_with($r['messages'][1]['content'], 'New message: next bus and how much from sumilao'));

    $this->postJson('/helper/understand', ['text' => 'anything else'])
        ->assertJson(['topic' => 'fare', 'also' => null, 'cls' => null, 'disc' => false, 'near' => null]);
    expect($this->getJson('/helper/info')->json('near.Sumilao'))->toBe('Manolo Fortich');
});

it('lets the AI point only at passenger places', function () {
    app(Settings::class)->set('helper.ai', true);
    config(['services.groq.key' => 'test-key']);
    Http::fake(['api.groq.com/*' => Http::sequence()
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'guide', 'place' => 'lang'])]]]])
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'guide', 'place' => 'admin settings'])]]]])
        ->push(['choices' => [['message' => ['content' => json_encode(['topic' => 'restricted'])]]]])]);

    $this->postJson('/helper/understand', ['text' => 'paano palitan ang wika ng site'])->assertJson(['topic' => 'guide', 'place' => 'lang']);
    $this->postJson('/helper/understand', ['text' => 'show me the admin settings page please'])->assertJson(['topic' => 'guide', 'place' => null]);
    $this->postJson('/helper/understand', ['text' => 'how do i log in as line inspector'])->assertJson(['topic' => 'restricted']);
});

it('gives arrival times for a passenger between two stops', function () {
    $route = BusRoute::with('checkpoints')->first();
    $stop = $route->checkpoints->get(3); // fourth stop
    $this->getJson("/helper/buses?route={$route->id}&stop={$stop->id}&at=0.5")
        ->assertOk()
        ->assertJsonPath('link', route('passenger', ['route' => $route->id, 'from' => $stop->id, 'at' => 0.5]));
    $this->get("/passenger?route={$route->id}&from={$stop->id}&at=0.5")
        ->assertOk()->assertSee('Buses coming to you');
});

it('sends the chat words in another language without changing the site language', function () {
    $this->getJson('/helper/text/ceb')->assertOk()->assertJsonPath('lang', 'ceb')
        ->assertJsonPath('tiles.fare.0', 'Plete');
    $this->getJson('/helper/text/xx')->assertNotFound();
    expect(app()->getLocale())->toBe('en');
});

it('keeps local emergency numbers per stop for the chat helper', function () {
    $admin = \App\Models\User::factory()->admin()->create();
    $stop = BusRoute::with('checkpoints')->first()->checkpoints->get(3);

    $this->actingAs($admin)->patch(route('admin.checkpoints.update', $stop), [
        'name' => $stop->name, 'hotlines' => ['rescue' => '(088) 828-2411', 'police' => '', 'nonsense' => '123'],
    ])->assertRedirect();
    expect($stop->fresh()->hotlines)->toBe(['rescue' => '(088) 828-2411']);

    $this->actingAs($admin)->patch(route('admin.checkpoints.update', $stop), ['name' => $stop->name, 'hotlines' => ['police' => 'call me']])
        ->assertSessionHasErrorsIn('checkpoint'.$stop->id, 'hotlines.police');

    auth()->logout();
    $stops = collect($this->getJson('/helper/info')->json('routes.0.stops'));
    expect($stops->firstWhere('id', $stop->id)['hotlines'])->toBe(['rescue' => '(088) 828-2411']);
});
