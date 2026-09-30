<?php

/*
|--------------------------------------------------------------------------
| Setup preflight
|--------------------------------------------------------------------------
|
| Runs before `composer install`, so it must not use anything from vendor/.
| Checks PHP, its extensions, Composer and Node, and says exactly how to fix
| each problem. Exits with status 1 if anything required is missing.
|
|   php scripts/preflight.php
|
*/

const MIN_PHP = '8.2.0';
const MIN_COMPOSER = '2.2.0';

$root = dirname(__DIR__);
$windows = PHP_OS_FAMILY === 'Windows';
$ini = php_ini_loaded_file();
$iniHint = $ini ? $ini : ($windows ? 'php.ini (none is loaded yet: copy php.ini-development to php.ini next to php.exe)' : 'php.ini');

$failures = 0;

function line(string $status, string $label, ?string $fix = null): void
{
    echo sprintf('  [%s] %s', $status, $label).PHP_EOL;

    if ($fix !== null) {
        foreach (explode("\n", $fix) as $fixLine) {
            echo '         '.$fixLine.PHP_EOL;
        }
    }
}

function ok(string $label): void
{
    line(' OK ', $label);
}

function warn(string $label, string $fix): void
{
    line('WARN', $label, $fix);
}

function fail(string $label, string $fix): void
{
    global $failures;
    $failures++;
    line('FAIL', $label, $fix);
}

/**
 * Run a command and return the first output line matching $pattern, or null
 * if the command failed or printed nothing that matches.
 */
function probe(string $command, string $pattern = '/\d+\.\d+/'): ?string
{
    $output = [];
    $status = 1;
    @exec($command.' 2>&1', $output, $status);

    if ($status !== 0) {
        return null;
    }

    foreach ($output as $outputLine) {
        if (preg_match($pattern, $outputLine)) {
            return trim($outputLine);
        }
    }

    return null;
}

/** Read one key from .env, falling back to .env.example. */
function envValue(string $root, string $key): ?string
{
    foreach (['.env', '.env.example'] as $file) {
        $path = $root.DIRECTORY_SEPARATOR.$file;
        if (! is_file($path)) {
            continue;
        }
        if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', file_get_contents($path), $m)) {
            return trim($m[1], " \t\"'\r");
        }
    }

    return null;
}

echo PHP_EOL.'Checking your computer for ByahengPabama...'.PHP_EOL.PHP_EOL;

// PHP -----------------------------------------------------------------------

if (version_compare(PHP_VERSION, MIN_PHP, '>=')) {
    ok('PHP '.PHP_VERSION.' ('.PHP_BINARY.')');
} else {
    fail('PHP '.PHP_VERSION.' is too old; 8.2 or newer is required',
        'Install XAMPP with PHP 8.2 or newer from https://www.apachefriends.org,'."\n".
        'then make sure "php -v" in a new Command Prompt shows the new version.');
}

$driver = envValue($root, 'DB_CONNECTION') ?? 'sqlite';
$pdoExtension = in_array($driver, ['mysql', 'mariadb'], true) ? 'pdo_mysql' : 'pdo_'.$driver;

$extensions = [
    'ctype', 'curl', 'dom', 'fileinfo', 'filter', 'mbstring', 'openssl',
    'pdo', $pdoExtension, 'session', 'tokenizer', 'xml', 'zip',
];

$missing = 0;

foreach ($extensions as $extension) {
    if (extension_loaded($extension)) {
        continue;
    }

    $missing++;

    $why = match ($extension) {
        'zip' => ' (Composer needs it to unpack packages)',
        $pdoExtension => " (needed for DB_CONNECTION={$driver})",
        default => '',
    };

    fail("PHP extension \"{$extension}\" is not enabled{$why}",
        "Enable extension={$extension} in {$iniHint}:\n".
        "open the file, find the line \";extension={$extension}\", delete the \";\" at the start,\n".
        'save, then open a NEW Command Prompt and run setup.bat again.');
}

