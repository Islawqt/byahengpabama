<?php

namespace App\Support\Setup;

use App\Enums\Role;
use App\Models\BusRoute;
use App\Models\FareSchedule;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Checks that this computer is ready to run ByahengPabama, with a plain
 * instruction for every problem. Used by app:install and app:check.
 */
class Environment
{
    /**
     * Every check, in the order they are shown.
     *
     * @return list<CheckResult>
     */
    public function all(): array
    {
        $results = [
            $this->appKey(),
            $this->environment(),
            $this->timezone(),
            ...$this->drivers(),
            $this->storage(),
            $this->opcache(),
            $this->configCache(),
            ...$this->assets(),
        ];

        $database = $this->database();
        $results[] = $database;

        if (! $database->failed()) {
            $migrations = $this->migrations();
            $results[] = $migrations;

            if (! $migrations->failed()) {
                array_push($results, ...$this->appData());
            }
        }

        return $results;
    }

    /**
     * The checks that must pass before the app can start.
     *
     * @return list<CheckResult>
     */
    public function essentials(): array
    {
        return [$this->appKey(), $this->storage(), ...$this->assets(), $this->database()];
    }

    public function appKey(): CheckResult
    {
        return config('app.key')
            ? CheckResult::ok('APP_KEY is set')
            : CheckResult::fail('APP_KEY is empty', 'Run: php artisan key:generate');
    }

    public function environment(): CheckResult
    {
        $env = app()->environment();

        if (config('app.debug')) {
            return CheckResult::warn("APP_DEBUG=true shows developer error pages (APP_ENV={$env})",
                'Set APP_DEBUG=false in .env (setup.bat does this), then run: php artisan optimize');
        }

        return $env === 'production'
            ? CheckResult::ok('APP_ENV=production, APP_DEBUG=false')
            : CheckResult::warn("APP_ENV={$env}", 'Set APP_ENV=production in .env (setup.bat does this), then run: php artisan optimize');
    }

    public function timezone(): CheckResult
    {
        $zone = config('app.timezone');

        if ($zone !== 'Asia/Manila' || date_default_timezone_get() !== 'Asia/Manila') {
            return CheckResult::fail("Timezone is {$zone}, not Asia/Manila",
                'Set APP_TIMEZONE=Asia/Manila in .env, then run: php artisan optimize');
        }

        return CheckResult::ok('Timezone Asia/Manila (now '.now()->format('g:i A, M j').')');
    }

    /**
     * Session, cache, queue and mail settings that must work offline with no
     * extra services running.
     *
     * @return list<CheckResult>
     */
    public function drivers(): array
    {
        $results = [];
        $session = config('session.driver');
        $cache = config('cache.default');
        $queue = config('queue.default');
        $mail = config('mail.default');

        $results[] = in_array($session, ['file', 'database', 'cookie'], true)
            ? CheckResult::ok("Sessions: {$session}")
            : CheckResult::fail("SESSION_DRIVER={$session} needs a service that is not running",
                'Set SESSION_DRIVER=database in .env, then run: php artisan optimize');

        if (config('session.secure')) {
            $results[] = CheckResult::fail('SESSION_SECURE_COOKIE=true blocks logins over http:// (phones on Wi-Fi)',
                'Remove SESSION_SECURE_COOKIE from .env (or set it to false), then run: php artisan optimize');
        }

        $results[] = in_array($cache, ['file', 'database', 'array'], true)
            ? CheckResult::ok("Cache: {$cache}")
            : CheckResult::fail("CACHE_STORE={$cache} needs a service that is not running",
                'Set CACHE_STORE=database in .env, then run: php artisan optimize');

        $results[] = match ($queue) {
            'sync' => CheckResult::ok('Queue: sync'),
            'database' => CheckResult::warn('QUEUE_CONNECTION=database needs a queue worker running',
                'Set QUEUE_CONNECTION=sync in .env, then run: php artisan optimize'),
            default => CheckResult::fail("QUEUE_CONNECTION={$queue} needs a service that is not running",
                'Set QUEUE_CONNECTION=sync in .env, then run: php artisan optimize'),
        };

        $results[] = in_array($mail, ['log', 'array'], true)
            ? CheckResult::ok("Mail: {$mail} (emails are written to storage/logs, nothing is sent)")
            : CheckResult::warn("MAIL_MAILER={$mail} needs internet and a mail account",
                'Set MAIL_MAILER=log in .env so "Forgot password" works offline, then run: php artisan optimize');

        return $results;
    }

