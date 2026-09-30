@props(['label', 'value', 'tone' => null, 'hint' => null]) {{-- tone: ok | danger --}}
<div {{ $attributes->merge(['class' => 'tile'.($tone ? ' stat-'.$tone : '')]) }}>
    <p class="stat-value">{{ $value }}</p>
    <p class="stat-label">{{ $label }}</p>
    @if ($hint)<p class="field-hint mt-1">{{ $hint }}</p>@endif
</div>
