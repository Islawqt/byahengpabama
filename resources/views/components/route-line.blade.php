@props([
    'route',                 // BusRoute with checkpoints
    'positions' => collect(), // BusPosition[] on this route
    'highlight' => null,     // checkpoint id: the passenger's stop
    'to' => null,            // checkpoint id: where they get off (their trip is highlighted)
])
@php
    $tracker = app(\App\Services\BusTracker::class);
    $stops = $route->checkpoints->values();
    $count = max(1, $stops->count());
    // Stops are evenly spaced; a bus at stop index p sits at (p + 0.5) / count.
    $at = fn (float $p) => round(($p + 0.5) / $count * 100, 2);
    $fromIndex = $highlight ? $stops->search(fn ($s) => $s->id === $highlight) : false;
    $toIndex = $to ? $stops->search(fn ($s) => $s->id === $to) : false;
    $trip = $fromIndex !== false && $toIndex !== false && $toIndex > $fromIndex;
    $markers = $positions->map(fn ($p) => ['position' => $p, 'progress' => $tracker->progress($p)])
        ->filter(fn ($m) => $m['progress'] !== null)
        ->values();

    // Drawn like a metro map: the line steps one lane sideways for the middle
    // third of the stops and back again. Two gentle 45-degree bends, no more:
    // it is one national road, not a network. Must match --row and --lane in
    // the CSS (52 px and 20 px).
    $row = 52;
    $step = 20;
    $lane = fn (int $i) => $count >= 5 && $i >= intdiv($count, 3) && $i < $count - intdiv($count, 3) ? 1 : 0;
    // The whole line, and (when a trip is chosen) the stretch the passenger rides.
    $pathFor = function (int $first, int $last) use ($stops, $lane, $row, $step) {
        $path = '';
        foreach ($stops as $i => $stop) {
            if ($i < $first || $i > $last) {
                continue;
            }
            $x = $lane($i) * $step;
            $y = $row * ($i + 0.5);
            if ($i === $first) {
                $path = "M{$x} {$y}";
                continue;
            }
            $prev = $lane($i - 1) * $step;
            if ($prev !== $x) {
                $mid = $y - $row / 2;
                $half = abs($x - $prev) / 2;
                $path .= ' V'.($mid - $half)." L{$x} ".($mid + $half);
            }
            $path .= " V{$y}";
        }

        return $path;
    };
    $path = '';
    foreach ($stops as $i => $stop) {
        $x = $lane($i) * $step;
        $y = $row * ($i + 0.5);
        if ($i === 0) {
            $path = "M{$x} {$y}";
            continue;
        }
        $from = $lane($i - 1) * $step;
        if ($from !== $x) {
            $mid = $y - $row / 2;
            $half = abs($x - $from) / 2;
            $path .= ' V'.($mid - $half)." L{$x} ".($mid + $half);
        }
        $path .= " V{$y}";
    }
@endphp
<div {{ $attributes->merge(['class' => 'route-line'.($trip ? ' has-trip' : '')]) }}>
    <svg class="route-path" width="{{ $step + 8 }}" height="{{ $row * $count }}" aria-hidden="true" focusable="false"><path d="{{ $path }}" pathLength="1"/>@if ($trip)<path class="route-trip" d="{{ $pathFor($fromIndex, $toIndex) }}"/>@endif</svg>
    <ol class="route-stops">
        @foreach ($stops as $i => $stop)
            @php($onTrip = $trip && $i >= $fromIndex && $i <= $toIndex)
            <li class="route-stop {{ $highlight === $stop->id ? 'is-here' : '' }} {{ $onTrip ? 'is-trip' : '' }} {{ $trip && $toIndex === $i ? 'is-dest' : '' }}" style="--at-lane: {{ $lane($i) }}; --i: {{ $i }}">
                <span class="route-dot" aria-hidden="true"></span>
                <span class="route-name">{{ $stop->name }}</span>
                @if ($highlight === $stop->id)<span class="route-here">{{ __('You are here') }}</span>@endif
                @if ($trip && $toIndex === $i)<span class="route-here route-dest">{{ __('Get off here') }}</span>@endif
            </li>
        @endforeach
    </ol>
    <div class="route-buses" aria-hidden="true">
        @foreach ($markers as $n => $marker)
            {{-- The name lets the marker glide to its new place when the data updates. --}}
            <span class="route-bus route-bus-{{ $marker['position']->status }} {{ $trip && $marker['progress'] > $fromIndex ? 'is-past' : '' }}" style="--at: {{ $at($marker['progress']) }}%; --n: {{ $n }}; view-transition-name: mark-{{ $marker['position']->bus->id }}" data-bus="{{ $marker['position']->bus->id }}" title="{{ $marker['position']->bus->label() }}">
                <x-ui.icon name="bus" /><span>{{ $marker['position']->bus->number }}</span>
            </span>
        @endforeach
    </div>
    @if ($markers->isNotEmpty())
        <p class="visually-hidden">
            @foreach ($markers as $marker)
                {{ __(':bus near :stop.', ['bus' => $marker['position']->bus->label(), 'stop' => $marker['position']->checkpoint->name]) }}
            @endforeach
        </p>
    @endif
</div>
