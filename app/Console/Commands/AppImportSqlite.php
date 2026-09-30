<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppImportSqlite extends Command
{
    protected $signature = 'app:import-sqlite
        {path? : The SQLite file (default: database/database.sqlite)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Copy records from the old SQLite database into MySQL, once, with a row-count check';

    /**
     * Copied in this order so foreign keys always point at rows that exist.
     * Framework tables (sessions, cache, jobs, migrations) are not copied.
     */
    public const TABLES = [
        'users',
        'checkpoints',
        'bus_routes',
        'route_stops',
        'buses',
        'checkpoint_reports',
        'settings',
        'fare_schedules',
        'announcements',
        'sample_records',
    ];

    /**
     * Rows setup adds on its own; replaced by the imported copy.
     */
    private const REFERENCE = ['checkpoints', 'bus_routes', 'route_stops', 'fare_schedules', 'settings'];

    public function handle(): int
    {
        $path = $this->argument('path') ?? database_path('database.sqlite');

        if (! is_file($path)) {
            $this->error(" No SQLite file at {$path}. ");

            return self::FAILURE;
        }

        config(['database.connections.sqlite_import' => [
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);

        $source = DB::connection('sqlite_import');
        $target = DB::connection();

        if ($source->getDriverName() === $target->getDriverName() && realpath($path) === realpath((string) $target->getDatabaseName())) {
            $this->error(' The SQLite file is the database already in use; there is nothing to copy. ');

            return self::FAILURE;
        }

        $tables = array_values(array_filter(self::TABLES, fn ($t) => $source->getSchemaBuilder()->hasTable($t) && Schema::hasTable($t)));
        $counts = collect($tables)->mapWithKeys(fn ($t) => [$t => $source->table($t)->count()]);

        $this->newLine();
        $this->line("  Records in {$path}:");
        foreach ($counts as $table => $count) {
            $this->line(sprintf('    %-20s %6d', $table, $count));
        }
        $this->newLine();

        // Only into a fresh install: never mix old records with new ones.
        $existing = collect(['users', 'buses', 'checkpoint_reports', 'announcements'])
            ->filter(fn ($t) => Schema::hasTable($t) && $target->table($t)->exists());

        if ($existing->isNotEmpty()) {
            $this->error(' This database already has records ('.$existing->join(', ').'). ');
            $this->line('  Import only works into a new, empty database, so nothing gets mixed or overwritten.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Copy these records into the '.$target->getDriverName().' database?', false)) {
            $this->line('  Nothing was copied.');

            return self::SUCCESS;
        }

        $mysql = in_array($target->getDriverName(), ['mysql', 'mariadb'], true);

        try {
            $mysql ? $target->statement('SET FOREIGN_KEY_CHECKS=0') : $target->statement('PRAGMA foreign_keys = OFF');

            $target->transaction(function () use ($tables, $source, $target) {
                foreach (array_reverse($tables) as $table) {
                    if (in_array($table, self::REFERENCE, true)) {
                        $target->table($table)->delete();
                    }
                }

                foreach ($tables as $table) {
                    $columns = array_values(array_intersect(
                        $source->getSchemaBuilder()->getColumnListing($table),
                        Schema::getColumnListing($table),
                    ));

                    $source->table($table)->select($columns)->orderBy($columns[0])->chunk(500, function ($rows) use ($target, $table) {
                        $target->table($table)->insert($rows->map(fn ($row) => (array) $row)->all());
                    });
                }
            });
        } catch (Throwable $e) {
            $this->error(' Import failed, nothing was saved: '.$e->getMessage().' ');

            return self::FAILURE;
        } finally {
            $mysql ? $target->statement('SET FOREIGN_KEY_CHECKS=1') : $target->statement('PRAGMA foreign_keys = ON');
        }

        // Row-count check.
        $this->line('  Checking row counts:');
        $mismatch = false;

        foreach ($counts as $table => $expected) {
            $actual = $target->table($table)->count();
            $mismatch = $mismatch || $actual !== $expected;
            $this->line(sprintf('    %-20s %6d -> %6d  %s', $table, $expected, $actual, $actual === $expected ? 'OK' : 'MISMATCH'));
        }

        if ($mismatch) {
            $this->error(' Some tables did not copy completely. Restore a backup and report this. ');

            return self::FAILURE;
        }

        $this->info('  All records copied. The SQLite file was not changed.');

        return self::SUCCESS;
    }
}
