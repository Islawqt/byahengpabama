<?php

namespace App\Services;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\BusProblem;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use Illuminate\Support\Carbon;

/**
 * Where a bus is: from its live GPS fix when it has a fresh one, otherwise
 * from its latest checkpoint report. A GPS position still names the last stop
 * it passed ($checkpoint) and carries a report-shaped record of that fix, so
 * every page that shows "last seen at" works the same either way.
 */
class BusPosition
{
    public const NO_REPORT = 'none';

    public const AT_TERMINAL = 'terminal';

    public const IN_TRANSIT = 'transit';

    public const INCOMING = 'incoming';

    /** Moving, but overdue at its next checkpoint with no new report. */
    public const DELAYED = 'delayed';

    public const ARRIVED = 'arrived';

    /** Stopped on the road with a problem (breakdown, flat tire, ...). */
    public const STOPPED = 'stopped';

    /** Statuses of a bus that is on the road between its terminals. */
    public const MOVING = [self::IN_TRANSIT, self::INCOMING, self::DELAYED];

    /** On the road, moving or not (for counts and the route line). */
    public const ON_ROAD = [self::IN_TRANSIT, self::INCOMING, self::DELAYED, self::STOPPED];

    public function __construct(
        public readonly Bus $bus,
        public readonly ?CheckpointReport $report = null,
        public readonly ?BusRoute $route = null,
        public readonly ?Checkpoint $checkpoint = null,
        public readonly string $status = self::NO_REPORT,
        public readonly ?int $etaMinutes = null,
        public readonly ?BusProblem $problem = null,
        /** How much later than usual the bus now looks (a delayed bus). */
        public readonly int $lateMinutes = 0,
        /** The GPS fix this position comes from, or null for a checkpoint report. */
        public readonly ?BusLocation $fix = null,
        /** km from the route's start (GPS only). */
        public readonly ?float $km = null,
        /** Recent speed used for the arrival time (GPS only). */
        public readonly ?float $speedKph = null,
        /** GPS stopped arriving a while ago; the spot and time are estimates. */
        public readonly bool $signalLost = false,
        /** km still to go to the passenger's stop (GPS only). */
        public readonly ?float $kmLeft = null,
    ) {}

    /** The same position with a new status, arrival time and lateness. */
    public function with(string $status, ?int $etaMinutes, int $lateMinutes = 0): self
    {
        return new self($this->bus, $this->report, $this->route, $this->checkpoint, $status, $etaMinutes, $this->problem, $lateMinutes, $this->fix, $this->km, $this->speedKph, $this->signalLost, $this->kmLeft);
    }

    /** The same position with the km still to go to the passenger's stop. */
    public function withKmLeft(?float $kmLeft): self
    {
        return new self($this->bus, $this->report, $this->route, $this->checkpoint, $this->status, $this->etaMinutes, $this->problem, $this->lateMinutes, $this->fix, $this->km, $this->speedKph, $this->signalLost, $kmLeft);
    }

    public function isGps(): bool
    {
        return $this->fix !== null;
    }

    /** A fresh GPS fix: the bus is shown as Live. */
    public function isLive(): bool
    {
        return $this->fix !== null && ! $this->signalLost;
    }

    /** Clock time the bus should reach the passenger's stop, or null if unknown. */
    public function arrivesAt(): ?Carbon
    {
        return $this->etaMinutes === null ? null : now()->addMinutes($this->etaMinutes);
    }

    public function isOnRoad(): bool
    {
        return in_array($this->status, self::ON_ROAD, true);
    }

    public function isStopped(): bool
    {
        return $this->status === self::STOPPED;
    }

    public function isMoving(): bool
    {
        return in_array($this->status, self::MOVING, true);
    }

    public function statusLabel(): string
    {
        return self::labelFor($this->status);
    }

    public static function labelFor(string $status): string
    {
        return match ($status) {
            self::AT_TERMINAL => 'At Terminal',
            self::IN_TRANSIT => 'In Transit',
            self::INCOMING => 'Incoming',
            self::DELAYED => 'Delayed',
            self::ARRIVED => 'Arrived',
            self::STOPPED => 'Stopped',
            default => 'No recent report',
        };
    }

    /**
     * The badge tone for a status (see resources/css/components.css).
     */
    public static function toneFor(string $status): string
    {
        return match ($status) {
            self::IN_TRANSIT => 'ok',
            self::INCOMING => 'warn',
            self::DELAYED, self::STOPPED => 'danger',
            self::AT_TERMINAL => 'info',
            default => 'neutral',
        };
    }
}
