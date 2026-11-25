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
        $buses = $tracker->approaching($route, $from)->filter($ofType)->values();
        $onRoute = $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route) && $ofType($p)
            && ($p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL))->values();

        return view('passenger', [
            'routes' => $routes,
            'route' => $route,
            'from' => $from,
            'picked' => (bool) $picked,
            'to' => $to,
            'fare' => $fare,
            'type' => BusPreference::value($type),
            'buses' => $buses,
            'onRoute' => $onRoute,
            // Changes only when the data does, so the page can skip redrawing.
            'version' => md5(json_encode([
                $buses->map(fn ($p) => [$p->bus->id, $p->status, $p->etaMinutes, $p->report->id])->all(),
                $onRoute->map(fn ($p) => [$p->bus->id, round($tracker->progress($p) ?? 0, 1)])->all(),
                $fare ? $fare['km'] : null,
                BusPreference::value($type),
            ])),
        ]);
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

        PassengerLookup::create([
            'bus_route_id' => $route->id,
            'stop_id' => $from->id,
            'destination_id' => $to?->id,
        ]);
    }
}
