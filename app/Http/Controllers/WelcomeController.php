<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BusRoute;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Services\FareCalculator;
use App\Services\FareMatrix;
use App\Support\BusPreference;
use App\Support\RouteMap;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(Request $request, BusTracker $tracker, FareCalculator $fares, FareMatrix $matrix): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route')) ?? $routes->first();

        // Buses on the road in this direction right now (not finished, not silent for hours).
        $positions = $route
            ? $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route)
                && ($p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL))->values()
            : collect();

        // Phones: the stop picked on Track a bus is remembered on this phone
        // (cookie). Home shows its next bus from the next visit on, so a
        // first-time visitor only gets the welcome.
        [$homeRoute, $homeStop, $homeBus] = [null, null, null];
        $saved = (string) $request->cookie(PassengerController::STOP_COOKIE);
        if ($saved !== '' && ! $request->session()->get(PassengerController::STOP_NEW)) {
            [$routeId, $stopId] = array_pad(array_map('intval', explode(':', $saved)), 2, 0);
            $homeRoute = $routes->firstWhere('id', $routeId);
            $homeStop = $homeRoute?->stop($stopId);
            $homeBus = $homeStop ? $tracker->approaching($homeRoute, $homeStop)
                ->first(fn (BusPosition $p) => ! $p->isStopped()) : null;
        }

        $pinned = Announcement::live()->where('is_pinned', true)->latest('published_at')->limit(2)->get();
        $latest = Announcement::live()->whereNotIn('id', $pinned->modelKeys())->latest('published_at')->limit(6)->get();

        return view('welcome', [
            'routes' => $routes,
            'route' => $route,
            'positions' => $positions,
            'map' => $route ? RouteMap::data($route, $positions, $tracker) : null,
            'pinned' => $pinned,
            'latest' => $latest,
            'fare' => $fares->schedule(),
            'fareFrom' => $matrix->lowest(),
            'fareMatrices' => $matrix->classes() ? $routes->map(fn (BusRoute $r) => $matrix->forRoute($r))->all() : [],
            'busType' => BusPreference::value(BusPreference::fromRequest($request, $matrix->classes())),
            'busClasses' => $matrix->classes(), // only the bus types Pabama runs
            // The newest report on any route, for the "Latest report" note beside the bus.
            'lastSeen' => $tracker->positions()->filter(fn (BusPosition $p) => $p->report && $p->checkpoint)
                ->sortByDesc(fn (BusPosition $p) => $p->report->reported_at)->first(),
            'onTheRoad' => $tracker->positions()->filter(fn (BusPosition $p) => $p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL)->count(),
            'homeRoute' => $homeStop ? $homeRoute : null,
            'homeStop' => $homeStop,
            'homeBus' => $homeBus,
            // Changes only when a bus moves (or the next bus to the phone's
            // saved stop changes), so the page can skip redrawing.
            'version' => md5(json_encode([$positions->map(fn (BusPosition $p) => [$p->bus->id, $p->status, round($tracker->progress($p) ?? 0, 1)])->all(), $homeStop?->id, $homeBus?->bus->id, $homeBus?->etaMinutes])),
        ]);
    }
}
