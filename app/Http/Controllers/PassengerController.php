<?php

namespace App\Http\Controllers;

use App\Enums\BusClass;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\PassengerLookup;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Services\FareCalculator;
use App\Services\HelperAi;
use App\Support\BusPreference;
use App\Support\RouteMap;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PassengerController extends Controller
{
    public const STOP_COOKIE = 'bp_home_stop';

    /** Session flag: the stop was first saved during this visit. */
    public const STOP_NEW = 'home_stop_new';

    public function __invoke(Request $request, BusTracker $tracker, FareCalculator $fares): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route')) ?? $routes->first();

        if (! $route) {
            return view('passenger', ['routes' => $routes, 'route' => null]);
        }

        // The direction follows the stops the passenger picked: the route on
        // which "going to" comes after "waiting at". Waiting at a terminal
        // means leaving from it. No direction switch to get wrong.
        $route = self::directionFor($routes, $route, $request->integer('from'), $request->integer('to'));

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

        // All or one bus class: remembered on this phone.
        $classes = $fares->classes();
        $type = BusPreference::fromRequest($request, $classes);

        $fare = null;
        if ($to) {
            $km = $route->distanceBetween($from, $to);
            $fare = ['km' => $km, 'classes' => collect($classes)
                ->filter(fn (BusClass $class) => ! $type || $type === $class)
                ->map(fn (BusClass $class) => [
                    'class' => $class,
                    'regular' => $fares->regular($km, $class),
                    'discounted' => $fares->discounted($km, $class),
                ])->values()];
        }

        $this->recordLookup($request, $route, $from, $to);

        // Remember the stop on this phone for the Home card (180 days). The
        // card starts on the next visit, so this visit isn't cluttered.
        if ($picked) {
            if (! $request->cookie(self::STOP_COOKIE)) {
                $request->session()->put(self::STOP_NEW, true);
            }
            cookie()->queue(cookie(self::STOP_COOKIE, $route->id.':'.$picked->id, 60 * 24 * 180));
        }

        // Where the passenger gets off: their "Going to" stop, or the end of
        // the line. Used for "Reaches Maramag around 3:52 PM" on each bus.
        $goal = $to ?? ($picked && ! $from->is($route->destination()) ? $route->destination() : null);
        $goalMinutes = $goal ? max(0, $tracker->minutesBetween($route, $from, $goal)
            - ($along > 0 && $next ? (int) round($along * $tracker->minutesBetween($route, $from, $next)) : 0)) : null;

        $ofType = fn (BusPosition $p) => ! $type || $p->bus->class === $type;
        $buses = $tracker->approaching($route, $from, $along)->filter($ofType)->values();
        $onRoute = $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route) && $ofType($p)
            && ($p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL))->values();

        // For the stop search: the next bus's clock time at every stop.
        $nextAt = $route->checkpoints->mapWithKeys(function ($stop) use ($tracker, $route, $ofType) {
            $first = $tracker->approaching($route, $stop)->filter($ofType)
                ->first(fn (BusPosition $p) => $p->etaMinutes !== null && $p->status !== BusPosition::AT_TERMINAL);

            return [$stop->id => $first?->arrivesAt()?->format('g:i A')];
        })->all();

        // The stop search ("Your location" / "Where to?"): every stop with the
        // other names people use for the places near it (barangays, landmarks).
        $near = collect(HelperAi::NEAR)->groupBy(fn ($stop) => $stop, preserveKeys: true)->map->keys();
        $search = $route->checkpoints->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'kind' => $c->is_shed ? 'shed' : ($c->is($route->origin()) || $c->is($route->destination()) ? 'terminal' : 'checkpoint'),
            'km' => (float) $c->pivot->km_from_origin,
            'also' => trim(($c->location ?? '').' '.$near->get($c->name, collect())->implode(' ')),
            'next' => $nextAt[$c->id] ?? null,
        ])->values();

        return view('passenger', [
            'search' => $search,
            'nextAt' => $nextAt,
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
            'goal' => $goal,
            'goalMinutes' => $goalMinutes,
            'fare' => $fare,
            'type' => BusPreference::value($type),
            'classes' => $classes,
            'buses' => $buses,
            'onRoute' => $onRoute,
            'map' => RouteMap::data($route, $onRoute, $tracker, $picked ? $from : null, $picked ? $buses->first() : null, $to),
            // Changes only when the data does, so the page can skip redrawing.
            'version' => md5(json_encode([
                $buses->map(fn ($p) => [$p->bus->id, $p->status, $p->etaMinutes, $p->lateMinutes, $p->report->id ?? $p->fix?->id, $p->km, $p->signalLost])->all(),
                now()->format('H:i'), // clock times move with the minute
                $along,
                $onRoute->map(fn ($p) => [$p->bus->id, round($tracker->progress($p) ?? 0, 1)])->all(),
                $fare ? $fare['km'] : null,
                BusPreference::value($type),
            ])),
        ]);
    }

    /**
     * The route (direction) that fits the picked stops, else the one asked for.
     *
     * @param  Collection<int, BusRoute>  $routes
     */
    private static function directionFor($routes, BusRoute $asked, int $from, int $to): BusRoute
    {
        $fits = function (BusRoute $r) use ($from, $to) {
            $a = $r->stop($from);
            $b = $to ? $r->stop($to) : null;
            if (! $a) {
                return false;
            }

            return $b ? $b->pivot->sequence > $a->pivot->sequence : ! $a->is($r->destination());
        };

        if (! $from || $fits($asked)) {
            return $asked;
        }

        return $routes->first(fn (BusRoute $r) => $fits($r)) ?? $asked;
    }

    /**
     * Count this as one lookup for the analytics page, anonymously, and only
     * if the passenger accepted on the privacy notice. Only a
     * trip the passenger chose counts: not the page's default stop, not the
     * 30-second refresh, and not a page the browser fetched ahead of a tap.
     */
    private function recordLookup(Request $request, BusRoute $route, Checkpoint $from, ?Checkpoint $to): void
    {
        if (! $route->stop($request->integer('from'))
            // Only when the passenger said yes on the privacy notice.
            || $request->cookie('bp_consent') !== 'yes'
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
