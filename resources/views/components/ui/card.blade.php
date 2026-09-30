@props(['title' => null, 'subtitle' => null, 'flush' => false, 'as' => 'section'])
<{{ $as }} {{ $attributes->merge(['class' => 'card'.($flush ? ' card-flush' : '')]) }}>
    @if ($title || isset($actions))
        <header class="card-header">
            <div>
                @if ($title)<h2 class="card-title">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="card-subtitle">{{ $subtitle }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </header>
    @endif
    {{ $slot }}
</{{ $as }}>
