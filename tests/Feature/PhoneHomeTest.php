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
