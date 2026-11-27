<?php

namespace App\Http\Controllers\Api;

use App\Enums\BusClass;
use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\Duration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Buses coming to a stop, worked out exactly as on the Track a bus page
 * (BusTracker), so the app and the website always agree. Raw numbers for the
 * app to draw, plus ready labels in the app's language.
 */
class BusController extends Controller
{
    public function index(Request $request, BusTracker $tracker): JsonResponse
    {
        $data = $request->validate([
            'route' => ['required', 'integer'],
            'from' => ['nullable', 'integer'],
            'at' => ['nullable', 'numeric', 'between:0,0.95'],
            'type' => ['nullable', 'in:all,ordinary,aircon'],
        ]);

        $route = BusRoute::with('checkpoints')->find($data['route']);
        abort_unless($route, 404);
        $stop = isset($data['from']) ? $route->stop((int) $data['from']) : $route->destination();
        abort_unless($stop, 404);

        $type = BusClass::tryFrom((string) ($data['type'] ?? 'all'));
        $ofType = fn (BusPosition $p) => ! $type || $p->bus->class === $type;
        $along = round((float) ($data['at'] ?? 0), 2);

        $coming = $tracker->approaching($route, $stop, $along)->filter($ofType)->values();
        $onRoute = $tracker->positions()->filter(fn (BusPosition $p) => $p->route?->is($route) && $ofType($p)
            && ($p->isOnRoad() || $p->status === BusPosition::AT_TERMINAL))->values();

        return response()->json([
            'stop' => ['id' => $stop->id, 'name' => $stop->name],
            'updatedAt' => now()->toIso8601String(),
            'buses' => $coming->map(fn (BusPosition $p, int $n) => $this->bus($p, $n))->all(),
            // Every bus on the route, for the route line: position as a stop
            // index with a fraction (2.4 = 40% from the 3rd stop to the 4th).
            'onRoute' => $onRoute->map(fn (BusPosition $p) => [
                'id' => $p->bus->id,
                'number' => $p->bus->number,
                'status' => $p->status,
                'position' => ($at = $tracker->progress($p)) === null ? null : round($at, 2),
                // For the map's bus details when a bus tag is tapped.
                'classLabel' => __($p->bus->class->label()),
                'lastSeen' => $p->checkpoint ? ['stop' => $p->checkpoint->name, 'ago' => $p->report->reported_at->diffForHumans()] : null,
            ])->all(),
        ])->header('Cache-Control', 'no-store');
    }

    private function bus(BusPosition $p, int $n): array
    {
        return [
            'id' => $p->bus->id,
            'number' => $p->bus->number,
            'class' => $p->bus->class->value,
            'classLabel' => __($p->bus->class->label()),
            'status' => $p->status,
            'statusLabel' => __($p->statusLabel()),
            'tone' => BusPosition::toneFor($p->status),
            'etaMinutes' => $p->isStopped() ? null : $p->etaMinutes,
            'etaLabel' => match (true) {
                $p->isStopped() => __('Stopped'),
                $p->status === BusPosition::AT_TERMINAL => __('Not left yet'),
                $p->status === BusPosition::DELAYED => __('Delayed'),
                $p->etaMinutes === 0 => $n === 0 ? __('Arriving now') : __('Now'),
                $p->etaMinutes === null => null,
                default => Duration::minutes($p->etaMinutes),
            },
            'lastSeen' => $p->checkpoint ? [
                'stop' => $p->checkpoint->name,
                'at' => $p->report->reported_at->toIso8601String(),
                'ago' => $p->report->reported_at->diffForHumans(),
            ] : null,
            'problem' => $p->problem ? __($p->problem->label()) : null,
        ];
    }
}
