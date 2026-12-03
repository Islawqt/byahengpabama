<?php

use App\Enums\BusClass;
use App\Models\Announcement;
use App\Models\AnnouncementCategory;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use Database\Seeders\AnnouncementCategorySeeder;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class, AnnouncementCategorySeeder::class]);
    $this->route = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->first();
});

function busAt(BusRoute $route, string $number, BusClass $class, string $code): Bus
{
    $bus = Bus::factory()->create(['number' => $number, 'class' => $class]);
    CheckpointReport::create(['bus_id' => $bus->id, 'bus_route_id' => $route->id, 'checkpoint_id' => Checkpoint::where('code', $code)->value('id'), 'reported_at' => now()->subMinutes(5)]);

    return $bus;
}

test('aircon and ordinary buses have their own fare, with the discount', function () {
    $from = Checkpoint::where('code', 'VLC')->first();
    $to = Checkpoint::where('code', 'MRG')->first();

    $html = $this->get("/passenger?route={$this->route->id}&from={$from->id}&to={$to->id}&type=all")->assertOk()->getContent();
    expect($html)->toContain('Ordinary fare · 23 km')->toContain('Aircon fare · 23 km');

    $this->get("/passenger?route={$this->route->id}&from={$from->id}&to={$to->id}&type=aircon")
        ->assertSee('Aircon fare · 23 km', false)->assertDontSee('Ordinary fare · 23 km', false)
        ->assertCookie('bus_type', 'aircon', false);
});

test('the bus type filter hides the other kind of bus and is remembered', function () {
    busAt($this->route, '201', BusClass::Aircon, 'MLY');
    busAt($this->route, '202', BusClass::Ordinary, 'MLY');
    $stop = Checkpoint::where('code', 'MRG')->first();

    $this->get("/passenger?route={$this->route->id}&from={$stop->id}&type=ordinary")->assertSee('Bus 202')->assertDontSee('Bus 201');
    $this->withUnencryptedCookie('bus_type', 'aircon')->get("/passenger?route={$this->route->id}&from={$stop->id}")
        ->assertSee('Bus 201')->assertDontSee('Bus 202');
});

test('the chosen trip is highlighted on the route line', function () {
    $from = Checkpoint::where('code', 'VLC')->first();
    $to = Checkpoint::where('code', 'MRG')->first();

    $this->get("/passenger?route={$this->route->id}&from={$from->id}&to={$to->id}")
        ->assertSee('has-trip', false)->assertSee('route-trip', false)->assertSee('Get off here');
});

test('the fare page shows a calculator and the full matrix for each bus type', function () {
    $this->get('/fares')->assertOk()->assertSee('Fare calculator')->assertSee('data-fare-calc', false)->assertSee('₱12.00');
    $this->get('/fares?type=aircon')->assertSee('Aircon bus · regular fare')->assertSee('₱12.25');
    $this->get('/')->assertSee('How much is my fare?')->assertSee(route('fares'), false);
});

test('lost and found is a built-in default category, and admins can add their own', function () {
    $admin = User::factory()->admin()->create();
    expect(AnnouncementCategory::defaultName())->toBe('Lost and Found');

    $this->actingAs($admin)->get('/admin/bulletins/new')->assertSee('<option value="Lost and Found" selected', false);

    $this->post('/admin/bulletins/categories', ['name' => 'Weather', 'name_fil' => 'Panahon', 'tone' => 'info', 'icon' => 'alert'])->assertRedirect();
    $this->post('/admin/bulletins', ['title' => 'Typhoon', 'body' => 'No trips.', 'category' => 'Weather', 'publish' => 'now'])->assertRedirect();
    $this->post('/admin/bulletins', ['title' => 'Bag found', 'body' => 'Claim at CDO.', 'category' => 'Lost and Found', 'bus_number' => '110', 'publish' => 'now']);

    expect(Announcement::where('category', 'Weather')->exists())->toBeTrue();
    $this->get('/announcements?category=Weather')->assertSee('Typhoon')->assertDontSee('Bag found');
    $this->get(route('announcements.show', Announcement::firstWhere('title', 'Bag found')))->assertSee('Bus 110')->assertSee('Left something on the bus?');

    // A category in use can't be removed.
    $this->delete(route('admin.categories.destroy', AnnouncementCategory::firstWhere('name', 'Weather')))->assertSessionHasErrors('category');
});

test('the footer shows only real Pabama details and links to the privacy page', function () {
    $admin = User::factory()->admin()->create();
    // Placeholders are never shown to the public.
    $this->get('/')->assertDontSee('0900-000-0000')->assertDontSee('pabama.example')->assertSee(route('privacy'), false);

    $this->actingAs($admin)->put('/admin/settings', [
        'eta_average_speed_kph' => 40, 'eta_incoming_within_minutes' => 15, 'eta_delayed_after_minutes' => 15,
        'eta_stale_after_minutes' => 240, 'eta_dwell_minutes' => 5, 'reports_duplicate_minutes' => 2,
        'gps_live_seconds' => 120, 'gps_lost_after_minutes' => 15, 'gps_keep_days' => 90,
        'company_hotline' => '0917-123-4567', 'company_email' => '', 'company_address' => '', 'company_hours' => '',
        'privacy_officer' => 'Julius Edgar V. Siapoc', 'privacy_contact' => '',
    ])->assertRedirect();

    auth()->logout();
    $this->get('/')->assertSee('0917-123-4567')->assertDontSee('pabama.example');
    $this->get('/privacy')->assertOk()->assertSee('Data Privacy Act of 2012')->assertSee('Julius Edgar V. Siapoc');
    $this->getJson('/helper/info')->assertJsonPath('contacts.hotline', '0917-123-4567')->assertJsonPath('contacts.email', null);
});

test('a stop pin pasted from Google Maps is saved, and bad ones are refused', function () {
    $admin = User::factory()->admin()->create();
    $stop = Checkpoint::firstOrCreate(['code' => 'TST'], ['name' => 'Test stop']);

    $this->actingAs($admin)->patch(route('admin.checkpoints.update', $stop), ['name' => 'Test stop', 'pin' => '7.93090, 125.09817'])->assertRedirect();
    expect($stop->fresh()->latitude)->toBe(7.9309)->and($stop->fresh()->longitude)->toBe(125.09817);

    $this->actingAs($admin)->patch(route('admin.checkpoints.update', $stop), ['name' => 'Test stop', 'pin' => 'Valencia'])
        ->assertSessionHasErrorsIn('checkpoint'.$stop->id, 'pin');
});

test('the fare calculator starts with no stops picked, so no fare shows by default', function () {
    $html = $this->get('/fares')->assertOk()->getContent();
    $start = strpos($html, 'data-fare-calc');
    $calc = substr($html, $start, strpos($html, '</form>', $start) - $start);

    expect(substr_count($calc, 'Choose a stop'))->toBe(2)
        ->and($calc)->not->toContain('selected');
});

test('the fare calculator keeps stops picked through the link', function () {
    $route = BusRoute::first();
    $stops = $route->checkpoints()->orderBy('sequence')->pluck('checkpoints.id');
    $html = $this->get('/fares?from='.$stops->first().'&to='.$stops->last())->assertOk()->getContent();
    $start = strpos($html, 'data-fare-calc');
    $calc = substr($html, $start, strpos($html, '</form>', $start) - $start);

    expect(substr_count($calc, 'selected'))->toBe(2);
});
