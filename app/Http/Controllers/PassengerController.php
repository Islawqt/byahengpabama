<?php

namespace App\Http\Controllers;

use App\Models\BusRoute;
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
        if ($to && $fares->schedule()) {
            $km = $route->distanceBetween($from, $to);
            $fare = [
                'km' => $km,
                'regular' => $fares->regular($km),
                'discounted' => $fares->discounted($km),
            ];
        }

        return view('passenger', [
            'routes' => $routes,
            'route' => $route,
            'from' => $from,
            'to' => $to,
            'fare' => $fare,
            'buses' => $tracker->approaching($route, $from),
        ]);
    }
}
