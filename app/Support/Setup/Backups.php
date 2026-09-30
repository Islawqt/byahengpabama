<?php

namespace App\Support\Setup;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Database backups in backups/: mysqldump for MySQL/MariaDB (a file copy
 * for SQLite). Keeps the newest 30.
 */
class Backups
{
    public const KEEP = 30;

    public function directory(): string
    {
        $dir = base_path('backups');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Back up the database and return the file path.
     */
    public function create(): string
    {
        $config = $this->config();
        $stamp = now()->format('Y-m-d-Hi');
        $extension = $config['driver'] === 'sqlite' ? 'sqlite' : 'sql';
        $path = $this->uniquePath($this->prefix()."-{$stamp}", $extension);

        if ($config['driver'] === 'sqlite') {
            DB::connection()->getPdo()->exec('PRAGMA wal_checkpoint');
            copy($config['database'], $path);
        } else {
            $process = new Process([
                $this->tool('mysqldump'),
                '--host='.$config['host'],
                '--port='.$config['port'],
                '--user='.$config['username'],
                '--single-transaction',
                '--routines',
                '--default-character-set=utf8mb4',
                '--result-file='.$path,
                $config['database'],
            ], env: ['MYSQL_PWD' => (string) $config['password']], timeout: 600);

            $process->run();

            if (! $process->isSuccessful()) {
                @unlink($path);
                throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
            }
        }

        $this->prune();

        return $path;
    }

    /**
     * Newest first.
     *
     * @return list<string>
     */
    public function all(): array
    {
        // Only this database's backups (the demo database has its own).
        $files = array_filter(
            glob($this->directory().DIRECTORY_SEPARATOR.$this->prefix().'-*.{sql,sqlite}', GLOB_BRACE) ?: [],
            fn ($f) => preg_match('/^'.preg_quote($this->prefix(), '/').'-\d{4}-\d{2}-\d{2}-\d{4}/', basename($f)),
        );
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a) ?: strcmp($b, $a));

        return $files;
    }

    public function restore(string $path): void
    {
        $config = $this->config();

        if ($config['driver'] === 'sqlite') {
            DB::disconnect();
            copy($path, $config['database']);

            return;
        }

        $process = new Process([
            $this->tool('mysql'),
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--default-character-set=utf8mb4',
            $config['database'],
        ], env: ['MYSQL_PWD' => (string) $config['password']], timeout: 600);

        $process->setInput(fopen($path, 'r'));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Restore failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    /**
     * mysqldump / mysql: MYSQL_BIN_PATH from .env, then the PATH, then XAMPP's folder.
     */
    public function tool(string $name): string
    {
        $exe = PHP_OS_FAMILY === 'Windows' ? $name.'.exe' : $name;

        $candidates = array_filter([
            env('MYSQL_BIN_PATH') ? rtrim(env('MYSQL_BIN_PATH'), '\\/').DIRECTORY_SEPARATOR.$exe : null,
            'C:\\xampp\\mysql\\bin\\'.$exe,
        ]);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $finder = new ExecutableFinder;

        return $finder->find($name) ?? throw new RuntimeException(
            "{$name} was not found. Set MYSQL_BIN_PATH in .env to the folder that has {$exe} (XAMPP: C:\\xampp\\mysql\\bin)."
        );
    }

    private function prune(): void
    {
        foreach (array_slice($this->all(), self::KEEP) as $old) {
            @unlink($old);
        }
    }

    private function uniquePath(string $base, string $extension): string
    {
        $dir = $this->directory();
        $path = "{$dir}/{$base}.{$extension}";

        for ($i = 2; is_file($path); $i++) {
            $path = "{$dir}/{$base}-{$i}.{$extension}";
        }

        return str_replace('/', DIRECTORY_SEPARATOR, $path);
    }

    /**
     * File name prefix: "byahengpabama" for the real database, the database
     * name otherwise (e.g. "byahengpabama_demo").
     */
    private function prefix(): string
    {
        $name = basename((string) $this->config()['database'], '.sqlite');

        return preg_replace('/[^A-Za-z0-9_]/', '', $name) ?: 'byahengpabama';
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        return config('database.connections.'.config('database.default'));
    }
}
