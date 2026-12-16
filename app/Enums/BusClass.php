<?php

namespace App\Enums;

/**
 * LTFRB provincial bus classes. Each has its own fare rate; a bus has one class.
 * Pickers show only the classes Pabama actually runs (FareMatrix::classes()).
 */
enum BusClass: string
{
    case Ordinary = 'ordinary';
    case Aircon = 'aircon';
    case Deluxe = 'deluxe';
    case SuperDeluxe = 'super_deluxe';
    case Luxury = 'luxury';

    public function label(): string
    {
        return match ($this) {
            self::Ordinary => 'Ordinary',
            self::Aircon => 'Aircon',
            self::Deluxe => 'Deluxe',
            self::SuperDeluxe => 'Super Deluxe',
            self::Luxury => 'Luxury',
        };
    }
}
