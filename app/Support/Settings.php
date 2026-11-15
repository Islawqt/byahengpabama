<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Operational values admins can change under Admin → Settings. Each key has
 * a default here; a row in the settings table overrides it.
 */
class Settings
{
    /**
     * @var array<string, array{default: int|bool, label: string, hint: string, min?: int, max?: int, unit?: string}>
     */
    public const DEFINITIONS = [
        'eta.average_speed_kph' => [
            'default' => 40, 'min' => 10, 'max' => 100, 'unit' => 'km/h',
            'label' => 'Average bus speed',
            'hint' => 'Used for ETAs between stops that have no scheduled travel time.',
        ],
        'eta.incoming_within_minutes' => [
            'default' => 15, 'min' => 1, 'max' => 120, 'unit' => 'minutes',
            'label' => 'Show "Incoming" within',
            'hint' => 'A moving bus this close to the passenger\'s stop is marked Incoming.',
        ],
        'eta.delayed_after_minutes' => [
            'default' => 15, 'min' => 5, 'max' => 120, 'unit' => 'minutes',
            'label' => 'Mark a bus "Delayed" after',
            'hint' => 'A moving bus this late at its next checkpoint, with no new report, is marked Delayed.',
        ],
        'eta.stale_after_minutes' => [
            'default' => 240, 'min' => 30, 'max' => 1440, 'unit' => 'minutes',
            'label' => 'Treat a report as too old after',
            'hint' => 'Older reports are ignored for passengers and flagged for admins.',
        ],
        'eta.dwell_minutes' => [
            'default' => 5, 'min' => 1, 'max' => 60, 'unit' => 'minutes',
            'label' => 'A bus at your stop has left after',
            'hint' => 'After this long, a bus reported at the passenger\'s own stop is assumed gone.',
        ],
        'reports.duplicate_minutes' => [
            'default' => 2, 'min' => 1, 'max' => 30, 'unit' => 'minutes',
            'label' => 'Ignore repeat taps within',
            'hint' => 'A second report for the same bus and checkpoint this soon is not saved again.',
        ],
        'routes.distances_verified' => [
            'default' => false,
            'label' => 'Distances match the official fare matrix',
            'hint' => 'Tick once every stop\'s km has been checked against Pabama\'s posted matrix.',
        ],
    ];

    /** @var array<string, string>|null */
    private ?array $stored = null;

    public function get(string $key): int|bool
    {
        $definition = self::DEFINITIONS[$key] ?? throw new \InvalidArgumentException("Unknown setting {$key}.");
        $value = $this->stored()[$key] ?? null;

        if ($value === null) {
            return $definition['default'];
        }

        return is_bool($definition['default']) ? $value === '1' : (int) $value;
    }

    public function set(string $key, int|bool $value, ?int $userId = null): void
    {
        abort_unless(isset(self::DEFINITIONS[$key]), 500, "Unknown setting {$key}.");

        Setting::updateOrCreate(['key' => $key], [
            'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
            'updated_by' => $userId,
        ]);

        $this->stored = null;
    }

    /**
     * @return array<string, string>
     */
    private function stored(): array
    {
        // Before migrations run (fresh install) there is no table yet.
        return $this->stored ??= Schema::hasTable('settings')
            ? Setting::pluck('value', 'key')->all()
            : [];
    }
}
