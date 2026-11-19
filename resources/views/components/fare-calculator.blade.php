{{-- Fare calculator: pick direction, from, to and bus type; the fare shows at
     once. Every fare was worked out on the server (FareMatrix), so this only
     looks numbers up. Without JavaScript the form opens the fare page. --}}
@props(['matrices', 'type' => 'all', 'route' => null, 'from' => null, 'to' => null])
@php
    $first = collect($matrices)->firstWhere('id', $route) ?? collect($matrices)->first();
    $labels = ['ordinary' => __('Ordinary bus'), 'aircon' => __('Aircon bus')];
@endphp
@if ($first)
<form {{ $attributes->merge(['class' => 'fare-calc']) }} method="GET" action="{{ route('fares') }}" data-fare-calc>
    <script type="application/json" data-fare-data>{!! json_encode(['matrices' => array_values($matrices), 'labels' => $labels, 'student' => __('₱:amount student, senior or PWD', ['amount' => '__AMOUNT__']), 'km' => __(':km km', ['km' => '__KM__'])], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <div class="fare-calc-fields">
        <x-ui.select :label="__('Direction')" name="route" :options="collect($matrices)->pluck('name', 'id')->all()" :selected="$first['id']" data-fc="route" />
        <x-ui.select :label="__('From')" name="from" :options="collect($first['stops'])->slice(0, -1)->pluck('name', 'id')->all()" :selected="$from" data-fc="from" />
        <x-ui.select :label="__('To')" name="to" :options="collect($first['stops'])->slice(1)->pluck('name', 'id')->all()" :selected="$to ?? collect($first['stops'])->last()['id']" data-fc="to" />
        <fieldset class="fieldset">
            <legend class="field-label">{{ __('Bus type') }}</legend>
            <div class="segmented">
                @foreach (['all' => __('All'), 'aircon' => __('Aircon'), 'ordinary' => __('Ordinary')] as $value => $label)
                    <label><input class="choice-input" type="radio" name="type" value="{{ $value }}" @checked($type === $value) data-fc="type"><span class="segment">{{ $label }}</span></label>
                @endforeach
            </div>
        </fieldset>
    </div>
    <output class="fare-calc-result" data-fc="result" aria-live="polite"></output>
    <noscript><x-ui.button type="submit" block>{{ __('Show the fare') }}</x-ui.button></noscript>
</form>
@endif
