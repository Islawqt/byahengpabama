@props(['height' => 36, 'vector' => false])
@php
    // Small copies made by scripts/make-icons.php; width comes from the file
    // so the page never jumps when it loads. `vector` uses the SVG instead,
    // which stays sharp at large sizes (e.g. the login page).
    static $sizes = [];
    $svg = public_path('images/pabama-logo.svg');
    $png = public_path('images/pabama-logo-48.png');
    $useSvg = $vector && is_file($svg);
    $file = $useSvg ? $svg : $png;
    if (! array_key_exists($file, $sizes)) {
        if ($useSvg) {
            preg_match('/viewBox="0 0 ([\d.]+) ([\d.]+)"/', (string) file_get_contents($svg, length: 512), $m);
            $sizes[$file] = $m ? [(float) $m[1], (float) $m[2]] : false;
        } else {
            $sizes[$file] = is_file($png) ? getimagesize($png) : false;
        }
    }
    $size = $sizes[$file];
@endphp
@if ($size && $useSvg)
    <span {{ $attributes->merge(['class' => 'logo-tile']) }}>
        <img src="{{ asset('images/pabama-logo.svg') }}" alt="Pabama"
             width="{{ (int) round($size[0] * $height / $size[1]) }}" height="{{ $height }}" decoding="async">
    </span>
@elseif ($size)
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
