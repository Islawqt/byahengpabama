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
                @php
                    $km = fn ($c) => rtrim(rtrim(number_format((float) $c->pivot->km_from_origin, 1), '0'), '.');
                    $isEnd = fn ($c) => $c->is($route->origin()) || $c->is($route->destination());
                @endphp
                {{-- The trip card: From and To; the direction follows the stops picked. With JavaScript it
                     replaces the phone's plain lists below (kept for no-JS and
                     screen readers); each part opens a panel of stops. --}}
                <div class="trip-card" data-trip-card hidden
                    data-route="{{ $route->id }}"
                    data-from="{{ $picked ? $from->id : '' }}" data-from-name="{{ $picked ? $from->name : '' }}"
                    data-to="{{ $to?->id }}" data-to-name="{{ $to?->name }}">
                    <p class="trip-card-dir">{{ $route->origin()?->name }} → {{ $route->destination()?->name }}</p>
                    <button type="button" class="trip-card-field" data-trip-pick="from" data-trip-edit>
                        <small>{{ __('From') }}</small>
                        <b class="{{ $picked ? '' : 'is-empty' }}">{{ $picked ? ($next ? __('Near :stop', ['stop' => $from->name]) : $from->name) : __('Choose your stop') }}</b>
                    </button>
                    <button type="button" class="trip-card-field" data-trip-pick="to" @disabled(! $picked)>
                        <small>{{ __('To') }}</small>
                        <b class="{{ $to ? '' : 'is-empty' }}">{{ $to?->name ?? ($picked ? __('Choose to see the fare') : __('Pick where you are waiting first')) }}</b>
                    </button>
                    {{-- Quick actions: a QUICK pill that fans out My location, Switch and Start over. --}}
                    <div class="qa" data-qa>
                        <button type="button" class="qa-item is-near" data-qa-act="near" hidden><x-ui.icon name="pin" /><span>{{ __('My location') }}</span></button>
                        <button type="button" class="qa-item is-switch" data-qa-act="switch" @disabled(! ($picked && $to))><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4v16M7 4 3.5 7.5M7 4l3.5 3.5M17 20V4m0 16-3.5-3.5M17 20l3.5-3.5"/></svg><span>{{ __('Switch') }}</span></button>
                        <button type="button" class="qa-item is-reset" data-qa-act="reset" @disabled(! $picked)><x-ui.icon name="refresh" /><span>{{ __('Start over') }}</span></button>
                        <button type="button" class="qa-main" data-qa-main aria-expanded="false" aria-label="{{ __('Quick actions') }}">
                            <svg class="qa-main-plus" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                            <svg class="qa-main-spin" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M21 12a9 9 0 1 1-6.2-8.6"/></svg>
                            <x-ui.icon name="check" class="qa-main-check" />
                        </button>
                        <span class="qa-label" data-qa-label role="status" data-idle="{{ __('Quick actions') }}" data-pick="{{ __('Pick an action') }}" data-finding="{{ __('Finding you…') }}" data-switched="{{ __('Switched') }}" data-reset="{{ __('Started over') }}" data-found="{{ __(':stop found', ['stop' => '__STOP__']) }}">{{ __('Quick actions') }}</span>
                    </div>
                </div>
                <div class="trip-chips" data-trip-chips hidden>
                    <p class="field-label">{{ __('Your trips') }}</p>
                    <div class="trip-chips-row" data-trip-chips-row></div>
                </div>

                {{-- Panel: where are you waiting? Smart picks first, every stop one tap away. --}}
                <dialog class="trip-sheet" data-trip-sheet="from" aria-labelledby="sheet-from-h">
                    <div class="trip-sheet-head"><h3 id="sheet-from-h">{{ __('Where are you waiting?') }}</h3><button type="button" class="trip-sheet-close" data-sheet-close>{{ __('Close') }}</button></div>
                    <div class="trip-picks">
                        <button type="button" class="trip-pick" data-locate hidden>
                            <i class="trip-pick-icon is-near"><x-ui.icon name="pin" /></i>
                            <span class="trip-pick-text"><span data-locate-label>{{ __('Use my location') }}</span><small>{{ __('Finds the stop nearest to you') }}</small></span>
                        </button>
                        <button type="button" class="trip-pick" data-trip-last hidden>
                            <i class="trip-pick-icon is-last"><x-ui.icon name="clock" /></i>
                            <span class="trip-pick-text"><b data-trip-last-name></b><small>{{ __('Your last stop') }}</small></span>
                            <em class="trip-pick-time" data-trip-last-time></em>
                        </button>
                        @if ($busiest)
                            <button type="button" class="trip-pick" data-trip-stop="{{ $busiest->id }}" data-busiest>
                                <i class="trip-pick-icon is-busy"><x-ui.icon name="chart" /></i>
                                <span class="trip-pick-text"><b>{{ $busiest->name }}</b><small>{{ __('Busiest stop today') }}</small></span>
                                @if ($nextAt[$busiest->id] ?? null)<em class="trip-pick-time">{{ $nextAt[$busiest->id] }}<small>{{ __('next bus') }}</small></em>@endif
                            </button>
                        @endif
                    </div>
                    <details class="trip-all" data-trip-all>
                        <summary>{{ __('See all :count stops', ['count' => $route->checkpoints->count()]) }}<x-ui.icon name="chevron-down" /></summary>
                        <ul class="trip-line">
                            @foreach ($route->checkpoints as $stop)
                                <li><button type="button" class="trip-stop {{ $isEnd($stop) ? 'is-end' : '' }} {{ $picked && $stop->is($from) ? 'is-on' : '' }}" data-trip-stop="{{ $stop->id }}" @disabled($to && $stop->is($to)) @if ($picked && $stop->is($from)) aria-current="true" @endif>
                                    <span class="trip-dot" aria-hidden="true"></span>
                                    <span class="trip-stop-name">{{ $stop->name }}<small>@if ($to && $stop->is($to)){{ __('Where you are going') }}@else{{ $isEnd($stop) ? __('Terminal').' · ' : '' }}{{ __(':km km', ['km' => $km($stop)]) }}@endif</small></span>
                                    <span class="trip-stop-time">@if ($nextAt[$stop->id] ?? null){{ $nextAt[$stop->id] }}<small>{{ __('next bus') }}</small>@endif</span>
                                </button></li>
                            @endforeach
                        </ul>
                    </details>
                </dialog>

                {{-- Panel: where are you going? Any stop but yours; the direction follows. --}}
                @if ($picked)
                    <dialog class="trip-sheet" data-trip-sheet="to" aria-labelledby="sheet-to-h">
                        <div class="trip-sheet-head"><h3 id="sheet-to-h">{{ __('Where are you going?') }}</h3><button type="button" class="trip-sheet-close" data-sheet-close>{{ __('Close') }}</button></div>
                        <ul class="trip-line">
                            @foreach ($route->checkpoints as $stop)
                                <li><button type="button" class="trip-stop {{ $isEnd($stop) ? 'is-end' : '' }} {{ $to && $stop->is($to) ? 'is-on' : '' }} {{ $stop->is($from) ? 'is-from' : '' }}" data-trip-to="{{ $stop->id }}" @disabled($stop->is($from)) @if ($to && $stop->is($to)) aria-current="true" @endif>
                                    <span class="trip-dot" aria-hidden="true"></span>
                                    <span class="trip-stop-name">{{ $stop->name }}<small>@if ($stop->is($from)){{ __('You are here') }}@else{{ __(':km km from your stop', ['km' => rtrim(rtrim(number_format(abs($stop->pivot->km_from_origin - $from->pivot->km_from_origin), 1), '0'), '.')]) }}@endif</small></span>
                                </button></li>
                            @endforeach
                        </ul>
                    </dialog>
                @endif

                <div class="trip-native" data-trip-native>
                <fieldset class="fieldset" data-tour="direction">
                    <legend class="field-label">{{ __('Direction') }}</legend>
                    <div class="segmented">
                        @foreach ($routes as $option)
                            <label>
                                <input class="choice-input" type="radio" name="route" value="{{ $option->id }}" @checked($option->is($route))>
                                <span class="segment">{{ $option->origin()?->name }} → {{ $option->destination()?->name }}</span>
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
                    <legend class="field-label">{{ __('Bus type') }}</legend>
                    <div class="segmented">
                        @foreach (['all' => __('All'), 'aircon' => __('Aircon'), 'ordinary' => __('Ordinary')] as $value => $label)
                            <label><input class="choice-input" type="radio" name="type" value="{{ $value }}" @checked($type === $value)><span class="segment">{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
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
                        <p class="muted text-sm"><span class="live-dot" aria-hidden="true"></span><span data-updated>{{ __('Updated :time', ['time' => now()->format('g:i A')]) }}</span></p>
                    </div>

                    <x-ui.alert tone="warn" :title="__('Showing info from :time', ['time' => now()->format('g:i A')])" class="stale-banner" data-stale hidden>
                        {{ __('No connection right now. We\'ll keep trying.') }}
                    </x-ui.alert>

                    @if ($buses->isEmpty())
                        <x-ui.card data-tour="buses">
                            <x-ui.empty :title="$type === 'all' ? __('No buses on their way yet') : __('No :type buses on their way yet', ['type' => __(ucfirst($type))])" icon="bus">
                                {{ __('Buses appear here once a Line Inspector reports them before your stop.') }}
                            </x-ui.empty>
                        </x-ui.card>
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
                            $shown = 3; // more buses fold under "Show more"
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
                                                <small>{{ __('in :time', ['time' => Duration::minutes($position->etaMinutes)]) }}</small>
                                            @endif
                                        </span>
                                        <x-ui.icon name="chevron-down" class="bus-row-chevron" />
                                    </summary>
                                    @if ($n === 0 && $position->isMoving() && $position->etaMinutes && $position->checkpoint)
                                        @php($elapsed = max(0, $position->report->reported_at->diffInMinutes(now())))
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
                                        <p>{{ $position->status === BusPosition::AT_TERMINAL ? __('Waiting at :stop', ['stop' => $position->checkpoint->name]) : __('Last seen at :stop', ['stop' => $position->checkpoint->name]) }}
                                            · {{ $position->report->reported_at->diffForHumans() }}@if ($position->status === BusPosition::DELAYED) · {{ __('no new report yet') }}@endif</p>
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
                        </section>
                    @endif

                    @if ($picked)
                        @include('partials.app-hint')
                    @endif

                    <x-ui.card :title="__('Fare')" data-tour="fare">
                        @if ($fare)
                            <p class="muted text-sm">{{ $from->name }} → {{ $to->name }} · {{ __('about :km km', ['km' => rtrim(rtrim(number_format($fare['km'], 1), '0'), '.')]) }}</p>
                            <dl class="fare-list mt-3">
                                @foreach ($fare['classes'] as $row)
                                    <div>
                                        <dt>{{ __($row['class']->label().' bus') }}</dt>
                                        <dd class="num"><strong>₱{{ number_format($row['regular'], 2) }}</strong>
                                            <span class="fare-disc">{{ __('Student, senior or PWD') }}: <strong>₱{{ number_format($row['discounted'], 2) }}</strong></span></dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p class="muted">{{ __('Choose where you\'re going to see the fare.') }}</p>
                        @endif
                        <p class="mt-3"><a class="font-semibold" href="{{ route('fares', ['route' => $route->id, 'type' => $type]) }}">{{ __('See the full fare matrix') }}</a></p>
                    </x-ui.card>

                    <x-ui.card :title="__('Along the route')" data-tour="route" class="route-card">
                        {{-- A railway-style map; the line diagram below is the fallback when
                             the phone saves data, is offline, or has no JavaScript. --}}
                        <x-route-map :map="$map">
                            <x-route-line :route="$route" :positions="$onRoute" :highlight="$picked ? $from->id : null" :to="$to?->id" />
                            <p class="field-hint mt-3">{{ $to ? __('Your trip is highlighted. Bus positions between checkpoints are estimates.') : __('Bus positions between checkpoints are estimates.') }}</p>
                        </x-route-map>
                    </x-ui.card>

                    <x-lost-and-found />
                </div>
            </section>
        </div>
    @endif

    <x-tour :steps="[
        [['[data-trip-pick=from]', '#from'], __('Your stop'), __('Choose the stop where you are waiting.')],
        [['[data-trip-pick=to]', '#to'], __('Where you are going'), __('Optional. Choose your stop to see the fare and your part of the route.')],
        ['[data-tour=type]', __('Bus type'), __('Show all buses, aircon buses only, or ordinary buses only.')],
        ['[data-tour=buses]', __('Buses coming'), __('The first bus is the next to arrive. Tap a bus to see where it was last seen.')],
        ['[data-tour=fare]', __('Fare'), __('Your regular fare and the student, senior or PWD fare.')],
        ['[data-tour=route]', __('Along the route'), __('Shows every stop and where the buses are. Your part of the trip is highlighted.')],
    ]" />
</x-layouts.public>
