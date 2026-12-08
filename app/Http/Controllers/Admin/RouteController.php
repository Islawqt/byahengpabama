<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusClass;
use App\Enums\FareRounding;
use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\FareSchedule;
use App\Services\FareCalculator;
use App\Services\RoadLine;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RouteController extends Controller
{
    public function index(FareCalculator $fares, Settings $settings): View
    {
        return view('admin.routes', [
            'routes' => BusRoute::with('checkpoints')->orderBy('id')->get(),
            'checkpoints' => Checkpoint::orderBy('name')->get(),
            'fares' => $fares,
            'schedules' => FareSchedule::with('creator')->orderBy('bus_class')->orderByDesc('effective_date')->get(),
            'classes' => BusClass::cases(),
            'roundings' => FareRounding::cases(),
            'verified' => $settings->get('routes.distances_verified'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:bus_routes,name'],
            'origin_id' => ['required', 'exists:checkpoints,id'],
            'destination_id' => ['required', 'exists:checkpoints,id', 'different:origin_id'],
            'km' => ['required', 'numeric', 'gt:0', 'max:9999'],
        ], [], ['origin_id' => 'first stop', 'destination_id' => 'last stop']);

        DB::transaction(function () use ($validated) {
            $route = BusRoute::create(['name' => $validated['name']]);
            $route->checkpoints()->attach([
                $validated['origin_id'] => ['sequence' => 1, 'km_from_origin' => 0],
                $validated['destination_id'] => ['sequence' => 2, 'km_from_origin' => $validated['km']],
            ]);
        });

        return redirect()->route('admin.routes')->with('status', "Route \"{$validated['name']}\" added. Add the stops in between below.");
    }

    /**
     * Save a route's stops: km and scheduled minutes from the origin. Stops
     * are ordered by km, which must start at 0 and increase along the route.
     */
    public function updateStops(Request $request, BusRoute $route): RedirectResponse
    {
        $bag = 'route'.$route->id;

        $validated = $request->validateWithBag($bag, [
            'stops' => ['required', 'array', 'min:2'],
            'stops.*.checkpoint_id' => ['nullable', 'distinct', 'exists:checkpoints,id'],
            'stops.*.km' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'stops.*.minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'stops.*.remove' => ['nullable', 'boolean'],
            'mirror' => ['nullable', 'boolean'],
        ], [
            'stops.*.checkpoint_id.distinct' => 'A checkpoint can only appear once on a route.',
        ]);

        $stops = collect($validated['stops'])
            ->reject(fn ($s) => ! empty($s['remove']))
            ->filter(fn ($s) => $s['checkpoint_id'] !== null)
            ->values();

        $this->assertIncreasing($stops, $bag);

        $stops = $stops->sortBy(fn ($s) => (float) $s['km'])->values();

        DB::transaction(function () use ($route, $stops, $validated) {
            $this->syncStops($route, $stops);

            if (! empty($validated['mirror']) && $return = $this->returnRoute($route)) {
                $total = (float) $stops->last()['km'];
                $totalMinutes = $stops->last()['minutes'];

                $this->syncStops($return, $stops->reverse()->values()->map(fn ($s) => [
                    'checkpoint_id' => $s['checkpoint_id'],
                    'km' => round($total - (float) $s['km'], 1),
                    'minutes' => $s['minutes'] !== null && $totalMinutes !== null ? $totalMinutes - (int) $s['minutes'] : null,
                ]));
            }
        });

        return redirect()->route('admin.routes')->with('status', "Stops for \"{$route->name}\" saved.");
    }

    /**
     * Fetch the road this route follows, for the passenger map.
     */
    public function refreshRoadLine(BusRoute $route, RoadLine $roadLine): RedirectResponse
    {
        try {
            $roadLine->refresh($route->load('checkpoints'));
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.routes')->withErrors(['road_line' => $e->getMessage()], 'route'.$route->id);
        }

        return redirect()->route('admin.routes')->with('status', "Road line for \"{$route->name}\" updated. Passengers see it on the map.");
    }

    private function assertIncreasing($stops, string $bag): void
    {
        if ($stops->contains(fn ($s) => $s['km'] === null)) {
            throw ValidationException::withMessages(['stops' => 'Every stop needs its km from the start.'])->errorBag($bag);
        }

        if ($stops->count() < 2) {
            throw ValidationException::withMessages(['stops' => 'A route needs at least two stops.'])->errorBag($bag);
        }

        $sorted = $stops->sortBy(fn ($s) => (float) $s['km'])->values();

        if ((float) $sorted[0]['km'] !== 0.0) {
            throw ValidationException::withMessages(['stops' => 'The first stop must be at 0 km.'])->errorBag($bag);
        }

        foreach ($sorted as $i => $stop) {
            if ($i === 0) {
                continue;
            }

            if ((float) $stop['km'] <= (float) $sorted[$i - 1]['km']) {
                throw ValidationException::withMessages(['stops' => 'Each stop must be further along (more km) than the one before.'])->errorBag($bag);
            }

            $a = $sorted[$i - 1]['minutes'];
            $b = $stop['minutes'];

            if ($a !== null && $b !== null && (int) $b <= (int) $a) {
                throw ValidationException::withMessages(['stops' => 'Scheduled minutes must also increase along the route.'])->errorBag($bag);
            }
        }
    }

    private function syncStops(BusRoute $route, $stops): void
    {
        // Detach first so re-numbered sequences never collide with the unique index.
        $route->checkpoints()->detach();

        foreach ($stops->values() as $i => $stop) {
            $route->checkpoints()->attach($stop['checkpoint_id'], [
                'sequence' => $i + 1,
                'km_from_origin' => $stop['km'],
                'minutes_from_origin' => $stop['minutes'] ?? null,
            ]);
        }
    }

    /**
     * The route running the same stops in the opposite direction, if any.
     */
    private function returnRoute(BusRoute $route): ?BusRoute
    {
        $ids = $route->checkpoints()->pluck('checkpoints.id')->all();

        return BusRoute::with('checkpoints')->whereKeyNot($route->id)->get()
            ->first(fn (BusRoute $r) => $r->checkpoints->pluck('id')->reverse()->values()->all() === $ids);
    }
}
