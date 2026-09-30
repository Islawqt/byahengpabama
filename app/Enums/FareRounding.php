<?php

namespace App\Enums;

enum FareRounding: string
{
    case None = 'none';
    case Quarter = 'quarter';
    case Peso = 'peso';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No rounding (to the centavo)',
            self::Quarter => 'Nearest ₱0.25',
            self::Peso => 'Nearest ₱1',
        };
    }

    public function apply(float $amount): float
    {
        return match ($this) {
            self::None => round($amount, 2),
            self::Quarter => round($amount * 4) / 4,
            self::Peso => round($amount),
        };
    }
}
