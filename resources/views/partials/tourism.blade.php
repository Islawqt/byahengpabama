{{-- Tourism highlights: three official Province of Bukidnon pages, opened in a
     new tab. No photos (we have no rights to them). Home only.
     layout "rows": phones, between the four tiles and Lite mode.
     layout "cards": computers, the Tourism slide of Highlights. --}}
@php
    $places = [
        ['title' => __('Places of interest'), 'url' => 'https://bukidnon.gov.ph/places-of-interest-2/'],
        ['title' => 'Kaamulan Festival', 'url' => 'https://bukidnon.gov.ph/kaamulan-festival/'],
        ['title' => __('How to get here'), 'url' => 'https://bukidnon.gov.ph/how-to-get-here/'],
    ];
@endphp
@if (($layout ?? 'rows') === 'rows')
    <section class="tour-rows phone-only" aria-labelledby="tour-rows-h">
        <h2 id="tour-rows-h" class="tour-rows-title">{{ __('Tourism highlights') }}</h2>
        @foreach ($places as $place)
            <a class="tour-row" href="{{ $place['url'] }}" target="_blank" rel="noopener">
                <span class="tour-row-text"><b>{{ $place['title'] }}</b><small>{{ __('Province of Bukidnon') }}</small></span>
                <x-ui.icon name="arrow-right" class="tour-out" />
                <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
            </a>
        @endforeach
    </section>
@else
    <ul class="hl-grid">
        @foreach ($places as $place)
            <li>
                <a class="card hl-card" href="{{ $place['url'] }}" target="_blank" rel="noopener">
                    <span class="hl-kind">Bukidnon</span>
                    <span class="hl-title">{{ $place['title'] }}</span>
                    <span class="hl-foot hl-out">{{ __('Official Bukidnon tourism page') }}<x-ui.icon name="arrow-right" class="tour-out" /><span class="sr-only">{{ __('(opens in a new tab)') }}</span></span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
