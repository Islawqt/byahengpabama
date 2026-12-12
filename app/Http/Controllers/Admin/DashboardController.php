<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\Complaint;
use App\Models\PassengerLookup;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\RouteMap;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BusTracker $tracker): View
    {
        $positions = $tracker->positions();
        $today = CheckpointReport::where('reported_at', '>=', today());

        // The hero card: one direction at a time, like the passenger Home page.
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route')) ?? $routes->first();
        $onRoute = $route ? $positions->filter(fn (BusPosition $p) => $p->route?->is($route) && ($p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL)) : collect();

        return view('admin.dashboard', [
            'positions' => $positions,
            'routes' => $routes,
            'route' => $route,
            'map' => $route ? RouteMap::data($route, $onRoute, $tracker) : null,
            'lead' => $this->lead($route, $onRoute),
            'newComplaints' => Complaint::where('status', 'new')->count(),
            'openComplaints' => Complaint::whereIn('status', ['new', 'in_progress'])->latest()->limit(3)->get(),
            // Passengers waiting to hear about a lost item.
            'lostLooking' => \App\Models\LostItemReport::with('route.checkpoints')->where('status', 'looking')->latest()->limit(3)->get(),
            // Reports sent after the inspector was asked "Is this the right bus?".
            'flagged' => CheckpointReport::with(['bus', 'checkpoint', 'inspector'])->whereNotNull('flag')->where('reported_at', '>=', now()->subDays(3))->latest('reported_at')->get(),
            'stats' => [
                'active_buses' => Bus::active()->count(),
                'on_the_road' => $positions->filter->isOnRoad()->count(),
                'stopped' => $positions->filter->isStopped()->count(),
                'delayed' => $positions->where('status', BusPosition::DELAYED)->count(),
                'checkpoints' => Checkpoint::count(),
                'reports_today' => (clone $today)->count(),
                'inspectors_today' => (clone $today)->distinct()->count('user_id'),
                'lookups_today' => PassengerLookup::where('created_at', '>=', today())->count(),
            ],
            'week' => $this->week(),
            'recent' => $recent = CheckpointReport::with(['bus', 'checkpoint', 'inspector', 'busRoute'])
                ->latest('reported_at')
                ->limit(10)
                ->get(),
            // Changes when a report arrives or a status changes; the "5m ago"
            // times make it change once a minute too.
            'version' => md5(json_encode([$route?->id, $recent->first()?->id, $positions->map(fn (BusPosition $p) => [$p->bus->id, $p->status])->all(), now()->format('H:i')])),
        ]);
    }

    /**
     * The bus the hero card follows: the one furthest along this direction
     * that is still moving (else any bus on it), with where it is among the stops.
     *
     * @param  Collection<int, BusPosition>  $onRoute
     */
    private function lead(?BusRoute $route, Collection $onRoute): ?array
    {
        if (! $route) {
            return null;
        }
        $stops = $route->checkpoints->values();
        $index = fn (BusPosition $p) => $p->checkpoint ? $stops->search(fn ($c) => $c->is($p->checkpoint)) : false;
        $lead = $onRoute->filter(fn (BusPosition $p) => $index($p) !== false)
            ->sortByDesc(fn (BusPosition $p) => [$p->isMoving() ? 1 : 0, $p->report?->reported_at?->timestamp ?? 0])
            ->first();
        $at = $lead ? (int) $index($lead) : null;

        return [
            'position' => $lead,
            'at' => $at,
            'next' => $at !== null ? $stops->get($at + 1) : null,
            'stops' => $stops,
        ];
    }

    /**
     * Seven days of counts for the tile sparklines, oldest first, today last.
     *
     * @return array<string, list<int>>
     */
    private function week(): array
    {
        $days = collect(range(6, 0))->map(fn ($n) => today()->subDays($n));
        $from = $days->first();
        $count = function ($query, string $column, ?string $distinct = null) use ($days, $from) {
            $rows = $query->where($column, '>=', $from)->get([$column, ...($distinct ? [$distinct] : [])]);
            $byDay = $rows->groupBy(fn ($r) => Carbon::parse($r->{$column})->toDateString());

            return $days->map(function (Carbon $d) use ($byDay, $distinct) {
                $day = $byDay->get($d->toDateString(), collect());

                return $distinct ? $day->pluck($distinct)->unique()->count() : $day->count();
            })->all();
        };

        return [
            'buses' => $count(CheckpointReport::query(), 'reported_at', 'bus_id'),
            'reports' => $count(CheckpointReport::query(), 'reported_at'),
            'complaints' => $count(Complaint::query(), 'created_at'),
            'lookups' => $count(PassengerLookup::query(), 'created_at'),
        ];
    }
}
