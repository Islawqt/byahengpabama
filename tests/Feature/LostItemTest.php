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
        'contact_type' => 'phone',
        'phone' => '0917 123 4567',
    ];
}

function lostReport(array $overrides = []): LostItemReport
{
    return LostItemReport::create($overrides + [
        'item' => 'bag', 'bus_route_id' => BusRoute::first()->id, 'time_of_day' => 'afternoon',
        'description' => 'Black backpack with a school ID inside', 'contact' => '0917 123 4567', 'status' => 'looking',
    ]);
}

it('shows the four-step form with tap choices and links to it from home, Ally and lost and found', function () {
    $this->get('/lost')->assertOk()
        ->assertSee('What did you lose?')->assertSee('Which trip were you on?')->assertSee('How will staff know it')->assertSee('How can staff reach you?')
        ->assertSee('Wallet or ID')->assertSee('To Kibawe')->assertSee('How we protect your details')->assertSee('deleted 90 days after you send it')->assertSee(route('privacy').'#lost', false)->assertDontSee('target="_blank"', false);

    $this->get('/')->assertSee('Lost something?')->assertSee(route('lost.create'), false);
});

it('files a report, gives an LF ticket, and Ally shows only its status', function () {
    $this->post('/lost', lostForm())->assertRedirect(route('lost.sent'));
    $report = LostItemReport::sole();

    expect($report->ticket)->toMatch('/^LF-\d{4}-[A-Z0-9]{6}$/')
        ->and($report->status)->toBe('looking')
        ->and($report->contact)->toBe('0917 123 4567');

    $this->followingRedirects()->post('/lost', lostForm())->assertSee($report->ticket)->assertSee('We received your report');
    expect(LostItemReport::count())->toBe(1); // the same report twice = one ticket

    $this->getJson('/helper/complaints/'.strtolower($report->ticket))->assertOk()
        ->assertJson(['ticket' => $report->ticket, 'status' => 'Looking'])
        ->assertJsonMissing(['phone' => '0917 123 4567']);
    $this->getJson('/helper/complaints/LF-0000-XXXXXX')->assertNotFound();
});

it('asks again for anything missing and never takes a bad phone number', function () {
    $this->post('/lost', lostForm(['item' => null]))->assertSessionHasErrors('item');
    $this->post('/lost', lostForm(['phone' => 'call me']))->assertSessionHasErrors('phone');
    $this->post('/lost', lostForm(['phone' => '']))->assertSessionHasErrors('phone');
    $this->post('/lost', lostForm(['description' => '']))->assertSessionHasErrors('description');
    $this->post('/lost', lostForm(['website' => 'spam']))->assertSessionHasErrors('website');
    expect(LostItemReport::count())->toBe(0);
});

it('keeps the bus number as typed, and links the bus when one has that number', function () {
    $bus = Bus::factory()->create(['number' => '104']);
    $this->post('/lost', lostForm(['bus_number' => 'Bus 104', 'description' => 'Known bus']));
    $this->post('/lost', lostForm(['bus_number' => '999', 'description' => 'Unknown bus']));
    $this->post('/lost', lostForm(['bus_number' => '', 'description' => 'No bus']));

    expect(LostItemReport::orderBy('id')->get(['bus_id', 'bus_number'])->toArray())->toBe([
        ['bus_id' => $bus->id, 'bus_number' => '104'],
        ['bus_id' => null, 'bus_number' => '999'],
        ['bus_id' => null, 'bus_number' => null],
    ]);
    $this->post('/lost', lostForm(['bus_number' => '<script>']))->assertSessionHasErrors('bus_number');

    $this->actingAs(User::factory()->admin()->create())->get('/admin/lost-items')
        ->assertSee('Bus 104')->assertSee('Bus 999')->assertSee('not in the bus list');
});

it('deletes reports and phone numbers after 90 days', function () {
    $old = lostReport();
    $old->forceFill(['created_at' => now()->subDays(91)])->save();
    $new = lostReport(['description' => 'Blue umbrella']);

    $this->actingAs(User::factory()->admin()->create())->get('/admin/lost-items')->assertOk();

    expect(LostItemReport::pluck('id')->all())->toBe([$new->id]);
});

