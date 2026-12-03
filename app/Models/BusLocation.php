<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One GPS fix of a bus during a trip.
 */
class BusLocation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['bus_id', 'gps_device_id', 'bus_route_id', 'latitude', 'longitude', 'speed_kph', 'km_along', 'trip_ended', 'recorded_at'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'speed_kph' => 'float',
            'km_along' => 'float',
            'trip_ended' => 'boolean',
            'recorded_at' => 'datetime',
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
}
