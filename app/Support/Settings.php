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
     * @var array<string, array{default: int|bool|string, label: string, hint: string, min?: int, max?: int, unit?: string}>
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
        'gps.live_seconds' => [
            'default' => 120, 'min' => 30, 'max' => 900, 'unit' => 'seconds',
            'label' => 'GPS counts as live for',
            'hint' => 'A bus whose last GPS fix is newer than this shows as Live.',
        ],
        'gps.lost_after_minutes' => [
            'default' => 15, 'min' => 5, 'max' => 120, 'unit' => 'minutes',
            'label' => 'Stop using a lost GPS signal after',
            'hint' => 'Until then the bus shows "Last seen" and an estimate; after this, checkpoint reports take over.',
        ],
        'gps.keep_days' => [
            'default' => 90, 'min' => 7, 'max' => 365, 'unit' => 'days',
            'label' => 'Keep trip locations for',
            'hint' => 'Older GPS points are deleted every night.',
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

        // Where bus positions come from. Changes the Home page's wording only.
        'tracking.gps' => [
            'default' => false,
            'label' => 'Buses send their location by GPS',
            'hint' => 'Tick once Pabama\'s buses share GPS. Home then says the bus sends its location instead of an inspector marking it.',
        ],

        // Ally, the chat helper.
        'helper.ai' => [
            'default' => false,
            'label' => 'Let AI sort questions the chat helper does not understand',
            'hint' => 'Only the typed question is sent to Groq, which picks a topic and stops. Answers still come from this system. Needs GROQ_API_KEY in the .env file.',
        ],

        // Data privacy notice
        'privacy.officer' => [
            'default' => 'Julius Edgar V. Siapoc', 'max' => 120,
            'label' => 'Data Protection Officer',
            'hint' => 'Named on the Data Privacy page.',
        ],
        'privacy.contact' => [
            'default' => '', 'max' => 120,
            'label' => 'Data Protection Officer contact (email or phone)',
            'hint' => 'Shown on the Data Privacy page. Leave empty to show only the name.',
        ],

        // The scrolling "test version" strip, shown on the demo site only.
        'notice.show' => [
            'default' => true,
            'label' => 'Show the test version notice at the top of every page',
            'hint' => 'Demo site only. Tells testers the system is not final and may change.',
        ],
        'notice.text' => [
            'default' => '', 'max' => 240,
            'label' => 'Notice message',
            'hint' => 'Leave empty to use the standard message in English, Tagalog, or Cebuano.',
        ],

        // Who complaints, lost items and bus problems are forwarded to (Forward button).
        'forward.hr_email' => [
            'default' => '', 'max' => 120,
            'label' => 'HR email',
            'hint' => 'Complaints and lost items are forwarded here.',
        ],
        'forward.hr_phone' => [
            'default' => '', 'max' => 40,
            'label' => 'HR mobile number',
            'hint' => 'For Text and Call on the Forward button.',
        ],
        'forward.mechanic_email' => [
            'default' => '', 'max' => 120,
            'label' => 'Mechanic email',
            'hint' => 'Bus problems are forwarded here.',
        ],
        'forward.mechanic_phone' => [
            'default' => '', 'max' => 40,
            'label' => 'Mechanic mobile number',
            'hint' => 'For Text and Call on the Forward button.',
        ],

        // Pabama Corporation's details, shown in the footer and the lost-and-found box.
        // The defaults are placeholders until Pabama gives the real ones.
        'company.hotline' => [
            'default' => '0900-000-0000 (to be provided)', 'max' => 60,
            'label' => 'Hotline',
            'hint' => 'Passengers call this for lost items and questions.',
        ],
        'company.email' => [
            'default' => 'info@pabama.example (to be provided)', 'max' => 120,
            'label' => 'Email',
            'hint' => 'Shown in the footer.',
        ],
        'company.address' => [
            'default' => 'Office address (to be provided)', 'max' => 200,
            'label' => 'Office address',
            'hint' => 'Shown in the footer.',
        ],
        'company.padala_phone' => [
            'default' => '0956 064 1002', 'max' => 60,
            'label' => 'Padala (parcel) number',
            'hint' => 'Shown on the Send a parcel page. From Pabama Tours\' Facebook post on Pabama Express Padala.',
        ],
        'company.hours' => [
            'default' => 'Daily, 4:00 AM to 9:00 PM (to be confirmed)', 'max' => 120,
            'label' => 'Operating hours',
            'hint' => 'Hours the buses run or the office answers calls.',
        ],
    ];

    /** Groups for the settings page. */
    public const GROUPS = [
        'Arrival estimates and reports' => ['tracking.', 'eta.', 'reports.', 'routes.', 'gps.'],
        'Chat helper (Ally)' => ['helper.'],
        'Pabama Corporation details' => ['company.'],
        'Forwarding (HR and mechanic)' => ['forward.'],
        'Data privacy' => ['privacy.'],
        'Test version notice (demo only)' => ['notice.'],
    ];

    /** @var array<string, string>|null */
    private ?array $stored = null;

    public function get(string $key): int|bool|string
    {
        $definition = self::DEFINITIONS[$key] ?? throw new \InvalidArgumentException("Unknown setting {$key}.");
        $value = $this->stored()[$key] ?? null;

        if ($value === null || (is_string($definition['default']) && trim($value) === '')) {
            return $definition['default'];
        }

        return match (true) {
            is_bool($definition['default']) => $value === '1',
            is_string($definition['default']) => $value,
            default => (int) $value,
        };
    }

    /**
     * A contact detail that is safe to show the public: null while it is still
     * a placeholder ("(to be provided)", an .example address), so pages hide
     * it instead of showing a fake number.
     */
    public function real(string $key): ?string
    {
        $value = trim((string) $this->get($key));

        return $value === '' || preg_match('/\(to be (provided|confirmed)\)|\.example\b|0900-000-0000/i', $value) ? null : $value;
    }

    public function set(string $key, int|bool|string $value, ?int $userId = null): void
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
