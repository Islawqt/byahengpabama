<?php

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\FareSchedule;
use App\Models\User;
use App\Services\BusTracker;
use App\Support\Settings;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    $this->admin = User::factory()->admin()->create();
    $this->south = BusRoute::with('checkpoints')->where('name', 'CDO Agora Terminal → Kibawe')->first();
});

function stopsPayload(BusRoute $route, array $km, array $minutes = []): array
{
    return ['stops' => $route->checkpoints->values()->map(fn ($c, $i) => [
        'checkpoint_id' => $c->id,
        'km' => $km[$i] ?? $c->pivot->km_from_origin,
        'minutes' => $minutes[$i] ?? null,
    ])->all()];
}

test('every admin page renders', function (string $url) {
    $this->actingAs($this->admin)->get($url)->assertOk();
})->with(['/admin', '/admin/buses', '/admin/routes', '/admin/accounts', '/admin/settings', '/profile']);

test('settings change the ETA speed', function () {
    $this->actingAs($this->admin)->put('/admin/settings', [
        'eta_average_speed_kph' => 60,
        'eta_incoming_within_minutes' => 15,
        'eta_delayed_after_minutes' => 15,
        'eta_stale_after_minutes' => 240,
        'eta_dwell_minutes' => 5,
        'reports_duplicate_minutes' => 2,
        'routes_distances_verified' => 1,
        'gps_live_seconds' => 120, 'gps_lost_after_minutes' => 15, 'gps_keep_days' => 90,
    ])->assertRedirect(route('admin.settings'));

    expect(app(Settings::class)->get('eta.average_speed_kph'))->toBe(60)
        ->and(app(Settings::class)->get('routes.distances_verified'))->toBeTrue()
        ->and(app(BusTracker::class)->travelMinutes(60))->toBe(60);
});

test('settings are validated', function () {
    $this->actingAs($this->admin)->put('/admin/settings', ['eta_average_speed_kph' => 0])
        ->assertSessionHasErrors('eta_average_speed_kph');
});

test('admins edit stop distances and minutes, and can update the return route to match', function () {
    $payload = stopsPayload($this->south, [0, 30, 95, 110, 133, 152, 180], [0, 45, 150, 175, 210, 240, 285]);

    $this->actingAs($this->admin)->put(route('admin.routes.stops', $this->south), $payload + ['mirror' => 1])
        ->assertRedirect(route('admin.routes'));

    $south = $this->south->fresh('checkpoints');
    expect($south->checkpoints->pluck('pivot.km_from_origin')->map(fn ($k) => (float) $k)->all())->toBe([0.0, 30.0, 95.0, 110.0, 133.0, 152.0, 180.0])
        ->and($south->checkpoints->pluck('pivot.minutes_from_origin')->all())->toBe([0, 45, 150, 175, 210, 240, 285]);

    $north = BusRoute::with('checkpoints')->where('name', 'Kibawe → CDO Agora Terminal')->first();
    expect($north->checkpoints->first()->code)->toBe('KBW')
        ->and((float) $north->checkpoints->firstWhere('code', 'MFT')->pivot->km_from_origin)->toBe(150.0)
        ->and($north->checkpoints->firstWhere('code', 'MFT')->pivot->minutes_from_origin)->toBe(240);
});

test('distances must start at 0 and increase along the route', function (array $km, string $message) {
    $this->actingAs($this->admin)->put(route('admin.routes.stops', $this->south), stopsPayload($this->south, $km))
        ->assertSessionHasErrorsIn('route'.$this->south->id, ['stops']);

    expect(session('errors')->getBag('route'.$this->south->id)->first())->toContain($message);
})->with([
    'not starting at 0' => [[5, 28, 92, 108, 131, 150, 178], 'first stop must be at 0'],
    'two stops at the same km' => [[0, 28, 28, 108, 131, 150, 178], 'further along'],
]);

