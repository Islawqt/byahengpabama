@props(['map', 'gps' => false])
{{-- The route map (Home and Track a bus). The slot is the line diagram shown
     instead when the phone saves data, is offline, or has no JavaScript. --}}
<div class="route-view-line">{{ $slot }}</div>
<div class="route-view-map">
    <script type="application/json" data-route-map-data>{!! json_encode($map + [
        't' => [
            'full' => __('Full route'),
            'buses' => __('Buses last reported here'),
            'none' => __('No bus reported here yet.'),
            'show' => __('Show buses coming here'),
            'here' => __('Your stop'),
            'tap' => $map['mode'] === 'next' ? __('Tap a stop to zoom in.') : __('Tap a bus or a stop for details.'),
            'next' => __('Next bus: :bus'),
            'seen' => __('Last seen at :stop, :ago'),
            'nobus' => __('No bus is coming to your stop yet.'),
            'legend' => __('Map key'),
            'lTerminal' => __('Terminal'), 'lStop' => __('Checkpoint'), 'lShed' => __('Waiting shed'), 'lBus' => __('Bus'),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <div class="route-map-slot" data-route-map></div>
    <div class="route-map-info" data-route-map-info aria-live="polite"></div>
    <p class="field-hint mt-2">{{ $gps ? __('Bus positions come from GPS on the bus. Without signal, the last checkpoint is shown.') : __('Bus positions between checkpoints are estimates.') }}</p>
</div>
