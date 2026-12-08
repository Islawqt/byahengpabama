<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BusRoute extends Model
{
    protected $fillable = [
        'name',
        'road_line',
        'road_line_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'road_line' => 'array',
            'road_line_updated_at' => 'datetime',
        ];
    }

    /**
     * The route's checkpoints in travel order. Each one carries its
     * `sequence` and `km_from_origin` on the pivot.
     */
    public function checkpoints(): BelongsToMany
    {
        return $this->belongsToMany(Checkpoint::class, 'route_stops')
            ->withPivot('sequence', 'km_from_origin', 'minutes_from_origin')
            ->withTimestamps()
            ->orderByPivot('sequence');
    }

    /**
     * The checkpoint with the given id on this route, or null if the route
     * does not pass through it.
     */
    public function stop(int $checkpointId): ?Checkpoint
    {
        return $this->checkpoints->firstWhere('id', $checkpointId);
    }

    /**
     * Kilometres travelled between two checkpoints on this route.
     */
    public function distanceBetween(Checkpoint $from, Checkpoint $to): float
    {
        return abs($to->pivot->km_from_origin - $from->pivot->km_from_origin);
    }

    /**
     * The next stop after this one where a Line Inspector reports (skips
     * waiting sheds), or null at the end of the line.
     */
    public function nextReporting(Checkpoint $from): ?Checkpoint
    {
        $stop = $this->stop($from->id);

        return $stop ? $this->checkpoints->first(fn (Checkpoint $c) => $c->pivot->sequence > $stop->pivot->sequence && ! $c->is_shed) : null;
    }

    /**
     * Stops where Line Inspectors report (no waiting sheds).
     *
     * @return \Illuminate\Support\Collection<int, Checkpoint>
     */
    public function reportingStops()
    {
        return $this->checkpoints->reject(fn (Checkpoint $c) => $c->is_shed)->values();
    }

    public function origin(): ?Checkpoint
    {
        return $this->checkpoints->first();
    }

    public function destination(): ?Checkpoint
    {
        return $this->checkpoints->last();
    }

    /**
     * The direction as passengers say it: "To Kibawe", "To CDO". Stop lists
     * keep the full stop names; only direction labels are shortened.
     */
    public function directionLabel(): string
    {
        $place = preg_replace('/\s+(Agora\s+)?Terminal$/i', '', (string) $this->destination()?->name);

        return __('To :place', ['place' => $place]);
    }
}
