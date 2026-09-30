<?php

use App\Models\Bus;
use App\Models\CheckpointReport;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

function oldSqliteDatabase(): string
{
    $path = tempnam(sys_get_temp_dir(), 'bp').'.sqlite';
    touch($path);
    config(['database.connections.old' => ['driver' => 'sqlite', 'database' => $path, 'prefix' => '', 'foreign_key_constraints' => true]]);
    Artisan::call('migrate', ['--database' => 'old', '--force' => true]);
    Artisan::call('db:seed', ['--database' => 'old', '--force' => true]);

    $old = DB::connection('old');
    $userId = $old->table('users')->insertGetId(['name' => 'Old Admin', 'email' => 'old@pabama.test', 'password' => bcrypt('x'), 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
    $busId = $old->table('buses')->insertGetId(['number' => '14', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $old->table('checkpoint_reports')->insert([
        'bus_id' => $busId,
        'bus_route_id' => $old->table('bus_routes')->value('id'),
        'checkpoint_id' => $old->table('checkpoints')->value('id'),
        'user_id' => $userId,
        'reported_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $path;
}

test('records copy from the old SQLite file with matching row counts', function () {
    $path = oldSqliteDatabase();

    $this->artisan('app:import-sqlite', ['path' => $path, '--force' => true])
        ->expectsOutputToContain('All records copied')
        ->assertSuccessful();

    expect(User::sole()->email)->toBe('old@pabama.test')
        ->and(Bus::sole()->number)->toBe('14')
        ->and(CheckpointReport::count())->toBe(1)
        ->and(DB::table('checkpoints')->count())->toBe(DB::connection('old')->table('checkpoints')->count());
});

test('import refuses to mix into a database that already has records', function () {
    $path = oldSqliteDatabase();
    User::factory()->admin()->create();

    $this->artisan('app:import-sqlite', ['path' => $path, '--force' => true])->assertFailed();

    expect(User::count())->toBe(1);
});
