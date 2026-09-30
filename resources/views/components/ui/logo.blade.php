@props(['height' => 36])
@php
    // Small copies made by scripts/make-icons.php; width comes from the file
    // so the page never jumps when it loads.
    static $size = null;
    $file = public_path('images/pabama-logo-48.png');
    $size ??= is_file($file) ? getimagesize($file) : false;
@endphp
@if ($size)
    <span {{ $attributes->merge(['class' => 'logo-tile']) }}>
        <img src="{{ asset('images/pabama-logo-48.png') }}" srcset="{{ asset('images/pabama-logo-48.png') }} 1x, {{ asset('images/pabama-logo-96.png') }} 2x"
             alt="Pabama" width="{{ (int) round($size[0] * $height / $size[1]) }}" height="{{ $height }}" decoding="async">
    </span>
@else
    {{-- Until the logo file is added: the bus mark. --}}
    <span {{ $attributes->merge(['class' => 'logo-tile']) }} role="img" aria-label="Pabama" style="height: {{ $height + 6 }}px; align-items: center; color: var(--brand-text)">
        <x-ui.icon name="bus" style="width: {{ $height }}px; height: {{ $height }}px" />
    </span>
@endif
