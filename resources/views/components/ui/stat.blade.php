@props(['label', 'value', 'tone' => null, 'hint' => null]) {{-- tone: ok | danger --}}
<div {{ $attributes->merge(['class' => 'tile'.($tone ? ' stat-'.$tone : '')]) }}>
    <p class="stat-value"><span data-watch="stat-{{ \Illuminate\Support\Str::slug($label) }}">{{ $value }}</span></p>
    <p class="stat-label">{{ $label }}</p>
    @if ($hint)<p class="field-hint mt-1">{{ $hint }}</p>@endif
</div>
