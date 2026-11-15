<x-layouts.public width="page" :description="__('See where Pabama buses are between CDO Agora Terminal and Kibawe, when the next one arrives, and how much the fare is.')">
    {{-- Hero + live route --}}
    <section class="hero">
        <div class="hero-text">
            <p class="eyebrow">{{ __('Pabama buses · CDO Agora Terminal ↔ Kibawe') }}</p>
            @php
                // A different everyday line on each visit.
                $lines = [
                    [__('Know where your bus is before you leave the house.'), __('Line Inspectors report every Pabama bus at checkpoints along the route, so you see real updates, not guesses.')],
                    [__('Finish your coffee. Your bus is still two towns away.'), __('See which checkpoint your bus last passed and about how long until it reaches you.')],
                    [__('No more guessing at the roadside.'), __('Check your stop before you step out, rain or shine.')],
                    [__('Late for class? Check the next bus first.'), __('Arrival times and the student fare, in one look.')],
                    [__('Going home for the weekend? Know your ride and your fare.'), __('Regular, student, senior and PWD fares, worked out from LTFRB rates.')],
                    [__('Tell them exactly when to fetch you.'), __('See about what time your bus reaches your stop, then send it to whoever is picking you up.')],
                ];
                [$headline, $lede] = $lines[array_rand($lines)];
            @endphp
            <h1 class="hero-title">{{ $headline }}</h1>
            <p class="lede hero-lede">{{ $lede }}</p>
            <div class="hero-actions">
                <x-ui.button size="lg" :href="route('passenger')" icon-after="arrow-right">{{ __('Track a bus') }}</x-ui.button>
            </div>
            @if ($fare)
                <p class="hero-fare">{{ __('Fares start at :amount for the first :km km.', ['amount' => '₱'.number_format($fare->base_fare, 2), 'km' => rtrim(rtrim(number_format($fare->base_km, 1), '0'), '.')]) }}</p>
            @endif
        </div>

        @if ($route)
            <div class="card hero-live" id="hero-live" data-live="30" data-version="{{ $version }}">
                <div class="card-header">
                    <div>
                        <p class="eyebrow">{{ __('On the road now') }}</p>
                        <h2 class="card-title mt-1">{{ $route->name }}</h2>
                    </div>
                    <span class="badge badge-ok" data-watch="count">{{ trans_choice(':count bus|:count buses', $positions->count()) }}</span>
                </div>
                @if ($routes->count() > 1)
                    <nav class="direction-switch" aria-label="{{ __('Direction') }}">
                        @foreach ($routes as $option)
                            <a href="{{ route('welcome', ['route' => $option->id]) }}" data-swap="#hero-live" @if ($option->is($route)) aria-current="true" @endif>{{ $option->origin()?->name }} → {{ $option->destination()?->name }}</a>
                        @endforeach
                    </nav>
                @endif
                <div class="mt-4">
                    <x-route-line class="route-intro" :route="$route" :positions="$positions" />
                </div>
                <p class="field-hint mt-4">{{ __('Bus positions between checkpoints are estimates.') }}</p>
                <x-ui.button class="mt-4" variant="secondary" block :href="route('passenger', ['route' => $route->id])" icon-after="arrow-right">{{ __('See arrival times') }}</x-ui.button>
            </div>
        @endif
    </section>

    {{-- Bulletin board --}}
    <section class="section" aria-labelledby="news-h">
        <div class="section-header">
            <div>
                <h2 id="news-h" class="text-2xl">{{ __('Announcements') }}</h2>
                <p class="muted mt-1">{{ __('Advisories, schedule changes and news from Pabama.') }}</p>
            </div>
            <a class="font-semibold" href="{{ route('announcements.index') }}">{{ __('View all') }}</a>
        </div>

        @if ($pinned->isEmpty() && $latest->isEmpty())
            <x-ui.card><x-ui.empty :title="__('No announcements right now')" icon="info">{{ __('Check back later for advisories and schedule changes.') }}</x-ui.empty></x-ui.card>
        @else
            <div class="post-grid">
                @foreach ($pinned as $post)
                    <x-announcement-card :post="$post" featured class="post-span-full" />
                @endforeach
                @foreach ($latest as $post)
                    <x-announcement-card :post="$post" />
                @endforeach
            </div>
        @endif
    </section>

    {{-- How it works --}}
    <section class="section" aria-labelledby="how-h">
        <h2 id="how-h" class="text-2xl">{{ __('How it works') }}</h2>
        <ol class="steps mt-4">
            <li class="card">
                <span class="step-num">1</span>
                <h3 class="card-title">{{ __('An inspector marks the bus') }}</h3>
                <p class="muted mt-1">{{ __('When a bus passes a checkpoint, the Line Inspector there reports it right away.') }}</p>
            </li>
            <li class="card">
                <span class="step-num">2</span>
                <h3 class="card-title">{{ __('You see where it is') }}</h3>
                <p class="muted mt-1">{{ __('Pick your stop to see the buses coming and about how long they will take.') }}</p>
            </li>
            <li class="card">
                <span class="step-num">3</span>
                <h3 class="card-title">{{ __('You know the fare') }}</h3>
                <p class="muted mt-1">{{ __('Fares follow LTFRB rates, with the discount for students, seniors and PWDs.') }}</p>
            </li>
        </ol>
    </section>

    <x-slot:footer>{{ __('Estimates come from checkpoint reports, not GPS.') }}</x-slot:footer>
</x-layouts.public>
