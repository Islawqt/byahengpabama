<?php

namespace App\Support\Sample;

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\SampleRecord;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;

/**
 * Moves the sample buses along the corridor by filing the report an
 * inspector would file next. Real buses are never touched. Stale and
 * never-reported sample buses are left alone so the admin alerts keep
 * something to show. Every report it files is recorded as sample data.
 */
class BusSimulator
{
    public function __construct(private BusTracker $tracker) {}

    /**
     * File one report for the bus that has waited longest since its last
     * report (and at least $minWaitMinutes), or return null if no bus can move.
     * Buses in $skipBusIds (the demo's GPS buses) are left alone.
     */
    public function step(array $skipBusIds = [], int $minWaitMinutes = 0): ?CheckpointReport
    {
        $sampleBuses = array_diff(SampleRecord::idsFor(Bus::class), $skipBusIds);
        $inspectors = User::whereIn('id', SampleRecord::idsFor(User::class))->get();
        $routes = BusRoute::with('checkpoints')->get();

        $next = $this->tracker->positions()
            ->filter(fn (BusPosition $p) => $p->route !== null && $p->report !== null && in_array($p->bus->id, $sampleBuses, true))
            ->filter(fn (BusPosition $p) => $p->report->reported_at->lte(now()->subMinutes($minWaitMinutes)))
            ->sortBy(fn (BusPosition $p) => $p->report->reported_at)
            ->map(fn (BusPosition $p) => $this->nextStop($p, $routes))
            ->filter()
            ->first();

        if (! $next) {
            return null;
        }

        [$position, $route, $checkpoint] = $next;

        $report = CheckpointReport::create([
            'bus_id' => $position->bus->id,
            'bus_route_id' => $route->id,
            'checkpoint_id' => $checkpoint->id,
            'user_id' => $inspectors->isNotEmpty() ? $inspectors->random()->id : null,
            'reported_at' => now(),
        ]);

        SampleRecord::remember($report);

        return $report;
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

        $next = $position->route->nextReporting($position->checkpoint);

        return $next ? [$position, $position->route, $next] : null;
    }
}
