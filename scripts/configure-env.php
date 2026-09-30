<?php

/*
|--------------------------------------------------------------------------
| Configure .env
|--------------------------------------------------------------------------
|
| Runs before composer install (no vendor/ needed). Creates .env from
| .env.example, or backs up the existing .env and then applies the values
| ByahengPabama needs. Database credentials you already set are kept.
|
|   php scripts/configure-env.php [folder]   (default: the project folder)
|
*/

$root = $argv[1] ?? dirname(__DIR__);
$env = $root.DIRECTORY_SEPARATOR.'.env';
$example = $root.DIRECTORY_SEPARATOR.'.env.example';

// Always set to these values.
$required = [
    'APP_NAME' => 'ByahengPabama',
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_TIMEZONE' => 'Asia/Manila',
    'DB_CONNECTION' => 'mysql',
    'SESSION_DRIVER' => 'database',
    'SESSION_SECURE_COOKIE' => 'false',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'log',
];

// Only set when missing (keeps a custom MySQL password, for example).
$defaults = [
    'APP_KEY' => '',   // filled in by "php artisan key:generate" during setup
    'APP_URL' => 'http://localhost:8000',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'byahengpabama',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',
];

if (! is_file($env)) {
    copy($example, $env);
    echo "  Created .env from .env.example\n";
} else {
    $backup = $env.'.backup-'.date('Ymd-His');
    copy($env, $backup);
    echo '  Backed up your .env to '.basename($backup)."\n";
}

$lines = preg_split('/\R/', file_get_contents($env));
$changed = [];

$set = function (string $key, string $value, bool $force) use (&$lines, &$changed) {
    foreach ($lines as $i => $line) {
        // An active line, or a commented-out one like "# DB_HOST=...".
        if (preg_match('/^\s*(#\s*)?'.preg_quote($key, '/').'=(.*)$/', $line, $m)) {
            $current = trim($m[2], " \t\"'");
            $active = $m[1] === '';

            if ($active && (! $force || $current === $value)) {
                return;
            }

            $lines[$i] = $key.'='.$value;
            $changed[] = $active ? "{$key}={$value} (was {$current})" : "{$key}={$value}";

            return;
        }
    }

    $lines[] = $key.'='.$value;
    $changed[] = "{$key}={$value}";
};

foreach ($required as $key => $value) {
    $set($key, $value, true);
}

foreach ($defaults as $key => $value) {
    $set($key, $value, false);
}

file_put_contents($env, rtrim(implode(PHP_EOL, $lines)).PHP_EOL);

echo $changed ? '  Updated .env: '.implode(', ', $changed)."\n" : "  .env already has the right settings\n";

// Keep only the 10 newest .env backups.
$backups = glob($env.'.backup-*') ?: [];
rsort($backups);
foreach (array_slice($backups, 10) as $old) {
    @unlink($old);
}
