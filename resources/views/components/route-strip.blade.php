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

    // Buses close together would cover each other's labels: lift every other
    // one of a close pair onto a second row above the line.
    $rows = [];
    $lastAt = [-100, -100];
    foreach ($markers->sortBy('progress') as $n => $m) {
        $pos = $m['progress'] / $last * 100;
        $row = $pos - $lastAt[0] >= 16 ? 0 : ($pos - $lastAt[1] >= 16 ? 1 : 0);
        $rows[$n] = $row;
        $lastAt[$row] = $pos;
    }
    $twoRows = in_array(1, $rows, true);
@endphp
<div {{ $attributes->merge(['class' => 'route-strip'.($twoRows ? ' has-two-rows' : '')]) }}>
    <div class="strip-track" aria-hidden="true">
        <span class="strip-line"></span>
        @foreach ($markers as $n => $marker)
            <span class="strip-bus strip-bus-{{ $marker['position']->status }} {{ ($rows[$n] ?? 0) ? 'is-raised' : '' }}" style="--at: {{ round($marker['progress'] / $last * 100, 2) }}%; view-transition-name: strip-{{ $marker['position']->bus->id }}" title="{{ $marker['position']->bus->label() }}">
                <x-ui.icon name="bus" /><span>{{ $marker['position']->bus->number }}</span>
            </span>
        @endforeach
    </div>
    <ol class="strip-stops">
        {{-- Waiting sheds are dots only; named stops alternate rows (is-low) so names never touch. --}}
        @php($named = 0)
        @foreach ($stops as $i => $stop)
            @php($end = $i === 0 || $i === $stops->count() - 1)
            @php($shed = ! $end && $stop->is_shed)
            <li class="strip-stop {{ $end ? 'is-end' : '' }} {{ $shed ? 'is-shed' : '' }} {{ ! $shed && $named++ % 2 === 1 ? 'is-low' : '' }}" style="--at: {{ round($i / $last * 100, 2) }}%">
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
