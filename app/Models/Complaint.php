<?php

namespace App\Models;

use Illuminate\Support\Str;

use Illuminate\Database\Eloquent\Model;

/**
 * A passenger complaint filed through Ally, the chat helper. Only admins see these.
 */
class Complaint extends Model
{
    public const CATEGORIES = [
        'overcharging' => 'Overcharging',
        'staff' => 'Rude driver or conductor',
        'driving' => 'Reckless driving',
        'no_stop' => 'Bus did not stop',
        'other' => 'Something else',
    ];

    public const STATUSES = [
        'new' => 'New',
        'in_progress' => 'In progress',
        'resolved' => 'Resolved',
    ];

    protected $fillable = ['category', 'bus_number', 'when', 'details', 'contact', 'status', 'admin_note', 'locale'];

    /** Complaints are kept for one year (Data Privacy page), then deleted. */
    public const KEEP_MONTHS = 12;

    public static function pruneOld(): void
    {
        static::where('created_at', '<', now()->subMonths(self::KEEP_MONTHS))->delete();
    }

    protected static function booted(): void
    {
        // BP-1127-7KQ9X2: month and day it was filed, then 6 random letters and
        // numbers, so nobody can count through other people's tickets.
        static::creating(function (Complaint $complaint) {
            do {
                $ticket = 'BP-'.now()->format('md').'-'.Str::upper(Str::random(6));
            } while (static::where('ticket', $ticket)->exists());
            $complaint->ticket ??= $ticket;
        });
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function tone(): string
    {
        return match ($this->status) {
            'new' => 'danger',
            'in_progress' => 'warn',
            default => 'ok',
        };
    }
}
