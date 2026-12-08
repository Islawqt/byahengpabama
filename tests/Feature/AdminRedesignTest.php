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

it('lets staff add, show and remove a profile picture, cropped small', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $file = Illuminate\Http\UploadedFile::fake()->image('me.png', 800, 500);
    $this->actingAs($admin)->post(route('profile.avatar'), ['avatar' => $file])->assertRedirect()->assertSessionHas('status', 'avatar-updated');
    $admin->refresh();
    expect($admin->avatar_path)->not->toBeNull();
    [$w, $h] = getimagesizefromstring(Illuminate\Support\Facades\Storage::disk('local')->get($admin->avatar_path));
    expect([$w, $h])->toBe([256, 256]);

    $this->actingAs($admin)->get('/admin')->assertSee($admin->avatarUrl(), false);
    $this->actingAs($admin)->get($admin->avatarUrl())->assertOk();
    $this->get('/logout');
    auth()->logout();
    $this->get(route('avatar', $admin))->assertRedirect(route('login'));

    $this->actingAs($admin)->delete(route('profile.avatar.destroy'))->assertRedirect();
    expect($admin->fresh()->avatar_path)->toBeNull();

    $this->actingAs($admin)->post(route('profile.avatar'), ['avatar' => Illuminate\Http\UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('avatar');
});

it('labels the testing shortcuts and puts the theme switch at the top right', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/admin')->assertSee('Testing shortcuts')->assertSee('admin-corner', false);
});
