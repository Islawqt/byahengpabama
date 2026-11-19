<?php

namespace App\Support;

use App\Enums\BusClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * The passenger's bus type: All, Aircon or Ordinary. Chosen on the tracker or
 * the fare page and remembered on this phone for a year (a cookie, nothing
 * on the server).
 */
class BusPreference
{
    public const COOKIE = 'bus_type';

    /** null = all buses */
    public static function fromRequest(Request $request): ?BusClass
    {
        $asked = $request->query('type');

        if (is_string($asked) && ($asked === 'all' || BusClass::tryFrom($asked))) {
            Cookie::queue(self::COOKIE, $asked, 60 * 24 * 365, httpOnly: false);

            return BusClass::tryFrom($asked);
        }

        return BusClass::tryFrom((string) $request->cookie(self::COOKIE));
    }

    /** Value for the form: all | ordinary | aircon */
    public static function value(?BusClass $class): string
    {
        return $class?->value ?? 'all';
    }
}
