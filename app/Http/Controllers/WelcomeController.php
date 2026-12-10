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

        // Phones: "Where are you?" Home. The stop comes from the link (?from=) or
        // is remembered on this phone in a cookie, per direction.
        $stop = null;
        $next = collect();
        if ($route) {
            $wanted = $request->integer('from') ?: (int) str($request->cookie('bp_home_stop'))->after(':')->value();
            $stop = $route->stop($wanted);
            if ($request->filled('from') && $stop) {
                cookie()->queue(cookie('bp_home_stop', $route->id.':'.$stop->id, 60 * 24 * 180));
            }
            $next = $tracker->approaching($route, $stop ?? $route->destination())
                ->filter(fn (BusPosition $p) => ! $p->isStopped())->take(2)->values();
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
            'busType' => BusPreference::value(BusPreference::fromRequest($request)),
            // The newest report on any route, for the "Latest report" note beside the bus.
            'lastSeen' => $tracker->positions()->filter(fn (BusPosition $p) => $p->report && $p->checkpoint)
                ->sortByDesc(fn (BusPosition $p) => $p->report->reported_at)->first(),
            'onTheRoad' => $tracker->positions()->filter(fn (BusPosition $p) => $p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL)->count(),
            'stop' => $stop,
            'nextBuses' => $next,
            // Changes only when a bus moves (or the minute changes the times on
            // the phone Home), so the page can skip redrawing.
            'version' => md5(json_encode([$positions->map(fn (BusPosition $p) => [$p->bus->id, $p->status, round($tracker->progress($p) ?? 0, 1)])->all(), $stop?->id, $next->map(fn (BusPosition $p) => $p->etaMinutes)->all()])),
        ]);
    }
}
