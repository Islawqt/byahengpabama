@props([
    'route',                 // BusRoute with checkpoints
    'positions' => collect(), // BusPosition[] on this route
    'highlight' => null,     // checkpoint id: the passenger's stop
])
@php
    $tracker = app(\App\Services\BusTracker::class);
    $stops = $route->checkpoints->values();
    $count = max(1, $stops->count());
    // Stops are evenly spaced; a bus at stop index p sits at (p + 0.5) / count.
    $at = fn (float $p) => round(($p + 0.5) / $count * 100, 2);
    $markers = $positions->map(fn ($p) => ['position' => $p, 'progress' => $tracker->progress($p)])
        ->filter(fn ($m) => $m['progress'] !== null)
        ->values();
@endphp
<div {{ $attributes->merge(['class' => 'route-line']) }} style="--stops: {{ $count }}">
    <ol class="route-stops">
        @foreach ($stops as $stop)
            <li class="route-stop {{ $highlight === $stop->id ? 'is-here' : '' }}">
                <span class="route-dot" aria-hidden="true"></span>
                <span class="route-name">{{ $stop->name }}</span>
                @if ($highlight === $stop->id)<span class="route-here">{{ __('You are here') }}</span>@endif
            </li>
        @endforeach
    </ol>
    <div class="route-buses" aria-hidden="true">
        @foreach ($markers as $marker)
            <span class="route-bus route-bus-{{ $marker['position']->status }}" style="--at: {{ $at($marker['progress']) }}%" data-bus="{{ $marker['position']->bus->id }}" title="{{ $marker['position']->bus->label() }}">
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
