<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A phone, tracker box or ticketing device that sends one bus's location.
 */
class GpsDevice extends Model
{
    protected $fillable = ['name', 'bus_id'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(BusLocation::class);
    }

    /** Makes a new device key, keeps its hash, and returns the key (shown once). */
    public function issueKey(): string
    {
        $key = 'bpd_'.Str::random(40);
        $this->token_hash = hash('sha256', $key);

        return $key;
    }

    public static function findByKey(?string $key): ?self
    {
        return $key ? self::where('token_hash', hash('sha256', $key))->first() : null;
    }
}
