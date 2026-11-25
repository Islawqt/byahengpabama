<?php

use App\Support\Settings;

it('shows the test version notice only on the demo site, and an admin can turn it off', function () {
    $this->get('/')->assertDontSee('test-notice', false);

    config(['app.demo' => true]);
    $this->get('/')->assertSee('test-notice', false)->assertSee('still being tested with Pabama Corporation');

    app(Settings::class)->set('notice.text', 'Pilot run this week.');
    $this->get('/')->assertSee('Pilot run this week.');

    app(Settings::class)->set('notice.show', false);
    $this->get('/')->assertDontSee('test-notice', false);
});
