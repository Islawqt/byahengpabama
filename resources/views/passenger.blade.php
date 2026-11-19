@php use App\Services\BusPosition; use App\Support\Duration; @endphp
<x-layouts.public :title="__('Track a bus')" width="page" active="track" :description="__('See which Pabama buses are coming to your stop and about how long they will take.')">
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
            <form id="trip" class="card tracker-form" method="GET" action="{{ route('passenger') }}" data-tracker-form>
                <h2 class="visually-hidden">{{ __('Your trip') }}</h2>
                <fieldset class="fieldset">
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
                <x-ui.select :label="__('I\'m waiting at')" name="from" id="from" :options="$route->checkpoints->pluck('name', 'id')->all()" :selected="$from->id" size="lg" />
                <x-ui.select :label="__('Going to')" name="to" id="to" :placeholder="__('Choose to see the fare')"
                    :options="$route->checkpoints->filter(fn ($c) => $c->pivot->sequence > $from->pivot->sequence)->pluck('name', 'id')->all()"
                    :selected="$to?->id" />
                <fieldset class="fieldset">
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
                        <h2 id="live-h" class="text-lg">{{ __('Buses coming to :stop', ['stop' => $from->name]) }}</h2>
                        <p class="muted text-sm"><span class="live-dot" aria-hidden="true"></span><span data-updated>{{ __('Updated :time', ['time' => now()->format('g:i A')]) }}</span></p>
                    </div>

                    <x-ui.alert tone="warn" :title="__('Showing info from :time', ['time' => now()->format('g:i A')])" class="stale-banner" data-stale hidden>
                        {{ __('No connection right now. We\'ll keep trying.') }}
                    </x-ui.alert>

                    @if ($buses->isEmpty())
                        <x-ui.card>
                            <x-ui.empty :title="$type === 'all' ? __('No buses on their way yet') : __('No :type buses on their way yet', ['type' => __(ucfirst($type))])" icon="bus">
                                {{ __('Buses appear here once a Line Inspector reports them before your stop.') }}
                            </x-ui.empty>
                        </x-ui.card>
                    @else
                        @php($next = $buses->first())
                        <article class="card next-bus" style="view-transition-name: bus-{{ $next->bus->id }}">
                            <p class="eyebrow">{{ __('Next bus') }}</p>
                            <div class="next-bus-row">
                                <div>
                                    <p class="next-bus-name">{{ $next->bus->label() }}</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <x-ui.status-badge :status="$next->status" data-watch="status-{{ $next->bus->id }}" />
                                        <x-ui.badge tone="neutral">{{ __($next->bus->class->label()) }}</x-ui.badge>
                                    </div>
                                </div>
                                <div class="eta">
                                    @if ($next->isStopped())
                                        <span class="eta-value eta-now eta-delayed" data-watch="eta-{{ $next->bus->id }}">{{ __('Stopped') }}</span>
                                    @elseif ($next->status === BusPosition::DELAYED)
                                        <span class="eta-value eta-now eta-delayed" data-watch="eta-{{ $next->bus->id }}">{{ __('Delayed') }}</span>
                                    @elseif ($next->etaMinutes === 0)
                                        <span class="eta-value eta-now" data-watch="eta-{{ $next->bus->id }}">{{ __('Arriving now') }}</span>
                                    @else
                                        <span class="eta-label">{{ $next->status === BusPosition::AT_TERMINAL ? __('After it leaves') : __('About') }}</span>
                                        <span class="eta-value num" data-watch="eta-{{ $next->bus->id }}">{{ Duration::minutes($next->etaMinutes) }}</span>
                                    @endif
                                </div>
                            </div>
                            <p class="muted mt-3">
                                {{ $next->status === BusPosition::AT_TERMINAL ? __('Waiting at :stop', ['stop' => $next->checkpoint->name]) : __('Last seen at :stop', ['stop' => $next->checkpoint->name]) }}
                                · {{ $next->report->reported_at->diffForHumans() }}@if ($next->status === BusPosition::DELAYED) · {{ __('no new report yet') }}@endif
                            </p>
                            @if ($next->problem)
                                <p class="bus-problem mt-2"><x-ui.icon name="alert" /><span>{{ __(':problem reported :time', ['problem' => __($next->problem->label()), 'time' => $next->problem->reported_at->diffForHumans()]) }}</span></p>
                            @endif
                        </article>

                        @if ($buses->count() > 1)
                            <ul class="card card-flush bus-list" aria-label="{{ __('Later buses') }}">
                                @foreach ($buses->skip(1) as $position)
                                    <li class="bus-row" style="view-transition-name: bus-{{ $position->bus->id }}">
                                        <div class="min-w-0">
                                            <p class="font-semibold">{{ $position->bus->label() }}</p>
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                <x-ui.status-badge :status="$position->status" data-watch="status-{{ $position->bus->id }}" />
                                                <x-ui.badge tone="neutral">{{ __($position->bus->class->label()) }}</x-ui.badge>
                                            </div>
                                            <p class="muted text-sm mt-1">
                                                {{ $position->status === BusPosition::AT_TERMINAL ? __('Waiting at :stop', ['stop' => $position->checkpoint->name]) : __('Last seen at :stop', ['stop' => $position->checkpoint->name]) }}
                                                · {{ $position->report->reported_at->diffForHumans() }}@if ($position->status === BusPosition::DELAYED) · {{ __('no new report yet') }}@endif
                                            </p>
                                            @if ($position->problem)
                                                <p class="bus-problem text-sm mt-1"><x-ui.icon name="alert" /><span>{{ __(':problem reported :time', ['problem' => __($position->problem->label()), 'time' => $position->problem->reported_at->diffForHumans()]) }}</span></p>
                                            @endif
                                        </div>
                                        <p class="bus-row-eta num" data-watch="eta-{{ $position->bus->id }}">{{ $position->isStopped() ? __('Stopped') : ($position->status === BusPosition::DELAYED ? __('Delayed') : ($position->etaMinutes === 0 ? __('Now') : Duration::minutes($position->etaMinutes))) }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endif

                    <x-ui.card :title="__('Fare')">
                        @if ($fare)
                            <p class="muted text-sm">{{ $from->name }} → {{ $to->name }} · {{ rtrim(rtrim(number_format($fare['km'], 1), '0'), '.') }} km</p>
                            <dl class="fare-list mt-3">
                                @foreach ($fare['classes'] as $row)
                                    <div>
                                        <dt>{{ __($row['class']->label().' bus') }}</dt>
                                        <dd class="num"><strong>₱{{ number_format($row['regular'], 2) }}</strong>
                                            <span class="muted">· {{ __('₱:amount student, senior or PWD', ['amount' => number_format($row['discounted'], 2)]) }}</span></dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p class="muted">{{ __('Choose where you\'re going to see the fare.') }}</p>
                        @endif
                        <p class="mt-3"><a class="font-semibold" href="{{ route('fares', ['route' => $route->id, 'type' => $type]) }}">{{ __('See the full fare matrix') }}</a></p>
                    </x-ui.card>

                    <x-ui.card :title="__('Along the route')">
                        <x-route-line :route="$route" :positions="$onRoute" :highlight="$from->id" :to="$to?->id" />
                        <p class="field-hint mt-3">{{ $to ? __('Your trip is highlighted. Bus positions between checkpoints are estimates.') : __('Bus positions between checkpoints are estimates.') }}</p>
                    </x-ui.card>

                    <x-lost-and-found />
                </div>
            </section>
        </div>
    @endif

</x-layouts.public>
