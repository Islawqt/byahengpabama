<?php

namespace App\Support;

use App\Enums\BusClass;
use App\Enums\FareRounding;

/**
 * LTFRB provincial bus fares in force from September 28, 2026, one per class.
 *
 * Super Deluxe is from the LTFRB "PUB (Super Deluxe) General Fare Guide,
 * Provincial" posted inside a Pabama bus: ₱2.70 × km, students, seniors and
 * PWD ₱2.16 × km (20% off), rounded to the nearest 25 centavos. The other
 * classes use the same guide's published rates (ordinary: ₱12.00 for the first
 * 5 km, then ₱2.20 a km; aircon ₱2.45, deluxe ₱2.60, luxury ₱3.35 a km) and
 * still need Pabama's own posted guide to confirm. The per-km classes are
 * stored as "the first 5 km, then the rate", which gives the same fares
 * (₱2.70 × 5 = ₱13.50) and makes 5 km the shortest fare.
 *
 * Admins can add newer schedules under Routes & fares.
 */
class ProvincialFares
{
    public const EFFECTIVE = '2026-09-28';

    /** @return list<array<string, mixed>> */
    public static function rows(): array
    {
        $row = fn (BusClass $class, float $perKm, float $base, string $source) => [
            'bus_class' => $class->value,
            'base_fare' => $base,
            'base_km' => 5,
            'rate_per_succeeding_km' => $perKm,
            'discount_rate' => 0.20,
            'rounding' => FareRounding::Quarter->value,
            'source_reference' => $source,
            'effective_date' => self::EFFECTIVE,
        ];
        $verify = 'LTFRB provincial fare guide, eff. 28 Sep 2026 — VERIFY with Pabama\'s posted guide for this class';

        return [
            $row(BusClass::Ordinary, 2.20, 12.00, $verify),
            $row(BusClass::Aircon, 2.45, 12.25, $verify),
            $row(BusClass::Deluxe, 2.60, 13.00, $verify),
            $row(BusClass::SuperDeluxe, 2.70, 13.50, 'LTFRB PUB (Super Deluxe) General Fare Guide, Provincial, eff. 28 Sep 2026 (posted in a Pabama bus)'),
            $row(BusClass::Luxury, 3.35, 16.75, $verify),
        ];
    }
}
