{{-- Fare calculator, made for anyone: two plain questions (where you get on, where
     you get off), a swap button, and the bus type. The direction is worked out
     from the two stops. Every fare was worked out on the server (FareMatrix), so
     this only looks numbers up. Without JavaScript the form opens the fare page. --}}
@props(['matrices', 'type' => 'all', 'route' => null, 'from' => null, 'to' => null])
@php
    $first = collect($matrices)->firstWhere('id', $route) ?? collect($matrices)->first();
    // Only the bus classes Pabama runs (with a fare in force), in LTFRB order.
    $classes = app(\App\Services\FareCalculator::class)->classes();
    $labels = collect($classes)->mapWithKeys(fn ($c) => [$c->value => __(':type bus', ['type' => __($c->label())])])->all();
    // Every stop once, in the order of the first direction (CDO Agora Terminal → Kibawe).
    $stops = collect($matrices)->first() ? collect(collect($matrices)->first()['stops']) : collect();
    // No stop is picked until the passenger picks one, so no fare shows by default.
    $fromId = $from && $stops->contains('id', $from) ? $from : null;
    $toId = $to && $stops->contains('id', $to) ? $to : null;
    $text = [
        'matrices' => array_values($matrices),
        'labels' => $labels,
        'discount' => __('Student, senior or PWD'),
        'km' => __('about :km km', ['km' => '__KM__']),
        'same' => __('Pick a different stop to get off.'),
        'pick' => __('Choose where you get on and off to see the fare.'),
        'far' => __('You seem to be far from the Pabama route. Pick your stop from the list.'),
        'denied' => __('Location is off for this site. Turn it on in your browser settings, or pick your stop from the list.'),
        'failed' => __('Could not find your location. Pick your stop from the list.'),
        'finding' => __('Finding your location…'),
        'total' => __('Total for :count people'),
        'regular' => __('Regular'),
        'listFrom' => __('All fares from :stop'),
        'listHint' => __('To start from another stop, change “Where will you get on?” above.'),
        'listHead' => __('Going to'),
        'listRegular' => __('Regular'),
        'listDiscount' => __('Discounted'),
    ];
@endphp
@if ($first)
<form {{ $attributes->merge(['class' => 'fare-calc']) }} method="GET" action="{{ route('fares') }}" data-fare-calc>
    <script type="application/json" data-fare-data>{!! json_encode($text, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <input type="hidden" name="route" value="{{ $first['id'] }}" data-fc="route">
    <div class="fare-calc-fields">
        <div class="fare-calc-stops">
            <div class="fare-calc-on">
                <x-ui.select :label="__('Where will you get on?')" name="from" :options="$stops->pluck('name', 'id')->all()" :selected="$fromId" :placeholder="__('Choose a stop')" size="lg" data-fc="from" />
                <button type="button" class="locate-btn" data-fc="locate" hidden><x-ui.icon name="pin" /><span>{{ __('Use my location') }}</span></button>
                <p class="field-error locate-error" data-fc="locate-error" role="status" hidden></p>
            </div>
            <button type="button" class="fare-calc-swap" data-fc="swap" aria-label="{{ __('Switch the stops') }}" title="{{ __('Switch the stops') }}" hidden>
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4v16M4 8l4-4 4 4M16 20V4M12 16l4 4 4-4"/></svg>
            </button>
            <x-ui.select :label="__('Where will you get off?')" name="to" :options="$stops->pluck('name', 'id')->all()" :selected="$toId" :placeholder="__('Choose a stop')" size="lg" data-fc="to" />
        </div>
        <fieldset class="fieldset">
            <legend class="field-label">{{ __('Bus type') }}</legend>
            <div class="segmented">
                @foreach (['all' => count($classes) === 2 ? __('Both') : __('All')] + collect($classes)->mapWithKeys(fn ($c) => [$c->value => __($c->label())])->all() as $value => $label)
                    <label><input class="choice-input" type="radio" name="type" value="{{ $value }}" @checked($type === $value) data-fc="type"><span class="segment">{{ $label }}</span></label>
                @endforeach
            </div>
        </fieldset>
        {{-- How many are riding: the total is worked out below each fare. --}}
        <fieldset class="fieldset fare-people" data-fc="people" hidden>
            <legend class="field-label">{{ __('How many are riding?') }}</legend>
            @foreach (['regular' => [__('Regular'), __('Full fare'), 1], 'discount' => [__('Student, senior or PWD'), __('20% off, show your ID'), 0]] as $key => [$label, $note, $start])
                <div class="people-row">
                    <span class="people-label">{{ $label }}<small>{{ $note }}</small></span>
                    <span class="stepper">
                        <button type="button" class="stepper-btn" data-step="-1" data-for="{{ $key }}" aria-label="{{ __('One less') }}: {{ $label }}">−</button>
                        <output class="stepper-value num" data-count="{{ $key }}">{{ $start }}</output>
                        <button type="button" class="stepper-btn" data-step="1" data-for="{{ $key }}" aria-label="{{ __('One more') }}: {{ $label }}">+</button>
                    </span>
                </div>
            @endforeach
        </fieldset>
    </div>
    <output class="fare-calc-result" data-fc="result" aria-live="polite"></output>
    <noscript><x-ui.button type="submit" block>{{ __('Show the fare') }}</x-ui.button></noscript>
</form>
@endif
