<?php

namespace App\Services;

use App\Enums\BusClass;
use App\Models\FareSchedule;

/**
 * Fares from the schedule in force, loaded once per request.
 */
class FareCalculator
{
    /** @var array<string, FareSchedule|null> */
    private array $schedules = [];

    public function schedule(BusClass $class = BusClass::Ordinary): ?FareSchedule
    {
        return $this->schedules[$class->value] ??= FareSchedule::current($class);
    }

    public function regular(float $km, BusClass $class = BusClass::Ordinary): ?float
    {
        return $this->schedule($class)?->fare($km);
    }

    public function discounted(float $km, BusClass $class = BusClass::Ordinary): ?float
    {
        return $this->schedule($class)?->discountedFare($km);
    }
}
