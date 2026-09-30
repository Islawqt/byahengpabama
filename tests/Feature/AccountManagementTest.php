<?php

use App\Enums\Role;
use App\Models\User;

test('admins can create inspector and admin accounts', function (string $role) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/accounts', [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'role' => $role,
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertRedirect(route('admin.accounts.index'));

    $user = User::where('email', 'new@example.com')->firstOrFail();
    expect($user->role)->toBe(Role::from($role));

    // The new account can log in with the password it was given.
    auth()->logout();
    $this->post('/login', ['email' => 'new@example.com', 'password' => 'secret-pass']);
    $this->assertAuthenticatedAs($user);
})->with(['inspector', 'admin']);

test('inspectors cannot create accounts', function () {
    $this->actingAs(User::factory()->create())->post('/admin/accounts', [
        'name' => 'Sneaky',
        'email' => 'sneaky@example.com',
        'role' => 'admin',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertForbidden();

    expect(User::where('email', 'sneaky@example.com')->exists())->toBeFalse();
});

test('an unknown role is rejected', function () {
    $this->actingAs(User::factory()->admin()->create())->post('/admin/accounts', [
        'name' => 'X',
        'email' => 'x@example.com',
        'role' => 'superuser',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertSessionHasErrors('role');
});

test('admins can delete other accounts but not their own', function () {
    $admin = User::factory()->admin()->create();
    $inspector = User::factory()->create();

    $this->actingAs($admin)->delete("/admin/accounts/{$inspector->id}");
    expect($inspector->fresh())->toBeNull();

    $this->actingAs($admin)->delete("/admin/accounts/{$admin->id}")->assertSessionHasErrors('account');
    expect($admin->fresh())->not->toBeNull();
});
