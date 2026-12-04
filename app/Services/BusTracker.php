<?php

namespace App\Services;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Support\Settings;
use Illuminate\Support\Collection;

class BusTracker
{
    /** @var Collection<int, BusRoute>|null */
    private ?Collection $routes = null;

    /** @var Collection<int, BusPosition>|null */
    private ?Collection $positions = null;

    public function __construct(private Settings $settings) {}

    /**
     * Minutes needed to travel the given distance at the average speed.
     */
    public function travelMinutes(float $km): int
    {
        return (int) round($km / $this->settings->get('eta.average_speed_kph') * 60);
    }

    /**
     * Travel time between two stops on a route: the scheduled minutes when
     * both stops have them, otherwise distance at the average speed.
     */
    public function minutesBetween(BusRoute $route, Checkpoint $from, Checkpoint $to): int
    {
        $a = $from->pivot->minutes_from_origin;
        $b = $to->pivot->minutes_from_origin;

        if ($a !== null && $b !== null) {
            return abs((int) $b - (int) $a);
        }

        return $this->travelMinutes($route->distanceBetween($from, $to));
    }

    /**
     * Position of every active bus, based on its latest report. Worked out
     * once per request, however many parts of the page ask for it.
     *
     * @return Collection<int, BusPosition>
     */
    public function positions(): Collection
    {
        return $this->positions ??= Bus::active()
            ->with(['latestReport.checkpoint', 'latestReport.inspector', 'openProblem.reporter', 'latestLocation'])
            ->orderBy('number')
            ->get()
            ->map(fn (Bus $bus) => $this->position($bus));
    }

    /**
     * Buses on the given route that have not yet passed the passenger's stop,
     * soonest first, each with an ETA to that stop.
     *
     * $along places the passenger between two stops ("Use my location"):
     * 0.4 = 40% of the way from $stop to the next stop. The ETA then adds that
     * share of the drive, and a bus reported at $stop counts as passed once
     * it has had time to drive that far.
     *
     * @return Collection<int, BusPosition>
     */
    public function approaching(BusRoute $route, Checkpoint $stop, float $along = 0): Collection
    {
        $stop = $route->stop($stop->id);

        if (! $stop) {
            return collect();
        }

        $next = $route->checkpoints->firstWhere('pivot.sequence', $stop->pivot->sequence + 1);
        $along = $next ? max(0, min(0.95, $along)) : 0;
        $extra = $along > 0 ? (int) round($along * $this->minutesBetween($route, $stop, $next)) : 0;

        $stopKm = (float) $stop->pivot->km_from_origin + ($next ? $along * $route->distanceBetween($stop, $next) : 0);

        return $this->positions()
            ->filter(fn (BusPosition $p) => $p->route?->is($route)
                && $p->status !== BusPosition::ARRIVED
                && ($p->isGps()
                    // A GPS bus has passed the stop once it is 200 m beyond it.
                    ? $p->km <= $stopKm + 0.2
                    : $p->checkpoint->pivot->sequence <= $stop->pivot->sequence && ! $this->hasLeft($p, $stop, $extra)))
            ->map(function (BusPosition $p) use ($route, $stop, $extra, $stopKm) {
                if ($p->isGps()) {
                    return $this->gpsEta($p, $route, $stop, $extra, $stopKm);
                }

                $usual = $this->minutesBetween($route, $p->checkpoint, $stop) + $extra;
                $minutes = $usual;
                $late = 0;

                // A bus waiting at the terminal hasn't started moving, so the
                // clock only starts once it departs.
                if ($p->status !== BusPosition::AT_TERMINAL) {
                    $elapsed = (int) $p->report->reported_at->diffInMinutes(now());
                    $minutes = max(0, $usual - $elapsed);

                    // Overdue at its next checkpoint: it hasn't got there yet,
                    // so it still needs at least the usual time from there.
                    // The arrival moves later on its own while no report comes.
                    if ($p->status === BusPosition::DELAYED) {
                        $next = $route->nextReporting($p->checkpoint);
                        $minutes = max(1, $this->minutesBetween($route, $next, $stop) + $extra);
                        $late = max(0, $elapsed + $minutes - $usual);
                    }
                }

                $status = $p->status === BusPosition::IN_TRANSIT
                    && $minutes <= $this->settings->get('eta.incoming_within_minutes')
                        ? BusPosition::INCOMING
                        : $p->status;

                // A stopped bus has no arrival time; the next running bus takes its place.
                return $p->with($status, $p->isStopped() ? null : $minutes, $late);
            })
            ->sortBy(fn (BusPosition $p) => [$p->isStopped() ? 1 : 0, $p->etaMinutes ?? PHP_INT_MAX])
            ->values();
    }