    public function storage(): CheckResult
    {
        $paths = [
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('framework/cache'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
        ];

        foreach ($paths as $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                return CheckResult::fail("Cannot write to {$this->relative($path)}",
                    'Move the project to a folder you own (e.g. C:\\projects\\byahengpabama), not Program Files.');
            }
        }

        return CheckResult::ok('Storage folders are writable');
    }

    public function opcache(): CheckResult
    {
        $ini = php_ini_loaded_file() ?: 'php.ini';

        // php artisan serve runs PHP's built-in web server, which caches code
        // when the extension is loaded and opcache.enable is on.
        return extension_loaded('Zend OPcache') && ini_get('opcache.enable')
            ? CheckResult::ok('OPcache is on')
            : CheckResult::warn('OPcache is off: pages load about 5 times slower',
                "In {$ini}, make sure these lines exist without a \";\" in front:\n".
                "zend_extension=opcache\nopcache.enable=1\n".
                'Then close start.bat and start it again.');
    }

    public function configCache(): CheckResult
    {
        if (! app()->configurationIsCached()) {
            return CheckResult::warn('Settings are not cached, so pages are slower',
                'Run: php artisan optimize');
        }

        $cached = app()->getCachedConfigPath();
        $env = base_path('.env');

        if (is_file($env) && filemtime($env) > filemtime($cached)) {
            return CheckResult::warn('.env was edited after the settings were cached, so the edits are ignored',
                'Run: php artisan optimize');
        }

        return CheckResult::ok('Settings are cached (php artisan optimize)');
    }

    /**
     * The built CSS/JS must exist and be used instead of the Vite dev server.
     *
     * @return list<CheckResult>
     */
    public function assets(): array
    {
        $manifest = public_path('build/manifest.json');
        $hot = public_path('hot');

        if (is_file($hot)) {
            return [CheckResult::fail('public\\hot exists, so pages try to load assets from "npm run dev"',
                'Delete the file public\\hot (and stop "npm run dev" if it is running).')];
        }

        if (! is_file($manifest)) {
            return [CheckResult::fail('The CSS/JS has not been built',
                'Run: npm run build')];
        }

        $newest = $this->newestSourceTime();

        if ($newest > filemtime($manifest)) {
            return [CheckResult::warn('The built CSS/JS is older than the source files',
                'Run: npm run build')];
        }

        return [CheckResult::ok('Built CSS/JS found (public/build)')];
    }

    public function database(): CheckResult
    {
        $connection = config('database.default');
        $name = config("database.connections.{$connection}.database");

        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            return CheckResult::fail("Cannot connect to the database ({$connection})", $this->databaseFix($e));
        }

        $where = $connection === 'sqlite' ? $this->relative((string) $name) : "{$name} on ".config("database.connections.{$connection}.host");

