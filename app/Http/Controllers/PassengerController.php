<?php

namespace App\Http\Controllers;

use App\Enums\BusClass;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\PassengerLookup;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Services\FareCalculator;
use App\Support\BusPreference;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PassengerController extends Controller
{
    public function __invoke(Request $request, BusTracker $tracker, FareCalculator $fares): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route')) ?? $routes->first();

        if (! $route) {
            return view('passenger', ['routes' => $routes, 'route' => null]);
        }

        // Where the passenger is waiting; defaults to the end of the line so
        // every bus on the route is listed until they pick a stop.
        // Until a stop is picked the form shows "Choose your stop" (so "Going to"
        // never starts empty) and the list shows every bus on the route.
        $picked = $route->stop($request->integer('from'));
        $from = $picked ?? $route->destination();

        // Where they are going, used only for the fare. Must be further along.
        // "Use my location" between two stops: how far along (0–0.95) from
        // $from to the next stop. Only the stop and this share are sent;
        // the phone keeps the exact location.
        $next = $picked ? $route->checkpoints->firstWhere('pivot.sequence', $from->pivot->sequence + 1) : null;
        $along = $next ? max(0, min(0.95, round((float) $request->input('at', 0), 2))) : 0;

        $to = $picked ? $route->stop($request->integer('to')) : null;
        if ($to && $to->pivot->sequence <= $from->pivot->sequence) {
            $to = null;
        }

        // All, Aircon or Ordinary: remembered on this phone.
        $type = BusPreference::fromRequest($request);

        $fare = null;
        if ($to) {
            $km = $route->distanceBetween($from, $to);
            $fare = ['km' => $km, 'classes' => collect(BusClass::cases())
                ->filter(fn (BusClass $class) => $fares->schedule($class) && (! $type || $type === $class))
                ->map(fn (BusClass $class) => [
                    'class' => $class,
                    'regular' => $fares->regular($km, $class),
                    'discounted' => $fares->discounted($km, $class),
                ])->values()];
        }

        $this->recordLookup($request, $route, $from, $to);

        $ofType = fn (BusPosition $p) => ! $type || $p->bus->class === $type;
        $buses = $tracker->approaching($route, $from, $along)->filter($ofType)->values();
        $onRoute = $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route) && $ofType($p)
            && ($p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL))->values();

        return view('passenger', [
            'routes' => $routes,
            'route' => $route,
            'from' => $from,
            'picked' => (bool) $picked,
            'along' => $along,
            'next' => $along > 0 ? $next : null,
            // Stop pins for "Use my location" (worked out on the phone).
            'pins' => $routes->mapWithKeys(fn (BusRoute $r) => [$r->id => $r->checkpoints
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'lat' => $c->latitude, 'lng' => $c->longitude])
                ->values()->all()])->all(),
            'to' => $to,
            'fare' => $fare,
            'type' => BusPreference::value($type),
            'buses' => $buses,
            'onRoute' => $onRoute,
            'map' => $this->mapData($route, $picked ? $from : null, $onRoute, $tracker),
            // Changes only when the data does, so the page can skip redrawing.
            'version' => md5(json_encode([
                $buses->map(fn ($p) => [$p->bus->id, $p->status, $p->etaMinutes, $p->report->id])->all(),
                $along,
                $onRoute->map(fn ($p) => [$p->bus->id, round($tracker->progress($p) ?? 0, 1)])->all(),
                $fare ? $fare['km'] : null,
                BusPreference::value($type),
            ])),
        ]);
    }

    /**
     * What the route map needs: the stops with a map pin, and each bus with
     * the checkpoint it was last reported at and where the route line puts it
     * (`at`: stop index with a fraction, the same estimate as the line view).
     * The road line itself is a separate, cached file.
     */
    private function mapData(BusRoute $route, ?Checkpoint $here, $onRoute, BusTracker $tracker): array
    {
        return [
            'route' => $route->id,
            'road' => route('passenger.road', ['route' => $route->id, 'v' => $route->road_line_updated_at?->timestamp ?? 0]),
            'stops' => $route->checkpoints->filter(fn ($c) => $c->latitude !== null && $c->longitude !== null)
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'lat' => (float) $c->latitude, 'lng' => (float) $c->longitude, 'km' => (float) $c->pivot->km_from_origin])
                ->values()->all(),
            'here' => $here?->id,
            // Map pictures: CARTO's clean style when a key is set, else OpenStreetMap.
            'tiles' => ['key' => config('services.carto.key')],
            'buses' => $onRoute->filter(fn (BusPosition $p) => $p->checkpoint && $tracker->progress($p) !== null)->map(fn (BusPosition $p) => [
                'stop' => $p->checkpoint->id,
                'at' => round($tracker->progress($p), 3),
                'number' => (string) $p->bus->number,
                'label' => $p->bus->label(),
                'class' => __($p->bus->class->label()),
                'ago' => $p->report->reported_at->diffForHumans(),
            ])->values()->all(),
        ];
    }

    /**
     * Count this as one lookup for the analytics page, anonymously. Only a
     * trip the passenger chose counts: not the page's default stop, not the
     * 30-second refresh, and not a page the browser fetched ahead of a tap.
     */
    private function recordLookup(Request $request, BusRoute $route, Checkpoint $from, ?Checkpoint $to): void
    {
        if (! $route->stop($request->integer('from'))
            || $request->header('X-Requested-With') === 'refresh'
            || str_contains((string) $request->header('Sec-Purpose'), 'prefetch')) {
            return;
        }

        // One count per trip per visitor every 30 minutes, so refreshing or a
        // script cannot inflate the busiest-stop numbers.
        $key = 'lookup.'.$route->id.'.'.$from->id.'.'.($to?->id ?? 0);
        if ($request->session()->get($key, 0) > now()->subMinutes(30)->timestamp) {
            return;
        }
        $request->session()->put($key, now()->timestamp);

        PassengerLookup::create([
            'bus_route_id' => $route->id,
            'stop_id' => $from->id,
            'destination_id' => $to?->id,
        ]);
    }
}
