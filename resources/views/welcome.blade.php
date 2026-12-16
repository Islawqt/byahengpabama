<x-layouts.public width="page" home document-title="ByahengPabama: Pabama Bus Tracker and Fare Guide" :description="__('See where Pabama buses are between CDO Agora Terminal and Kibawe, when the next one arrives, and how much the fare is.')">
    {{-- Tells Google the site's name and logo, for the search result. --}}
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebSite',
                        '@id' => url('/').'#website',
                        'name' => 'ByahengPabama',
                        'alternateName' => ['Byaheng Pabama', 'Pabama Bus Tracker'],
                        'url' => url('/'),
                        'inLanguage' => ['en', 'fil'],
                        'publisher' => ['@id' => url('/').'#org'],
                    ],
                    [
                        '@type' => 'Organization',
                        '@id' => url('/').'#org',
                        'name' => 'ByahengPabama',
                        'url' => url('/'),
                        'logo' => asset('images/icon-v2-512.png'),
                        'description' => 'Bus tracking, arrival estimates and fares for Pabama buses between CDO Agora Terminal and Kibawe, Bukidnon.',
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
        </script>
        @vite(['resources/js/fares.js', 'resources/js/route-map.js', 'resources/js/scroll-road.js', 'resources/js/home.js'])
    </x-slot:head>

    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? __('Good morning!') : ($hour < 18 ? __('Good afternoon!') : __('Good evening!'));

        // A different everyday line on each visit, the way a neighbor would say it.
        $lines = [
            [__('Where\'s the bus? Now you\'ll know.'), __('See where each Pabama bus was last seen, and about when it reaches your stop.')],
            [__('Less waiting by the road. More time at home.'), __('Pick your stop and see which buses are coming, rain or shine.')],
            [__('Late for class? Check the bus first.'), __('Arrival times and the student fare, in one look.')],
            [__('Going home this weekend? Know your ride and your fare.'), __('Regular, student, senior and PWD fares, worked out from LTFRB rates.')],
            [__('Tell them what time to pick you up.'), __('See about when your bus reaches your stop, then message whoever is fetching you.')],
        ];
        [$headline, $lede] = $lines[array_rand($lines)];
        $posts = $pinned->concat($latest);
        // Pabama may switch to GPS: then the bus sends its own location.
        $gps = (bool) app(\App\Support\Settings::class)->get('tracking.gps');
    @endphp

    @if ($route)
        @include('partials.phone-home')
    @endif

    {{-- Phones: Tourism highlights, between the four tiles and Lite mode. --}}
    @include('partials.tourism', ['layout' => 'rows'])

    {{-- Soft frosted edge at the bottom of the screen while scrolling (ui.js). --}}
    <div class="scroll-blur" data-scroll-blur aria-hidden="true"></div>

    @include('partials.app-card')
    @include('partials.lite-toggle', ['class' => 'lite-row-home'])

    {{-- ===== Computer layout (Dec 2026 redesign): hero, one search card with
         three tabs, the stops along the route, and Highlights (News and
         Tourism). Phones keep the Home above. ===== --}}
    <section class="home-hero desk-only" aria-labelledby="home-h">
        <div class="home-hero-text">
            <p class="home-eyebrow">{{ __('Northern Mindanao bus guide') }}</p>
            <h1 id="home-h" class="home-title">Cagayan de Oro <span class="home-title-to"><span aria-hidden="true">⇄</span><span class="sr-only">{{ __('to') }}</span> Kibawe</span></h1>
            <p class="home-lede">{{ __('See where your bus was last reported and check the fare before you ride.') }}</p>
        </div>
        <a class="stage-bus home-hero-bus" href="{{ route('passenger') }}" aria-label="{{ __('Track a bus') }}" tabindex="-1">
            {{-- Two layers of one photo: the road under the bus dims in dark mode, the bus doesn't. --}}
            <span class="stage-photo">
                <img class="stage-road-photo" src="{{ asset('images/pabama-road-800.webp') }}"
                    srcset="{{ asset('images/pabama-road-560.webp') }} 560w, {{ asset('images/pabama-road-800.webp') }} 800w, {{ asset('images/pabama-road-1296.webp') }} 1296w, {{ asset('images/pabama-road-1728.webp') }} 1728w"
                    sizes="(min-width: 640px) 760px, 90vw" width="1296" height="639" decoding="async" alt="">
                <img class="stage-bus-photo" src="{{ asset('images/pabama-bus-800.webp') }}"
                    srcset="{{ asset('images/pabama-bus-560.webp') }} 560w, {{ asset('images/pabama-bus-800.webp') }} 800w, {{ asset('images/pabama-bus-1296.webp') }} 1296w, {{ asset('images/pabama-bus-1728.webp') }} 1728w"
                    sizes="(min-width: 640px) 760px, 90vw" width="1296" height="639" fetchpriority="high" decoding="async"
                    alt="{{ __('A Pabama double-decker bus') }}">
            </span>
        </a>
    </section>

    {{-- One card, three tabs. The bus animation's road starts under it (data-road-start). --}}
    <div class="card home-search desk-only" data-road-start data-home-tabs>
        <div class="home-tabs" role="tablist" aria-label="{{ __('What do you want to do?') }}">
            <button type="button" role="tab" id="home-tab-track" aria-controls="home-panel-track" aria-selected="true"><x-ui.icon name="bus" />{{ __('Track a bus') }}</button>
            <button type="button" role="tab" id="home-tab-fares" aria-controls="home-panel-fares" aria-selected="false" tabindex="-1"><x-ui.icon name="calculator" />{{ __('Check fares') }}</button>
            <button type="button" role="tab" id="home-tab-map" aria-controls="home-panel-map" aria-selected="false" tabindex="-1"><x-ui.icon name="pin" />{{ __('Route map') }}</button>
        </div>

        <div class="home-panel" role="tabpanel" id="home-panel-track" aria-labelledby="home-tab-track">
            @if ($route)
                @php($stopNames = $route->checkpoints->pluck('name', 'id'))
                <form class="home-track" method="GET" action="{{ route('passenger') }}">
                    <label class="home-field">
                        <span class="home-field-label">{{ __('From') }}</span>
                        <select class="select" name="from" required data-home-from>
                            <option value="" disabled selected>{{ __('Choose your stop') }}</option>
                            @foreach ($stopNames as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="button" class="home-swap" data-home-swap aria-label="{{ __('Swap From and To') }}" title="{{ __('Swap From and To') }}"><span aria-hidden="true">⇄</span></button>
                    <label class="home-field">
                        <span class="home-field-label">{{ __('To') }}</span>
                        <select class="select" name="to" data-home-to>
                            <option value="">{{ __('Any stop') }}</option>
                            @foreach ($stopNames as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="btn btn-primary btn-lg home-go">{{ __('Track my bus') }}<x-ui.icon name="arrow-right" /></button>
                </form>
            @else
                <x-ui.empty :title="__('No route yet')" icon="info">{{ __('Check back later.') }}</x-ui.empty>
            @endif
        </div>

        <div class="home-panel" role="tabpanel" id="home-panel-fares" aria-labelledby="home-tab-fares" hidden>
            @if ($fareMatrices)
                {{-- The same fare calculator as before (fares.js); only where it sits changed. --}}
                <div data-tour="calc"><x-fare-calculator :matrices="$fareMatrices" :type="$busType" /></div>
                <p class="home-panel-more"><a class="font-semibold" href="{{ route('fares') }}">{{ __('Full fare matrix') }}</a></p>
            @else
                <p class="muted">{{ __('Fares will show here once Pabama sets them.') }}</p>
            @endif
        </div>

        <div class="home-panel" role="tabpanel" id="home-panel-map" aria-labelledby="home-tab-map" hidden>
            @if ($route)
                {{-- The same live route map as before (route-map.js), unchanged. --}}
                <div class="hero-live route-card home-map" id="hero-live" data-live="30" data-version="{{ $version }}">
                    <div class="home-map-head">
                        <p class="eyebrow">{{ __('On the road now') }}</p>
                        <span class="badge badge-ok" data-watch="count">{{ trans_choice(':count bus|:count buses', $positions->count()) }}</span>
                    </div>
                    @if ($routes->count() > 1)
                        <nav class="direction-switch" aria-label="{{ __('Direction') }}">
                            @foreach ($routes as $option)
                                <a href="{{ route('welcome', ['route' => $option->id]) }}" data-swap="#hero-live" @if ($option->is($route)) aria-current="true" @endif>{{ $option->directionLabel() }}</a>
                            @endforeach
                        </nav>
                    @endif
                    <details class="route-fold mt-4" data-keep="route-fold" data-fold-phone>
                        <summary class="route-fold-summary">{{ __('Show full route (:count stops)', ['count' => $route->checkpoints->count()]) }}</summary>
                        <div class="route-fold-body">
                            <x-route-map :map="$map" :gps="$gps">
                                <x-route-line class="route-intro" :route="$route" :positions="$positions" />
                                <p class="field-hint mt-4">{{ $gps ? __('Bus positions come from GPS on the bus. Without signal, the last checkpoint is shown.') : __('Bus positions between checkpoints are estimates.') }}</p>
                            </x-route-map>
                        </div>
                    </details>
                    <x-ui.button class="mt-4" variant="secondary" block :href="route('passenger', ['route' => $route->id])" icon-after="arrow-right">{{ __('See arrival times') }}</x-ui.button>
                </div>
            @endif
        </div>
    </div>

    {{-- The stops where inspectors report. Tap one to see it, then ride from there. --}}
    @if ($route)
        @php($reporting = $route->reportingStops())
        <section class="home-along desk-only" aria-labelledby="along-h" data-home-stops>
            <div class="section-header">
                <h2 id="along-h" class="text-2xl">{{ __('Along the route') }}</h2>
                <p class="muted">{{ trans_choice(':count tracking checkpoint|:count tracking checkpoints', $reporting->count()) }}</p>
            </div>
            <div class="card home-stops">
                <ol class="home-stops-line" style="--n: {{ max(1, $reporting->count()) }}">
                    @foreach ($reporting as $i => $stop)
                        <li><button type="button" class="home-stop" data-stop="{{ $stop->id }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="stop-info-{{ $stop->id }}"><span class="home-stop-dot" aria-hidden="true"></span><span class="home-stop-name">{{ $stop->name }}</span></button></li>
                    @endforeach
                </ol>
                @foreach ($reporting as $i => $stop)
                    <div class="home-stop-info" id="stop-info-{{ $stop->id }}" data-stop-info="{{ $stop->id }}" @if ($i > 0) hidden @endif>
                        <span class="home-stop-info-text">
                            <strong>{{ $stop->name }}</strong>
                            @if ($stop->location)<span class="muted">{{ $stop->location }}</span>@endif
                        </span>
                        <a class="home-ride" href="{{ route('passenger', ['route' => $route->id, 'from' => $stop->id]) }}">{{ __('Ride here') }}<x-ui.icon name="arrow-right" /></a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Highlights: News and Tourism, one at a time. Switches every 6 seconds,
         pauses under the mouse; never by itself with reduced motion or Lite mode (home.js). --}}
    <section class="home-highlights desk-only" aria-labelledby="hl-h" data-highlights>
        <div class="section-header">
            <h2 id="hl-h" class="text-2xl">{{ __('Highlights') }}</h2>
            <div class="hl-tabs" role="tablist" aria-label="{{ __('Highlights') }}">
                <button type="button" role="tab" id="hl-tab-news" aria-controls="hl-news" aria-selected="true">{{ __('News') }}</button>
                <button type="button" role="tab" id="hl-tab-tour" aria-controls="hl-tour" aria-selected="false" tabindex="-1">{{ __('Tourism') }}</button>
            </div>
        </div>

        <div class="hl-slide" role="tabpanel" id="hl-news" aria-labelledby="hl-tab-news">
            @if ($posts->isEmpty())
                <x-ui.card><x-ui.empty :title="__('No news right now')" icon="info">{{ __('Check back later for advisories and schedule changes.') }}</x-ui.empty></x-ui.card>
            @else
                <ul class="hl-grid">
                    @foreach ($posts->take(3) as $post)
                        <li>
                            <a class="card hl-card" href="{{ route('announcements.show', $post) }}">
                                <span class="hl-kind">{{ \App\Models\AnnouncementCategory::label($post->category) }}</span>
                                <span class="hl-title">{{ $post->localizedTitle() }}</span>
                                <time class="hl-foot muted" datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->isoFormat('LL') }}</time>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="home-panel-more"><a class="font-semibold" href="{{ route('announcements.index') }}">{{ __('View all') }}</a></p>
            @endif
        </div>

        <div class="hl-slide" role="tabpanel" id="hl-tour" aria-labelledby="hl-tab-tour" hidden>
            @include('partials.tourism', ['layout' => 'cards'])
        </div>

        <div class="hl-dots" aria-hidden="true"><span class="is-on"></span><span></span></div>
    </section>

    {{-- Phone steps are as before; the computer gets steps for its new layout.
         A step whose part is not on screen is left out (tour.js). --}}
    <x-tour :steps="[
        ['.phone-cta', __('Start here'), __('Track a bus, check the fare, or read the news from Pabama.')],
        ['.home-search', __('Start here'), __('Track a bus, check the fare, or see the route map.')],
        ['#phone-live', __('Buses on the road'), __('Shows each bus on the route and the last stop it passed. It updates by itself.')],
        ['.home-along', __('Along the route'), __('Tap a stop to see it, then Ride here to see the buses coming to it.')],
        ['.phone-tiles', __('Fare calculator'), __('Choose where you get on and off to see the regular fare and the student, senior or PWD fare.')],
        ['.home-highlights', __('Highlights'), __('The latest news from Pabama, and places to visit in Bukidnon.')],
        [['.tabbar', '.app-nav'], __('Menu'), __('Use the menu to move between pages.')],
        ['.helper-fab', __('Ally'), __('Ask about the next bus, fares or contacts, or file a complaint. For emergencies it shows who to call.')],
        ['.pick-lang', __('Language'), __('Switch between English, Tagalog and Bisaya.')],
        ['.theme-switch', __('Light or dark'), __('Tap to switch between light and dark. Each time you open the site, it starts like your phone.')],
        ['.lite-row', __('Lite mode'), __('Fewer animations for slower phones. Turn it off for the full experience.')],
        ['.help-btn', __('Help'), __('Tap Help on any page to see its guide again.')],
    ]" />
</x-layouts.public>
