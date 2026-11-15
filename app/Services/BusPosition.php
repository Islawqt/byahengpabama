<?php

namespace App\Services;

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;

/**
 * Where a bus is according to its latest checkpoint report.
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

    /** Statuses of a bus that is on the road between its terminals. */
    public const MOVING = [self::IN_TRANSIT, self::INCOMING, self::DELAYED];

    public function __construct(
        public readonly Bus $bus,
        public readonly ?CheckpointReport $report = null,
        public readonly ?BusRoute $route = null,
        public readonly ?Checkpoint $checkpoint = null,
        public readonly string $status = self::NO_REPORT,
        public readonly ?int $etaMinutes = null,
    ) {}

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
            self::DELAYED => 'danger',
            self::AT_TERMINAL => 'info',
            default => 'neutral',
        };
    }
}
