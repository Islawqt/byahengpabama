<?php

namespace App\Http\Controllers\Api;

use App\Enums\BusClass;
use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Services\FareCalculator;
use App\Services\FareMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Fares from the schedule in force (expired schedules are skipped), the same
 * numbers as the Fares page.
 */
class FareController extends Controller
{
    /** One trip: regular and student/senior/PWD fare per bus type. */
    public function show(Request $request, FareCalculator $fares): JsonResponse
    {
        $data = $request->validate([
            'route' => ['required', 'integer'],
            'from' => ['required', 'integer'],
            'to' => ['required', 'integer', 'different:from'],
            'type' => ['nullable', 'in:all,ordinary,aircon'],
        ]);

        $route = BusRoute::with('checkpoints')->find($data['route']);
        $from = $route?->stop((int) $data['from']);
        $to = $route?->stop((int) $data['to']);
        abort_unless($from && $to, 404);
        abort_if($to->pivot->sequence <= $from->pivot->sequence, 422, __('Choose a stop further along the route.'));

        $type = BusClass::tryFrom((string) ($data['type'] ?? 'all'));
        $km = $route->distanceBetween($from, $to);

        return response()->json([
            'from' => $from->name,
            'to' => $to->name,
            'km' => round($km, 1),
            'fares' => collect(BusClass::cases())
                ->filter(fn (BusClass $c) => $fares->schedule($c) && (! $type || $type === $c))
                ->map(fn (BusClass $c) => [
                    'class' => $c->value,
                    'classLabel' => __($c->label()),
                    'regular' => $fares->regular($km, $c),
                    'discounted' => $fares->discounted($km, $c),
                ])->values(),
        ]);
    }

    /** The whole route's fare table, so the app can work offline. */
    public function matrix(FareMatrix $matrix): JsonResponse
    {
        return response()->json([
            'classes' => array_map(fn (BusClass $c) => $c->value, $matrix->classes()),
            'routes' => BusRoute::with('checkpoints')->orderBy('id')->get()->map(fn (BusRoute $r) => $matrix->forRoute($r))->values(),
        ])->header('Cache-Control', 'public, max-age=300');
    }
}
