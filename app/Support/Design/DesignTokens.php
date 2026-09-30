<?php

namespace App\Support\Design;

/**
 * Reads the colour tokens from resources/css/tokens.css so the contrast test
 * and the styleguide check the real values, not a copy.
 */
final class DesignTokens
{
    public const TEXT = 4.5;

    public const UI = 3.0;

    /**
     * Foreground / background pairs used in the UI, with the WCAG AA minimum:
     * 4.5:1 for text, 3:1 for component edges and focus rings.
     *
     * @var list<array{0: string, 1: string, 2: float, 3: string}>
     */
    public const PAIRS = [
        ['ink', 'canvas', self::TEXT, 'Body text on the page'],
        ['ink', 'surface', self::TEXT, 'Body text on cards'],
        ['ink', 'surface-2', self::TEXT, 'Text on hovered/zebra rows'],
        ['ink-2', 'canvas', self::TEXT, 'Secondary text on the page'],
        ['ink-2', 'surface', self::TEXT, 'Secondary text on cards'],
        ['ink-2', 'surface-2', self::TEXT, 'Secondary text on rows'],
        ['ink-3', 'canvas', self::TEXT, 'Faintest text on the page'],
        ['ink-3', 'surface', self::TEXT, 'Faintest text on cards'],
        ['brand-text', 'canvas', self::TEXT, 'Links on the page'],
        ['brand-text', 'surface', self::TEXT, 'Links on cards'],
        ['brand-ink', 'brand', self::TEXT, 'Primary button label'],
        ['brand-ink', 'brand-hover', self::TEXT, 'Primary button label (hover)'],
        ['ink', 'brand-tint', self::TEXT, 'Text in a selected tile'],
        ['brand-text', 'brand-tint', self::TEXT, 'Brand text in a selected tile'],
        ['ok', 'ok-bg', self::TEXT, 'Status: in transit / success'],
        ['warn', 'warn-bg', self::TEXT, 'Status: incoming / warning'],
        ['info', 'info-bg', self::TEXT, 'Status: at terminal / info'],
        ['neutral', 'neutral-bg', self::TEXT, 'Status: arrived / no report'],
        ['danger', 'danger-bg', self::TEXT, 'Status: alert / error'],
        ['danger', 'surface', self::TEXT, 'Field error text'],
        ['ink', 'surface', self::TEXT, 'Typed text in inputs'],
        ['ink-3', 'surface', self::TEXT, 'Input placeholder'],
        ['ink', 'autofill-bg', self::TEXT, 'Browser-autofilled input text'],
        ['ink-3', 'surface-2', self::TEXT, 'Disabled input text'],
        ['focus', 'autofill-bg', self::UI, 'Focus ring on an autofilled input'],
        ['danger', 'canvas', self::TEXT, 'Error text on the page'],
        ['ok', 'surface', self::TEXT, 'Success text on cards'],
        ['border-strong', 'surface', self::UI, 'Input and button outlines'],
        ['border-strong', 'canvas', self::UI, 'Outlines on the page'],
        ['focus', 'surface', self::UI, 'Keyboard focus ring on cards'],
        ['focus', 'canvas', self::UI, 'Keyboard focus ring on the page'],
        ['brand', 'surface', self::UI, 'Primary button edge on cards'],
        ['brand', 'canvas', self::UI, 'Primary button edge on the page'],
        ['brand', 'brand-tint', self::UI, 'Selected tile border'],
    ];

    /**
     * @param  array<string, array<string, string>>  $themes
     */
    private function __construct(public readonly array $themes) {}

    public static function load(?string $path = null): self
    {
        $css = file_get_contents($path ?? resource_path('css/tokens.css'));

        return new self([
            'light' => self::colours(self::block($css, ':root {')),
            'dark' => self::colours(self::block($css, ':root[data-theme="dark"] {')),
            'dark-no-js' => self::colours(self::block($css, ':root:not([data-theme]) {')),
        ]);
    }

    /**
     * Every pair with its ratio in each theme.
     *
     * @return list<array{fg: string, bg: string, min: float, use: string, light: float, dark: float}>
     */
    public function report(): array
    {
        return array_map(fn (array $pair) => [
            'fg' => $pair[0],
            'bg' => $pair[1],
            'min' => $pair[2],
            'use' => $pair[3],
            'light' => Contrast::ratio($this->themes['light'][$pair[0]], $this->themes['light'][$pair[1]]),
            'dark' => Contrast::ratio($this->themes['dark'][$pair[0]], $this->themes['dark'][$pair[1]]),
        ], self::PAIRS);
    }

    private static function block(string $css, string $opening): string
    {
        $start = strpos($css, $opening);

        if ($start === false) {
            throw new \RuntimeException("tokens.css has no \"{$opening}\" block.");
        }

        $start += strlen($opening);

        return substr($css, $start, strpos($css, '}', $start) - $start);
    }

    /**
     * @return array<string, string>
     */
    private static function colours(string $block): array
    {
        preg_match_all('/--([a-z0-9-]+):\s*(#[0-9A-Fa-f]{3,6}|transparent)\s*;/', $block, $matches, PREG_SET_ORDER);

        return collect($matches)->mapWithKeys(fn (array $m) => [$m[1] => strtoupper($m[2])])->all();
    }
}
