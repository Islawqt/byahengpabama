<?php

namespace App\Support;

use App\Models\BusRoute;

/**
 * Turns a GPS point into "km from the start of the route", so a live bus can
 * use the same stop distances (km_from_origin) as everything else.
 *
 * The point is placed on the route's road line (or, without one, on the
 * straight lines between its stops). Road distance is then matched to the
 * stops' own km, so a road that is a bit longer than the fare matrix's
 * distances still lines up stop for stop.
 */
final class RouteGeometry
{
    /** @var array<int, array{pts: array<int, array{0: float, 1: float}>, cum: array<int, float>, anchors: array<int, array{0: float, 1: float}>}> */
    private static array $cache = [];

    /**
     * @return array{km: float, off: float}|null km from the route's start, and how far (km) the point is from the road
     */
    public static function locate(BusRoute $route, float $lat, float $lng): ?array
    {
        $g = self::geometry($route);
        if (! $g) {
            return null;
        }

        [$d, $off] = self::project($g['pts'], $g['cum'], $lat, $lng);

        return ['km' => round(self::toKm($g['anchors'], $d, end($g['cum'])), 2), 'off' => round($off, 3)];
    }

    /**
     * The [lat, lng] on the road at the given km from the route's start
     * (the GPS simulator uses this to drive a bus along the road).
     *
     * @return array{0: float, 1: float}|null
     */
    public static function pointAt(BusRoute $route, float $km): ?array
    {
        $g = self::geometry($route);
        if (! $g) {
            return null;
        }

        // km → road distance, the reverse of toKm().
        $a = $g['anchors'];
        $d = $km;
        if (count($a) >= 2) {
            $d = $a[0][0] + ($km - $a[0][1]);
            for ($i = 1; $i < count($a); $i++) {
                if ($km <= $a[$i][1]) {
                    $d = $a[$i - 1][0] + ($a[$i][0] - $a[$i - 1][0]) * ($km - $a[$i - 1][1]) / max(0.001, $a[$i][1] - $a[$i - 1][1]);
                    break;
                }
                $d = $a[$i][0] + ($km - $a[$i][1]);
            }
        }
        $d = max(0, min(end($g['cum']), $d));

        $pts = $g['pts'];
        $cum = $g['cum'];
        for ($i = 1; $i < count($pts); $i++) {
            if ($d <= $cum[$i]) {
                $t = ($d - $cum[$i - 1]) / max(0.000001, $cum[$i] - $cum[$i - 1]);

                return [$pts[$i - 1][0] + ($pts[$i][0] - $pts[$i - 1][0]) * $t, $pts[$i - 1][1] + ($pts[$i][1] - $pts[$i - 1][1]) * $t];
            }
        }

        return end($pts);
    }

    public static function forget(): void
    {
        self::$cache = [];
    }

    private static function geometry(BusRoute $route): ?array
    {
        $key = $route->id.':'.($route->road_line_updated_at?->timestamp ?? 0);
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        $stops = $route->checkpoints->filter(fn ($c) => $c->latitude !== null && $c->longitude !== null)->values();
        $pts = collect($route->road_line ?? [])
            ->filter(fn ($p) => is_array($p) && count($p) >= 2)
            ->map(fn ($p) => [(float) $p[0], (float) $p[1]])
            ->values()->all();
        if (count($pts) < 2) {
            $pts = $stops->map(fn ($c) => [(float) $c->latitude, (float) $c->longitude])->all();
        }
        if (count($pts) < 2) {
            return null;
        }

        $cum = [0.0];
        for ($i = 1; $i < count($pts); $i++) {
            $cum[] = $cum[$i - 1] + self::km($pts[$i - 1], $pts[$i]);
        }

        // Each stop's place on the line, paired with its fare-matrix km.
        $anchors = [];
        foreach ($stops as $c) {
            [$d] = self::project($pts, $cum, (float) $c->latitude, (float) $c->longitude);
            $km = (float) $c->pivot->km_from_origin;
            if (! $anchors || ($d > end($anchors)[0] && $km > end($anchors)[1])) {
                $anchors[] = [$d, $km];
            }
        }

        return self::$cache[$key] = ['pts' => $pts, 'cum' => $cum, 'anchors' => $anchors];
    }

    /** Road distance along the line to the closest point, and the distance off the line. */
    private static function project(array $pts, array $cum, float $lat, float $lng): array
    {
        $best = [0.0, INF];
        $cos = cos(deg2rad($lat));
        for ($i = 1; $i < count($pts); $i++) {
            [$ay, $ax] = $pts[$i - 1];
            [$by, $bx] = $pts[$i];
            $dx = ($bx - $ax) * $cos;
            $dy = $by - $ay;
            $len2 = $dx * $dx + $dy * $dy;
            $t = $len2 > 0 ? max(0, min(1, ((($lng - $ax) * $cos) * $dx + ($lat - $ay) * $dy) / $len2)) : 0;
            $px = $ax + ($bx - $ax) * $t;
            $py = $ay + ($by - $ay) * $t;
            $off = self::km([$lat, $lng], [$py, $px]);
            if ($off < $best[1]) {
                $best = [$cum[$i - 1] + ($cum[$i] - $cum[$i - 1]) * $t, $off];
            }
        }

        return $best;
    }

    /** Road distance to fare-matrix km, piecewise between the stops. */
    private static function toKm(array $anchors, float $d, float $total): float
    {
        if (count($anchors) < 2) {
            return $d;
        }
        if ($d <= $anchors[0][0]) {
            return max(0, $anchors[0][1] - ($anchors[0][0] - $d));
        }
        for ($i = 1; $i < count($anchors); $i++) {
            [$d0, $k0] = $anchors[$i - 1];
            [$d1, $k1] = $anchors[$i];
            if ($d <= $d1) {
                return $k0 + ($k1 - $k0) * ($d - $d0) / max(0.001, $d1 - $d0);
            }
        }
        [$dl, $kl] = end($anchors);

        return $kl + ($d - $dl);
    }

    /** Distance in km between two [lat, lng] points (haversine). */
    public static function km(array $a, array $b): float
    {
        $r = 6371.0;
        $dLat = deg2rad($b[0] - $a[0]);
        $dLng = deg2rad($b[1] - $a[1]);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }
}
