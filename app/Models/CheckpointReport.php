<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckpointReport extends Model
{
    protected $fillable = [
        'bus_id',
        'bus_route_id',
        'checkpoint_id',
        'user_id',
        'reported_at',
        'flag',
    ];

    /**
     * A bus reported at a checkpoint is moving again, so any problem it was
     * stopped with is over.
     */
    protected static function booted(): void
    {
        static::created(function (CheckpointReport $report) {
            BusProblem::query()->open()
                ->where('bus_id', $report->bus_id)
                ->where('reported_at', '<=', $report->reported_at)
                ->update(['resolved_at' => now(), 'resolved_by' => 'report']);
        });
    }

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
        ];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function busRoute(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class);
    }

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isStale(): bool
    {
        return $this->reported_at->lt(now()->subMinutes(app(Settings::class)->get('eta.stale_after_minutes')));
    }
}
