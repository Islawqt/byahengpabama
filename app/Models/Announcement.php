<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A bulletin board post, optionally with a Filipino version.
 */
class Announcement extends Model
{
    public const CATEGORIES = ['Advisory', 'Schedule', 'Fare Update', 'Holiday', 'Route Change'];

    /**
     * Badge tone per category.
     */
    public const TONES = ['Advisory' => 'warn', 'Schedule' => 'info', 'Fare Update' => 'brand', 'Holiday' => 'ok', 'Route Change' => 'info'];

    protected $fillable = [
        'title',
        'title_fil',
        'body',
        'body_fil',
        'category',
        'is_pinned',
        'published_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Published and not yet expired.
     */
    public function scopeLive(Builder $query): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * draft | scheduled | live | expired
     */
    public function status(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            $this->expires_at !== null && $this->expires_at->isPast() => 'expired',
            default => 'live',
        };
    }

    /**
     * The Filipino version when the page is in Filipino and one was written.
     */
    public function localizedTitle(): string
    {
        return app()->getLocale() === 'fil' && filled($this->title_fil) ? $this->title_fil : $this->title;
    }

    public function localizedBody(): string
    {
        return app()->getLocale() === 'fil' && filled($this->body_fil) ? $this->body_fil : $this->body;
    }

    /**
     * First sentence or so, for cards and link previews.
     */
    public function excerpt(int $length = 160): string
    {
        return Str::limit(preg_replace('/\s+/', ' ', $this->localizedBody()), $length);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
