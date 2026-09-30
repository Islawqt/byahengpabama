<?php

use App\Models\User;
use Database\Seeders\CorridorSeeder;

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});

test('guests are sent to login from staff pages', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with(['/admin', '/admin/accounts', '/inspector']);

test('inspectors cannot open admin pages', function (string $url) {
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with(['/admin', '/admin/buses', '/admin/routes', '/admin/accounts']);

test('admins can open every staff page', function (string $url) {
    $this->seed(CorridorSeeder::class);

    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with(['/admin', '/admin/buses', '/admin/routes', '/admin/accounts', '/inspector']);

test('dashboard sends each role to its own screen', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertRedirect(route('admin'));
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('inspector'));
});

test('the only admin cannot delete their own account from the profile', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete('/profile', ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($admin->fresh())->not->toBeNull();
});
