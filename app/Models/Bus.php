<?php

namespace App\Models;

use App\Enums\BusClass;
use Database\Factories\BusFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bus extends Model
{
    /** @use HasFactory<BusFactory> */
    use HasFactory;

    protected $fillable = [
        'number',
        'plate_number',
        'class',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'class' => BusClass::class,
        ];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CheckpointReport::class);
    }

    public function latestReport(): HasOne
    {
        return $this->hasOne(CheckpointReport::class)->latestOfMany('reported_at');
    }

    public function problems(): HasMany
    {
        return $this->hasMany(BusProblem::class);
    }

    /** The problem the bus is stopped with right now, if any. */
    public function openProblem(): HasOne
    {
        return $this->hasOne(BusProblem::class)->ofMany(['reported_at' => 'max', 'id' => 'max'], fn ($q) => $q->whereNull('resolved_at'));
    }

    public function locations(): HasMany
    {
        return $this->hasMany(BusLocation::class);
    }

    /** The newest GPS fix, if the bus has a GPS device. */
    public function latestLocation(): HasOne
    {
        return $this->hasOne(BusLocation::class)->ofMany(['recorded_at' => 'max', 'id' => 'max']);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function label(): string
    {
        return 'Bus '.$this->number;
    }
}
