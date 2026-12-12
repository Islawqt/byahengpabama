<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Something a passenger lost on a bus, sent through the Lost something? form.
 */
class LostItemReport extends Model
{
    public const ITEMS = [
        'bag' => 'Bag',
        'phone' => 'Phone',
        'wallet' => 'Wallet or ID',
        'umbrella' => 'Umbrella',
        'other' => 'Something else',
    ];

    public const TIMES = [
        'morning' => 'Morning',
        'afternoon' => 'Afternoon',
        'evening' => 'Evening',
    ];

    public const STATUSES = [
        'looking' => 'Looking',
        'found' => 'Found',
        'claimed' => 'Claimed',
    ];

    /** Reports, with the phone number, are kept 90 days (Data Privacy page), then deleted. */
    public const KEEP_DAYS = 90;

    protected $fillable = ['item', 'bus_route_id', 'time_of_day', 'bus_id', 'description', 'phone', 'status', 'locale'];

    public static function pruneOld(): void
    {
        static::where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }

    protected static function booted(): void
    {
        // LF-1212-7KQ9X2: month and day, then 6 random letters and numbers,
        // so nobody can count through other people's tickets.
        static::creating(function (self $report) {
            do {
                $ticket = 'LF-'.now()->format('md').'-'.Str::upper(Str::random(6));
            } while (static::where('ticket', $ticket)->exists());
            $report->ticket ??= $ticket;
        });
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function itemLabel(): string
    {
        return self::ITEMS[$this->item] ?? $this->item;
    }

    public function timeLabel(): string
    {
        return self::TIMES[$this->time_of_day] ?? $this->time_of_day;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function tone(): string
    {
        return match ($this->status) {
            'looking' => 'warn',
            'found' => 'ok',
            default => 'neutral',
        };
    }
}
