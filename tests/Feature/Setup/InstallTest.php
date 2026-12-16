<?php

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\CheckpointReport;
use App\Models\FareSchedule;
use App\Models\User;
use Illuminate\Testing\PendingCommand;

function install(array $admin = []): PendingCommand
{
    return test()->artisan('app:install', [
        '--skip-import' => true,
        '--admin-name' => $admin['name'] ?? 'Maria Santos',
        '--admin-email' => $admin['email'] ?? 'maria@pabama.test',
        '--admin-password' => $admin['password'] ?? 'long-enough-1',
    ]);
}

test('first install creates the admin and only reference data', function () {
    install()->assertSuccessful();

    $admin = User::sole();
    expect($admin->role)->toBe(Role::Admin)
        ->and($admin->must_change_password)->toBeFalse()
        ->and(BusRoute::count())->toBe(2)
        ->and(FareSchedule::count())->toBe(7) // March 2026 ordinary and aircon, then all 5 classes from Sept 28, 2026
        ->and(Bus::count())->toBe(0)
        ->and(CheckpointReport::count())->toBe(0);

    $this->post('/login', ['email' => 'maria@pabama.test', 'password' => 'long-enough-1']);
    $this->assertAuthenticatedAs($admin);
});

test('running setup again never deletes or changes data', function () {
    install()->assertSuccessful();

    $bus = Bus::factory()->create(['number' => '14']);
    $route = BusRoute::first();
    $stop = $route->checkpoints()->orderByPivot('sequence')->skip(1)->first();
    $route->checkpoints()->updateExistingPivot($stop->id, ['km_from_origin' => 30.5]); // an admin's edit
    CheckpointReport::create(['bus_id' => $bus->id, 'bus_route_id' => $route->id, 'checkpoint_id' => $stop->id, 'reported_at' => now()]);
    $counts = fn () => [User::count(), Bus::count(), CheckpointReport::count(), BusRoute::count(), FareSchedule::count()];
    $before = $counts();

    install(['email' => 'someone-else@pabama.test'])->assertSuccessful();

    expect($counts())->toBe($before)
        ->and((float) $route->checkpoints()->find($stop->id)->pivot->km_from_origin)->toBe(30.5)
        ->and(User::where('email', 'someone-else@pabama.test')->exists())->toBeFalse();
});

test('the first admin needs a real password', function () {
    install(['password' => 'short'])->assertFailed();

    expect(User::count())->toBe(0);
});

test('default seeders add no accounts, buses, reports or posts', function () {
    $this->seed();

    expect(User::count())->toBe(0)
        ->and(Bus::count())->toBe(0)
        ->and(CheckpointReport::count())->toBe(0)
        ->and(Announcement::count())->toBe(0);
});
