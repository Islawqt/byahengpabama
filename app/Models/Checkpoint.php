<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checkpoint extends Model
{
    protected $fillable = [
        'code',
        'name',
        'is_shed',
        'location',
        'latitude',
        'longitude',
        'hotlines',
    ];

    /** Local emergency numbers Ally can show, in this order. */
    public const HOTLINES = [
        'police' => 'Police station',
        'rescue' => 'Rescue / DRRM office',
        'fire' => 'Fire station (BFP)',
        'hospital' => 'Hospital or ambulance',
    ];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'hotlines' => 'array', 'is_shed' => 'boolean'];
    }

    /** "8.48879, 124.65769", the way Google Maps copies a pin; null if not set. */
    public function pin(): ?string
    {
        return $this->latitude !== null && $this->longitude !== null ? $this->latitude.', '.$this->longitude : null;
    }
}
