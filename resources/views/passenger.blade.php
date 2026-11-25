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
            <form id="trip" class="card tracker-form @if ($picked && $to) is-collapsed @endif" method="GET" action="{{ route('passenger') }}" data-tracker-form>
                <h2 class="visually-hidden">{{ __('Your trip') }}</h2>
                @if ($picked && $to)
                    <div class="trip-summary">
                        <p class="trip-summary-text"><strong>{{ $from->name }} → {{ $to->name }}</strong><span>{{ ['all' => __('All'), 'aircon' => __('Aircon'), 'ordinary' => __('Ordinary')][$type] ?? '' }}</span></p>
                        <button type="button" class="trip-summary-edit" data-trip-edit>{{ __('Change') }}</button>
                    </div>
                @endif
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
                @if ($picked)
                    <x-ui.select :label="__('Going to')" name="to" id="to" :placeholder="__('Choose to see the fare')"
                        :options="$route->checkpoints->filter(fn ($c) => $c->pivot->sequence > $from->pivot->sequence)->pluck('name', 'id')->all()"
                        :selected="$to?->id" />
                @else
                    <x-ui.select :label="__('Going to')" name="to" id="to" :placeholder="__('Pick where you are waiting first')" :options="[]" disabled />
                @endif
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
                        <h2 id="live-h" class="text-lg">{{ $picked ? __('Buses coming to :stop', ['stop' => $from->name]) : __('Buses on this route') }}</h2>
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
                            $etaText = fn ($p, $first = false) => match (true) {
                                $p->isStopped() => __('Stopped'),
                                // Still at the terminal: the minutes are the trip time, not a countdown.
                                $p->status === BusPosition::AT_TERMINAL => __('Not left yet'),
                                $p->status === BusPosition::DELAYED => __('Delayed'),
                                $p->etaMinutes === 0 => $first ? __('Arriving now') : __('Now'),
                                default => Duration::minutes($p->etaMinutes),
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
                                            <span data-watch="eta-{{ $position->bus->id }}">{{ $etaText($position, $n === 0) }}</span>
                                            @if ($position->status === BusPosition::AT_TERMINAL && $position->etaMinutes)<small>{{ __('about :time after it leaves', ['time' => Duration::minutes($position->etaMinutes)]) }}</small>@endif
                                        </span>
                                        <x-ui.icon name="chevron-down" class="bus-row-chevron" />
                                    </summary>
                                    <div class="bus-row-body">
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

                    <x-ui.card :title="__('Along the route')" data-tour="route">
                        <x-route-line :route="$route" :positions="$onRoute" :highlight="$picked ? $from->id : null" :to="$to?->id" />
                        <p class="field-hint mt-3">{{ $to ? __('Your trip is highlighted. Bus positions between checkpoints are estimates.') : __('Bus positions between checkpoints are estimates.') }}</p>
                    </x-ui.card>

                    <x-lost-and-found />
                </div>
            </section>
        </div>
    @endif

    <x-tour :steps="[
        ['[data-tour=direction]', __('Direction'), __('Choose where the bus is going.')],
        ['#from', __('Your stop'), __('Choose the stop where you are waiting.')],
        ['#to', __('Where you are going'), __('Optional. Choose your stop to see the fare and your part of the route.')],
        ['[data-tour=type]', __('Bus type'), __('Show all buses, aircon buses only, or ordinary buses only.')],
        ['[data-tour=buses]', __('Buses coming'), __('The first bus is the next to arrive. Tap a bus to see where it was last seen.')],
        ['[data-tour=fare]', __('Fare'), __('Your regular fare and the student, senior or PWD fare.')],
        ['[data-tour=route]', __('Along the route'), __('Shows every stop and where the buses are. Your part of the trip is highlighted.')],
    ]" />
</x-layouts.public>
