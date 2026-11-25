<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checkpoint extends Model
{
    protected $fillable = [
        'code',
        'name',
        'location',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    /** "8.48879, 124.65769", the way Google Maps copies a pin; null if not set. */
    public function pin(): ?string
    {
        return $this->latitude !== null && $this->longitude !== null ? $this->latitude.', '.$this->longitude : null;
    }
}
