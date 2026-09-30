<?php

namespace App\Support;

/**
 * "18 min", "1 hr 5 min", in the current language.
 */
final class Duration
{
    public static function minutes(int $minutes): string
    {
        if ($minutes < 60) {
            return __(':count min', ['count' => $minutes]);
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0
            ? __(':hours hr', ['hours' => $hours])
            : __(':hours hr :minutes min', ['hours' => $hours, 'minutes' => $rest]);
    }
}
