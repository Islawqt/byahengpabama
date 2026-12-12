<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * A category for bulletin posts. Posts point to it by id
 * (announcements.announcement_category_id), so a category in use cannot be removed.
 */
class AnnouncementCategory extends Model
{
    /** Badge colours an admin can pick. */
    public const TONES = ['neutral' => 'Grey', 'brand' => 'Red', 'info' => 'Blue', 'ok' => 'Green', 'warn' => 'Yellow'];

    /** Icons an admin can pick, shown on the home page cards. */
    public const ICONS = ['info' => 'Info', 'alert' => 'Alert', 'clock' => 'Clock', 'pin' => 'Pin', 'bus' => 'Bus', 'megaphone' => 'Megaphone', 'search' => 'Search'];

    /** Built in: always there after install. Lost and Found is the default for new posts. */
    public const BUILT_IN = [
        ['name' => 'Lost and Found', 'name_fil' => 'Nawala at Natagpuan', 'tone' => 'brand', 'icon' => 'search', 'is_default' => true],
        ['name' => 'Advisory', 'name_fil' => 'Abiso', 'tone' => 'warn', 'icon' => 'alert', 'is_default' => false],
        ['name' => 'Schedule', 'name_fil' => 'Iskedyul', 'tone' => 'info', 'icon' => 'clock', 'is_default' => false],
        ['name' => 'Fare Update', 'name_fil' => 'Pagbabago sa pamasahe', 'tone' => 'brand', 'icon' => 'info', 'is_default' => false],
        ['name' => 'Holiday', 'name_fil' => 'Holiday', 'tone' => 'ok', 'icon' => 'megaphone', 'is_default' => false],
        ['name' => 'Route Change', 'name_fil' => 'Pagbabago ng ruta', 'tone' => 'info', 'icon' => 'pin', 'is_default' => false],
    ];

    protected $fillable = ['name', 'name_fil', 'tone', 'icon', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    /** @var Collection<string, self>|null */
    private static ?Collection $cache = null;

    /** All categories by name, default first; built-ins if the table isn't there yet. */
    public static function byName(): Collection
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $rows = Schema::hasTable('announcement_categories')
            ? self::query()->orderByDesc('is_default')->orderBy('name')->get()
            : collect();

        // Before the reference data is seeded, the built-ins still work.
        if ($rows->isEmpty()) {
            $rows = collect(self::BUILT_IN)->map(fn (array $c) => new self($c));
        }

        return self::$cache = $rows->keyBy('name');
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    public static function defaultName(): string
    {
        return self::byName()->firstWhere('is_default', true)?->name ?? 'Lost and Found';
    }

    /** The id of the category with this name (null if there is none). */
    public static function idFor(string $name): ?int
    {
        return self::byName()->get($name)?->id;
    }

    /** The name of the category with this id. */
    public static function nameFor(?int $id): ?string
    {
        return $id === null ? null : self::byName()->firstWhere('id', $id)?->name;
    }

    public static function toneFor(?string $name): string
    {
        return self::byName()->get((string) $name)?->tone ?? 'neutral';
    }

    public static function iconFor(?string $name): string
    {
        return self::byName()->get((string) $name)?->icon ?? 'info';
    }

    /** The name in the page's language. */
    public static function label(?string $name): string
    {
        $category = self::byName()->get((string) $name);

        return app()->getLocale() === 'fil' && $category?->name_fil ? $category->name_fil : (string) $name;
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flush());
        static::deleted(fn () => self::flush());
    }
}