    /**
     * Arrival time of a GPS bus: the km still to go at its recent speed.
     * Waiting at the terminal, it takes the usual time from there once it leaves.
     */
    private function gpsEta(BusPosition $p, BusRoute $route, Checkpoint $stop, int $extra, float $stopKm): BusPosition
    {
        $minutes = $p->status === BusPosition::AT_TERMINAL
            ? $this->minutesBetween($route, $route->origin(), $stop) + $extra
            : (int) ceil(max(0, $stopKm - $p->km) / $p->speedKph * 60);

        $status = in_array($p->status, [BusPosition::IN_TRANSIT, BusPosition::INCOMING], true)
            && $minutes <= $this->settings->get('eta.incoming_within_minutes')
                ? BusPosition::INCOMING
                : $p->status;

        return $p->with($status, $p->isStopped() ? null : $minutes)
            ->withKmLeft($p->status === BusPosition::AT_TERMINAL ? null : round(max(0, $stopKm - $p->km), 1));
    }

    /**
     * Whether a bus reported at the passenger's own stop has since moved on.
     * A bus waiting at its terminal has not left until it is reported elsewhere.
     */
    private function hasLeft(BusPosition $p, Checkpoint $stop, int $extra = 0): bool
    {
        return $p->checkpoint->is($stop)
            && $p->status !== BusPosition::AT_TERMINAL
            && $p->report->reported_at->lt(now()->subMinutes($this->settings->get('eta.dwell_minutes') + $extra));
    }

    /**
     * Where the bus probably is along its route, as a stop index with a
     * fraction (2.4 = 40% of the way from the 3rd stop to the 4th), for the
     * route line. It never passes the next stop without a report.
     */
    public function progress(BusPosition $position): ?float
    {
        if (! $position->route || ! $position->checkpoint) {
            return null;
        }

        $index = $position->checkpoint->pivot->sequence - 1;
        $stops = $position->route->checkpoints->values();

        // A GPS bus is placed by its km between the two stops around it.
        if ($position->isGps()) {
            $next = $stops[$index + 1] ?? null;
            if (! $next) {
                return (float) $index;
            }
            $a = (float) $stops[$index]->pivot->km_from_origin;
            $b = (float) $next->pivot->km_from_origin;

            return $index + ($b > $a ? min(0.999, max(0, ($position->km - $a) / ($b - $a))) : 0);
        }

        if (! $position->isMoving() || ! isset($stops[$index + 1])) {
            return (float) $index;
        }

        // Toward the next checkpoint that can report it, passing any waiting
        // sheds on the way; it stops just short of that checkpoint.
        $next = $position->route->nextReporting($stops[$index]) ?? $stops[$index + 1];
        $expected = max(1, $this->minutesBetween($position->route, $stops[$index], $next));
        $elapsed = $position->report->reported_at->diffInMinutes(now());
        $span = $next->pivot->sequence - 1 - $index;
        $done = min(0.9, max(0, $elapsed / $expected));

        if ($span <= 1) {
            return $index + $done;
        }

        // Turn "share of the time to the checkpoint" into a stop index by the
        // minutes each stop is from the start.
        $origin = $stops[0];
        $mins = fn (Checkpoint $c) => $this->minutesBetween($position->route, $origin, $c);
        $at = $mins($stops[$index]) + $done * ($mins($next) - $mins($stops[$index]));
        for ($k = $index; $k < $index + $span; $k++) {
            $a = $mins($stops[$k]);
            $b = $mins($stops[$k + 1]);
            if ($at <= $b || $k === $index + $span - 1) {
                return $k + ($b > $a ? min(0.999, max(0, ($at - $a) / ($b - $a))) : 0);
            }
        }

        return $index + $done;
    }

    private function position(Bus $bus): BusPosition
    {
        $report = $bus->latestReport;
        $problem = $bus->openProblem;

        if ($gps = $this->gpsPosition($bus, $report, $problem)) {
            return $gps;
        }

        if (! $report || $report->isStale()) {
            return new BusPosition($bus, $report, status: $problem ? BusPosition::STOPPED : BusPosition::NO_REPORT, problem: $problem);
        }

        $route = $this->routes()->get($report->bus_route_id);
        $checkpoint = $route?->stop($report->checkpoint_id);

        if (! $checkpoint) {
            return new BusPosition($bus, $report);
        }

        $status = match (true) {
            $problem !== null => BusPosition::STOPPED,
            $checkpoint->is($route->origin()) => BusPosition::AT_TERMINAL,
            $checkpoint->is($route->destination()) => BusPosition::ARRIVED,
            $this->isOverdue($route, $checkpoint, $report) => BusPosition::DELAYED,
            default => BusPosition::IN_TRANSIT,
        };

        return new BusPosition($bus, $report, $route, $checkpoint, $status, problem: $problem);
    }

