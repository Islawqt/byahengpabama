@php use App\Services\BusPosition; use App\Support\Duration; @endphp
<x-layouts.public :title="__('Track a bus')" width="page" active="track"
    :document-title="($from ?? null) && request()->has('from') ? __('Pabama buses to :stop: arrival times', ['stop' => $from->name]).' · ByahengPabama' : __('Track a Pabama bus: live arrival times').' · ByahengPabama'"
    :description="__('See which Pabama buses are coming to your stop between CDO Agora Terminal and Kibawe, and about how long they will take.')">
    <x-slot:head>
        {{-- Without JavaScript, reload now and then; with it, tracker.js updates in place. --}}
        <noscript><meta http-equiv="refresh" content="60"></noscript>
        @vite('resources/js/tracker.js')
    </x-slot:head>

    <h1 class="text-3xl">{{ __('Track a bus') }}</h1>

    @if (! $route)
        <x-ui.card class="mt-5"><x-ui.empty :title="__('No routes yet')" icon="pin">{{ __('Routes appear here once Pabama sets them up.') }}</x-ui.empty></x-ui.card>
    @else
        <div class="tracker">
            {{-- Phones: once both stops are picked the form folds into one line, so
                 the bus list (the point of the page) sits near the top. --}}
            <script type="application/json" id="stop-pins">{!! json_encode(['pins' => $pins, 'far' => __('You seem to be far from the Pabama route. Pick your stop from the list.'), 'denied' => __('Location is off for this site. Turn it on in your browser settings, or pick your stop from the list.'), 'failed' => __('Could not find your location. Pick your stop from the list.'), 'finding' => __('Finding your location…')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
            <form id="trip" class="card tracker-form" method="GET" action="{{ route('passenger') }}" data-tracker-form>
                <h2 class="visually-hidden">{{ __('Your trip') }}</h2>
                {{-- Search like a map app: where you are, then where to. Picking a
                     place loads the trip; the plain lists below stay for phones
                     without JavaScript and for screen readers. --}}
                <div class="trip-search" data-trip-search hidden
                    data-route="{{ $route->id }}"
                    data-from="{{ $picked ? $from->id : '' }}" data-from-name="{{ $picked ? $from->name : '' }}"
                    data-to="{{ $to?->id }}" data-to-name="{{ $to?->name }}">
                    <script type="application/json" data-trip-places>{!! json_encode([
                        'stops' => $search,
                        't' => [
                            'terminal' => __('Terminal'), 'checkpoint' => __('Checkpoint'), 'shed' => __('Waiting shed'),
                            'km' => __(':km km from :start', ['km' => '__KM__', 'start' => $route->origin()?->name]),
                            'next' => __('Next bus :time', ['time' => '__T__']),
                            'none' => __('No stop found'), 'try' => __('Try a town, barangay or landmark.'),
                            'near' => __('Near :stop', ['stop' => '__S__']),
                            'type' => __('Pick a stop below, or tap again to type a town or landmark.'),
                            'gMain' => __('Terminals and stops'), 'gSheds' => __('Waiting sheds and drop-off points'),
                        ],
                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
                    <div class="trip-search-row">
                        <span class="trip-search-dot is-me" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2.2c-4 0-7.2 3.1-7.2 7.1 0 5.2 6.2 11.6 6.5 11.9.4.4 1 .4 1.4 0 .3-.3 6.5-6.7 6.5-11.9 0-4-3.2-7.1-7.2-7.1z" fill="#EA4335"/><circle cx="12" cy="9.4" r="2.7" fill="#fff"/></svg></span>
                        <label class="visually-hidden" for="trip-from-q">{{ __('Your location') }}</label>
                        <input id="trip-from-q" class="trip-search-input" type="text" autocomplete="off" spellcheck="false"
                            placeholder="{{ __('Your location') }}" value="{{ $picked ? ($next ? __('Near :stop', ['stop' => $from->name]) : $from->name) : '' }}"
                            role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="trip-suggest" data-trip-q="from">
                        <button type="button" class="trip-search-locate" data-locate hidden><x-ui.icon name="pin" /><span data-locate-label>{{ __('My location') }}</span></button>
                    </div>
                    <div class="trip-search-row">
                        <span class="trip-search-dot is-to" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4.4" y="4.4" width="15.2" height="15.2" rx="2.6" transform="rotate(45 12 12)" fill="#1A73E8"/><path d="M9 15.2v-3.4c0-.7.5-1.2 1.2-1.2h4.1" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="m12.9 8.6 2.1 2-2.1 2" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <label class="visually-hidden" for="trip-to-q">{{ __('Where to?') }}</label>
                        <input id="trip-to-q" class="trip-search-input" type="text" autocomplete="off" spellcheck="false"
                            placeholder="{{ __('Where to?') }}" value="{{ $to?->name }}"
                            role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="trip-suggest" data-trip-q="to">
                        @if ($picked || $to)
                            <button type="button" class="trip-search-clear" data-trip-clear aria-label="{{ __('Start over') }}" title="{{ __('Start over') }}"><x-ui.icon name="x" /></button>
                        @endif
                    </div>
                    <ul id="trip-suggest" class="trip-suggest" role="listbox" aria-label="{{ __('Places') }}" hidden></ul>
                </div>

                <div class="trip-native" data-trip-native>
                <fieldset class="fieldset" data-tour="direction">
                    <legend class="field-label">{{ __('Direction') }}</legend>
                    <div class="segmented">
                        @foreach ($routes as $option)
                            <label>
                                <input class="choice-input" type="radio" name="route" value="{{ $option->id }}" @checked($option->is($route))>
                                <span class="segment">{{ $option->directionLabel() }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-ui.select :label="__('I\'m waiting at')" name="from" id="from" :placeholder="$picked ? null : __('Choose your stop')" :options="$route->checkpoints->pluck('name', 'id')->all()" :selected="$picked ? $from->id : null" size="lg" />
                <button type="button" class="locate-btn" data-locate hidden><x-ui.icon name="pin" /><span>{{ __('Use my location') }}</span></button>
                @if ($picked)
                    <x-ui.select :label="__('Going to')" name="to" id="to" :placeholder="__('Choose to see the fare')"
                        :options="$route->checkpoints->reject(fn ($c) => $c->is($from))->pluck('name', 'id')->all()"
                        :selected="$to?->id" />
                @else
                    <x-ui.select :label="__('Going to')" name="to" id="to" :placeholder="__('Pick where you are waiting first')" :options="[]" disabled />
                @endif
                </div>
                {{-- Use my location: the phone finds the nearest stop, or where you are
                     between two stops, and only that is sent (never the exact spot). --}}
                <input type="hidden" name="at" value="{{ $along ?: '' }}" data-at>
                @if ($next)
                    <p class="field-hint locate-note" data-locate-note><x-ui.icon name="pin" />{{ __('You are between :a and :b. Times are for where you are.', ['a' => $from->name, 'b' => $next->name]) }}</p>
                @endif
                <p class="field-error locate-error" data-locate-error role="status" hidden></p>
                <fieldset class="fieldset" data-tour="type">
                    <legend class="visually-hidden">{{ __('Bus type') }}</legend>
                    <div class="segmented type-chips">
                        @foreach (['all' => __('All')] + collect($classes)->mapWithKeys(fn ($c) => [$c->value => __($c->label())])->all() as $value => $label)
                            <label><input class="choice-input" type="radio" name="type" value="{{ $value }}" @checked($type === $value)><span class="segment">{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                {{-- Recent trips: chips under the bus type, away from the search list,
                     so a stray tap there can't jump to another trip. Filled from this phone. --}}
                <div class="recent-trips" data-recent-trips data-label="{{ __('Recent trips') }}" hidden>
                    <span class="recent-trips-label">{{ __('Recent') }}</span>
                    <div class="recent-trips-chips" role="list"></div>
                </div>
                <noscript><x-ui.button type="submit" block>{{ __('Show buses') }}</x-ui.button></noscript>
            </form>

            <section id="live" class="tracker-live" aria-live="polite" aria-busy="false" data-version="{{ $version }}" aria-labelledby="live-h">
                <div class="live-skeleton" aria-hidden="true">
                    <span class="skeleton" style="height: 150px"></span>
                    <span class="skeleton" style="height: 72px"></span>
                    <span class="skeleton" style="height: 72px"></span>
                </div>
                <div class="live-content grid gap-4">
                    <div class="live-status">
                        <h2 id="live-h" class="text-lg">{{ $next ? __('Buses coming to you') : ($picked ? __('Buses coming to :stop', ['stop' => $from->name]) : __('Buses on this route')) }}</h2>
                        @unless ($picked)
                            {{-- No stop yet: the times are for the end of the line, so say so. --}}
                            <p class="live-for text-sm">{{ __('Times are for arriving at :stop. Pick your stop above to see yours.', ['stop' => $from->name]) }}</p>
                        @endunless
                        <p class="muted text-sm"><span class="live-dot" aria-hidden="true"></span><span data-updated>{{ __('Updated :time', ['time' => now()->format('g:i A')]) }}</span></p>
                    </div>

                    <x-ui.alert tone="warn" :title="__('Showing info from :time', ['time' => now()->format('g:i A')])" class="stale-banner" data-stale hidden>
                        {{ __('No connection right now. We\'ll keep trying.') }}
                    </x-ui.alert>

                    @if ($buses->isEmpty())
                        <section class="card card-flush bus-list" data-tour="buses">
                            <x-ui.empty :title="$type === 'all' ? __('No buses on their way yet') : __('No :type buses on their way yet', ['type' => __(\App\Enums\BusClass::from($type)->label())])" icon="bus">
                                {{ __('Buses appear here once a Line Inspector reports them before your stop.') }}
                            </x-ui.empty>
                    {{-- The fare for this trip, one short row (big price, km, discount). --}}
                    <div class="fare-row" data-tour="fare">
                        @if ($fare)
                            @foreach ($fare['classes'] as $row)
                                <div class="fare-row-item">
                                    <strong class="fare-row-price num">₱{{ number_format($row['regular'], 2) }}</strong>
                                    <span class="fare-row-text">{{ __(':class fare · :km km', ['class' => __($row['class']->label()), 'km' => rtrim(rtrim(number_format($fare['km'], 1), '0'), '.')]) }}<br>
                                        <strong class="num">₱{{ number_format($row['discounted'], 2) }}</strong> {{ __('student, senior, PWD') }}</span>
                                </div>
                            @endforeach
                        @else
                            <p class="fare-row-text">{{ __('Choose where you\'re going to see the fare.') }}</p>
                        @endif
                        <a class="fare-row-link" href="{{ route('fares', ['route' => $route->id, 'type' => $type]) }}">{{ __('All fares') }} ›</a>
                    </div>
                        </section>
                    @else
                        {{-- Compact list: bus, status and arrival time at a glance; tap a bus for
                             where it was last seen. Keeps "Along the route" close on a phone. --}}
                        @php
                            $clock = fn ($time) => $time->format('g:i A');
                            $etaText = fn ($p, $first = false) => match (true) {
                                $p->isStopped() => __('No time yet'),
                                // Still at the terminal: the minutes are the trip time, not a countdown.
                                $p->status === BusPosition::AT_TERMINAL => __('Not left yet'),
                                $p->etaMinutes === 0 => $first ? __('Arriving now') : __('Now'),
                                $p->etaMinutes === null => __('No time yet'),
                                default => $clock($p->arrivesAt()),
                            };
                            $shown = 1; // the next bus; the rest fold under "Show 2 more buses"
                        @endphp
                        <section class="card card-flush bus-list" data-tour="buses" aria-label="{{ __('Buses coming') }}">
                            @foreach ($buses as $n => $position)
                                @if ($n === $shown)
                                    <details class="bus-others" data-keep="others">
                                        <summary class="bus-others-toggle">{{ trans_choice('Show :count more bus|Show :count more buses', $buses->count() - $shown) }}<x-ui.icon name="chevron-down" /></summary>
                                @endif
                                <details class="bus-row {{ $n === 0 ? 'is-next' : '' }}" data-keep="bus-{{ $position->bus->id }}" style="view-transition-name: bus-{{ $position->bus->id }}">
                                    <summary class="bus-row-head">
                                        <span class="bus-row-main">
                                            @if ($n === 0)<span class="bus-row-tag">{{ __('Next bus') }}</span>@endif
                                            <span class="bus-row-name">{{ $position->bus->label() }}</span>
                                            <span class="bus-row-meta">
                                                <x-ui.status-badge :status="$position->status" data-watch="status-{{ $position->bus->id }}" />
                                                @if ($position->isLive())<span class="bus-live">{{ __('Live') }} · <span class="num">{{ (int) round($position->speedKph) }} km/h</span></span>@elseif ($position->signalLost)<span class="bus-live is-lost">{{ __('No signal') }}</span>@endif
                                                <span class="muted">{{ __($position->bus->class->label()) }}</span>
                                            </span>
                                        </span>
                                        <span class="bus-row-eta num {{ $position->isStopped() || $position->status === BusPosition::DELAYED ? 'eta-delayed' : '' }}">
                                            @if ($position->lateMinutes > 0 && $position->arrivesAt())
                                                <s class="eta-was">{{ $clock($position->arrivesAt()->subMinutes($position->lateMinutes)) }}</s>
                                            @endif
                                            <span data-watch="eta-{{ $position->bus->id }}">{{ $etaText($position, $n === 0) }}</span>
                                            @if ($position->status === BusPosition::AT_TERMINAL && $position->etaMinutes)
                                                <small>{{ __('If it leaves now: about :time', ['time' => $clock(now()->addMinutes($position->etaMinutes))]) }}</small>
                                            @elseif ($position->lateMinutes > 0)
                                                <small class="eta-late">{{ __(':time late', ['time' => Duration::minutes($position->lateMinutes)]) }}</small>
                                            @elseif ($position->etaMinutes > 0 && ! $position->isStopped())
                                                <small>{{ __('in :time', ['time' => Duration::minutes($position->etaMinutes)]) }}@if ($position->isLive() && $position->kmLeft !== null) · {{ rtrim(rtrim(number_format($position->kmLeft, 1), '0'), '.') }} km @endif</small>
                                            @endif
                                        </span>
                                        <x-ui.icon name="chevron-down" class="bus-row-chevron" />
                                    </summary>
                                    @if ($n === 0 && $position->isMoving() && $position->etaMinutes && $position->checkpoint)
                                        {{-- Share of the way from the last stop: by km for a GPS bus, by time otherwise. --}}
                                        @php($elapsed = $position->isGps()
                                            ? max(0, $position->km - (float) $position->checkpoint->pivot->km_from_origin) / max(1, $position->speedKph) * 60
                                            : max(0, $position->report->reported_at->diffInMinutes(now())))
                                        <div class="bus-row-trip" aria-label="{{ __('Estimate: from :from to :to', ['from' => $position->checkpoint->name, 'to' => $from->name]) }}">
                                            <span>{{ $position->checkpoint->name }}</span>
                                            <span class="bus-row-trip-bar"><i style="width: {{ round(min(97, max(3, 100 * $elapsed / ($elapsed + $position->etaMinutes)))) }}%"></i></span>
                                            <span>{{ $from->name }}</span>
                                        </div>
                                    @endif
                                    <div class="bus-row-body">
                                        @if ($goal && $goalMinutes !== null && $position->etaMinutes !== null && $position->status !== BusPosition::AT_TERMINAL)
                                            <p class="bus-row-goal">{{ __('Reaches :stop around :time', ['stop' => $goal->name, 'time' => $clock($position->arrivesAt()->addMinutes($goalMinutes))]) }}</p>
                                        @endif
                                        @if ($position->lateMinutes > 0)
                                            <p>{{ __('Took longer than usual after :stop, so the time moved later.', ['stop' => $position->checkpoint->name]) }}</p>
                                        @endif
                                        @if ($position->isStopped())
                                            <p>{{ __('A new time shows as soon as the bus moves again.') }}</p>
                                        @endif
                                        @if ($position->isLive())
                                            <p>@if ($position->kmLeft !== null){{ __('Live GPS: :km km away at :speed km/h, past :stop', ['km' => rtrim(rtrim(number_format($position->kmLeft, 1), '0'), '.'), 'speed' => (int) round($position->speedKph), 'stop' => $position->checkpoint->name]) }}@else{{ __('Live GPS: past :stop, :speed km/h', ['stop' => $position->checkpoint->name, 'speed' => (int) round($position->speedKph)]) }}@endif · {{ __('updated :time', ['time' => $position->report->reported_at->diffForHumans()]) }}</p>
                                        @elseif ($position->signalLost)
                                            <p>{{ __('No GPS signal since :time, near :stop. The time is an estimate.', ['time' => $position->report->reported_at->diffForHumans(), 'stop' => $position->checkpoint->name]) }}</p>
                                        @else
                                        <p>{{ $position->status === BusPosition::AT_TERMINAL ? __('Waiting at :stop', ['stop' => $position->checkpoint->name]) : __('Last seen at :stop', ['stop' => $position->checkpoint->name]) }}
                                            · {{ $position->report->reported_at->diffForHumans() }}@if ($position->status === BusPosition::DELAYED) · {{ __('no new report yet') }}@endif</p>
                                        @endif
                                    </div>
                                </details>
                                {{-- A problem is important: shown even when the row is closed. --}}
                                @if ($position->problem)
                                    <p class="bus-problem bus-row-problem"><x-ui.icon name="alert" /><span>{{ __(':problem reported :time', ['problem' => __($position->problem->label()), 'time' => $position->problem->reported_at->diffForHumans()]) }}</span></p>
                                @endif
                                @if ($n >= $shown && $loop->last)
                                    </details>
                                @endif
                            @endforeach
                    {{-- The fare for this trip, one short row (big price, km, discount). --}}
                    <div class="fare-row" data-tour="fare">
                        @if ($fare)
                            @foreach ($fare['classes'] as $row)
                                <div class="fare-row-item">
                                    <strong class="fare-row-price num">₱{{ number_format($row['regular'], 2) }}</strong>
                                    <span class="fare-row-text">{{ __(':class fare · :km km', ['class' => __($row['class']->label()), 'km' => rtrim(rtrim(number_format($fare['km'], 1), '0'), '.')]) }}<br>
                                        <strong class="num">₱{{ number_format($row['discounted'], 2) }}</strong> {{ __('student, senior, PWD') }}</span>
                                </div>
                            @endforeach
                        @else
                            <p class="fare-row-text">{{ __('Choose where you\'re going to see the fare.') }}</p>
                        @endif
                        <a class="fare-row-link" href="{{ route('fares', ['route' => $route->id, 'type' => $type]) }}">{{ __('All fares') }} ›</a>
                    </div>
                        </section>
                    @endif

                    <x-ui.card :title="__('Along the route')" data-tour="route" class="route-card is-hero-map">
                        {{-- A railway-style map; the line diagram below is the fallback when
                             the phone saves data, is offline, or has no JavaScript. --}}
                        <x-route-map :map="$map">
                            <x-route-line :route="$route" :positions="$onRoute" :highlight="$picked ? $from->id : null" :to="$to?->id" />
                            <p class="field-hint mt-3">{{ $to ? __('Your trip is highlighted. Bus positions between checkpoints are estimates.') : __('Bus positions between checkpoints are estimates.') }}</p>
                        </x-route-map>
                    </x-ui.card>

                    @if ($picked)
                        @include('partials.app-hint')
                    @endif



                    <x-lost-and-found />
                </div>
            </section>
        </div>
    @endif

    <x-tour :steps="[
        [['#trip-from-q', '#from'], __('Your stop'), __('Choose the stop where you are waiting.')],
        [['#trip-to-q', '#to'], __('Where you are going'), __('Optional. Choose your stop to see the fare and your part of the route.')],
        ['[data-tour=type]', __('Bus type'), __('Show all buses, or only one bus type.')],
        ['[data-tour=buses]', __('Buses coming'), __('The first bus is the next to arrive. Tap a bus to see where it was last seen.')],
        ['[data-tour=fare]', __('Fare'), __('Your regular fare and the student, senior or PWD fare.')],
        ['[data-tour=route]', __('Along the route'), __('Shows every stop and where the buses are. Your part of the trip is highlighted.')],
    ]" />
</x-layouts.public>