if ($missing === 0) {
    ok('PHP extensions: '.implode(', ', $extensions));
}

if (! extension_loaded('Zend OPcache') || ! ini_get('opcache.enable')) {
    warn('OPcache is off, so pages will load about 5 times slower',
        "Strongly recommended for the demo: in {$iniHint} set\n".
        "zend_extension=opcache\nopcache.enable=1");
}

// Composer ------------------------------------------------------------------

$composer = probe('composer --version --no-ansi', '/Composer version/i');

if ($composer === null) {
    fail('Composer was not found',
        'Install Composer from https://getcomposer.org/Composer-Setup.exe (choose the XAMPP php.exe),'."\n".
        'then open a NEW Command Prompt.');
} elseif (preg_match('/(\d+\.\d+\.\d+)/', $composer, $m) && version_compare($m[1], MIN_COMPOSER, '<')) {
    fail("Composer {$m[1]} is too old", 'Run: composer self-update');
} else {
    ok($composer);
}

// Node.js -------------------------------------------------------------------

$node = probe('node --version');

if ($node === null) {
    fail('Node.js was not found',
        'Install Node.js 22 LTS from https://nodejs.org, then open a NEW Command Prompt.');
} else {
    $version = ltrim($node, 'v');
    // Vite 7 needs Node ^20.19.0 or >=22.12.0.
    $supported = (version_compare($version, '20.19.0', '>=') && version_compare($version, '21.0.0', '<'))
        || version_compare($version, '22.12.0', '>=');

    $supported
        ? ok("Node.js {$node}")
        : fail("Node.js {$node} is not supported; 20.19+ or 22.12+ is required",
            'Install Node.js 22 LTS from https://nodejs.org, then open a NEW Command Prompt.');
}

$npm = probe('npm --version');
$npm === null
    ? fail('npm was not found', 'Reinstall Node.js 22 LTS from https://nodejs.org (npm comes with it).')
    : ok("npm {$npm}");

// MySQL ---------------------------------------------------------------------

if (in_array($driver, ['mysql', 'mariadb'], true) && extension_loaded('pdo_mysql')) {
    $host = envValue($root, 'DB_HOST') ?: '127.0.0.1';
    $port = envValue($root, 'DB_PORT') ?: '3306';
    $user = envValue($root, 'DB_USERNAME') ?? 'root';

    try {
        new PDO("mysql:host={$host};port={$port}", $user, envValue($root, 'DB_PASSWORD') ?? '', [PDO::ATTR_TIMEOUT => 5]);
        ok("MySQL is running ({$host}:{$port})");
    } catch (PDOException $e) {
        $message = $e->getMessage();

        str_contains($message, '[1045]') || str_contains($message, 'Access denied')
            ? fail("MySQL rejected the user \"{$user}\"",
                "Check DB_USERNAME and DB_PASSWORD in .env. XAMPP's default is root with an empty password.")
            : fail("MySQL is not running on {$host}:{$port}",
                'Open the XAMPP Control Panel and click Start next to MySQL, then run setup.bat again.');
    }
}

// Project folder ------------------------------------------------------------

if (stripos($root, 'OneDrive') !== false) {
    warn('The project is inside OneDrive',
        'OneDrive can lock or slowly sync thousands of files in vendor and node_modules.'."\n".
        'Move the folder somewhere like C:\\projects\\byahengpabama if setup is slow or fails.');
}

foreach (['storage', 'bootstrap'.DIRECTORY_SEPARATOR.'cache', 'database'] as $dir) {
    if (! is_writable($root.DIRECTORY_SEPARATOR.$dir)) {
        fail("The folder {$dir} is not writable",
            'Move the project out of Program Files (e.g. to C:\\projects) or run the Command Prompt as your normal user.');
    }
}

echo PHP_EOL;

if ($failures > 0) {
    echo "Found {$failures} problem(s). Fix them, then run setup again.".PHP_EOL.PHP_EOL;
    exit(1);
}

echo 'All required tools are ready.'.PHP_EOL.PHP_EOL;
exit(0);
