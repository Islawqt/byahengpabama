<x-layouts.public width="page" document-title="ByahengPabama: Pabama Bus Tracker and Fare Guide" :description="__('See where Pabama buses are between CDO Agora Terminal and Kibawe, when the next one arrives, and how much the fare is.')">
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
        @vite(['resources/js/fares.js', 'resources/js/route-map.js', 'resources/js/scroll-road.js'])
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

    {{-- Hero: the bus in the middle, what you can find out around it (phones get the Home above) --}}
    <section class="stage-hero desk-only">
        <p class="stage-greeting">{{ $greeting }} <span class="greet-ask">{{ __('Where are you headed today?') }}</span></p>
        <h1 class="hero-title stage-title">{{ $headline }}</h1>
        <p class="lede stage-lede">{{ $lede }}</p>

        <div class="stage">
            <a class="stage-bus" href="{{ route('passenger') }}" aria-label="{{ __('Track a bus') }}">
                {{-- Two layers of one photo: the road under the bus dims in dark mode, the bus doesn't. --}}
                <span class="stage-photo">
                    <img class="stage-road-photo" src="{{ asset('images/pabama-road-800.webp') }}"
                        srcset="{{ asset('images/pabama-road-560.webp') }} 560w, {{ asset('images/pabama-road-800.webp') }} 800w, {{ asset('images/pabama-road-1296.webp') }} 1296w, {{ asset('images/pabama-road-1728.webp') }} 1728w"
                        sizes="(min-width: 640px) 990px, 90vw" width="1296" height="639" decoding="async" alt="">
                    <img class="stage-bus-photo" src="{{ asset('images/pabama-bus-800.webp') }}"
                        srcset="{{ asset('images/pabama-bus-560.webp') }} 560w, {{ asset('images/pabama-bus-800.webp') }} 800w, {{ asset('images/pabama-bus-1296.webp') }} 1296w, {{ asset('images/pabama-bus-1728.webp') }} 1728w"
                        sizes="(min-width: 640px) 990px, 90vw" width="1296" height="639" fetchpriority="high" decoding="async"
                        alt="{{ __('A Pabama double-decker bus') }}">
                </span>
            </a>

            <ul class="callouts">
                <li class="callout callout-a">
                    <span class="callout-icon"><x-ui.icon name="bus" /></span>
                    <span><span class="callout-label">{{ __('On the road now') }}</span><span class="callout-value">{{ trans_choice(':count bus|:count buses', $onTheRoad) }}</span></span>
                </li>
                @if ($lastSeen)
                    <li class="callout callout-b">
                        <span class="callout-icon"><x-ui.icon name="pin" /></span>
                        <span><span class="callout-label">{{ __('Latest report') }}</span><span class="callout-value">{{ $lastSeen->bus->label() }} · {{ $lastSeen->checkpoint->name }}</span></span>
                    </li>
                @endif
                @if ($fareFrom)
                    <li class="callout callout-c">
                        <span class="callout-icon"><x-ui.icon name="info" /></span>
                        <span><span class="callout-label">{{ __('Fares from') }}</span><span class="callout-value num">₱{{ number_format($fareFrom, 2) }}</span></span>
                    </li>
                @endif
                <li class="callout callout-d">
                    <span class="callout-icon"><x-ui.icon name="check" /></span>
                    <span><span class="callout-label">{{ __('Free to use') }}</span><span class="callout-value">{{ __('No sign-up, app optional') }}</span></span>
                </li>
            </ul>
        </div>

        @if ($route)
            {{-- The whole route at a glance, before any scrolling. Updates by itself like the card below. --}}
            <a class="hero-strip" id="hero-strip" data-live="30" data-version="{{ $version }}" href="{{ route('passenger', ['route' => $route->id]) }}">
                <span class="hero-strip-head">
                    <span class="hero-strip-route">{{ $route->directionLabel() }}</span>
                    <span class="badge {{ $positions->isEmpty() ? '' : 'badge-ok' }}">{{ trans_choice(':count bus|:count buses', $positions->count()) }}</span>
                </span>
                <x-route-strip :route="$route" :positions="$positions" />
            </a>
        @endif

        <div class="stage-actions">
            <a class="btn btn-primary btn-lg cta-go" href="{{ route('passenger') }}" data-cta-ride><span class="cta-label">{{ __('Track a bus') }}<x-ui.icon name="arrow-right" /></span><span class="cta-ride" aria-hidden="true"></span></a>
            <p class="stage-hint">{{ __('Or tap the bus.') }}</p>
        </div>
    </section>

    {{-- The three things people come for --}}
    <nav class="quick" aria-label="{{ __('Main') }}">
        <a class="quick-tile" href="{{ route('passenger') }}">
            <span class="quick-icon"><x-ui.icon name="bus" animate /></span>
            <span class="quick-title">{{ __('Track a bus') }}</span>
            <span class="quick-sub">{{ __('See the buses coming to your stop') }}</span>
        </a>
        <a class="quick-tile" href="{{ route('fares') }}">
            <span class="quick-icon"><x-ui.icon name="calculator" animate /></span>
            <span class="quick-title">{{ __('Check the fare') }}</span>
            <span class="quick-sub">{{ __('Regular and discounted') }}</span>
        </a>
        <a class="quick-tile" href="{{ route('announcements.index') }}">
            <span class="quick-icon"><x-ui.icon name="megaphone" animate /></span>
            <span class="quick-title">{{ __('News') }}</span>
            <span class="quick-sub">{{ __('Advisories and schedule changes') }}</span>
        </a>
    </nav>

    {{-- Soft frosted edge at the bottom of the screen while scrolling (ui.js). --}}
    <div class="scroll-blur" data-scroll-blur aria-hidden="true"></div>

    @include('partials.app-card')
    @include('partials.lite-toggle')

    {{-- Live route, beside how it works --}}
    <div class="road-grid desk-only">
        @if ($route)
        <section aria-labelledby="road-h">
            <div class="card hero-live route-card" id="hero-live" data-live="30" data-version="{{ $version }}">
                <div class="card-header">
                    <div>
                        <p class="eyebrow">{{ __('On the road now') }}</p>
                        <h2 id="road-h" class="card-title mt-1 route-card-title">{{ $route->directionLabel() }}</h2>
                    </div>
                    <span class="badge badge-ok" data-watch="count">{{ trans_choice(':count bus|:count buses', $positions->count()) }}</span>
                </div>
                @if ($routes->count() > 1)
                    <nav class="direction-switch" aria-label="{{ __('Direction') }}">
                        @foreach ($routes as $option)
                            <a href="{{ route('welcome', ['route' => $option->id]) }}" data-swap="#hero-live" @if ($option->is($route)) aria-current="true" @endif>{{ $option->directionLabel() }}</a>
                        @endforeach
                    </nav>
                @endif
                {{-- Phones fold the full route away (the strip above already shows it); wider screens open it. --}}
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
        </section>
        @endif

        <section aria-labelledby="how-h">
        <h2 id="how-h" class="text-2xl">{{ __('How it works') }}</h2>
        {{-- One path from the checkpoint to your phone: icons joined by a line. --}}
        <ol class="how mt-4">
            @foreach ([
                $gps
                    ? ['phone-screen', __('The bus sends its location'), __('A GPS device on the bus shares where it is every few seconds.')]
                    : ['phone-screen', __('An inspector marks the bus'), __('When a bus passes a checkpoint, the Line Inspector there reports it right away.')],
                ['pin', __('You see where it is'), __('Pick your stop to see the buses coming and about how long they will take.')],
                ['calculator', __('You know the fare'), __('Fares follow LTFRB rates, with the discount for students, seniors and PWDs.')],
            ] as $n => [$icon, $title, $text])
                <li class="how-step">
                    <span class="how-icon"><x-ui.icon :name="$icon" /><span class="how-num">{{ $n + 1 }}</span></span>
                    <span class="how-body">
                        <h3 class="card-title">{{ $title }}</h3>
                        <p class="muted mt-1">{{ $text }}</p>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
    </div>

    {{-- Fare calculator: one of the main features, right on the home page --}}
    @if ($fareMatrices)
        <section class="section desk-only" aria-labelledby="fare-h">
            <div class="section-header">
                <div>
                    <h2 id="fare-h" class="text-2xl">{{ __('How much is my fare?') }}</h2>
                    <p class="muted mt-1">{{ __('Pick your stops. Students, senior citizens and PWDs get 20% off.') }}</p>
                </div>
                <a class="font-semibold" href="{{ route('fares') }}">{{ __('Full fare matrix') }}</a>
            </div>
            <div class="card mt-4" data-tour="calc">
                <x-fare-calculator :matrices="$fareMatrices" :type="$busType" />
            </div>
        </section>
    @endif

    {{-- Bulletin board: cards you swipe through --}}
    <section class="section desk-only" aria-labelledby="news-h">
        <div class="section-header">
            <div>
                <h2 id="news-h" class="text-2xl">{{ __('News') }}</h2>
                <p class="muted mt-1">{{ __('Advisories, schedule changes and news from Pabama.') }}</p>
            </div>
            <a class="font-semibold" href="{{ route('announcements.index') }}">{{ __('View all') }}</a>
        </div>

        @if ($posts->isEmpty())
            <x-ui.card><x-ui.empty :title="__('No news right now')" icon="info">{{ __('Check back later for advisories and schedule changes.') }}</x-ui.empty></x-ui.card>
        @else
            <div class="carousel" data-carousel>
                <button type="button" class="carousel-btn carousel-prev" data-carousel-prev aria-label="{{ __('Previous') }}" hidden><x-ui.icon name="arrow-right" /></button>
                <ul class="carousel-track" data-carousel-track tabindex="0" aria-label="{{ __('News') }}">
                    @foreach ($posts as $post)
                        @php $tone = \App\Models\AnnouncementCategory::toneFor($post->category); @endphp
                        <li>
                            <a class="news-card" href="{{ route('announcements.show', $post) }}">
                                <span class="news-cover news-cover-{{ $tone }}" aria-hidden="true">
                                    <x-ui.icon :name="\App\Models\AnnouncementCategory::iconFor($post->category)" />
                                    <span>{{ \App\Models\AnnouncementCategory::label($post->category) }}</span>
                                </span>
                                <span class="news-body">
                                    <span class="post-meta">
                                        @if ($post->is_pinned)<x-ui.badge tone="danger">{{ __('Pinned') }}</x-ui.badge>@endif
                                        <time datetime="{{ $post->published_at->toIso8601String() }}" class="post-date">{{ $post->published_at->isoFormat('LL') }}</time>
                                    </span>
                                    <span class="news-title">{{ $post->localizedTitle() }}</span>
                                    <span class="news-excerpt">{{ $post->excerpt(150) }}</span>
                                    <span class="news-more">{{ __('Read more') }} <x-ui.icon name="arrow-right" /></span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <button type="button" class="carousel-btn carousel-next" data-carousel-next aria-label="{{ __('Next') }}" hidden><x-ui.icon name="arrow-right" /></button>
            </div>
        @endif
    </section>

    <x-tour :steps="[
        [['.quick', '.phone-cta'], __('Start here'), __('Track a bus, check the fare, or read the news from Pabama.')],
        [['#hero-live', '#phone-live'], __('Buses on the road'), __('Shows each bus on the route and the last stop it passed. It updates by itself.')],
        [['[data-tour=calc]', '.phone-tiles'], __('Fare calculator'), __('Choose where you get on and off to see the regular fare and the student, senior or PWD fare.')],
        [['.tabbar', '.app-nav'], __('Menu'), __('Use the menu to move between pages.')],
        ['.helper-fab', __('Ally'), __('Ask about the next bus, fares or contacts, or file a complaint. For emergencies it shows who to call.')],
        ['.pick-lang', __('Language'), __('Switch between English, Tagalog and Bisaya.')],
        ['.theme-switch', __('Light or dark'), __('Tap to switch between light and dark. Each time you open the site, it starts like your phone.')],
        ['.lite-row', __('Lite mode'), __('Fewer animations for slower phones. Turn it off for the full experience.')],
        ['.help-btn', __('Help'), __('Tap Help on any page to see its guide again.')],
    ]" />
</x-layouts.public>