test('admins can add a stop and remove one', function () {
    $new = Checkpoint::create(['code' => 'LBN', 'name' => 'Lantapan']);
    $payload = stopsPayload($this->south, []);
    $payload['stops'][1]['remove'] = 1;                  // drop Manolo Fortich
    $payload['stops'][] = ['checkpoint_id' => $new->id, 'km' => 100, 'minutes' => null];

    $this->actingAs($this->admin)->put(route('admin.routes.stops', $this->south), $payload)->assertRedirect();

    expect($this->south->fresh('checkpoints')->checkpoints->pluck('code')->all())
        ->toBe(['CDO', 'MLY', 'LBN', 'VLC', 'MRG', 'DCR', 'KBW']);
});

test('admins add fare schedules; a future one waits for its date', function () {
    $this->actingAs($this->admin)->post(route('admin.fares.store'), [
        'bus_class' => 'ordinary',
        'base_fare' => 13,
        'base_km' => 5,
        'rate_per_succeeding_km' => 2.40,
        'discount_percent' => 20,
        'rounding' => 'quarter',
        'source_reference' => 'LTFRB MC 2026-099',
        'effective_date' => now()->addWeek()->toDateString(),
    ])->assertRedirect(route('admin.routes'));

    expect(FareSchedule::current()->base_fare)->toBe(12.0)
        ->and(FareSchedule::current(on: now()->addWeeks(2))->base_fare)->toBe(13.0);
});

test('a fare schedule needs its LTFRB source and a valid link', function () {
    $this->actingAs($this->admin)->post(route('admin.fares.store'), [
        'bus_class' => 'aircon', 'base_fare' => 15, 'base_km' => 5, 'rate_per_succeeding_km' => 2.6,
        'discount_percent' => 20, 'rounding' => 'none', 'effective_date' => '2026-03-19',
        'official_pdf_url' => 'not a link',
    ])->assertSessionHasErrorsIn('fare', ['source_reference', 'official_pdf_url']);
});

test('admins add and rename checkpoints and create routes', function () {
    $this->actingAs($this->admin)->post(route('admin.checkpoints.store'), ['code' => 'qzn', 'name' => 'Quezon'])->assertRedirect();
    $quezon = Checkpoint::where('code', 'QZN')->firstOrFail();

    $this->actingAs($this->admin)->patch(route('admin.checkpoints.update', $quezon), ['name' => 'Quezon (Bukidnon)'])->assertRedirect();
    expect($quezon->fresh()->name)->toBe('Quezon (Bukidnon)');

    $this->actingAs($this->admin)->post(route('admin.routes.store'), [
        'name' => 'Valencia → Quezon',
        'origin_id' => Checkpoint::where('code', 'VLC')->value('id'),
        'destination_id' => $quezon->id,
        'km' => 40,
    ])->assertRedirect();

    expect(BusRoute::where('name', 'Valencia → Quezon')->first()->checkpoints->pluck('code')->all())->toBe(['VLC', 'QZN']);
});

test('admins edit a bus plate and class', function () {
    $bus = Bus::factory()->create();

    $this->actingAs($this->admin)->patch(route('admin.buses.update', $bus), ['plate_number' => 'ABC 1234', 'class' => 'aircon'])->assertRedirect();

    expect($bus->fresh()->plate_number)->toBe('ABC 1234')
        ->and($bus->fresh()->class->value)->toBe('aircon');
});

test('a bus number must have 4 digits, like the numbers painted on Pabama buses', function () {
    $this->actingAs($this->admin)->post(route('admin.buses.store'), ['number' => '104', 'class' => 'ordinary'])
        ->assertSessionHasErrors(['number' => 'Pabama bus numbers have 4 digits, for example 8801.']);
    $this->actingAs($this->admin)->post(route('admin.buses.store'), ['number' => '8814', 'class' => 'super_deluxe'])
        ->assertSessionHasNoErrors();

    expect(Bus::where('number', '8814')->value('class')->value)->toBe('super_deluxe')
        ->and(Bus::where('number', '104')->exists())->toBeFalse();
});
