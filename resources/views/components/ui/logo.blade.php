@props(['height' => 36])
@php
    // SVG at every size. Headers (40 px and under) use a lighter copy with
    // simpler shading, which looks the same that small and keeps passenger
    // pages light; bigger logos (the login page) use the full-detail one.
    $name = $height > 40 ? 'pabama-logo.svg' : 'pabama-logo-small.svg';
    static $sizes = [];
    if (! array_key_exists($name, $sizes)) {
        $file = public_path('images/'.$name);
        preg_match('/viewBox="0 0 ([\d.]+) ([\d.]+)"/', is_file($file) ? (string) file_get_contents($file, length: 512) : '', $m);
        $sizes[$name] = $m ? [(float) $m[1], (float) $m[2]] : false;
    }
    $size = $sizes[$name];
@endphp
@if ($size)
    <span {{ $attributes->merge(['class' => 'logo-tile']) }}>
        <img src="{{ asset('images/'.$name) }}" alt="Pabama"
             width="{{ (int) round($size[0] * $height / $size[1]) }}" height="{{ $height }}" decoding="async">
        <img class="logo-dark" src="{{ asset('images/'.str_replace('.svg', '-dark.svg', $name)) }}" alt="Pabama"
             width="{{ (int) round($size[0] * $height / $size[1]) }}" height="{{ $height }}" decoding="async">
    </span>
@else
    {{-- If the logo file is missing: the bus mark. --}}
    <span {{ $attributes->merge(['class' => 'logo-tile']) }} role="img" aria-label="Pabama" style="height: {{ $height + 6 }}px; align-items: center; color: var(--brand-text)">
        <x-ui.icon name="bus" style="width: {{ $height }}px; height: {{ $height }}px" />
    </span>
@endif
