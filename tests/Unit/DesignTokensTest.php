<?php

use App\Support\Design\Contrast;
use App\Support\Design\DesignTokens;
use Tests\TestCase;

uses(TestCase::class);

test('the contrast formula matches known values', function () {
    expect(Contrast::ratio('#000000', '#FFFFFF'))->toBe(21.0)
        ->and(Contrast::ratio('#FFFFFF', '#FFFFFF'))->toBe(1.0)
        ->and(Contrast::ratio('#767676', '#FFFFFF'))->toBe(4.54);
});

test('every colour pair passes WCAG AA in both themes', function () {
    $failures = collect(DesignTokens::load()->report())
        ->flatMap(fn (array $row) => collect(['light', 'dark'])
            ->filter(fn ($theme) => $row[$theme] < $row['min'])
            ->map(fn ($theme) => "{$theme}: --{$row['fg']} on --{$row['bg']} is {$row[$theme]}:1, needs {$row['min']}:1 ({$row['use']})"))
        ->values();

    expect($failures->all())->toBe([]);
});

test('both themes define the same colour tokens', function () {
    $themes = DesignTokens::load()->themes;

    expect(array_keys($themes['dark']))->toEqualCanonicalizing(array_keys($themes['light']));
});

test('the no-JavaScript dark block matches the dark theme exactly', function () {
    $themes = DesignTokens::load()->themes;

    expect($themes['dark-no-js'])->toBe($themes['dark']);
});
