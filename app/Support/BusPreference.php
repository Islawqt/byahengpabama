<?php

namespace App\Support;

use App\Enums\BusClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * The passenger's bus type: All or one bus class (Ordinary, Aircon, …). Chosen on the tracker or
 * the fare page and remembered on this phone for a year (a cookie, nothing
 * on the server).
 */
class BusPreference
{
    public const COOKIE = 'bus_type';

    /**
     * null = all buses. $classes = the classes Pabama runs: a saved or asked
     * class that isn't among them falls back to all. Nothing chosen yet on
     * this phone: Ordinary when Pabama runs ordinary buses, else all.
     *
     * @param  list<BusClass>|null  $classes
     */
    public static function fromRequest(Request $request, ?array $classes = null): ?BusClass
    {
        $runs = fn (?BusClass $c) => $c === null || $classes === null || in_array($c, $classes, true);
        $asked = $request->query('type');

        if (is_string($asked) && ($asked === 'all' || BusClass::tryFrom($asked))) {
            Cookie::queue(self::COOKIE, $asked, 60 * 24 * 365, httpOnly: false);
            $class = BusClass::tryFrom($asked);

            return $runs($class) ? $class : null;
        }

        $saved = (string) $request->cookie(self::COOKIE);
        if ($saved === 'all') {
            return null;
        }
        $class = BusClass::tryFrom($saved) ?? BusClass::Ordinary;

        return $runs($class) ? $class : null;
    }

    /** Value for the form: all | a BusClass value */
    public static function value(?BusClass $class): string
    {
        return $class?->value ?? 'all';
    }
}
