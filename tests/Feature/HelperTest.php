<?php

use App\Models\BusRoute;
use App\Models\Complaint;
use App\Models\User;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
});

it('shows the Kuya Kondi button on public pages, with its text in the chosen language', function () {
    $this->get('/')->assertOk()->assertSee('data-helper-open', false)->assertSee("Hi! I'm Kuya Kondi, Pabama's helper. What do you need?", false);
    $this->withUnencryptedCookie('bp_lang', 'ceb')->get('/fares')->assertSee('Hi! Ako si Kuya Kondi, ang helper sa Pabama. Unsay imong kinahanglan?');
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

    expect($ticket)->toMatch('/^BP-\d{4}-\d{4}$/');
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
