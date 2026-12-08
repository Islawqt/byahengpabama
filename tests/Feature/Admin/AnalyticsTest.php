<?php

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\CheckpointReport;
use App\Models\PassengerLookup;
use App\Models\User;
use App\Services\Analytics;
use Carbon\CarbonImmutable;
use Database\Seeders\CorridorSeeder;

beforeEach(function () {
    $this->seed(CorridorSeeder::class);
    $this->route = BusRoute::with('checkpoints')->orderBy('id')->first();
    $this->stops = $this->route->checkpoints->values();
    $this->bus = Bus::create(['number' => '14', 'plate_number' => 'KAB 1234']);
    $this->admin = User::factory()->admin()->create();
});

/** Report the bus at each stop index => minutes after 8:00 AM today. */
function reportTrip(array $times, ?Bus $bus = null): void
{
    foreach ($times as $index => $minutes) {
        CheckpointReport::create([
            'bus_id' => ($bus ?? test()->bus)->id,
            'bus_route_id' => test()->route->id,
            'checkpoint_id' => test()->stops[$index]->id,
            'reported_at' => today()->setTime(8, 0)->addMinutes($minutes),
        ]);
    }
}

it('is for admins only', function () {
    $this->get('/admin/analytics')->assertRedirect('/login');

    $this->actingAs(User::factory()->create())->get('/admin/analytics')->assertForbidden();

    $this->actingAs($this->admin)->get('/admin/analytics')->assertOk()->assertSee('Travel times between checkpoints');
});

it('measures travel time between consecutive checkpoints of the same trip', function () {
    reportTrip([0 => 0, 1 => 40, 2 => 100]);
    reportTrip([0 => 200, 1 => 250], Bus::create(['number' => '15', 'plate_number' => 'KAB 5678']));

    $data = app(Analytics::class)->report(CarbonImmutable::today(), CarbonImmutable::today(), $this->route);
    $first = $data['segments'][0];

    expect($first['from'])->toBe($this->stops[0]->name)
        ->and($first['trips'])->toBe(2)
        ->and($first['average'])->toBe(45)
        ->and($first['shortest'])->toBe(40)
        ->and($first['longest'])->toBe(50)
        ->and($data['segments'][1]['average'])->toBe(60)
        ->and($data['summary']['reports'])->toBe(5)
        ->and($data['summary']['buses'])->toBe(2);
});

it('does not measure across a skipped checkpoint or between two trips', function () {
    // Stop 1 was missed, so 0 → 2 is not one segment.
    reportTrip([0 => 0, 2 => 90]);
    // The same bus starts again at the terminal: a new trip, not a segment.
    reportTrip([0 => 300]);

    $data = app(Analytics::class)->report(CarbonImmutable::today(), CarbonImmutable::today(), $this->route);

    expect(collect($data['segments'])->sum('trips'))->toBe(0);
});

it('counts a trip as completed when it reaches the last stop', function () {
    $last = $this->stops->count() - 1;
    reportTrip([0 => 0, $last - 1 => 200, $last => 240]);
    reportTrip([0 => 10, 1 => 50], Bus::create(['number' => '15', 'plate_number' => 'KAB 5678']));

    $data = app(Analytics::class)->report(CarbonImmutable::today(), CarbonImmutable::today());

    expect($data['summary']['trips'])->toBe(1);
});

it('flags a checkpoint with no reports and counts reports per day', function () {
    reportTrip([0 => 0, 1 => 40]);

    $data = app(Analytics::class)->report(CarbonImmutable::today()->subDays(2), CarbonImmutable::today(), $this->route);

    expect($data['days'])->toHaveCount(3)
        ->and($data['days'][2]['reports'])->toBe(2)
        ->and($data['days'][0]['reports'])->toBe(0)
        ->and($data['checkpoints'][0]['silent'])->toBeFalse()
        ->and($data['checkpoints'][2]['silent'])->toBeTrue();
});

it('records a lookup when a passenger who accepted picks a trip, with nothing about the person', function () {
    $from = $this->stops[1];
    $to = $this->stops[3];

    $this->withUnencryptedCookie('bp_consent', 'yes')->get("/passenger?route={$this->route->id}&from={$from->id}&to={$to->id}")->assertOk();

    $lookup = PassengerLookup::sole();
    expect($lookup->stop_id)->toBe($from->id)
        ->and($lookup->destination_id)->toBe($to->id)
        ->and(array_keys($lookup->getAttributes()))->toEqualCanonicalizing(['id', 'bus_route_id', 'stop_id', 'destination_id', 'created_at']);
});

