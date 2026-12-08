<?php

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\User;

it('blocks password, account and settings changes on the shared demo site', function () {
    config(['app.demo' => true]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.settings.update'), ['eta.speed_kmh' => 99])
        ->assertRedirect()->assertSessionHas('status');
    $this->actingAs($admin)->delete(route('admin.accounts.destroy', User::factory()->create()))->assertRedirect();

    expect(User::count())->toBe(2)
        ->and(AuditLog::where('action', 'demo.blocked')->count())->toBe(2);
});

it('records sign-ins and failed sign-ins', function () {
    $user = User::factory()->create(['email' => 'staff@example.com']);

    $this->post('/login', ['email' => 'staff@example.com', 'password' => 'wrong-password']);
    $this->post('/login', ['email' => 'staff@example.com', 'password' => 'password']);

    expect(AuditLog::where('action', 'login.failed')->value('target'))->toBe('staff@example.com')
        ->and(AuditLog::where('action', 'login')->value('user_id'))->toBe($user->id);
});

it('gives complaints tickets that cannot be counted through', function () {
    $a = Complaint::create(['category' => 'other', 'details' => 'First one']);
    $b = Complaint::create(['category' => 'other', 'details' => 'Second one']);

    expect($a->ticket)->toMatch('/^BP-\d{4}-[A-Z0-9]{6}$/')->and($a->ticket)->not->toBe($b->ticket);
});

it('quotes spreadsheet formulas in exports', function () {
    $method = new ReflectionMethod(\App\Http\Controllers\Admin\AnalyticsController::class, 'safeCell');

    expect($method->invoke(null, '=HYPERLINK("x")'))->toBe('\'=HYPERLINK("x")')
        ->and($method->invoke(null, 'Ramon'))->toBe('Ramon')
        ->and($method->invoke(null, 12))->toBe(12);
});

it('signs out other devices when you change your own password', function () {
    $user = User::factory()->create(['remember_token' => 'old-token']);

    $this->actingAs($user)->from('/profile')->put('/password', [
        'current_password' => 'password', 'password' => 'a-longer-password', 'password_confirmation' => 'a-longer-password',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->remember_token)->not->toBe('old-token');
});

it('limits complaints separately from chatting', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->getJson('/helper/info');
    }
    $this->postJson('/helper/complaints', ['category' => 'other', 'details' => 'Driver was rude'])->assertCreated();
});

test('password reset requests are limited per visitor', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/forgot-password', ['email' => "nobody{$i}@example.com"])->assertStatus(302);
    }
    $this->post('/forgot-password', ['email' => 'nobody6@example.com'])->assertStatus(429);
});
