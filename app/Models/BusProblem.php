<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bus that stopped on the road. Open until the bus is reported at a
 * checkpoint again (it is moving) or an admin clears it.
 */
class BusProblem extends Model
{
    public const KINDS = [
        'breakdown' => 'Breakdown',
        'flat_tire' => 'Flat tire',
        'other' => 'Other problem',
    ];

    protected $fillable = [
        'bus_id',
        'user_id',
        'kind',
        'checkpoint_id',
        'reported_at',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    public function label(): string
    {
        return self::KINDS[$this->kind] ?? self::KINDS['other'];
    }

    public function resolve(string $by): void
    {
        $this->update(['resolved_at' => now(), 'resolved_by' => $by]);
    }
}
