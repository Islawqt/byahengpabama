@props([
    'route',                  // BusRoute with checkpoints
    'positions' => collect(), // BusPosition[] on this route
])
{{-- The route in one line, for the top of the landing page: every stop as a dot,
     each bus where it was last reported. The full route line is further down. --}}
@php
    $tracker = app(\App\Services\BusTracker::class);
    $stops = $route->checkpoints->values();
    $last = max(1, $stops->count() - 1);
    $markers = $positions->map(fn ($p) => ['position' => $p, 'progress' => $tracker->progress($p)])
        ->filter(fn ($m) => $m['progress'] !== null)
        ->values();
@endphp
<div {{ $attributes->merge(['class' => 'route-strip']) }}>
    <div class="strip-track" aria-hidden="true">
        <span class="strip-line"></span>
        @foreach ($markers as $marker)
            <span class="strip-bus strip-bus-{{ $marker['position']->status }}" style="--at: {{ round($marker['progress'] / $last * 100, 2) }}%; view-transition-name: strip-{{ $marker['position']->bus->id }}" title="{{ $marker['position']->bus->label() }}">
                <x-ui.icon name="bus" /><span>{{ $marker['position']->bus->number }}</span>
            </span>
        @endforeach
    </div>
    <ol class="strip-stops">
        @foreach ($stops as $i => $stop)
            <li class="strip-stop {{ $i === 0 || $i === $stops->count() - 1 ? 'is-end' : '' }}" style="--at: {{ round($i / $last * 100, 2) }}%">
                <span class="strip-dot" aria-hidden="true"></span>
                <span class="strip-name">{{ $stop->name }}</span>
            </li>
        @endforeach
    </ol>
    @if ($markers->isNotEmpty())
        <p class="visually-hidden">
            @foreach ($markers as $marker)
                {{ __(':bus near :stop.', ['bus' => $marker['position']->bus->label(), 'stop' => $marker['position']->checkpoint->name]) }}
            @endforeach
        </p>
    @endif
</div>
