<?php

namespace App\Services;

class FareCalculator
{
    /**
     * Regular fare for a trip of the given length: the per-km rate with the
     * minimum fare as a floor.
     */
    public function regular(float $km): float
    {
        return round(max(config('byahe.minimum_fare'), $km * config('byahe.fare_per_km')), 2);
    }

    /**
     * Fare for students, senior citizens and PWDs.
     */
    public function discounted(float $km): float
    {
        return round($this->regular($km) * (1 - config('byahe.discount_rate')), 2);
    }
}
