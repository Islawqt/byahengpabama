<?php

use App\Models\User;

function createdByAdmin(): User
{
    $admin = User::factory()->admin()->create();

    test()->actingAs($admin)->post('/admin/accounts', [
        'name' => 'Ana Lumbay',
        'email' => 'ana@pabama.test',
        'role' => 'inspector',
        'password' => 'temporary-1',
        'password_confirmation' => 'temporary-1',
    ]);

    auth()->logout();

    return User::where('email', 'ana@pabama.test')->firstOrFail();
}

test('accounts created by an admin must change their temporary password first', function () {
    $user = createdByAdmin();
    expect($user->must_change_password)->toBeTrue();

    $this->post('/login', ['email' => 'ana@pabama.test', 'password' => 'temporary-1']);
    $this->get('/inspector')->assertRedirect(route('password.change'));
    $this->get('/profile')->assertRedirect(route('password.change'));
    $this->get(route('password.change'))->assertOk()->assertSee('Choose your own password');
});

test('the new password must differ from the temporary one', function () {
    $user = createdByAdmin();

    $this->actingAs($user)->put(route('password.change.update'), [
        'current_password' => 'temporary-1',
        'password' => 'temporary-1',
        'password_confirmation' => 'temporary-1',
    ])->assertSessionHasErrors('password');

    expect($user->fresh()->must_change_password)->toBeTrue();
});

test('after choosing a password the account works normally', function () {
    $user = createdByAdmin();

    $this->actingAs($user)->put(route('password.change.update'), [
        'current_password' => 'temporary-1',
        'password' => 'my-own-secret',
        'password_confirmation' => 'my-own-secret',
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse();
    $this->get('/inspector')->assertOk();
});

test('admins can reset a staff member\'s password to a new temporary one', function () {
    $admin = User::factory()->admin()->create();
    $inspector = User::factory()->create();

    $this->actingAs($admin)->put(route('admin.accounts.password', $inspector), [
        'password' => 'reset-pass-9',
        'password_confirmation' => 'reset-pass-9',
    ])->assertRedirect(route('admin.accounts.index'));

    $inspector->refresh();
    expect($inspector->must_change_password)->toBeTrue()
        ->and(Hash::check('reset-pass-9', $inspector->password))->toBeTrue();
});

test('inspectors cannot reset passwords', function () {
    [$a, $b] = User::factory()->count(2)->create();

    $this->actingAs($a)->put(route('admin.accounts.password', $b), [
        'password' => 'reset-pass-9',
        'password_confirmation' => 'reset-pass-9',
    ])->assertForbidden();
});
