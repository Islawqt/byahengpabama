{{-- Phone Home (Direction A): one question first, "Where are you?", then the
     next two buses to that stop. Shown under 640px only; wider screens keep
     the full Home. The stop list opens full screen, in two groups. --}}
@php
    use App\Services\BusPosition;
    use App\Support\Duration;
    $other = $routes->first(fn ($r) => ! $r->is($route));
    $stops = $route->checkpoints;
    $main = $stops->reject(fn ($c) => $c->is_shed);
    $sheds = $stops->filter(fn ($c) => $c->is_shed);
    $kind = fn ($c) => $c->is_shed ? 'shed' : ($c->is($route->origin()) || $c->is($route->destination()) ? 'terminal' : 'checkpoint');
    $at = $stop ?? $route->destination();
@endphp
<section class="phone-home phone-only" aria-labelledby="phone-where-h">
    <p class="stage-greeting">{{ $greeting }}</p>
    {{-- The page's one <h1> is the desktop hero; on phones this line is the heading. --}}
    <p id="phone-where-h" class="hero-title phone-where-h" role="heading" aria-level="1">{{ __('Where are you?') }}</p>

    <div class="phone-where" data-tour="where">
        <button type="button" class="phone-stop" data-stop-open aria-haspopup="dialog">
            <x-ui.icon name="pin" />
            <span class="phone-stop-name">{{ $stop?->name ?? __('Choose your stop') }}</span>
            <x-ui.icon name="chevron-down" />
        </button>
    </div>

    <nav class="direction-switch phone-dir mt-3" aria-label="{{ __('Direction') }}">
        @foreach ($routes as $option)
            <a href="{{ route('welcome', array_filter(['route' => $option->id, 'from' => $stop && $option->stop($stop->id) ? $stop->id : null])) }}" @if ($option->is($route)) aria-current="true" @endif>{{ $option->directionLabel() }}</a>
        @endforeach
    </nav>

    <section id="phone-live" data-live="30" data-version="{{ $version }}" class="mt-4" aria-labelledby="phone-next-h">
        <h2 id="phone-next-h" class="phone-next-h">{{ __('Next buses to :stop', ['stop' => $at->name]) }}</h2>
        @unless ($stop)
            <p class="phone-hint">{{ __('Pick your stop to see yours.') }}</p>
        @endunless
        @forelse ($nextBuses as $p)
            <a class="phone-bus {{ $loop->first ? 'is-first' : '' }}" href="{{ route('passenger', ['route' => $route->id, 'from' => $at->id]) }}">
                <span class="phone-bus-main">
                    <b>{{ $p->bus->label() }}</b>
                    <small>
                        @if ($p->status === BusPosition::AT_TERMINAL)
                            {{ __('At :place, not left yet', ['place' => $p->checkpoint?->name ?? $route->origin()?->name]) }}
                        @elseif ($p->checkpoint)
                            {{ __('Past :place', ['place' => $p->checkpoint->name]) }}
                        @else
                            {{ __($p->statusLabel()) }}
                        @endif
                        · {{ __($p->bus->class->label()) }}
                    </small>
                </span>
                <span class="phone-bus-eta num" data-eta>
                    @if ($p->status === BusPosition::AT_TERMINAL || $p->etaMinutes === null)
                        <b>{{ __('No time yet') }}</b>
                    @elseif ($p->etaMinutes === 0)
                        <b>{{ __('Arriving now') }}</b>
                    @else
                        <b>{{ $p->arrivesAt()->format('g:i A') }}</b>
                        <small>{{ __('in :time', ['time' => Duration::minutes($p->etaMinutes)]) }}</small>
                    @endif
                </span>
            </a>
        @empty
            <p class="phone-empty">{{ __('No bus is coming to this stop right now. Check again later, or see the trip times.') }}</p>
        @endforelse
        <p class="phone-updated muted text-sm mt-2"><span class="live-dot" aria-hidden="true"></span><span data-updated>{{ __('Updated :time', ['time' => now()->format('g:i A')]) }}</span></p>
    </section>

    <a class="btn btn-lg btn-primary w-full mt-3" href="{{ route('passenger', array_filter(['route' => $route->id, 'from' => $stop?->id])) }}">{{ __('See all buses') }}</a>

    <nav class="phone-rows mt-6" aria-label="{{ __('More') }}">
        <a href="{{ route('fares') }}"><x-ui.icon name="calculator" /><span>{{ __('Fares') }}</span><x-ui.icon name="arrow-right" /></a>
        <a href="{{ route('announcements.index') }}"><x-ui.icon name="megaphone" /><span>{{ __('News') }}</span><x-ui.icon name="arrow-right" /></a>
        <a href="{{ route('padala') }}"><x-ui.icon name="mail" /><span>{{ __('Send a parcel') }}</span><x-ui.icon name="arrow-right" /></a>
    </nav>

    {{-- Full-screen stop list (phones). Links work without JavaScript. --}}
    <div class="stop-sheet" data-stop-sheet hidden role="dialog" aria-modal="true" aria-labelledby="stop-sheet-h">
        <div class="stop-sheet-top">
            <button type="button" class="btn-icon" data-stop-close aria-label="{{ __('Close') }}"><x-ui.icon name="x" /></button>
            <h2 id="stop-sheet-h">{{ __('Where are you?') }}</h2>
        </div>
        <div class="stop-sheet-body">
            <label class="sr-only" for="stop-filter">{{ __('Type a town or landmark') }}</label>
            <input id="stop-filter" class="input" type="search" placeholder="{{ __('Type a town or landmark') }}" data-stop-filter autocomplete="off">
            <button type="button" class="stop-near" data-stop-near data-no-gps="{{ __('Location is not available on this phone.') }}" data-denied="{{ __('Location was not allowed. Pick your stop below.') }}"><x-ui.icon name="pin" /><span>{{ __('Use my location') }}</span></button>
            <p class="stop-near-msg muted text-sm" data-stop-near-msg hidden></p>
            @foreach ([[__('Terminals and stops'), $main], [__('Waiting sheds and drop-off points'), $sheds]] as [$title, $list])
                @if ($list->isNotEmpty())
                    <h3 class="stop-group">{{ $title }}</h3>
                    <ul class="stop-list">
                        @foreach ($list as $c)
                            <li data-stop-item data-name="{{ strtolower($c->name.' '.$c->location) }}">
                                <a href="{{ route('welcome', ['route' => $route->id, 'from' => $c->id]) }}" data-lat="{{ $c->latitude }}" data-lng="{{ $c->longitude }}" @if ($stop?->is($c)) aria-current="true" @endif>
                                    <span class="trip-suggest-icon is-{{ $kind($c) }}" aria-hidden="true"></span>
                                    <span>{{ $c->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </div>
    </div>
</section>

{{-- Thin road on the left edge: a small bus moves down it as you scroll. --}}
<div class="phone-rail phone-only" aria-hidden="true"><span class="phone-rail-bus"></span></div>