it('lets admins call the passenger and mark the item found, then claimed', function () {
    $report = lostReport();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/lost-items')->assertOk()
        ->assertSee($report->ticket)->assertSee('Black backpack')->assertSee('tel:09171234567', false);

    $this->patch(route('admin.lost.update', $report), ['status' => 'found'])->assertRedirect();
    expect($report->fresh()->status)->toBe('found');
    $this->getJson('/helper/complaints/'.$report->ticket)->assertJson(['status' => 'Found']);

    $this->patch(route('admin.lost.update', $report), ['status' => 'gone'])->assertSessionHasErrors('status');
});

it('keeps lost item reports away from inspectors and the public', function () {
    $report = lostReport();
    $this->get('/admin/lost-items')->assertRedirect();
    $this->actingAs(User::factory()->create(['role' => 'inspector']))->get('/admin/lost-items')->assertForbidden();
    $this->patch(route('admin.lost.update', $report), ['status' => 'claimed'])->assertForbidden();
});

it('never keeps phone numbers on the demo site', function () {
    config(['app.demo' => true]);
    $this->post('/lost', lostForm());
    expect(LostItemReport::sole()->contact)->toBeNull();
});

it('answers a ticket check in the language the passenger chats in', function () {
    $report = lostReport();

    $this->withHeader('X-Chat-Lang', 'ceb')->getJson('/helper/complaints/'.$report->ticket)->assertJson(['status' => 'Gipangita']);
    $this->withHeader('X-Chat-Lang', 'fil')->getJson('/helper/complaints/'.$report->ticket)->assertJson(['status' => 'Hinahanap']);
    // Only Ally's own requests follow the chat language.
    $this->withHeader('X-Chat-Lang', 'ceb')->get('/lost')->assertSee('What did you lose?');
});

it('takes a phone number in any usual form, or an email instead', function () {
    $this->post('/lost', lostForm(['phone' => '+63 917 555 0101', 'description' => 'Phone one']));
    $this->post('/lost', lostForm(['phone' => '9175550102', 'description' => 'Phone two']));
    $this->post('/lost', lostForm(['contact_type' => 'email', 'phone' => '', 'email' => 'Juan@Gmail.com', 'description' => 'By email']));
    expect(LostItemReport::orderBy('id')->pluck('contact')->all())->toBe(['0917 555 0101', '0917 555 0102', 'juan@gmail.com']);

    $this->post('/lost', lostForm(['phone' => '12345']))->assertSessionHasErrors('phone');
    $this->post('/lost', lostForm(['contact_type' => 'email', 'email' => 'not-an-email']))->assertSessionHasErrors('email');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/lost-items')->assertSee('mailto:juan@gmail.com', false)->assertSee('Email juan@gmail.com');
});

it('links to the Lost items part of the Data Privacy page, which can light up', function () {
    $this->get('/privacy')->assertOk()->assertSee('id="lost"', false)->assertSee('deleted 90 days after you send it');
    expect(file_get_contents(resource_path('css/components.css')))->toContain('.privacy-section:target');
});

it('turns a found item into a Lost and Found post, without the description or contact', function () {
    $bus = Bus::factory()->create(['number' => '107']);
    $report = lostReport(['item' => 'phone', 'bus_id' => $bus->id, 'bus_number' => '107', 'status' => 'found', 'description' => 'Secret: cracked case']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/lost-items?status=found')->assertSee(route('admin.announcements.create', ['from_lost' => $report->id]), false);

    $this->get(route('admin.announcements.create', ['from_lost' => $report->id]))->assertOk()
        ->assertSee('Found: a phone on Bus 107')->assertSee('Natagpuan: isang cellphone sa Bus 107')->assertSee('Nakit-an: usa ka cellphone sa Bus 107')
        ->assertSee('<option value="Lost and Found" selected', false)
        ->assertDontSee('cracked case')->assertDontSee('0917 123 4567');

    // A plain new post is unchanged.
    $this->get(route('admin.announcements.create'))->assertOk()->assertDontSee('Found: a phone');
});

it('lists lost items still being looked for under Needs your check', function () {
    $report = lostReport();
    lostReport(['description' => 'Already claimed', 'status' => 'claimed']);

    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()
        ->assertSee('Lost item')->assertSee($report->ticket)->assertDontSee('Already claimed');
});

it('tells passengers the bus number speeds up the search and checks it against the bus list on the phone', function () {
    $bus = Bus::create(['number' => '109', 'plate_number' => 'KAB 1090']);
    $this->get('/lost')->assertOk()
        ->assertSee('Adding it helps staff find your item faster.')
        ->assertSee('data-bus-list=', false)->assertSee('"'.$bus->number.'":"Ordinary"', false)
        ->assertSee('data-bus-check', false);
});
