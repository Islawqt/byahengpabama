<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('the login page shows the SVG logo; other headers keep the small PNG', function () {
    // 966 x 837 viewBox at 48 px tall
    $this->get('/login')->assertSee('images/pabama-logo.svg" alt="Pabama"', false)->assertSee('width="55" height="48"', false);
    $this->get('/')->assertSee('images/pabama-logo-48.png', false)->assertDontSee('pabama-logo.svg', false);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
