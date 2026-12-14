@php($hour = (int) now()->format("G"))
<x-layouts.admin title="Dashboard" active="tracking" :heading="($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening')).', '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :intro="now()->format('l, M j').' · live from Line Inspector checkpoint reports.'">
    {{-- Without JavaScript, reload now and then; with it, ui.js updates this section in place. --}}
    <x-slot:head><noscript><meta http-equiv="refresh" content="30"></noscript>@vite('resources/js/route-map.js')</x-slot:head>

    <div id="dashboard-live" data-live="30" data-version="{{ $version }}">
    <p class="muted text-sm mb-3"><span class="live-dot" aria-hidden="true"></span><span data-updated>Updated {{ now()->format('g:i A') }}</span></p>

    <div class="dash-grid">
        {{-- The hero: one direction on the map, and the bus furthest along it. --}}
        @if ($route && $map)
                        @php($p = $lead['position'] ?? null)
            <section class="hero-trip route-card rise" id="dash-map" style="--i: 0" aria-labelledby="hero-h" data-tour="map">
                <div class="hero-trip-head dash-desk">
                    <div>
                        <p class="hero-trip-label">{{ $p ? 'BUS '.$p->bus->number.' · '.mb_strtoupper(__($p->bus->class->label())) : 'NO BUS ON THE ROAD' }}</p>
                        <p class="hero-trip-big" id="hero-h">{{ $route->origin()?->code ?? $route->origin()?->name }}</p>
                        <p class="hero-trip-label">{{ $route->origin()?->name }}</p>
                    </div>
                    <div class="hero-trip-mid">
                        @if ($p && $p->etaMinutes !== null && $lead['next'])
                            <p class="num">{{ \App\Support\Duration::minutes((int) $p->etaMinutes) }}</p>
                            <p class="hero-trip-label">to {{ $lead['next']->name }}</p>
                        @elseif ($p)
                            <p class="num">{{ $p->statusLabel() }}</p>
                            <p class="hero-trip-label">at {{ $p->checkpoint?->name }}</p>
                        @endif
                    </div>
                    <div style="text-align:right">
                        <p class="hero-trip-label">&nbsp;</p>
                        <p class="hero-trip-big">{{ $route->destination()?->code ?? $route->destination()?->name }}</p>
                        <p class="hero-trip-label">{{ $route->destination()?->name }}</p>
                    </div>
                </div>
                @if ($routes->count() > 1)
                    <nav class="direction-switch" aria-label="Direction">
                        @foreach ($routes as $option)
                            <a href="{{ route('admin', ['route' => $option->id]) }}" data-swap="#dash-map" @if ($option->is($route)) aria-current="true" @endif>{{ $option->directionLabel() }}</a>
                        @endforeach
                    </nav>
                @endif
                <x-route-map :map="$map">
                    <x-route-line :route="$route" :positions="$positions->filter(fn ($x) => $x->route?->is($route))" />
                </x-route-map>
                @if ($p)
                    <ol class="trip-progress dash-desk" style="--done: {{ $lead['stops']->count() > 1 ? round($lead['at'] / ($lead['stops']->count() - 1), 3) : 0 }}" aria-label="Bus {{ $p->bus->number }} along the route">
                        @foreach ($lead['stops'] as $i => $stop)
                            <li class="{{ $i < $lead['at'] ? 'is-done' : ($i === $lead['at'] ? 'is-now' : '') }}" @if ($i === $lead['at']) aria-current="step" @endif><i></i><abbr title="{{ $stop->name }}">{{ $stop->code ?: $stop->name }}</abbr></li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif

        <div class="dash-side">
        <div class="dash-tiles">
            <x-admin.spark-tile dark :i="1" label="On the road now" icon="bus" :value="$stats['on_the_road']" :of="$stats['active_buses']" :values="$week['buses']" color="#FF8A80"
                :hint="collect([$stats['stopped'] ? $stats['stopped'].' stopped' : null, $stats['delayed'] ? $stats['delayed'].' delayed' : null])->filter()->implode(' · ') ?: 'Buses reported each day'" />
            <x-admin.spark-tile :i="2" label="Reports today" icon="check-circle" :value="$stats['reports_today']" :values="$week['reports']"
                :hint="$stats['inspectors_today'] ? $stats['inspectors_today'].' '.\Illuminate\Support\Str::plural('inspector', $stats['inspectors_today']).' reporting today' : null" />
            <x-admin.spark-tile :i="3" label="New complaints" icon="mail" :value="$newComplaints" :values="$week['complaints']" color="var(--warn)"
                :hint="$newComplaints ? ($newComplaints === 1 ? '1 new complaint' : $newComplaints.' new complaints').' to read' : 'All caught up'" />
            <x-admin.spark-tile :i="4" label="Passenger lookups" icon="search" :value="$stats['lookups_today']" :values="$week['lookups']" color="var(--ok)" />
        </div>
            @php($problems = $positions->filter(fn ($x) => $x->problem))
            @php($todoCount = $flagged->count() + $problems->count() + $openComplaints->count() + $lostLooking->count())
            @php($todoLate = $openComplaints->filter(fn ($c) => $c->created_at->lte(now()->subDays(\App\Support\AdminUpdates::OVERDUE_DAYS)))->count()
                + $lostLooking->filter(fn ($l) => $l->created_at->lte(now()->subDays(\App\Support\AdminUpdates::OVERDUE_DAYS)))->count())
            {{-- To do: a dropdown (open at first). Reports to check, bus problems, complaints and lost items. --}}
            <details class="card rise dash-check dash-todo" style="--i: 5" open data-keep="dash-todo">
                <summary class="card-header dash-todo-head">
                    <div>
                        <h2 class="card-title">To do @if ($todoCount)<span class="dash-todo-count">{{ $todoCount }}</span>@endif @if ($todoLate)<span class="dash-todo-late">{{ $todoLate }} overdue</span>@endif</h2>
                        <p class="card-subtitle dash-desk">Reports to check, bus problems, new complaints and lost items, in one place.</p>
                    </div>
                    <x-ui.icon name="chevron-down" class="dash-todo-chev" />
                </summary>
                <div class="dash-todo-body">
                @if ($flagged->isEmpty() && $problems->isEmpty() && $openComplaints->isEmpty() && $lostLooking->isEmpty())
                        <x-ui.empty title="Nothing to check" icon="check-circle">Flagged reports, bus problems, new complaints and lost items show up here.</x-ui.empty>
                @else
                        <ul>
                            @foreach ($flagged as $report)
                                    <li class="dash-check-row">
                                        <x-ui.badge tone="warn">Report</x-ui.badge>
                                        <div class="dash-check-text">
                                                <b>{{ $report->bus->label() }} at {{ $report->checkpoint->name }}</b>
                                                <small>{{ $report->flag }} By {{ $report->inspector?->name ?? 'Deleted account' }} · {{ $report->reported_at->format('M j, g:i A') }}</small>
                                        </div>
                                        <div class="dash-check-actions">
                                                <form method="POST" action="{{ route('admin.reports.keep', $report) }}">@csrf @method('PATCH')<x-ui.button type="submit" variant="secondary" size="sm">Keep</x-ui.button></form>
                                                <form method="POST" action="{{ route('admin.reports.void', $report) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">Void</x-ui.button></form>
                                        </div>
                                    </li>
                            @endforeach
                            @foreach ($problems as $position)
                                    <li class="dash-check-row">
                                        <x-ui.badge tone="danger">Problem</x-ui.badge>
                                        <div class="dash-check-text">
                                                <b>{{ $position->bus->label() }} · {{ $position->problem->label() }}</b>
                                                <small>{{ $position->checkpoint?->name ?? '—' }} · {{ $position->problem->reported_at->diffForHumans(short: true) }}</small>
                                        </div>
                                        <x-admin.forward to="mechanic" kind="problem" :id="$position->problem->id"
                                            :text="'Bus problem: '.$position->bus->label().PHP_EOL.$position->problem->label().' at '.($position->checkpoint?->name ?? 'unknown place').', reported '.$position->problem->reported_at->format('M j, g:i A').($position->problem->reporter ? ' by '.$position->problem->reporter->name : '')" />
                                    </li>
                            @endforeach
                            @foreach ($openComplaints as $complaint)
                                    <li class="dash-check-row">
                                        <x-ui.badge tone="ok">Complaint</x-ui.badge>
                                        <div class="dash-check-text">
                                                <b>{{ $complaint->ticket }} · {{ \App\Models\Complaint::CATEGORIES[$complaint->category] ?? $complaint->category }}</b>
                                                <small>{{ \App\Models\Complaint::STATUSES[$complaint->status] ?? $complaint->status }} · {{ $complaint->created_at->diffForHumans(short: true) }}</small>
                                        </div>
                                        <div class="dash-check-actions">
                                            <x-ui.button size="sm" variant="secondary" :href="route('admin.complaints.index', ['status' => $complaint->status]).'#complaint-'.$complaint->id">Open</x-ui.button>
                                            <x-admin.forward :complaint="$complaint" />
                                        </div>
                                    </li>
                            @endforeach
                            @foreach ($lostLooking as $lost)
                                    <li class="dash-check-row">
                                        <x-ui.badge tone="info">Lost item</x-ui.badge>
                                        <div class="dash-check-text">
                                                <b>{{ $lost->ticket }} · {{ $lost->itemLabel() }}</b>
                                                <small>{{ $lost->route?->directionLabel() }}, {{ strtolower($lost->timeLabel()) }}@if ($lost->busLabel()) · {{ $lost->busLabel() }}@endif · {{ $lost->created_at->diffForHumans(short: true) }}</small>
                                        </div>
                                        <div class="dash-check-actions">
                                            <x-ui.button size="sm" variant="secondary" :href="route('admin.lost.index').'#lost-'.$lost->id">Open</x-ui.button>
                                            <x-admin.forward :lost="$lost" />
                                        </div>
                                    </li>
                            @endforeach
                        </ul>
                @endif
                </div>
            </details>
        </div>
    </div>

    <div class="dash-row">
        <x-ui.card title="Buses" subtitle="Where each bus was last reported. Updates by itself." data-tour="buses" class="rise" style="--i: 6">
            @if ($positions->isEmpty())
                <x-ui.empty title="No buses yet" icon="bus">
                    Add your buses first; inspectors can then report them at checkpoints.
                    <x-slot:actions><x-ui.button size="sm" :href="route('admin.buses.index')">Add a bus</x-ui.button></x-slot:actions>
                </x-ui.empty>
            @else
                <ul class="dash-buses">
                    @foreach ($positions as $position)
                        <li class="dash-bus{{ $loop->index >= 3 ? ' dash-bus-extra' : '' }}" style="view-transition-name: dash-bus-{{ $position->bus->id }}">
                            <p class="dash-bus-no">{{ $position->bus->number }}<small>{{ __($position->bus->class->label()) }}</small></p>
                            <div class="dash-bus-at min-w-0">
                                <small>{{ $position->route?->name ?? 'No route yet' }}</small>
                                @if ($position->report)
                                    <b data-watch="at-{{ $position->bus->id }}">{{ $position->report->checkpoint->name }}</b>
                                    · {{ $position->report->reported_at->format('g:i A') }} <span class="muted">({{ $position->report->reported_at->diffForHumans(short: true) }}{{ $position->report->inspector ? ', '.$position->report->inspector->name : '' }})</span>
                                @else
                                    <span class="muted">Never reported</span>
                                @endif
                                @if ($position->problem)
                                    <p class="text-sm mt-1"><span class="font-semibold">{{ $position->problem->label() }}</span>
                                        <span class="muted">· {{ $position->problem->reported_at->diffForHumans(short: true) }}{{ $position->problem->reporter ? ' · '.$position->problem->reporter->name : '' }}</span></p>
                                @endif
                            </div>
                            <div class="dash-bus-side">
                                <x-ui.status-badge :status="$position->status" data-watch="status-{{ $position->bus->id }}" />
                                @if ($position->problem)
                                    <form method="POST" action="{{ route('admin.problems.resolve', $position->problem) }}">
                                        @csrf @method('PATCH')
                                        <x-ui.button type="submit" size="sm" variant="secondary">Back on the road</x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($positions->count() > 3)
                    <a class="dash-bus-more" href="{{ route('admin.buses.index') }}">{{ $positions->count() - 3 }} more {{ \Illuminate\Support\Str::plural('bus', $positions->count() - 3) }}</a>
                @endif
            @endif
        </x-ui.card>

    </div>

    <x-ui.card flush title="Latest checkpoint reports" subtitle="The ten most recent reports from all inspectors" class="mt-4 rise dash-desk" style="--i: 7">
        @if ($recent->isEmpty())
            <x-ui.empty title="No reports yet" icon="clock">Reports appear here as inspectors mark buses at checkpoints.</x-ui.empty>
        @else
            <table class="data-table">
                <thead><tr><th>Time</th><th>Bus</th><th>Checkpoint</th><th>Direction</th><th>Inspector</th></tr></thead>
                <tbody>
                    @foreach ($recent as $report)
                        <tr style="view-transition-name: dash-report-{{ $report->id }}">
                            <td data-label="Time" class="whitespace-nowrap">{{ $report->reported_at->format('M j, g:i A') }}</td>
                            <td data-label="Bus" class="font-semibold">{{ $report->bus->label() }}</td>
                            <td data-label="Checkpoint">{{ $report->checkpoint->name }}</td>
                            <td data-label="Direction">{{ $report->busRoute->name }}</td>
                            <td data-label="Inspector">{{ $report->inspector?->name ?? 'Deleted account' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.card>
    </div>
    <x-tour :steps="[
        [['.admin-tabbar', '.admin-nav'], 'Menu', 'Manage buses, routes and fares, bulletins, staff accounts and settings. On a phone, More shows every page.'],
        ['[data-tour=map]', 'On the road', 'Each direction on the map, with the bus furthest along it and where it is among the stops.'],
        ['.dash-tiles', 'Today at a glance', 'Buses on the road, reports, new complaints and passenger lookups, each with the last 7 days.'],
        ['[data-tour=buses]', 'Buses', 'Where each bus was last reported, by whom, and when. It updates by itself.'],
        ['.help-btn', 'Help', 'Tap Help on this page to see this guide again.'],
    ]" />
</x-layouts.admin>
