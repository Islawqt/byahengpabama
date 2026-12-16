<?php

namespace App\Models;

use App\Enums\BusClass;
use App\Enums\FareRounding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An LTFRB fare rule for one bus class: a base fare covering the first
 * base_km, plus a rate for each succeeding km.
 */
class FareSchedule extends Model
{
    protected $fillable = [
        'bus_class',
        'base_fare',
        'base_km',
        'rate_per_succeeding_km',
        'discount_rate',
        'rounding',
        'source_reference',
        'effective_date',
        'valid_until',
        'official_pdf_url',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'bus_class' => BusClass::class,
            'rounding' => FareRounding::class,
            'base_fare' => 'float',
            'base_km' => 'float',
            'rate_per_succeeding_km' => 'float',
            'discount_rate' => 'float',
            'effective_date' => 'date',
            'valid_until' => 'date',
        ];
    }

    /**
     * Always store the plain date (Y-m-d), so lookups and the unique index
     * behave the same on MySQL and SQLite.
     */
    protected function effectiveDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => $value === null ? null : Carbon::parse($value)->toDateString());
    }

    /**
     * The schedule in force for a class on a date (today by default).
     */
    public static function current(BusClass $class = BusClass::Ordinary, $on = null): ?self
    {
        return static::query()
            ->where('bus_class', $class)
            ->whereDate('effective_date', '<=', $on ?? today())
            // A schedule past its last day is no longer used.
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $on ?? today()))
            ->latest('effective_date')
            ->first();
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->whereDate('effective_date', '>', today());
    }

    /**
     * Regular fare: km <= base_km ? base_fare : base_fare + (km - base_km) × rate, then rounded.
     */
    public function fare(float $km): float
    {
        return $this->rounding->apply($this->unrounded($km));
    }

    /**
     * Students, senior citizens and PWDs: the discount is taken from the fare
     * before rounding, then rounded once, as on the LTFRB guide (Super Deluxe:
     * ₱2.16 × km, i.e. 80% of ₱2.70; 15 km = ₱32.40 → ₱32.50).
     */
    public function discountedFare(float $km): float
    {
        return $this->rounding->apply($this->unrounded($km) * (1 - $this->discount_rate));
    }

    /** base_fare for the first base_km, then the rate for each km after. */
    private function unrounded(float $km): float
    {
        return $km <= $this->base_km
            ? $this->base_fare
            : $this->base_fare + ($km - $this->base_km) * $this->rate_per_succeeding_km;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
