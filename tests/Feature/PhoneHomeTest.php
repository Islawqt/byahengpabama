<?php

use App\Support\Settings;
use Database\Seeders\CorridorSeeder;

beforeEach(fn () => $this->seed(CorridorSeeder::class));

it('folds the full route on phones and keeps the headline honest', function () {
    $this->get('/')->assertOk()
        ->assertSee('data-fold-phone', false)
        ->assertSee('greet-ask', false)
        ->assertDontSee('two towns away');
});

it('explains checkpoint tracking until GPS is switched on', function () {
    $this->get('/')->assertSee('An inspector marks the bus')->assertDontSee('The bus sends its location');

    app(Settings::class)->set('tracking.gps', true);

    $this->get('/')->assertSee('The bus sends its location')->assertDontSee('An inspector marks the bus');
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
