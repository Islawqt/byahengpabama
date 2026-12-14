<?php

namespace App\Support;

use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Services\BusPosition;
use App\Services\BusTracker;
use Illuminate\Support\Collection;

/**
 * What the route map needs (Home and Track a bus): the stops with a map pin,
 * and the buses to draw. Home shows every bus on the road; Track a bus, once
 * a stop is picked, shows only the next bus to that stop with its ETA.
 * The road line itself is a separate, cached file.
 */
final class RouteMap
{
    /**
     * @param  Collection<int, BusPosition>  $positions  buses to draw
     */
    public static function data(BusRoute $route, Collection $positions, BusTracker $tracker, ?Checkpoint $here = null, ?BusPosition $next = null, ?Checkpoint $to = null): array
    {
        $bus = fn (BusPosition $p) => [
            'stop' => $p->checkpoint->id,
            'at' => round($tracker->progress($p), 3),
            'number' => (string) $p->bus->number,
            'label' => $p->bus->label(),
            'class' => __($p->bus->class->label()),
            'seen' => $p->checkpoint->name,
            'ago' => $p->report->reported_at->diffForHumans(),
        ];
        $drawable = fn (BusPosition $p) => $p->checkpoint && $tracker->progress($p) !== null;

        $nextBus = $next && $drawable($next) ? $bus($next) + ['eta' => self::eta($next)] : null;

        return [
            'route' => $route->id,
            'mode' => $here ? 'next' : 'all',
            'road' => route('passenger.road', ['route' => $route->id, 'v' => $route->road_line_updated_at?->timestamp ?? 0]),
            // The other directions' roads, fetched in the background so switching direction is instant.
            'roads' => \App\Models\BusRoute::query()->whereKeyNot($route->id)->get(['id', 'road_line_updated_at'])
                ->map(fn ($r) => route('passenger.road', ['route' => $r->id, 'v' => $r->road_line_updated_at?->timestamp ?? 0]))->values()->all(),
            'stops' => $route->checkpoints->filter(fn ($c) => $c->latitude !== null && $c->longitude !== null)
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'lat' => (float) $c->latitude, 'lng' => (float) $c->longitude, 'km' => (float) $c->pivot->km_from_origin, 'shed' => (bool) $c->is_shed])
                ->values()->all(),
            'here' => $here?->id,
            // Where the passenger is going: the part of the road they'll ride is drawn on top.
            'to' => $to?->id,
            // Map pictures: CARTO Voyager when a key is set, else OpenStreetMap.
            'tiles' => ['key' => config('services.carto.key')],
            'buses' => $here
                ? ($nextBus ? [$nextBus] : [])
                : $positions->filter($drawable)->map($bus)->values()->all(),
            'next' => $nextBus,
        ];
    }

    /** The ETA as the bus list words it. */
    public static function eta(BusPosition $p): string
    {
        return match (true) {
            $p->isStopped() => __('Stopped'),
            $p->status === BusPosition::AT_TERMINAL => __('Not left yet'),
            $p->status === BusPosition::DELAYED => __('Delayed'),
            $p->etaMinutes === 0 => __('Arriving now'),
            default => Duration::minutes((int) $p->etaMinutes),
        };
    }
}
