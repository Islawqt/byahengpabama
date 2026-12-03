<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusLocation;
use App\Models\BusRoute;
use App\Models\GpsDevice;
use App\Support\RouteGeometry;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Where GPS devices send a bus's location during a trip. Each device signs
 * in with its own key (Authorization: Bearer bpd_…), made on Admin → Devices.
 * Points can arrive late in a batch (after a stretch with no signal).
 */
class GpsController extends Controller
{
    /** Points farther than this from the route's road are kept but not used. */
    private const MAX_OFF_ROUTE_KM = 2.0;

    public function me(Request $request): JsonResponse
    {
        $device = $this->device($request);

        return response()->json([
            'device' => $device->name,
            'bus' => $device->bus?->label(),
            'routes' => BusRoute::with('checkpoints')->orderBy('id')->get()
                ->map(fn (BusRoute $r) => ['id' => $r->id, 'name' => $r->origin()?->name.' → '.$r->destination()?->name])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $device = $this->device($request);
        abort_unless($device->bus_id, 409, 'This device is not linked to a bus yet. Ask the admin to link it on Admin → Devices.');

        $data = $request->validate([
            'route' => ['required', 'integer', 'exists:bus_routes,id'],
            'points' => ['required', 'array', 'min:1', 'max:200'],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'points.*.speed' => ['nullable', 'numeric', 'between:0,200'],
            'points.*.at' => ['required', 'integer'],
            'points.*.end' => ['sometimes', 'boolean'],
        ]);

        $route = BusRoute::with('checkpoints')->findOrFail($data['route']);
        $now = now();
        $kept = 0;
        $off = 0;

        foreach ($data['points'] as $p) {
            // Device clocks drift; never in the future, never more than a day old.
            $at = Carbon::createFromTimestampMs($p['at'])->min($now);
            if ($at->lt($now->copy()->subDay())) {
                continue;
            }
            $place = RouteGeometry::locate($route, (float) $p['lat'], (float) $p['lng']);
            $onRoute = $place && $place['off'] <= self::MAX_OFF_ROUTE_KM;
            $off += $onRoute ? 0 : 1;

            BusLocation::create([
                'bus_id' => $device->bus_id,
                'gps_device_id' => $device->id,
                'bus_route_id' => $route->id,
                'latitude' => $p['lat'],
                'longitude' => $p['lng'],
                // Phones report m/s; the tracker page converts to km/h before sending.
                'speed_kph' => isset($p['speed']) ? round((float) $p['speed'], 1) : null,
                'km_along' => $onRoute ? $place['km'] : null,
                'trip_ended' => (bool) ($p['end'] ?? false),
                'recorded_at' => $at,
            ]);
            $kept++;
        }

        $device->forceFill(['last_seen_at' => $now])->save();

        // Now and then, delete trip locations older than the admin's setting.
        if (random_int(1, 200) === 1) {
            BusLocation::where('recorded_at', '<', $now->copy()->subDays((int) app(Settings::class)->get('gps.keep_days')))->delete();
        }

        return response()->json(['saved' => $kept, 'off_route' => $off]);
    }

    private function device(Request $request): GpsDevice
    {
        $device = GpsDevice::findByKey($request->bearerToken());
        abort_unless($device, 401, 'Unknown device key.');

        return $device->load('bus');
    }
}
