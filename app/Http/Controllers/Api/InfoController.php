<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Services\BusTracker;
use App\Services\FareMatrix;
use App\Services\BusPosition;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;

/**
 * What the app needs once at start: the minimum app version, contacts, and
 * the routes with their stops (these change rarely, so the app keeps a copy).
 */
class InfoController extends Controller
{
    public function app(Settings $settings, BusTracker $tracker, FareMatrix $matrix): JsonResponse
    {
        // The notes beside the bus on Home, worked out as on the website's Home.
        $positions = $tracker->positions();
        $latest = $positions->filter(fn (BusPosition $p) => $p->report && $p->checkpoint)
            ->sortByDesc(fn (BusPosition $p) => $p->report->reported_at)->first();

        return response()->json([
            'onTheRoad' => $positions->filter(fn (BusPosition $p) => $p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL)->count(),
            'latestReport' => $latest ? ['bus' => $latest->bus->label(), 'stop' => $latest->checkpoint->name] : null,
            'fareFrom' => $matrix->lowest(),
            // The map pictures' key (CARTO), the same one every web page
            // already carries; null = the app uses OpenStreetMap.
            'mapKey' => config('services.carto.key') ?: null,
            // Raise this in .env to tell older apps to update.
            'minVersion' => (int) config('services.android.min_version', 1),
            'demo' => (bool) config('app.demo'),
            'serverTime' => now()->toIso8601String(),
            'contacts' => [
                'hotline' => $settings->real('company.hotline'),
                'email' => $settings->real('company.email'),
                'hours' => $settings->real('company.hours'),
                'address' => $settings->real('company.address'),
            ],
        ]);
    }

    public function routes(): JsonResponse
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();

        return response()->json([
            'routes' => $routes->map(fn (BusRoute $r) => [
                'id' => $r->id,
                'name' => $r->origin()?->name.' → '.$r->destination()?->name,
                'from' => $r->origin()?->name,
                'to' => $r->destination()?->name,
                'stops' => $r->checkpoints->map(fn ($c) => [
                    'id' => $c->id,
                    'code' => $c->code,
                    'name' => $c->name,
                    'sequence' => (int) $c->pivot->sequence,
                    'km' => round((float) $c->pivot->km_from_origin, 1),
                    'lat' => $c->latitude,
                    'lng' => $c->longitude,
                ])->values(),
            ])->values(),
        ])->header('Cache-Control', 'public, max-age=300');
    }

    /** A route's saved road line, [lat, lng] pairs, for the map. Cached by the app. */
    public function road(BusRoute $route): JsonResponse
    {
        return response()->json([
            'points' => $route->road_line ?? [],
            'updatedAt' => $route->road_line_updated_at?->toIso8601String(),
        ])->header('Cache-Control', 'public, max-age=3600');
    }
}
