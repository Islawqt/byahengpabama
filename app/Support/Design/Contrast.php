<?php

namespace App\Support\Design;

/**
 * WCAG 2.x contrast ratio between two hex colours.
 */
final class Contrast
{
    public static function ratio(string $a, string $b): float
    {
        [$light, $dark] = [self::luminance($a), self::luminance($b)];

        if ($dark > $light) {
            [$light, $dark] = [$dark, $light];
        }

        return round(($light + 0.05) / ($dark + 0.05), 2);
    }

    private static function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex);
        }

        $channels = array_map(function (string $pair) {
            $c = hexdec($pair) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
