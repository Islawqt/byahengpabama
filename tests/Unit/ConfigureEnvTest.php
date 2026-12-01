<?php

use Symfony\Component\Process\Process;

function configureEnv(string $dir): string
{
    $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/scripts/configure-env.php', $dir]);
    $process->mustRun();

    return $process->getOutput();
}

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/bp-env-'.uniqid();
    mkdir($this->dir);
    copy(dirname(__DIR__, 2).'/.env.example', $this->dir.'/.env.example');
});

afterEach(function () {
    array_map('unlink', glob($this->dir.'/.env*'));
    rmdir($this->dir);
});

test('an old .env is backed up and the required values are applied', function () {
    file_put_contents($this->dir.'/.env', implode("\n", [
        'APP_NAME=Laravel',
        'APP_ENV=local',
        'APP_KEY=base64:keepme',
        'APP_DEBUG=true',
        'DB_CONNECTION=sqlite',
        '# DB_HOST=127.0.0.1',
        'DB_PASSWORD=my-secret',
        'QUEUE_CONNECTION=database',
    ]));

    configureEnv($this->dir);
    $env = file_get_contents($this->dir.'/.env');

    expect(glob($this->dir.'/.env.backup-*'))->toHaveCount(1)
        ->and($env)->toContain('APP_NAME=ByahengPabama', 'APP_ENV=production', 'APP_DEBUG=false',
            'QUEUE_CONNECTION=sync', 'DB_CONNECTION=mysql', 'DB_HOST=127.0.0.1', 'DB_DATABASE=byahengpabama',
            'SESSION_DRIVER=database', 'MAIL_MAILER=log', 'APP_TIMEZONE=Asia/Manila')
        ->and($env)->toContain('APP_KEY=base64:keepme', 'DB_PASSWORD=my-secret')
        ->and(substr_count($env, 'APP_KEY='))->toBe(1)
        ->and($env)->not->toContain('APP_DEBUG=true', '# DB_HOST');
});

test('a .env without an APP_KEY line gets one, so key:generate can fill it', function () {
    file_put_contents($this->dir.'/.env', "DB_PORT=3307\n");

    configureEnv($this->dir);

    expect(file_get_contents($this->dir.'/.env'))->toMatch('/^APP_KEY=\r?$/m');
});

test('running it again changes nothing', function () {
    configureEnv($this->dir);
    $first = file_get_contents($this->dir.'/.env');

    expect(configureEnv($this->dir))->toContain('already has the right settings')
        ->and(file_get_contents($this->dir.'/.env'))->toBe($first);
});
