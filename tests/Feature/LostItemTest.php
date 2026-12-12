<?php

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\LostItemReport;
use App\Models\User;
use Database\Seeders\CorridorSeeder;

beforeEach(fn () => $this->seed(CorridorSeeder::class));

function lostForm(array $overrides = []): array
{
    return $overrides + [
        'item' => 'bag',
        'bus_route_id' => BusRoute::first()->id,
        'time_of_day' => 'afternoon',
        'bus_id' => null,
        'description' => 'Black backpack with a school ID inside',
        'phone' => '0917 123 4567',
    ];
}

it('shows the four-step form with tap choices and links to it from home, Ally and lost and found', function () {
    $this->get('/lost')->assertOk()
        ->assertSee('What did you lose?')->assertSee('Which trip?')->assertSee('Describe it')->assertSee('Your phone number')
        ->assertSee('Wallet or ID')->assertSee('To Kibawe')->assertSee('Deleted after 90 days.');

    $this->get('/')->assertSee('Lost something?')->assertSee(route('lost.create'), false);
});

it('files a report, gives an LF ticket, and Ally shows only its status', function () {
    $this->post('/lost', lostForm())->assertRedirect(route('lost.sent'));
    $report = LostItemReport::sole();

    expect($report->ticket)->toMatch('/^LF-\d{4}-[A-Z0-9]{6}$/')
        ->and($report->status)->toBe('looking')
        ->and($report->phone)->toBe('0917 123 4567');

    $this->followingRedirects()->post('/lost', lostForm())->assertSee($report->ticket)->assertSee('Report sent');
    expect(LostItemReport::count())->toBe(1); // the same report twice = one ticket

    $this->getJson('/helper/complaints/'.strtolower($report->ticket))->assertOk()
        ->assertJson(['ticket' => $report->ticket, 'status' => 'Looking'])
        ->assertJsonMissing(['phone' => '0917 123 4567']);
    $this->getJson('/helper/complaints/LF-0000-XXXXXX')->assertNotFound();
});

it('asks again for anything missing and never takes a bad phone number', function () {
    $this->post('/lost', lostForm(['item' => null, 'phone' => 'call me']))
        ->assertSessionHasErrors(['item', 'phone']);
    $this->post('/lost', lostForm(['description' => '']))->assertSessionHasErrors('description');
    $this->post('/lost', lostForm(['website' => 'spam']))->assertSessionHasErrors('website');
    expect(LostItemReport::count())->toBe(0);
});

it('keeps the bus when the passenger knows it', function () {
    $bus = Bus::factory()->create(['number' => '104']);
    $this->post('/lost', lostForm(['bus_id' => $bus->id]));
    expect(LostItemReport::sole()->bus_id)->toBe($bus->id);
});

it('deletes reports and phone numbers after 90 days', function () {
    $old = LostItemReport::create(lostForm() + ['status' => 'looking']);
    $old->forceFill(['created_at' => now()->subDays(91)])->save();
    $new = LostItemReport::create(lostForm(['description' => 'Blue umbrella']) + ['status' => 'looking']);

    $this->actingAs(User::factory()->admin()->create())->get('/admin/lost-items')->assertOk();

    expect(LostItemReport::pluck('id')->all())->toBe([$new->id]);
});

it('lets admins call the passenger and mark the item found, then claimed', function () {
    $report = LostItemReport::create(lostForm() + ['status' => 'looking']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/lost-items')->assertOk()
        ->assertSee($report->ticket)->assertSee('Black backpack')->assertSee('tel:09171234567', false);

    $this->patch(route('admin.lost.update', $report), ['status' => 'found'])->assertRedirect();
    expect($report->fresh()->status)->toBe('found');
    $this->getJson('/helper/complaints/'.$report->ticket)->assertJson(['status' => 'Found']);

    $this->patch(route('admin.lost.update', $report), ['status' => 'gone'])->assertSessionHasErrors('status');
});

it('keeps lost item reports away from inspectors and the public', function () {
    $report = LostItemReport::create(lostForm() + ['status' => 'looking']);
    $this->get('/admin/lost-items')->assertRedirect();
    $this->actingAs(User::factory()->create(['role' => 'inspector']))->get('/admin/lost-items')->assertForbidden();
    $this->patch(route('admin.lost.update', $report), ['status' => 'claimed'])->assertForbidden();
});

it('never keeps phone numbers on the demo site', function () {
    config(['app.demo' => true]);
    $this->post('/lost', lostForm());
    expect(LostItemReport::sole()->phone)->toBeNull();
});

it('answers a ticket check in the language the passenger chats in', function () {
    $report = LostItemReport::create(lostForm() + ['status' => 'looking']);

    $this->withHeader('X-Chat-Lang', 'ceb')->getJson('/helper/complaints/'.$report->ticket)->assertJson(['status' => 'Gipangita']);
    $this->withHeader('X-Chat-Lang', 'fil')->getJson('/helper/complaints/'.$report->ticket)->assertJson(['status' => 'Hinahanap']);
    // Only Ally's own requests follow the chat language.
    $this->withHeader('X-Chat-Lang', 'ceb')->get('/lost')->assertSee('What did you lose?');
});
