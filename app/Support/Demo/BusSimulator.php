<?php

namespace App\Support\Demo;

use App\Enums\Role;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;

/**
 * Moves demo buses along the corridor by filing the report an inspector
 * would file next. Stale and never-reported buses are left alone so the
 * admin alerts keep something to show.
 */
class BusSimulator
{
    public function __construct(private BusTracker $tracker) {}

    /**
     * File one report for the bus that has waited longest since its last
     * report, or return null if no bus can move.
     */
    public function step(): ?CheckpointReport
    {
        $inspectors = User::where('role', Role::Inspector)->get();
        $routes = BusRoute::with('checkpoints')->get();

        $next = $this->tracker->positions()
            ->filter(fn (BusPosition $p) => $p->route !== null)
            ->sortBy(fn (BusPosition $p) => $p->report->reported_at)
            ->map(fn (BusPosition $p) => $this->nextStop($p, $routes))
            ->filter()
            ->first();

        if (! $next) {
            return null;
        }

        [$position, $route, $checkpoint] = $next;

        return CheckpointReport::create([
            'bus_id' => $position->bus->id,
            'bus_route_id' => $route->id,
            'checkpoint_id' => $checkpoint->id,
            'user_id' => $inspectors->isNotEmpty() ? $inspectors->random()->id : null,
            'reported_at' => now(),
        ]);
    }

    /**
     * The next checkpoint on the bus's route, or, once it has arrived, the
     * same terminal on the return route.
     *
     * @return array{0: BusPosition, 1: BusRoute, 2: Checkpoint}|null
     */
    private function nextStop(BusPosition $position, $routes): ?array
    {
        if ($position->status === BusPosition::ARRIVED) {
            $return = $routes->first(fn (BusRoute $r) => ! $r->is($position->route)
                && $r->origin()?->is($position->checkpoint));

            return $return ? [$position, $return, $return->origin()] : null;
        }

        $sequence = $position->checkpoint->pivot->sequence + 1;
        $next = $position->route->checkpoints->first(fn ($c) => $c->pivot->sequence === $sequence);

        return $next ? [$position, $position->route, $next] : null;
    }
}
