<?php

namespace App\Enums;

enum BusClass: string
{
    case Ordinary = 'ordinary';
    case Aircon = 'aircon';

    public function label(): string
    {
        return match ($this) {
            self::Ordinary => 'Ordinary',
            self::Aircon => 'Aircon',
        };
    }
}
