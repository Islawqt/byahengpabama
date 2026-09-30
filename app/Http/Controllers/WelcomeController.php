<?php

namespace App\Http\Controllers;

use App\Models\BusRoute;
use App\Services\BusPosition;
use App\Services\BusTracker;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(BusTracker $tracker): View
    {
        $route = BusRoute::with('checkpoints')->orderBy('id')->first();

        // The most recently reported moving bus on the featured route, if any.
        $featured = $route ? $tracker->positions()
            ->filter(fn (BusPosition $p) => $p->route?->is($route) && $p->status === BusPosition::IN_TRANSIT)
            ->sortByDesc(fn (BusPosition $p) => $p->report->reported_at)
            ->first() : null;

        return view('welcome', [
            'route' => $route,
            'featured' => $featured,
        ]);
    }
}
