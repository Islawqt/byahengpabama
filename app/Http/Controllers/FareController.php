<?php

namespace App\Http\Controllers;

use App\Enums\BusClass;
use App\Models\BusRoute;
use App\Models\FareSchedule;
use App\Services\FareMatrix;
use App\Support\BusPreference;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fares: the calculator and the full matrix (every stop to every stop) for
 * one direction and bus type.
 */
class FareController extends Controller
{
    public function __invoke(Request $request, FareMatrix $matrix): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route')) ?? $routes->first();
        $classes = $matrix->classes();
        $type = BusPreference::fromRequest($request, $classes);
        // The table shows one class at a time: the passenger's, or the first one there is.
        $tableClass = $type && in_array($type, $classes, true) ? $type : ($classes[0] ?? null);

        return view('fares', [
            'routes' => $routes,
            'route' => $route,
            'matrices' => $routes->map(fn (BusRoute $r) => $matrix->forRoute($r))->all(),
            'type' => BusPreference::value($type),
            'from' => $request->integer('from') ?: null,
            'to' => $request->integer('to') ?: null,
            'tableClass' => $tableClass,
            'classes' => $classes,
            'schedules' => collect($classes)->mapWithKeys(fn (BusClass $c) => [$c->value => FareSchedule::current($c)]),
        ]);
    }
}
