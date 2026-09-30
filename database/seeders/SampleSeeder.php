<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\SampleRecord;
use App\Models\User;
use App\Services\BusTracker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sample buses, inspectors and checkpoint reports for rehearsing the
 * defense. Never runs automatically: use `php artisan sample:load`.
 * Every row it creates is recorded in sample_records so `sample:clear`
 * removes exactly these and nothing real. Timestamps are relative to now.
 */
class SampleSeeder extends Seeder
{
    /**
     * Sample inspectors, only used as report authors. They get random
     * passwords; nobody logs in as them.
     *
     * @var list<array{name: string, email: string}>
     */
    public const INSPECTORS = [
        ['name' => 'Sample Inspector A', 'email' => 'inspector.a@sample.byahengpabama.test'],
        ['name' => 'Sample Inspector B', 'email' => 'inspector.b@sample.byahengpabama.test'],
    ];

    /**
     * Which sample inspector is posted at each checkpoint.
     */
    private const POSTS = [
        'CDO' => 0, 'MFT' => 0, 'MLY' => 0,
        'VLC' => 1, 'MRG' => 1, 'DCR' => 1, 'KBW' => 1,
    ];

    /** @var Collection<int, User> */
    private Collection $users;

    public function __construct(private BusTracker $tracker) {}

    public function run(): void
    {
        $this->users = collect(self::INSPECTORS)->map(fn (array $account) => $this->remember(User::create([
            'name' => $account['name'],
            'email' => $account['email'],
            'role' => Role::Inspector,
            'password' => Str::password(32),
            'email_verified_at' => now(),
        ])));

        $south = BusRoute::with('checkpoints')->where('name', 'CDO Agora Terminal → Kibawe')->firstOrFail();
        $north = BusRoute::with('checkpoints')->where('name', 'Kibawe → CDO Agora Terminal')->firstOrFail();

        // In transit
        $this->trip($this->bus('07', 'KVD 4107'), $south, 'VLC', 2);
        $this->trip($this->bus('14', 'KVD 4114'), $south, 'MLY', 9);   // "Incoming" for someone waiting at Valencia
        $this->trip($this->bus('31', 'KVD 4131'), $north, 'MRG', 12);
        $this->trip($this->bus('45', 'KVD 4145'), $north, 'MFT', 3);

        // Waiting at a terminal
        $this->trip($this->bus('22', 'KVD 4122'), $south, 'CDO', 4);
        $this->trip($this->bus('18', 'KVD 4118'), $north, 'KBW', 6);

        // Finished its trip
        $this->trip($this->bus('52', 'KVD 4152'), $south, 'KBW', 15);

        // No report for hours: shows up in the admin alerts
        $this->trip($this->bus('63', 'KVD 4163'), $south, 'MRG', 5 * 60);
        $this->trip($this->bus('70', 'KVD 4170'), $north, 'VLC', 7 * 60);

        // New bus, never reported
        $this->bus('81', 'KVD 4181');

        // Out of service: hidden from inspectors and passengers
        $this->bus('90', 'KVD 4190', active: false);
    }

    private function bus(string $number, string $plate, bool $active = true): Bus
    {
        return $this->remember(Bus::create([
            'number' => 'S'.$number,
            'plate_number' => 'SAMPLE '.$number,
            'is_active' => $active,
        ]));
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  T  $model
     * @return T
     */
    private function remember($model)
    {
        SampleRecord::remember($model);

        return $model;
    }

    /**
     * Reports for a bus that left its terminal and was last seen at $code
     * $minutesAgo minutes ago, spaced by the time each leg takes to drive.
     */
    private function trip(Bus $bus, BusRoute $route, string $code, int $minutesAgo): void
    {
        $stops = $route->checkpoints->values();
        $last = $stops->search(fn (Checkpoint $stop) => $stop->code === $code);
        $time = now()->subMinutes($minutesAgo);

        for ($i = $last; $i >= 0; $i--) {
            $this->remember(CheckpointReport::create([
                'bus_id' => $bus->id,
                'bus_route_id' => $route->id,
                'checkpoint_id' => $stops[$i]->id,
                'user_id' => $this->users[self::POSTS[$stops[$i]->code] ?? 0]->id,
                'reported_at' => $time,
            ]));

            if ($i > 0) {
                $legKm = $route->distanceBetween($stops[$i - 1], $stops[$i]);
                $time = $time->copy()->subMinutes($this->tracker->travelMinutes($legKm) + 3);
            }
        }
    }
}
