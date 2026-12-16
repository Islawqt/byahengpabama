<?php

namespace App\Services;

use App\Enums\BusClass;
use App\Models\Bus;
use App\Models\FareSchedule;

/**
 * Fares from the schedule in force, loaded once per request.
 */
class FareCalculator
{
    /** @var array<string, FareSchedule|null> */
    private array $schedules = [];

    /** @var list<BusClass>|null */
    private ?array $classes = null;

    /**
     * Bus classes Pabama runs: a fare schedule in force and at least one
     * active bus of that class. With no buses entered yet, every class that
     * has a schedule. Pickers, the fare matrix and the tracker use this, so a
     * class Pabama doesn't run never shows.
     *
     * @return list<BusClass>
     */
    public function classes(): array
    {
        if ($this->classes !== null) {
            return $this->classes;
        }

        $priced = array_values(array_filter(BusClass::cases(), fn (BusClass $c) => $this->schedule($c) !== null));
        $running = Bus::active()->distinct()->pluck('class')->map(fn ($c) => $c instanceof BusClass ? $c : BusClass::tryFrom((string) $c))->filter()->all();

        $inService = array_values(array_filter($priced, fn (BusClass $c) => in_array($c, $running, true)));

        return $this->classes = $inService ?: $priced;
    }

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
