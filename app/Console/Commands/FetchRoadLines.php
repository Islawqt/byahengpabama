<?php

namespace App\Console\Commands;

use App\Models\BusRoute;
use App\Services\RoadLine;
use Illuminate\Console\Command;

/**
 * Fetch the road line for every route (or one), for the passenger map.
 * Same as the admin's "Refresh road line" button; handy after a deploy.
 */
class FetchRoadLines extends Command
{
    protected $signature = 'routes:road-lines {route? : Route id; all routes when left out}';

    protected $description = 'Fetch the road each bus route follows, for the passenger map';

    public function handle(RoadLine $roadLine): int
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')
            ->when($this->argument('route'), fn ($q, $id) => $q->whereKey($id))->get();

        $failed = 0;
        foreach ($routes as $route) {
            try {
                $points = $roadLine->refresh($route);
                $this->info("{$route->name}: saved ({$points} points).");
            } catch (\RuntimeException $e) {
                $failed++;
                $this->error("{$route->name}: {$e->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
