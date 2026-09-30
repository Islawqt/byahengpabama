<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // With cached config, phpunit.xml's in-memory database is ignored and
        // RefreshDatabase would wipe the real demo database instead.
        if (is_file(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            throw new RuntimeException('Settings are cached. Run "php artisan optimize:clear" before running tests (or use "composer test").');
        }

        parent::setUp();
    }
}