        return CheckResult::ok("Database connected ({$connection}: {$where})");
    }

    public function migrations(): CheckResult
    {
        /** @var Migrator $migrator */
        $migrator = app('migrator');

        if (! $migrator->repositoryExists()) {
            return CheckResult::fail('The database has no tables yet', 'Run setup.bat.');
        }

        $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
        $pending = array_diff($files, $migrator->getRepository()->getRan());

        return $pending === []
            ? CheckResult::ok('Database tables are up to date')
            : CheckResult::fail(count($pending).' database update(s) have not been applied',
                'Run setup.bat (it applies database updates without deleting data).');
    }

    /**
     * The things only the app itself can create: an admin, the route, a fare.
     *
     * @return list<CheckResult>
     */
    public function appData(): array
    {
        $results = [];

        $admins = User::where('role', Role::Admin)->count();
        $results[] = $admins > 0
            ? CheckResult::ok("{$admins} admin account(s)")
            : CheckResult::fail('There is no admin account yet', 'Run: php artisan app:create-admin');

        $routes = BusRoute::has('checkpoints', '>=', 2)->count();
        $results[] = $routes > 0
            ? CheckResult::ok("{$routes} route(s) with stops")
            : CheckResult::fail('No routes are set up', 'Run setup.bat again, or add a route under Admin → Routes & Fares.');

        $results[] = FareSchedule::current()
            ? CheckResult::ok('A fare schedule is in force')
            : CheckResult::warn('No fare schedule is in force, so passengers see no fares',
                'Add one under Admin → Routes & Fares.');

        if (! app(Settings::class)->get('routes.distances_verified')) {
            $results[] = CheckResult::warn('Route distances are not yet verified against the official fare matrix',
                'Check each stop\'s km under Admin → Routes & Fares, then tick "Distances match the official fare matrix" in Settings.');
        }

        return $results;
    }

    /**
     * MySQL/MariaDB: create the database if it is missing (XAMPP starts
     * with no database). Returns an error message, or null when ready.
     */
    public function ensureDatabaseExists(): ?string
    {
        $connection = config('database.default');

        if (! in_array(config("database.connections.{$connection}.driver"), ['mysql', 'mariadb'], true)) {
            $this->ensureSqliteFile();

            return null;
        }

        $config = config("database.connections.{$connection}");

        try {
            $pdo = new \PDO(
                sprintf('mysql:host=%s;port=%s', $config['host'], $config['port']),
                $config['username'],
                $config['password'],
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 5],
            );
            $name = str_replace('`', '', $config['database']);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            return $this->databaseFix($e);
        }

        DB::purge($connection);

        return null;
    }

    /**
     * Create the SQLite file if the app uses SQLite and the file is missing.
     */
    public function ensureSqliteFile(): void
    {
        if (config('database.default') !== 'sqlite') {
            return;
        }

        $path = (string) config('database.connections.sqlite.database');

        if ($path !== ':memory:' && ! is_file($path) && is_dir(dirname($path))) {
            touch($path);
        }
    }

    /**
     * IPv4 addresses phones on the same network can use, best guess first.
     *
     * @return list<string>
     */
    public function lanAddresses(): array
    {
        $addresses = [];

        // "Connecting" a UDP socket sends nothing; it just asks the OS which
        // local address it would route through.
        $socket = @stream_socket_client('udp://8.8.8.8:53', $errno, $error, 1);

        if ($socket) {
            $name = stream_socket_get_name($socket, false);
            fclose($socket);
            if ($name) {
                $addresses[] = explode(':', $name)[0];
            }
        }

        foreach (@gethostbynamel(gethostname()) ?: [] as $address) {
            $addresses[] = $address;
        }

        return array_values(array_unique(array_filter($addresses, fn (string $ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && ! str_starts_with($ip, '127.')
            && ! str_starts_with($ip, '169.254.')
            && $ip !== '0.0.0.0')));
    }

    public function portIsFree(int $port): bool
    {
        // Something already answering on the port means it is taken.
        $client = @stream_socket_client("tcp://127.0.0.1:{$port}", $errno, $error, 0.5);

        if ($client) {
            fclose($client);

            return false;
        }

        $server = @stream_socket_server("tcp://0.0.0.0:{$port}", $errno, $error);

        if (! $server) {
            return false;
        }

        fclose($server);

        return true;
    }

    private function databaseFix(Throwable $e): string
    {
        $connection = config('database.default');
        $message = $e->getMessage();
        $database = config("database.connections.{$connection}.database");

        return match (true) {
            str_contains($message, 'could not find driver') => $connection === 'sqlite'
                ? 'Enable extension=pdo_sqlite in php.ini (remove the ";" in front), then open a new Command Prompt.'
                : 'Enable extension=pdo_mysql in php.ini (remove the ";" in front), then open a new Command Prompt.',
            $connection === 'sqlite' && str_contains($message, 'does not exist') => 'The file database\\database.sqlite is missing. Run setup.bat.',
            str_contains($message, '[2002]') || str_contains($message, 'Connection refused') || str_contains($message, 'actively refused') => 'MySQL is not running. Open the XAMPP Control Panel and click Start next to MySQL.',
            str_contains($message, '[1049]') || str_contains($message, 'Unknown database') => "The database \"{$database}\" does not exist yet. Run setup.bat; it creates it.",
            str_contains($message, '[1045]') || str_contains($message, 'Access denied') => "MySQL rejected the username or password. Check DB_USERNAME and DB_PASSWORD in .env\n".
                   '(XAMPP default: DB_USERNAME=root and an empty DB_PASSWORD), then run: php artisan optimize',
            default => 'Error: '.$message,
        };
    }

    private function newestSourceTime(): int
    {
        $newest = 0;

        foreach ([resource_path('css'), resource_path('js')] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                $newest = max($newest, $file->getMTime());
            }
        }

        return $newest;
    }

    private function relative(string $path): string
    {
        return ltrim(str_replace(base_path(), '', $path), '/\\') ?: $path;
    }
}
