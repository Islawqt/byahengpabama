<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('logos are SVG: full detail on the login page, the light copy in headers', function () {
    // 966 x 837 viewBox: 64 px tall is 74 px wide, 30 px tall is 35 px wide
    $this->get('/login')->assertSeeInOrder(['images/pabama-logo.svg"', 'width="74" height="64"'], false);
    $this->get('/')->assertSeeInOrder(['images/favicon.svg" type="image/svg+xml"', 'images/pabama-logo-small.svg"', 'width="35" height="30"'], false)
        ->assertDontSee('.png" alt', false);

    $this->get('/')->assertSee('images/pabama-logo-small-dark.svg"', false);

    foreach (['pabama-logo.svg', 'pabama-logo-small.svg', 'pabama-logo-dark.svg', 'pabama-logo-small-dark.svg', 'favicon.svg'] as $file) {
        expect(file_get_contents(public_path('images/'.$file)))->toStartWith('<svg');
    }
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
