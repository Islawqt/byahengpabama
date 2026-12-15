{{-- Phone Home: a welcome first, like the PC Home: greeting, headline, the
     bus, one big "Track a bus" button, then Fares, News, Send a parcel and Lost something? (2 × 2).
     A passenger who picked a stop on Track a bus on an earlier visit also
     gets one small card with the next bus to that stop. Under 640px only. --}}
@php
    use App\Services\BusPosition;
    use App\Support\Duration;
    $p = $homeBus;
@endphp
<section class="phone-home phone-only" aria-labelledby="phone-title">
    <p class="stage-greeting">{{ $greeting }}</p>
    {{-- The page's one <h1> is the desktop hero; on phones this line is the heading. --}}
    <p id="phone-title" class="hero-title phone-title" role="heading" aria-level="1">{{ $headline }}</p>
    <p class="lede phone-lede">{{ $lede }}</p>

    <a class="stage-bus phone-photo" href="{{ route('passenger') }}" aria-label="{{ __('Track a bus') }}" tabindex="-1">
        {{-- Same files and sizes as the PC hero, so the phone loads them once. --}}
        <span class="stage-photo">
            <img class="stage-road-photo" src="{{ asset('images/pabama-road-800.webp') }}"
                srcset="{{ asset('images/pabama-road-560.webp') }} 560w, {{ asset('images/pabama-road-800.webp') }} 800w, {{ asset('images/pabama-road-1296.webp') }} 1296w, {{ asset('images/pabama-road-1728.webp') }} 1728w"
                sizes="(min-width: 640px) 990px, 90vw" width="1296" height="639" decoding="async" alt="">
            <img class="stage-bus-photo" src="{{ asset('images/pabama-bus-800.webp') }}"
                srcset="{{ asset('images/pabama-bus-560.webp') }} 560w, {{ asset('images/pabama-bus-800.webp') }} 800w, {{ asset('images/pabama-bus-1296.webp') }} 1296w, {{ asset('images/pabama-bus-1728.webp') }} 1728w"
                sizes="(min-width: 640px) 990px, 90vw" width="1296" height="639" decoding="async"
                alt="{{ __('A Pabama double-decker bus') }}">
        </span>
    </a>

    {{-- A plain button; when tapped, a little road scene rides in while the next page loads (ui.js). --}}
    <a class="btn btn-lg btn-primary w-full phone-cta" href="{{ route('passenger') }}" data-cta-ride><span class="cta-label">{{ __('Track a bus') }}</span><span class="cta-ride" aria-hidden="true"></span></a>

    @if ($homeStop)
        {{-- Their stop, from an earlier visit: the next bus, kept fresh. --}}
        <div id="phone-live" data-live="30" data-version="{{ $version }}">
            <a class="phone-mystop" href="{{ route('passenger', ['route' => $homeRoute->id, 'from' => $homeStop->id]) }}">
                <x-ui.icon name="pin" />
                <span class="phone-mystop-main">
                    <b>{{ $homeStop->name }}</b>
                    <small>
                        @if ($p)
                            {{ __('Next bus') }} · {{ $p->bus->label() }} · {{ __($p->bus->class->label()) }}
                        @else
                            {{ $homeRoute->directionLabel() }} · {{ __('No bus on the way yet') }}
                        @endif
                    </small>
                </span>
                @if ($p)
                    <span class="phone-mystop-eta num" data-eta>
                        @if ($p->status === BusPosition::AT_TERMINAL || $p->etaMinutes === null)
                            <b>{{ __('No time yet') }}</b>
                        @elseif ($p->etaMinutes === 0)
                            <b>{{ __('Arriving now') }}</b>
                        @else
                            <b>{{ $p->arrivesAt()->format('g:i A') }}</b>
                            <small>{{ __('in :time', ['time' => Duration::minutes($p->etaMinutes)]) }}</small>
                        @endif
                    </span>
                @endif
            </a>
        </div>
    @endif

    <nav class="phone-tiles" aria-label="{{ __('More') }}">
        <a href="{{ route('fares') }}"><x-ui.icon name="calculator" /><span>{{ __('Fares') }}</span></a>
        <a href="{{ route('announcements.index') }}"><x-ui.icon name="megaphone" /><span>{{ __('News') }}</span></a>
        <a href="{{ route('padala') }}"><x-ui.icon name="mail" /><span>{{ __('Send a parcel') }}</span></a>
        <a href="{{ route('lost.create') }}"><x-ui.icon name="search" /><span>{{ __('Lost something?') }}</span></a>
    </nav>
</section>
