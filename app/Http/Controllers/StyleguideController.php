<?php

namespace App\Http\Controllers;

use App\Services\BusPosition;
use App\Support\Design\DesignTokens;
use Illuminate\View\View;

class StyleguideController extends Controller
{
    /**
     * What each colour token is for, in display order.
     */
    private const USES = [
        'canvas' => 'Page background',
        'surface' => 'Cards, inputs, header',
        'surface-2' => 'Hover, segmented control track',
        'ink' => 'Main text',
        'ink-2' => 'Secondary text, labels',
        'ink-3' => 'Placeholders, faintest text',
        'border' => 'Dividers, card edges',
        'border-strong' => 'Input and button outlines',
        'brand' => 'Primary button fill',
        'brand-hover' => 'Primary button hover',
        'brand-ink' => 'Text on the primary button',
        'brand-text' => 'Links and brand-coloured text',
        'brand-tint' => 'Selected tile background',
        'focus' => 'Keyboard focus ring',
        'autofill-bg' => 'Inputs the browser filled in (saved logins)',
        'ok' => 'In transit, success',
        'ok-bg' => 'In transit, success (background)',
        'warn' => 'Incoming, warning',
        'warn-bg' => 'Incoming, warning (background)',
        'info' => 'At terminal, information',
        'info-bg' => 'At terminal, information (background)',
        'neutral' => 'Arrived, no report',
        'neutral-bg' => 'Arrived, no report (background)',
        'danger' => 'Alerts and errors',
        'danger-bg' => 'Alerts and errors (background)',
    ];

    public function __invoke(): View
    {
        // A design reference for developers, not for visitors.
        abort_unless(app()->environment(['local', 'testing']), 404);

        $tokens = DesignTokens::load();

        return view('styleguide', [
            'themes' => $tokens->themes,
            'uses' => self::USES,
            'contrast' => $tokens->report(),
            'statuses' => [
                BusPosition::IN_TRANSIT,
                BusPosition::INCOMING,
                BusPosition::AT_TERMINAL,
                BusPosition::ARRIVED,
                BusPosition::NO_REPORT,
            ],
        ]);
    }
}
