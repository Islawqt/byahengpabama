<?php

/*
 * Runs against a real MariaDB/MySQL server (XAMPP ships MariaDB 10.4):
 *   MARIADB_TEST_PORT=3307 php artisan test --filter=MariaDb
 * Uses a scratch database "bp_test" that it drops and recreates.
 */

use App\Models\Bus;
use App\Models\User;
use App\Support\Setup\Backups;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    if (! env('MARIADB_TEST_PORT')) {
        $this->markTestSkipped('Set MARIADB_TEST_PORT to run against MariaDB.');
    }

    $this->pdo = new PDO('mysql:host=127.0.0.1;port='.env('MARIADB_TEST_PORT'), 'root', '');
    $this->pdo->exec('DROP DATABASE IF EXISTS bp_test');

    config(['database.connections.maria' => [
        'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => env('MARIADB_TEST_PORT'),
        'database' => 'bp_test', 'username' => 'root', 'password' => '',
        'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true, 'engine' => null,
    ]]);
});

afterEach(function () {
    config(['database.default' => 'sqlite']);
    DB::purge('maria');
});

function useMaria(): void
{
    config(['database.default' => 'maria']);
    DB::purge('maria');
}

test('the server is MariaDB 10.4, like XAMPP', function () {
    expect($this->pdo->query('SELECT VERSION()')->fetchColumn())->toStartWith('10.4');
});

test('setup creates the database, migrates it and keeps data when run again', function () {
    useMaria();

    $install = fn () => Artisan::call('app:install', [
        '--skip-import' => true, '--admin-name' => 'Maria Santos',
        '--admin-email' => 'maria@pabama.test', '--admin-password' => 'long-enough-1',
    ]);

    expect($install())->toBe(0)
        ->and(User::count())->toBe(1);

    // Foreign keys exist on the real server.
    $fks = collect(DB::select("SELECT TABLE_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = 'bp_test' AND REFERENCED_TABLE_NAME IS NOT NULL"))
        ->map(fn ($r) => $r->TABLE_NAME.'->'.$r->REFERENCED_TABLE_NAME);
    expect($fks->all())->toContain('checkpoint_reports->buses', 'checkpoint_reports->users', 'route_stops->bus_routes', 'fare_schedules->users', 'announcements->users', 'settings->users');

    // No hidden "ON UPDATE CURRENT_TIMESTAMP" (MariaDB 10.4 adds one by default).
    $autoUpdating = DB::select("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'bp_test' AND EXTRA LIKE '%on update%'");
    expect($autoUpdating)->toBe([]);

    Bus::factory()->create(['number' => '14']);
    expect($install())->toBe(0)
        ->and(Bus::count())->toBe(1)
        ->and(User::count())->toBe(1);
});

test('an existing database from before this update upgrades without losing data', function () {
    $this->pdo->exec('CREATE DATABASE bp_test');
    $old = collect(glob(database_path('migrations/*.php')))
        ->filter(fn ($f) => basename($f) < '2026_10_01')
        ->map(fn ($f) => 'database/migrations/'.basename($f))
        ->values()->all();

    Artisan::call('migrate', ['--database' => 'maria', '--path' => $old, '--force' => true]);

    $db = DB::connection('maria');
    $db->table('users')->insert(['name' => 'Old Admin', 'email' => 'old@pabama.test', 'password' => bcrypt('x'), 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
    $db->table('buses')->insert(['number' => '14', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

    Artisan::call('migrate', ['--database' => 'maria', '--force' => true]);

    expect($db->table('users')->value('must_change_password'))->toBe(0)
        ->and($db->table('buses')->value('class'))->toBe('ordinary')
        ->and($db->table('users')->count())->toBe(1)
        ->and($db->getSchemaBuilder()->hasTable('fare_schedules'))->toBeTrue();
});

test('demo:reset fills the demo database and never touches the real one', function () {
    useMaria();
    Artisan::call('app:install', ['--skip-import' => true, '--admin-name' => 'A', '--admin-email' => 'a@pabama.test', '--admin-password' => 'long-enough-1']);
    Bus::factory()->create(['number' => '14']);

    $this->pdo->exec('DROP DATABASE IF EXISTS bp_test_demo');
    config(['app.demo' => true, 'database.connections.maria.database' => 'bp_test_demo']);
    DB::purge('maria');

    expect(Artisan::call('demo:reset'))->toBe(0)
        ->and(Bus::count())->toBe(12)
        ->and(User::where('email', 'admin@demo.test')->exists())->toBeTrue();

    $real = new PDO('mysql:host=127.0.0.1;port='.env('MARIADB_TEST_PORT').';dbname=bp_test', 'root', '');
    expect((int) $real->query('SELECT COUNT(*) FROM buses')->fetchColumn())->toBe(1)
        ->and((int) $real->query('SELECT COUNT(*) FROM users')->fetchColumn())->toBe(1);

    $this->pdo->exec('DROP DATABASE bp_test_demo');
    config(['app.demo' => false]);
});

test('backup and restore round-trip through mysqldump', function () {
    useMaria();
    Artisan::call('app:install', ['--skip-import' => true, '--admin-name' => 'A', '--admin-email' => 'a@pabama.test', '--admin-password' => 'long-enough-1']);
    Bus::factory()->create(['number' => '14']);

    $backups = app(Backups::class);
    $file = $backups->create();
    Bus::query()->delete();

    $backups->restore($file);
    DB::purge('maria');

    expect(Bus::pluck('number')->all())->toBe(['14'])
        ->and(basename($file))->toMatch('/^bp_test-\d{4}-\d{2}-\d{2}-\d{4}(-\d+)?\.sql$/');

    @unlink($file);
});

test('restore works on a brand-new MySQL where the database does not exist yet', function () {
    useMaria();
    Artisan::call('app:install', ['--skip-import' => true, '--admin-name' => 'A', '--admin-email' => 'a@pabama.test', '--admin-password' => 'long-enough-1']);
    Bus::factory()->create(['number' => '14']);
    $file = app(Backups::class)->create();

    // A fresh XAMPP data folder: the database is gone.
    $this->pdo->exec('DROP DATABASE bp_test');
    DB::purge('maria');
    $before = count(app(Backups::class)->all());

    $this->artisan('app:restore', ['file' => $file, '--force' => true])
        ->expectsOutputToContain('nothing to back up first')
        ->assertSuccessful();

    DB::purge('maria');
    expect(Bus::pluck('number')->all())->toBe(['14'])
        ->and(User::where('email', 'a@pabama.test')->exists())->toBeTrue()
        ->and(count(app(Backups::class)->all()))->toBe($before);

    @unlink($file);
});
