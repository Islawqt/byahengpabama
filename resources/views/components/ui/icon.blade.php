@props(['name', 'animate' => false])
@php
    // 24px line icons from PulsoIcon (pulsoicon.com, ISC; public/licenses/pulsoicon.txt),
    // made by scripts/pulso-icons.mjs. Decorative: always aria-hidden.
    // `animate`: the icon plays its PulsoIcon motion once when the page opens
    // and again when its button or link is tapped (resources/js/icon-motion.js).
    [$pulso, $inner] = \App\Support\Icons::get($name);
@endphp
<svg {{ $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false', 'class' => 'pulsoicon']) }} @if ($animate && $pulso) data-icon-play="{{ $name }}" @endif viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="overflow:visible">{!! $inner !!}</svg>