    /**
     * Where a bus is from its GPS, or null when GPS can't be used: no device,
     * the trip ended, the fix is off the route, or the signal has been lost
     * for too long (then checkpoint reports take over). A fix older than
     * "live" but within that window is moved forward at the usual speed and
     * marked as signal lost, unless a newer checkpoint report places the bus.
     */
    private function gpsPosition(Bus $bus, ?CheckpointReport $report, $problem): ?BusPosition
    {
        $fix = $bus->latestLocation;
        if (! $fix || $fix->trip_ended || ! $fix->bus_route_id || $fix->km_along === null) {
            return null;
        }

        $age = $fix->recorded_at->diffInSeconds(now());
        $live = $age <= $this->settings->get('gps.live_seconds');
        if (! $live && ($age > 60 * $this->settings->get('gps.lost_after_minutes')
            || ($report && ! $report->isStale() && $report->reported_at->gt($fix->recorded_at)))) {
            return null;
        }

        $route = $this->routes()->get($fix->bus_route_id);
        if (! $route || $route->checkpoints->isEmpty()) {
            return null;
        }

        $average = (float) $this->settings->get('eta.average_speed_kph');
        $recent = (float) BusLocation::where('bus_id', $bus->id)
            ->where('recorded_at', '>=', $fix->recorded_at->copy()->subMinutes(5))
            ->where('speed_kph', '>', 3)
            ->avg('speed_kph');
        // Crawling in traffic or stopped for a moment: use the usual speed, so
        // the arrival time doesn't jump to hours away.
        $speed = $recent >= 10 ? $recent : $average;

        $km = $fix->km_along;
        if (! $live) {
            // Lost signal: assume it kept going at the usual speed, but never
            // past its next checkpoint without hearing from it.
            $km += $average * $age / 3600;
            $next = $route->checkpoints->first(fn ($c) => ! $c->is_shed && $c->pivot->km_from_origin > $fix->km_along);
            if ($next) {
                $km = min($km, (float) $next->pivot->km_from_origin - 0.3);
            }
        }

        $origin = $route->origin();
        $end = $route->destination();
        $passed = $route->checkpoints->last(fn ($c) => (float) $c->pivot->km_from_origin <= $km + 0.05) ?? $origin;

        $status = match (true) {
            $problem !== null => BusPosition::STOPPED,
            $km >= (float) $end->pivot->km_from_origin - 0.3 => BusPosition::ARRIVED,
            $km <= (float) $origin->pivot->km_from_origin + 0.3 && ($fix->speed_kph ?? 0) < 5 => BusPosition::AT_TERMINAL,
            default => BusPosition::IN_TRANSIT,
        };

        // A report-shaped record of the fix, so "last seen at" keeps working.
        $seen = new CheckpointReport(['bus_id' => $bus->id, 'bus_route_id' => $route->id, 'checkpoint_id' => $passed->id]);
        $seen->reported_at = $fix->recorded_at;
        $seen->setRelation('checkpoint', $passed)->setRelation('busRoute', $route)->setRelation('bus', $bus)->setRelation('inspector', null);

        return new BusPosition($bus, $seen, $route, $passed, $status, problem: $problem,
            fix: $fix, km: round($km, 2), speedKph: round($speed, 1), signalLost: ! $live);
    }

    /**
     * Whether a moving bus should have been reported at its next checkpoint
     * a while ago. The bus may be held up, or a report may have been missed;
     * either way its arrival estimates can no longer be trusted.
     */
    private function isOverdue(BusRoute $route, Checkpoint $checkpoint, CheckpointReport $report): bool
    {
        // The next place a Line Inspector can report it (waiting sheds have none).
        $next = $route->nextReporting($checkpoint);

        if (! $next) {
            return false;
        }

        $allowed = $this->minutesBetween($route, $checkpoint, $next) + $this->settings->get('eta.delayed_after_minutes');

        return $report->reported_at->diffInMinutes(now()) > $allowed;
    }

    /**
     * All routes with their stops, loaded once per request.
     *
     * @return Collection<int, BusRoute>
     */
    private function routes(): Collection
    {
        return $this->routes ??= BusRoute::with('checkpoints')->get()->keyBy('id');
    }
}
