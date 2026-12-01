<?php

use App\Models\User;

it('shows the dashboard with the route card, tiles and the menu', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('Dashboard')->assertSee('On the road now')->assertSee('Passenger lookups')
        ->assertSee('Needs your check')->assertSee('class="spark"', false);
});

it('shows the test links only to admins and only when turned on', function () {
    $admin = User::factory()->admin()->create();
    $inspector = User::factory()->create();

    config(['app.test_links' => false]);
    $this->actingAs($admin)->get('/passenger')->assertDontSee('data-test-links', false);

    config(['app.test_links' => true]);
    $this->actingAs($admin)->get('/passenger')->assertSee('data-test-links', false);
    $this->actingAs($admin)->get('/admin')->assertDontSee('data-test-links', false);
    $this->actingAs($inspector)->get('/inspector')->assertDontSee('data-test-links', false);
});

it('draws the bus on the error pages', function () {
    $this->get('/no-such-page')->assertNotFound()->assertSee('bus-scene bs-404', false);
});

it('has the text size and theme choices in Settings', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin/settings')->assertOk()
        ->assertSee('data-pref-text="xl"', false)->assertSee('data-pref-theme="system"', false);
});
