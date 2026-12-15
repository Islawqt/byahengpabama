<?php

// Lite mode: phones only, never the admin pages, and a switch people can use.

it('shows the Lite mode switch on Home and Get the app', function (string $url) {
    $this->get($url)->assertOk()
        ->assertSee('data-lite-toggle', false)
        ->assertSee('role="switch"', false)
        ->assertSee('Lite mode');
})->with(['/', '/app']);

it('decides Lite mode before paint: phones only, the switch wins, not on admin pages', function () {
    $this->get('/')->assertOk()
        ->assertSee("localStorage.getItem('bp-lite-user')", false)
        ->assertSee("matchMedia('(pointer: coarse)')", false)
        ->assertSee('hardwareConcurrency <= 2', false)
        ->assertSee('admin(', false);
});