it('counts nothing until the passenger accepts, and nothing after they decline', function () {
    $url = "/passenger?route={$this->route->id}&from={$this->stops[1]->id}";

    $this->get($url)->assertOk()->assertSee('data-consent', false);
    $this->withUnencryptedCookie('bp_consent', 'no')->get($url)->assertOk()->assertDontSee('data-consent-answer="yes"', false);

    expect(PassengerLookup::count())->toBe(0);
});

it('does not count the default page, the 30-second refresh or a prefetch as a lookup', function () {
    $this->withUnencryptedCookie('bp_consent', 'yes');
    $url = "/passenger?route={$this->route->id}&from={$this->stops[1]->id}";

    $this->get('/passenger')->assertOk();
    $this->get($url, ['X-Requested-With' => 'refresh'])->assertOk();
    $this->get($url, ['Sec-Purpose' => 'prefetch'])->assertOk();

    expect(PassengerLookup::count())->toBe(0);
});

it('counts how many times a bulletin was opened', function () {
    $post = Announcement::create(['title' => 'Holiday trips', 'body' => 'More buses.', 'category' => 'Holiday', 'published_at' => now()->subHour()]);

    $this->get("/announcements/{$post->id}")->assertOk();
    $this->get("/announcements/{$post->id}")->assertOk();
    $this->get("/announcements/{$post->id}", ['Sec-Purpose' => 'prefetch'])->assertOk();

    expect($post->fresh()->view_count)->toBe(2)
        ->and($post->fresh()->updated_at->eq($post->updated_at))->toBeTrue();
});

it('downloads the report as Excel, Word and CSV, in summary or full', function () {
    reportTrip([0 => 0, 1 => 40]);
    $base = '/admin/analytics/report?from='.today()->toDateString().'&to='.today()->toDateString();

    $xlsx = $this->actingAs($this->admin)->get($base.'&format=xlsx&content=full');
    $xlsx->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $zip = new ZipArchive;
    $zip->open($xlsx->baseResponse->getFile()->getPathname());
    expect($zip->getFromName('xl/workbook.xml'))->toContain('Summary')->toContain('Travel times')
        ->and($zip->getFromName('xl/worksheets/sheet2.xml'))->toContain('Average (min)')->toContain($this->stops[0]->name);
    $zip->close();

    $docx = $this->actingAs($this->admin)->get($base.'&format=docx&content=summary');
    $docx->assertOk();
    $zip->open($docx->baseResponse->getFile()->getPathname());
    expect($zip->getFromName('word/document.xml'))->toContain('Analytics summary')->toContain('Key numbers')->not->toContain('Travel times between checkpoints');
    $zip->close();

    $csv = $this->actingAs($this->admin)->get($base.'&format=csv&content=full');
    $csv->assertOk()->assertHeader('content-type', 'application/zip');
    $zip->open($csv->baseResponse->getFile()->getPathname());
    expect($zip->getFromName('01-segments.csv'))->toContain('Average (min)')->toContain(',40,');
    $zip->close();

    $this->actingAs($this->admin)->get($base.'&format=exe&content=full')->assertSessionHasErrors('format');
    $this->actingAs(User::factory()->create())->get($base.'&format=csv&content=full')->assertForbidden();
});

it('makes the PDF report when dompdf is installed', function () {
    if (! class_exists(Dompdf\Dompdf::class)) {
        $this->markTestSkipped('dompdf is not installed here.');
    }
    $this->actingAs($this->admin)->get('/admin/analytics/report?period=today&format=pdf&content=summary')
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('accepts custom dates and rejects a range that ends before it starts', function () {
    $this->actingAs($this->admin)->get('/admin/analytics?from='.today()->subDays(3)->toDateString().'&to='.today()->toDateString())
        ->assertOk();

    $this->actingAs($this->admin)->get('/admin/analytics?from=2026-11-10&to=2026-11-01')->assertSessionHasErrors('to');
});
