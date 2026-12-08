@props(['values' => [], 'color' => 'var(--brand)'])
@php
    // A 7-day sparkline: the line draws itself once when the page opens.
    $values = array_values($values);
    $n = count($values);
    $max = max(1, ...($values ?: [0]));
    $w = 160; $h = 44;
    $points = collect($values)->map(fn ($v, $i) => [round($n > 1 ? $i / ($n - 1) * $w : 0, 1), round($h - 4 - $v / $max * ($h - 12), 1)]);
    $d = $points->isEmpty() ? '' : 'M'.$points->map(fn ($p) => $p[0].','.$p[1])->implode(' L');
@endphp
@if ($d)
    <svg class="spark" viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path class="area" d="{{ $d }} L{{ $w }},{{ $h }} L0,{{ $h }}Z" fill="{{ $color }}" />
        <path class="line" d="{{ $d }}" stroke="{{ $color }}" pathLength="1" />
    </svg>
@endif
