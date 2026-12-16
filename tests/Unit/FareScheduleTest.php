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

test('the fare and the discounted fare are each rounded once, from the exact fare', function () {
    // 7 km: 12 + 2 × 2.20 = 16.40; discounted 16.40 × 0.8 = 13.12 (as on the LTFRB guide:
    // the discount is taken before rounding, not from the rounded fare)
    expect(schedule('quarter')->fare(7))->toBe(16.5)            // nearest 0.25
        ->and(schedule('quarter')->discountedFare(7))->toBe(13.0)  // 13.12 → 13.00
        ->and(schedule('peso')->fare(7))->toBe(16.0)
        ->and(schedule('peso')->discountedFare(7))->toBe(13.0);    // 13.12 → 13
});

test('the September 2026 Super Deluxe guide: ₱2.70 a km, ₱2.16 discounted, nearest 25 centavos', function () {
    $row = collect(\App\Support\ProvincialFares::rows())->firstWhere('bus_class', 'super_deluxe');
    $s = new \App\Models\FareSchedule($row);
    // Rows read off the posted guide: km => [regular, student/elderly/PWD]
    foreach ([5 => [13.5, 10.75], 15 => [40.5, 32.5], 35 => [94.5, 75.5], 140 => [378.0, 302.5], 245 => [661.5, 529.25], 600 => [1620.0, 1296.0]] as $km => [$regular, $discounted]) {
        expect($s->fare($km))->toBe($regular)->and($s->discountedFare($km))->toBe($discounted);
    }
});
