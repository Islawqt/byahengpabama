<?php

namespace App\Services;

use App\Enums\BusClass;
use App\Models\BusRoute;

/**
 * Every fare on a route, worked out on the server once, so the calculator in
 * the browser only looks numbers up and can never disagree with the tracker.
 */
class FareMatrix
{
    public function __construct(private FareCalculator $fares) {}

    /** Bus classes that have a fare schedule in force. @return list<BusClass> */
    public function classes(): array
    {
        return array_values(array_filter(BusClass::cases(), fn (BusClass $c) => $this->fares->schedule($c) !== null));
    }

    /**
     * @return array{id: int, name: string, stops: list<array{id: int, name: string}>, fares: array<string, array{km: float, ordinary?: array{0: float, 1: float}, aircon?: array{0: float, 1: float}}>}
     */
    public function forRoute(BusRoute $route): array
    {
        $stops = $route->checkpoints->values();
        $fares = [];

        foreach ($stops as $i => $from) {
            foreach ($stops->slice($i + 1) as $to) {
                $km = $route->distanceBetween($from, $to);
                $row = ['km' => round($km, 1)];
                foreach ($this->classes() as $class) {
                    $row[$class->value] = [$this->fares->regular($km, $class), $this->fares->discounted($km, $class)];
                }
                $fares[$from->id.'-'.$to->id] = $row;
            }
        }

        return [
            'id' => $route->id,
            'name' => $route->origin()?->name.' → '.$route->destination()?->name,
            'stops' => $stops->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'lat' => $s->latitude, 'lng' => $s->longitude])->all(),
            'fares' => $fares,
        ];
    }

    /**
     * Cheapest regular fare a passenger can actually pay between two stops,
     * for "Fares from ₱…". (The ₱12 minimum fare covers the first 5 km, but
     * no two stops on the line are that close.)
     */
    public function lowest(): ?float
    {
        $values = [];
        foreach (BusRoute::with('checkpoints')->get() as $route) {
            foreach ($this->forRoute($route)['fares'] as $row) {
                foreach ($this->classes() as $class) {
                    $values[] = $row[$class->value][0];
                }
            }
        }

        return $values ? min($values) : null;
    }
}
