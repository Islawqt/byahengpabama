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
    /** What passengers pick, each with a short hint ("umbrella" was folded into "other"). */
    public const ITEMS = [
        'bag' => ['Bag', 'Backpack, handbag, plastic bag'],
        'phone' => ['Phone', 'Or charger, earphones'],
        'wallet' => ['Wallet or ID', 'Cards, money, documents'],
        'other' => ['Something else', 'Umbrella, clothes, others'],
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

    /** Reports, with the phone number or email, are kept 90 days (Data Privacy page), then deleted. */
    public const KEEP_DAYS = 90;

    protected $fillable = ['item', 'bus_route_id', 'time_of_day', 'bus_id', 'bus_number', 'description', 'contact', 'status', 'locale'];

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
        return self::ITEMS[$this->item][0] ?? ucfirst((string) $this->item);
    }

    /** "Bus 104", or what the passenger typed when no bus has that number. */
    public function busLabel(): ?string
    {
        return $this->bus?->label() ?? ($this->bus_number ? 'Bus '.$this->bus_number : null);
    }

    /** "bus 104", "#104 " → "104"; letters upper case. */
    public static function normalizeBusNumber(?string $raw): ?string
    {
        $number = strtoupper(trim(preg_replace('/^\s*(bus|#)\s*/i', '', (string) $raw)));

        return $number === '' ? null : $number;
    }

    public function contactIsEmail(): bool
    {
        return str_contains((string) $this->contact, '@');
    }

    /** tel: or mailto: link for the Call / Email button. */
    public function contactLink(): ?string
    {
        if (blank($this->contact)) {
            return null;
        }

        return $this->contactIsEmail() ? 'mailto:'.$this->contact : 'tel:'.preg_replace('/[^0-9+]/', '', $this->contact);
    }

    /**
     * A Philippine mobile number as staff dial it (0917 123 4567), from
     * 917…, 0917… or +63 917…; null if it isn't one.
     */
    public static function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', $raw);
        $digits = match (true) {
            str_starts_with($digits, '63') && strlen($digits) === 12 => '0'.substr($digits, 2),
            str_starts_with($digits, '9') && strlen($digits) === 10 => '0'.$digits,
            default => $digits,
        };

        return preg_match('/^09\d{9}$/', $digits) ? substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7) : null;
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
