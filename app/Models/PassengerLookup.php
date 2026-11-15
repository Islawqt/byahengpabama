<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One anonymous use of "Track a bus": the direction, the waiting stop, the
 * destination (when a fare was checked) and the time. Nothing about the person.
 */
class PassengerLookup extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['bus_route_id', 'stop_id', 'destination_id', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class, 'stop_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class, 'destination_id');
    }
}
