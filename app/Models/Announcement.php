<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A bulletin board post in English, optionally with Tagalog and Bisaya
 * versions (announcement_translations), in one category (announcement_categories).
 *
 * `category`, `title_fil`, `title_ceb`, `body_fil` and `body_ceb` still read and
 * write like columns, but they live in those two tables.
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
        'announcement_category_id',
        'is_pinned',
        'published_at',
        'expires_at',
        'created_by',
    ];

    /** Loaded with every post: both are tiny and used on every card. */
    protected $with = ['translations'];

    /** Language versions waiting for the post to be saved. @var array<string, array<string, ?string>> */
    private array $pendingTranslations = [];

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

    public function announcementCategory(): BelongsTo
    {
        return $this->belongsTo(AnnouncementCategory::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(AnnouncementTranslation::class);
    }

    /** Only posts in the category with this name. */
    public function scopeInCategory(Builder $query, string $name): void
    {
        $query->where('announcement_category_id', AnnouncementCategory::idFor($name));
    }

    /** The category's name (set it by name too). */
    protected function category(): Attribute
    {
        return Attribute::make(
            get: fn () => AnnouncementCategory::nameFor($this->announcement_category_id),
            set: fn (?string $name) => ['announcement_category_id' => AnnouncementCategory::idFor((string) $name)],
        );
    }

    protected function titleFil(): Attribute
    {
        return $this->translated('fil', 'title');
    }

    protected function titleCeb(): Attribute
    {
        return $this->translated('ceb', 'title');
    }

    protected function bodyFil(): Attribute
    {
        return $this->translated('fil', 'body');
    }

    protected function bodyCeb(): Attribute
    {
        return $this->translated('ceb', 'body');
    }

    private function translated(string $locale, string $field): Attribute
    {
        return Attribute::make(
            get: fn () => array_key_exists($field, $this->pendingTranslations[$locale] ?? [])
                ? $this->pendingTranslations[$locale][$field]
                : $this->translations->firstWhere('locale', $locale)?->{$field},
            set: function (?string $value) use ($locale, $field) {
                $this->pendingTranslations[$locale][$field] = filled($value) ? $value : null;

                return [];
            },
        );
    }

    protected static function booted(): void
    {
        // Write the language versions once the post has an id.
        static::saved(function (self $post) {
            foreach ($post->pendingTranslations as $locale => $fields) {
                $row = $post->translations()->firstOrNew(['locale' => $locale]);
                $row->fill($fields);
                blank($row->title) && blank($row->body) ? ($row->exists && $row->delete()) : $row->save();
            }
            $post->pendingTranslations = [];
            $post->unsetRelation('translations');
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
