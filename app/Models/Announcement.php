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
    /**
     * Category names, default first (Admin › Bulletins › Categories).
     *
     * @return list<string>
     */
    public static function categories(): array
    {
        return AnnouncementCategory::byName()->keys()->all();
    }

    protected $fillable = [
        'bus_number',
        'title',
        'title_fil',
        'title_ceb',
        'body',
        'body_fil',
        'body_ceb',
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
     * The Tagalog or Bisaya version when the page is in that language and one
     * was written; otherwise the English.
     */
    public function localizedTitle(): string
    {
        return $this->inLocale('title');
    }

    public function localizedBody(): string
    {
        return $this->inLocale('body');
    }

    private function inLocale(string $field): string
    {
        $locale = app()->getLocale();
        $version = in_array($locale, ['fil', 'ceb'], true) ? $this->{$field.'_'.$locale} : null;

        return filled($version) ? $version : $this->{$field};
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
