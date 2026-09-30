@props([
    'variant' => 'primary',   // primary | secondary | quiet | danger
    'size' => null,           // sm | lg
    'href' => null,
    'type' => 'button',
    'block' => false,
    'icon' => null,
    'iconAfter' => null,
])
@php
    $classes = collect(['btn', 'btn-'.$variant, $size ? 'btn-'.$size : null, $block ? 'btn-block' : null])->filter()->join(' ');
@endphp
@if ($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-ui.icon :name="$icon" />@endif<span>{{ $slot }}</span>@if ($iconAfter)<x-ui.icon :name="$iconAfter" />@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-ui.icon :name="$icon" />@endif<span>{{ $slot }}</span>@if ($iconAfter)<x-ui.icon :name="$iconAfter" />@endif</button>
@endif
