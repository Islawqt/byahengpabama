<?php

use App\Support\Settings;
use Database\Seeders\CorridorSeeder;

beforeEach(fn () => $this->seed(CorridorSeeder::class));

it('folds the full route on phones and keeps the headline honest', function () {
    $this->get('/')->assertOk()
        ->assertSee('data-fold-phone', false)
        ->assertSee('home-search', false)
        ->assertDontSee('two towns away');
});

it('explains checkpoint tracking until GPS is switched on', function () {
    $this->get('/')->assertSee('Bus positions between checkpoints are estimates.')->assertDontSee('Bus positions come from GPS on the bus.');

    app(Settings::class)->set('tracking.gps', true);

    $this->get('/')->assertSee('Bus positions come from GPS on the bus.')->assertDontSee('Bus positions between checkpoints are estimates.');
});

it('shows the parcel page with only what Pabama announced', function () {
    $this->get('/padala')->assertOk()
        ->assertSee('Pabama Express Padala')
        ->assertSee('1:30 PM')
        ->assertSee('tel:09560641002', false);
});

it('lets riders pinch to zoom', function () {
    $this->get('/')->assertDontSee('user-scalable=no', false)->assertDontSee('maximum-scale=1', false);
});

it('answers the 30-second check with an empty 204 when nothing changed', function () {
    $html = $this->get('/')->assertOk()->getContent();
    preg_match('/data-version="([^"]+)"/', $html, $m);

    $this->withHeaders(['X-Requested-With' => 'refresh', 'X-Live-Version' => $m[1]])
        ->get('/')->assertNoContent();

    $this->withHeaders(['X-Requested-With' => 'refresh', 'X-Live-Version' => 'old'])
        ->get('/')->assertOk()->assertSee('data-version', false);
});

it('welcomes first, and shows the saved stop only from the next visit', function () {
    $route = \App\Models\BusRoute::with('checkpoints')->orderBy('id')->first();
    $stop = $route->checkpoints->firstWhere('is_shed', false);

    // First visit: just the welcome.
    $this->get('/')->assertSee('phone-cta', false)->assertDontSee('phone-mystop', false);

    // They pick a stop on Track a bus; Home stays a welcome for this visit.
    $this->get("/passenger?route={$route->id}&from={$stop->id}")->assertOk()->assertCookie('bp_home_stop');
    $this->withCookie('bp_home_stop', "{$route->id}:{$stop->id}")->get('/')->assertDontSee('phone-mystop', false);

    // Next visit (new session): the card with their stop.
    $this->flushSession();
    $this->withCookie('bp_home_stop', "{$route->id}:{$stop->id}")->get('/')
        ->assertSee('phone-mystop', false)->assertSee($stop->name);
});

it('gives the phone Track a bus button a ride scene instead of a bus icon', function () {
    $html = $this->get('/')->assertOk()->getContent();
    preg_match('/<a class="btn btn-lg btn-primary w-full phone-cta"[^>]*>(.*?)<\/a>/s', $html, $m);
    expect($m[0] ?? '')->toContain('data-cta-ride')->toContain('cta-ride')
        ->and($m[1] ?? '')->not->toContain('<svg');
});

it('has the soft scroll blur on Home, hidden from screen readers', function () {
    $this->get('/')->assertOk()->assertSee('data-scroll-blur', false)->assertSee('class="scroll-blur" data-scroll-blur aria-hidden="true"', false);
});
