<?php

namespace App\Http\Controllers;

use App\Enums\BusClass;
use App\Models\BusRoute;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Services\FareCalculator;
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
        $from = $route->stop($request->integer('from')) ?? $route->destination();

        // Where they are going, used only for the fare. Must be further along.
        $to = $route->stop($request->integer('to'));
        if ($to && $to->pivot->sequence <= $from->pivot->sequence) {
            $to = null;
        }

        $fare = null;
        if ($to) {
            $km = $route->distanceBetween($from, $to);
            $fare = ['km' => $km, 'classes' => collect(BusClass::cases())
                ->filter(fn (BusClass $class) => $fares->schedule($class))
                ->map(fn (BusClass $class) => [
                    'class' => $class,
                    'regular' => $fares->regular($km, $class),
                    'discounted' => $fares->discounted($km, $class),
                ])->values()];
        }

        $buses = $tracker->approaching($route, $from);
        $onRoute = $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route)
            && in_array($p->status, [BusPosition::IN_TRANSIT, BusPosition::AT_TERMINAL], true))->values();

        return view('passenger', [
            'routes' => $routes,
            'route' => $route,
            'from' => $from,
            'to' => $to,
            'fare' => $fare,
            'buses' => $buses,
            'onRoute' => $onRoute,
            // Changes only when the data does, so the page can skip redrawing.
            'version' => md5(json_encode([
                $buses->map(fn ($p) => [$p->bus->id, $p->status, $p->etaMinutes, $p->report->id])->all(),
                $onRoute->map(fn ($p) => [$p->bus->id, round($tracker->progress($p) ?? 0, 1)])->all(),
                $fare ? $fare['km'] : null,
            ])),
        ]);
    }
}
