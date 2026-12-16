<?php

namespace App\Console\Commands;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\BusRoute;
use App\Models\CheckpointReport;
use App\Models\GpsDevice;
use App\Models\SampleRecord;
use App\Models\User;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\RouteGeometry;
use App\Support\Sample\BusSimulator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Keeps the online demo alive by itself: run it every minute from cron.
 *
 *   * * * * * cd ~/byahengpabama-demo && php artisan demo:tick >/dev/null 2>&1
 *
 * Between 6 AM and 9 PM (Manila time):
 * - three buses drive with fake live GPS (a new point each run), turning
 *   around at the terminal after a short stop;
 * - the other sample buses move by checkpoint reports, as if inspectors
 *   marked them, about every 18 to 30 minutes each;
 * - in the morning, idle buses leave the terminals one every 15 minutes.
 * At night nothing moves, like the real buses. Demo mode only.
 */
class DemoTick extends Command
{
    protected $signature = 'demo:tick
        {--gps=8803,8806,8810 : Bus numbers that drive with live GPS}
        {--from=6 : First hour buses move}
        {--to=21 : Hour buses stop}';

    protected $description = 'Move the demo buses by themselves (run every minute from cron; demo mode only)';

    private const DWELL_MINUTES = 4;   // stop at the terminal before turning around

    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('demo:tick only runs on the demo site. Nothing was changed.');

            return self::FAILURE;
        }

        $hour = (int) now()->format('G');
        if ($hour < (int) $this->option('from') || $hour >= (int) $this->option('to')) {
            $this->line('Night: buses rest until '.$this->option('from').' AM.');

            return self::SUCCESS;
        }

        $routes = BusRoute::with('checkpoints')->get()->filter(fn (BusRoute $r) => $r->checkpoints->isNotEmpty())->values();
        if ($routes->count() < 1) {
            return self::SUCCESS;
        }

        $sample = SampleRecord::idsFor(Bus::class);
        $gpsNumbers = array_filter(array_map('trim', explode(',', (string) $this->option('gps'))));
        $gpsBuses = Bus::active()->whereIn('id', $sample)->whereIn('number', $gpsNumbers)->orderBy('number')->get();

        foreach ($gpsBuses->values() as $i => $bus) {
            $this->drive($bus, $routes, $i);
        }

        $this->startDay($sample, $gpsBuses->pluck('id')->all(), $routes);

        // Checkpoint buses: each moves once it has waited 18–30 minutes
        // (about the time between checkpoints on the real road).
        for ($n = 0; $n < 3; $n++) {
            $report = app(BusSimulator::class)->step($gpsBuses->pluck('id')->all(), mt_rand(18, 30));
            if (! $report) {
                break;
            }
            $this->line(sprintf('Bus %s marked at %s', $report->bus->number, Str::ascii($report->checkpoint->name)));
        }

        // Now and then a new complaint or lost item (the admin bell rings), and old ones get handled.
        if ($ticket = \App\Support\Sample\DemoInbox::tick()) {
            $this->line('New sample '.$ticket);
        }

        // Keep two days of fake GPS points.
        BusLocation::whereIn('bus_id', $gpsBuses->pluck('id'))->where('recorded_at', '<', now()->subDays(2))->delete();

        return self::SUCCESS;
    }

    /** One new GPS point for a bus, as far along as it would have gone. */
    private function drive(Bus $bus, $routes, int $index): void
    {
        $device = GpsDevice::where('bus_id', $bus->id)->first();
        if (! $device) {
            $device = new GpsDevice(['name' => 'Demo tracker, Bus '.$bus->number, 'bus_id' => $bus->id]);
            $device->issueKey(); // never shown: the demo sends points from here
            $device->save();
        }

        $last = $bus->locations()->latest('recorded_at')->latest('id')->first();
        $speed = mt_rand(38, 55);

        if ($last && $last->trip_ended && $last->recorded_at->gt(now()->subMinutes(self::DWELL_MINUTES))) {
            return; // resting at the terminal
        }

        $fresh = $last && ! $last->trip_ended && $last->km_along !== null && $last->bus_route_id
            && $last->recorded_at->gt(now()->subMinutes(30));

        if ($fresh) {
            $route = $routes->firstWhere('id', $last->bus_route_id) ?? $routes->first();
            $km = $last->km_along + $speed * $last->recorded_at->diffInSeconds(now()) / 3600;
        } else {
            // A new trip: the other direction from the last one. The first trip
            // of the day starts the three buses at different places on the road.
            $route = $last?->bus_route_id
                ? ($routes->first(fn (BusRoute $r) => $r->id !== $last->bus_route_id) ?? $routes->first())
                : $routes[$index % $routes->count()];
            $start = (float) $route->origin()->pivot->km_from_origin;
            $length = (float) $route->destination()->pivot->km_from_origin - $start;
            $km = $start + ($last && $last->trip_ended ? 0.3 : $length * [0.15, 0.45, 0.7][$index % 3]);
        }

        $end = (float) $route->destination()->pivot->km_from_origin;
        $km = min($end, $km);
        $done = $km >= $end - 0.3;
        [$lat, $lng] = RouteGeometry::pointAt($route, $km);

        BusLocation::create([
            'bus_id' => $bus->id, 'gps_device_id' => $device->id, 'bus_route_id' => $route->id,
            'latitude' => round($lat, 6), 'longitude' => round($lng, 6),
            'speed_kph' => $done ? 0 : $speed, 'km_along' => round($km, 2),
            'trip_ended' => $done, 'recorded_at' => now(),
        ]);
        $device->forceFill(['last_seen_at' => now()])->save();

        if ($done) {
            // The terminal inspector marks it in, so it shows as arrived while it rests.
            SampleRecord::remember(CheckpointReport::create([
                'bus_id' => $bus->id, 'bus_route_id' => $route->id,
                'checkpoint_id' => $route->destination()->id, 'reported_at' => now(),
            ]));
        }

        $this->line(sprintf('Bus %s GPS at km %.1f of %.1f%s', $bus->number, $km, $end, $done ? ' (arrived)' : ''));
    }

    /**
     * Morning: checkpoint buses with no recent report leave a terminal one at
     * a time, one every 15 minutes from each end, like a timetable.
     */
    private function startDay(array $sample, array $skip, $routes): void
    {
        $idle = app(BusTracker::class)->positions()
            ->filter(fn (BusPosition $p) => in_array($p->bus->id, $sample, true) && ! in_array($p->bus->id, $skip, true))
            ->filter(fn (BusPosition $p) => $p->route === null && ! $p->problem)
            ->sortBy(fn (BusPosition $p) => $p->bus->number)
            ->values();

        $inspectors = User::whereIn('id', SampleRecord::idsFor(User::class))->get();
        foreach ($routes as $route) {
            if ($idle->isEmpty()) {
                return;
            }
            $recent = CheckpointReport::where('bus_route_id', $route->id)
                ->where('checkpoint_id', $route->origin()->id)
                ->where('reported_at', '>', now()->subMinutes(15))
                ->exists();
            if ($recent) {
                continue;
            }
            $p = $idle->shift();
            $report = CheckpointReport::create([
                'bus_id' => $p->bus->id,
                'bus_route_id' => $route->id,
                'checkpoint_id' => $route->origin()->id,
                'user_id' => $inspectors->isNotEmpty() ? $inspectors->random()->id : null,
                'reported_at' => now(),
            ]);
            SampleRecord::remember($report);
            $this->line(sprintf('Bus %s starts at %s', $p->bus->number, Str::ascii($route->origin()->name)));
        }
    }
}
