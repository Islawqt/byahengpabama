<?php

namespace App\Console\Commands;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\BusRoute;
use App\Support\RouteGeometry;
use Illuminate\Console\Command;

/**
 * Drives one bus along a route with fake GPS points, for the demo and for
 * testing live GPS before Pabama's devices are connected. Each run adds one
 * point, as far along as the bus would have gone since its last point.
 *
 *   php artisan gps:simulate --bus=214 --route=2
 */
class GpsSimulate extends Command
{
    protected $signature = 'gps:simulate {--bus= : bus number} {--route= : route id} {--speed=45 : km/h} {--restart : start again at the route\'s first stop}';

    protected $description = 'Add one fake GPS point for a bus driving along a route (demo and testing)';

    public function handle(): int
    {
        $bus = Bus::where('number', $this->option('bus'))->first();
        $route = BusRoute::with('checkpoints')->find($this->option('route'));
        if (! $bus || ! $route || $route->checkpoints->isEmpty()) {
            $this->error('Give an existing --bus number and --route id.');

            return self::FAILURE;
        }

        $last = $bus->locations()->where('bus_route_id', $route->id)->latest('recorded_at')->first();
        $end = (float) $route->destination()->pivot->km_from_origin;
        $speed = (float) $this->option('speed');

        if ($this->option('restart') || ! $last || $last->trip_ended || $last->km_along === null) {
            $km = (float) $route->origin()->pivot->km_from_origin + 0.5;
        } else {
            $hours = min(0.5, $last->recorded_at->diffInSeconds(now()) / 3600);
            $km = min($end, $last->km_along + $speed * $hours);
        }

        [$lat, $lng] = RouteGeometry::pointAt($route, $km);
        $done = $km >= $end - 0.3;
        BusLocation::create([
            'bus_id' => $bus->id, 'bus_route_id' => $route->id,
            'latitude' => round($lat, 6), 'longitude' => round($lng, 6),
            'speed_kph' => $done ? 0 : $speed, 'km_along' => round($km, 2),
            'trip_ended' => $done, 'recorded_at' => now(),
        ]);

        $this->line(sprintf('Bus %s at km %.1f of %.1f%s', $bus->number, $km, $end, $done ? ' (trip ended)' : ''));

        return self::SUCCESS;
    }
}
