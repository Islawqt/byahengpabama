<?php

use App\Services\FareCalculator;
use Tests\TestCase;

uses(TestCase::class);

test('fares are the per-km rate', function () {
    $fares = new FareCalculator;

    expect($fares->regular(28))->toBe(68.6)
        ->and($fares->regular(92))->toBe(225.4)
        ->and($fares->discounted(92))->toBe(180.32);
});

test('short trips pay the minimum fare', function () {
    $fares = new FareCalculator;

    expect($fares->regular(2))->toBe(12.0)
        ->and($fares->discounted(2))->toBe(9.6);
});
