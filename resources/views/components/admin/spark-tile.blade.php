@props(['label', 'value', 'icon', 'values' => [], 'color' => 'var(--brand)', 'dark' => false, 'of' => null, 'hint' => null, 'i' => 0])
@php
    // Today against the same weekday a week ago is not available (7 days only),
    // so the change is today against the average of the six days before.
    $vals = array_values($values);
    $before = array_slice($vals, 0, -1);
    $avg = $before ? array_sum($before) / count($before) : 0;
    $todayVal = end($vals) ?: 0;
    $delta = $avg > 0 ? (int) round(($todayVal - $avg) / $avg * 100) : null;
@endphp
<div {{ $attributes->merge(['class' => 'spark-tile rise'.($dark ? ' is-dark' : '')]) }} style="--i: {{ $i }}">
    <p class="spark-label"><span class="spark-icon"><x-ui.icon :name="$icon" /></span>{{ $label }}</p>
    <p class="spark-value"><span data-watch="stat-{{ \Illuminate\Support\Str::slug($label) }}">{{ $value }}</span>@if ($of !== null) <small>of {{ $of }}</small>@endif</p>
    <p class="spark-hint">
        @if ($hint)
            {{ $hint }}
        @elseif ($delta !== null)
            <span class="spark-delta {{ $delta < 0 ? 'is-down' : '' }}">{{ $delta >= 0 ? '+' : '' }}{{ $delta }}%</span> vs the last 6 days
        @else
            Last 7 days
        @endif
    </p>
    <x-admin.spark :values="$values" :color="$color" />
</div>
