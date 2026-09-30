<?php

use App\Models\FareSchedule;
use Tests\TestCase;

uses(TestCase::class);

function schedule(string $rounding = 'none'): FareSchedule
{
    return new FareSchedule([
        'bus_class' => 'ordinary',
        'base_fare' => 12,
        'base_km' => 5,
        'rate_per_succeeding_km' => 2.20,
        'discount_rate' => 0.20,
        'rounding' => $rounding,
    ]);
}

test('trips within the base distance pay the base fare', function () {
    expect(schedule()->fare(0))->toBe(12.0)
        ->and(schedule()->fare(5))->toBe(12.0)
        ->and(schedule()->discountedFare(5))->toBe(9.6);
});

test('each km after the base distance adds the succeeding rate', function () {
    // 12 + (28 - 5) × 2.20 = 62.60; 12 + 87 × 2.20 = 203.40, 20% off = 162.72
    expect(schedule()->fare(28))->toBe(62.6)
        ->and(schedule()->fare(92))->toBe(203.4)
        ->and(schedule()->discountedFare(92))->toBe(162.72);
});

test('rounding applies to the fare, then to the discounted fare', function () {
    // 7 km: 12 + 2 × 2.20 = 16.40
    expect(schedule('quarter')->fare(7))->toBe(16.5)            // nearest 0.25
        ->and(schedule('quarter')->discountedFare(7))->toBe(13.25) // 16.50 × 0.8 = 13.20 → 13.25
        ->and(schedule('peso')->fare(7))->toBe(16.0)
        ->and(schedule('peso')->discountedFare(7))->toBe(13.0);    // 16 × 0.8 = 12.80 → 13
});
