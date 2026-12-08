<?php

namespace App\Support;

/**
 * The app's icons, drawn from PulsoIcon (pulsoicon.com, ISC). The markup is
 * made by scripts/pulso-icons.mjs into resources/icons/pulso.php.
 */
final class Icons
{
    private static ?array $icons = null;

    /** @return array{0: ?string, 1: string} [PulsoIcon name, markup inside <svg>] */
    public static function get(string $name): array
    {
        self::$icons ??= require resource_path('icons/pulso.php');

        return self::$icons[$name] ?? [null, ''];
    }
}
