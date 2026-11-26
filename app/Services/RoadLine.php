<?php

namespace App\Services;

use App\Models\BusRoute;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The road a route follows, for the passenger map. Asks OpenStreetMap's free
 * routing service (OSRM) for the driving route through the stops in order,
 * thins the line to what a phone needs, and saves it on the route. Runs only
 * when the admin asks for it, never on a passenger's page load.
 */
class RoadLine
{
    public const URL = 'https://router.project-osrm.org/route/v1/driving/';

    /** Points closer than this to the simplified line are dropped (degrees, about 15 m). */
    private const TOLERANCE = 0.00014;

    /**
     * Fetch and save the road line for a route.
     *
     * @throws RuntimeException with a message the admin can read
     */
    public function refresh(BusRoute $route): int
    {
        $stops = $route->checkpoints;

        if ($stops->count() < 2) {
            throw new RuntimeException('The route needs at least two stops.');
        }

        $missing = $stops->filter(fn ($c) => $c->latitude === null || $c->longitude === null)->pluck('name');
        if ($missing->isNotEmpty()) {
            throw new RuntimeException('Set the map pin first for: '.$missing->join(', ').'.');
        }

        $coords = $stops->map(fn ($c) => ((float) $c->longitude).','.((float) $c->latitude))->join(';');

        try {
            $response = Http::timeout(20)->acceptJson()
                ->withUserAgent('ByahengPabama/1.0 (Pabama Corporation bus tracker)')
                ->get(self::URL.$coords, ['overview' => 'full', 'geometries' => 'geojson']);
        } catch (\Throwable $e) {
            throw new RuntimeException('Could not reach the map routing service. Try again later.');
        }

        $points = $response->json('routes.0.geometry.coordinates');
        if (! $response->ok() || $response->json('code') !== 'Ok' || ! is_array($points) || count($points) < 2) {
            throw new RuntimeException('The map routing service could not find a road through these stops. Check the map pins.');
        }

        // GeoJSON is [lng, lat]; Leaflet wants [lat, lng]. Five decimals is about 1 m.
        $line = array_map(fn ($p) => [round((float) $p[1], 5), round((float) $p[0], 5)], $points);
        $line = self::simplify($line, self::TOLERANCE);

        $route->forceFill(['road_line' => $line, 'road_line_updated_at' => now()])->save();

        return count($line);
    }

    /**
     * Douglas–Peucker: keep the points that shape the road, drop the rest.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<array{0: float, 1: float}>
     */
    public static function simplify(array $points, float $tolerance): array
    {
        $n = count($points);
        if ($n < 3) {
            return $points;
        }

        $keep = array_fill(0, $n, false);
        $keep[0] = $keep[$n - 1] = true;
        $stack = [[0, $n - 1]];

        while ($stack) {
            [$first, $last] = array_pop($stack);
            $max = 0.0;
            $index = null;
            for ($i = $first + 1; $i < $last; $i++) {
                $d = self::distance($points[$i], $points[$first], $points[$last]);
                if ($d > $max) {
                    $max = $d;
                    $index = $i;
                }
            }
            if ($index !== null && $max > $tolerance) {
                $keep[$index] = true;
                $stack[] = [$first, $index];
                $stack[] = [$index, $last];
            }
        }

        return array_values(array_filter($points, fn ($i) => $keep[$i], ARRAY_FILTER_USE_KEY));
    }

    /** Distance from point p to the segment a–b, in degrees. */
    private static function distance(array $p, array $a, array $b): float
    {
        [$x, $y] = $p;
        [$x1, $y1] = $a;
        [$x2, $y2] = $b;
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        if ($dx == 0.0 && $dy == 0.0) {
            return hypot($x - $x1, $y - $y1);
        }
        $t = max(0, min(1, (($x - $x1) * $dx + ($y - $y1) * $dy) / ($dx * $dx + $dy * $dy)));

        return hypot($x - ($x1 + $t * $dx), $y - ($y1 + $t * $dy));
    }
}
