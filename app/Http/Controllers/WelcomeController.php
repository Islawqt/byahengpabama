<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BusRoute;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Services\FareCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(Request $request, BusTracker $tracker, FareCalculator $fares): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route')) ?? $routes->first();

        // Buses on the road in this direction right now (not finished, not silent for hours).
        $positions = $route
            ? $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route)
                && in_array($p->status, [BusPosition::IN_TRANSIT, BusPosition::AT_TERMINAL], true))->values()
            : collect();

        $pinned = Announcement::live()->where('is_pinned', true)->latest('published_at')->limit(2)->get();
        $latest = Announcement::live()->whereNotIn('id', $pinned->modelKeys())->latest('published_at')->limit(3)->get();

        return view('welcome', [
            'routes' => $routes,
            'route' => $route,
            'positions' => $positions,
            'pinned' => $pinned,
            'latest' => $latest,
            'fare' => $fares->schedule(),
        ]);
    }
}
