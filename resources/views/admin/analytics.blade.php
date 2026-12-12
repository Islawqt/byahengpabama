@php
    $min = fn (?int $minutes) => $minutes === null ? '—' : $minutes.' min';
    $maxDay = max(1, collect($data['days'])->max('reports'));
    $maxHour = max(1, collect($data['hours'])->max('lookups'));
    $everyNth = max(1, (int) ceil(count($data['days']) / 10)); // keep the date labels readable
@endphp
<x-layouts.admin title="Analytics" active="analytics" heading="Analytics"
    intro="Worked out from checkpoint reports, passenger lookups and announcement views. Lookups are anonymous: only the trip and the time are kept.">
    <x-slot:actions>
        <x-ui.button type="button" icon="download" data-open-dialog="report-dialog">Download report</x-ui.button>
    </x-slot:actions>

    {{-- Download: what to include and which format. The last choice is remembered on this device. --}}
    <dialog id="report-dialog" class="report-dialog" aria-labelledby="report-h">
        <form method="GET" action="{{ route('admin.analytics.download') }}" data-remember="bp-report">
            <div class="report-dialog-head">
                <div>
                    <h2 id="report-h">Download report</h2>
                    <p class="muted text-sm">{{ $from->isSameDay($to) ? $from->format('F j, Y') : $from->format('M j').' to '.$to->format('M j, Y') }} · {{ $route?->name ?? 'Both directions' }}</p>
                </div>
                <button type="button" class="report-dialog-x" data-close-dialog aria-label="Close"><x-ui.icon name="x" /></button>
            </div>
            <input type="hidden" name="from" value="{{ $from->toDateString() }}">
            <input type="hidden" name="to" value="{{ $to->toDateString() }}">
            @if ($route)<input type="hidden" name="route" value="{{ $route->id }}">@endif

            <x-ui.choice-grid label="What to include" name="content" :cols="2" selected="summary" :options="[
                'summary' => ['label' => 'Summary', 'sub' => 'Key numbers, highlights, reports per day and the top 5 lists. 1–2 pages.'],
                'full' => ['label' => 'Full report', 'sub' => 'Every section of this page, every row.'],
            ]" />

            <fieldset class="fieldset mt-4">
                <legend class="field-label">Format</legend>
                <div class="report-formats">
                    @foreach ($formats as $key => [$label, $use])
                        <label>
                            <input class="choice-input" type="radio" name="format" value="{{ $key }}" @checked($key === 'pdf')>
                            <span class="report-format">
                                <span class="report-format-badge is-{{ $key }}">{{ strtoupper($key === 'xlsx' ? 'xls' : ($key === 'docx' ? 'doc' : $key)) }}</span>
                                <span><b>{{ $label }}</b><small>{{ $use }}</small></span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="report-dialog-foot">
                <x-ui.button type="button" variant="secondary" data-close-dialog>Cancel</x-ui.button>
                <x-ui.button type="submit" icon="download">Download</x-ui.button>
            </div>
        </form>
    </dialog>

    {{-- Period and route --}}
    <form method="GET" action="{{ route('admin.analytics') }}" class="card analytics-filters">
        <nav class="direction-switch" aria-label="Period">
            @foreach ($periods as $key => [$label])
                <a href="{{ route('admin.analytics', array_filter(['period' => $key, 'route' => $route?->id])) }}" @if ($period === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="analytics-custom">
            <x-ui.field label="From" name="from" type="date" :value="$from->toDateString()" :max="now()->toDateString()" />
            <x-ui.field label="To" name="to" type="date" :value="$to->toDateString()" :max="now()->toDateString()" />
            <x-ui.select label="Route" name="route" id="route" placeholder="All routes" :options="$routes->pluck('name', 'id')->all()" :selected="$route?->id" />
            <x-ui.button type="submit" variant="secondary" data-busy-label="Loading…">Show</x-ui.button>
        </div>
    </form>

    <p class="muted text-sm mt-4 mb-3">
        {{ $from->isSameDay($to) ? $from->format('F j, Y') : $from->format('M j').' to '.$to->format('M j, Y') }}
        · {{ $route?->name ?? 'All routes' }}
    </p>

    <div class="bento mb-6">
        <x-ui.stat class="span-3" label="Checkpoint reports" :value="number_format($data['summary']['reports'])" />
        <x-ui.stat class="span-3" label="Completed trips" :value="number_format($data['summary']['trips'])" :hint="'Reached the last stop'.($data['summary']['problems'] ? ' · '.$data['summary']['problems'].' bus '.str('problem')->plural($data['summary']['problems']).' marked' : '')" />
        <x-ui.stat class="span-3" label="Buses in service" :value="$data['summary']['buses']" hint="Reported at least once" />
        <x-ui.stat class="span-3" label="Passenger lookups" :value="number_format($data['summary']['lookups'])" />
    </div>

    <div class="bento">
        {{-- Reports per day --}}
        <x-ui.card class="span-8" title="Reports per day">
            @if ($data['summary']['reports'] === 0)
                <x-ui.empty title="No reports in this period" icon="clock">Pick a longer period, or wait for inspectors to report.</x-ui.empty>
            @else
                <ol class="bars {{ count($data['days']) > 10 ? 'bars-tight' : '' }}" style="--count: {{ count($data['days']) }}" aria-label="Reports per day">
                    @foreach ($data['days'] as $i => $day)
                        <li style="--v: {{ round($day['reports'] / $maxDay, 4) }}; --i: {{ $i }}" title="{{ $day['label'] }}: {{ $day['reports'] }} reports">
                            <span class="bar-value num">{{ $day['reports'] }}</span>
                            <span class="bar"></span>
                            <span class="bar-label">{{ $i % $everyNth === 0 ? $day['label'] : '' }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.card>

        {{-- Reports per inspector --}}
        <x-ui.card class="span-4" flush title="Reports per Line Inspector">
            @if (empty($data['inspectors']))
                <x-ui.empty title="No reports in this period" icon="clock" />
            @else
                <table class="data-table">
                    <thead><tr><th>Line Inspector</th><th class="num">Reports</th></tr></thead>
                    <tbody>
                        @foreach ($data['inspectors'] as $row)
                            <tr><td>{{ $row['inspector'] }}</td><td class="num">{{ number_format($row['reports']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-ui.card>

        {{-- Travel times --}}
        <x-ui.card class="span-12" flush title="Travel times between checkpoints"
            subtitle="Measured from the reports of the same bus on the same trip. If a segment is often slower, update its minutes in Routes & fares.">
            <div class="table-scroll">
            <table class="data-table" data-stack="md">
                <thead><tr><th>Segment</th><th class="num">Trips</th><th class="num">Average</th><th class="num">Shortest</th><th class="num">Longest</th><th class="num">Estimate uses</th><th></th></tr></thead>
                <tbody>
                    @foreach ($data['segments'] as $row)
                        @if (! $route && $row['route'] !== ($previous ?? null))
                            <tr class="group-row"><th colspan="7" scope="colgroup">{{ $previous = $row['route'] }}</th></tr>
                        @endif
                        <tr>
                            <td data-label="Segment" class="font-semibold">{{ $row['from'] }} → {{ $row['to'] }}</td>
                            <td data-label="Trips" class="num">{{ $row['trips'] }}</td>
                            <td data-label="Average" class="num font-semibold">{{ $min($row['average']) }}</td>
                            <td data-label="Shortest" class="num">{{ $min($row['shortest']) }}</td>
                            <td data-label="Longest" class="num">{{ $min($row['longest']) }}</td>
                            <td data-label="Estimate uses" class="num">{{ $min($row['estimate']) }}</td>
                            <td data-label="Check">@if ($row['slow'])<x-ui.badge tone="warn" title="On average {{ $row['difference'] }} minutes slower than the time used for arrival estimates">+{{ $row['difference'] }} min</x-ui.badge>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </x-ui.card>

        {{-- Lookups per hour --}}
        <x-ui.card class="span-12" title="Passenger lookups by hour of the day" subtitle="When passengers check for buses.">
            @if ($data['summary']['lookups'] === 0)
                <x-ui.empty title="No lookups in this period" icon="info">Lookups are counted when a passenger picks a stop on Track a bus.</x-ui.empty>
            @else
                <ol class="bars bars-tight" style="--count: 24" aria-label="Lookups per hour">
                    @foreach ($data['hours'] as $hour)
                        <li style="--v: {{ round($hour['lookups'] / $maxHour, 4) }}; --i: {{ $hour['hour'] }}" title="{{ $hour['label'] }}: {{ $hour['lookups'] }} lookups">
                            <span class="bar-value num">{{ $hour['lookups'] ?: '' }}</span>
                            <span class="bar"></span>
                            <span class="bar-label">{{ $hour['hour'] % 3 === 0 ? $hour['label'] : '' }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.card>

        {{-- Reports per checkpoint --}}
        <x-ui.card class="span-4" flush title="Reports per checkpoint">
            <table class="data-table">
                <thead><tr><th>Checkpoint</th><th class="num">Reports</th></tr></thead>
                <tbody>
                    @foreach ($data['checkpoints'] as $row)
                        <tr>
                            <td>{{ $row['checkpoint'] }} @if ($row['silent'])<x-ui.badge tone="danger">No reports</x-ui.badge>@endif</td>
                            <td class="num">{{ number_format($row['reports']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        {{-- Lookups per stop --}}
        <x-ui.card class="span-4" flush title="Most-checked waiting stops">
            @if (empty($data['stops']))
                <x-ui.empty title="No lookups in this period" icon="pin" />
            @else
                <table class="data-table">
                    <thead><tr><th>Waiting stop</th><th class="num">Lookups</th></tr></thead>
                    <tbody>
                        @foreach ($data['stops'] as $row)
                            <tr><td>{{ $row['stop'] }}</td><td class="num">{{ number_format($row['lookups']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-ui.card>

        {{-- Fare pairs --}}
        <x-ui.card class="span-4" flush title="Fares checked most often">
            @if (empty($data['pairs']))
                <x-ui.empty title="No fares checked in this period" icon="info" />
            @else
                <table class="data-table">
                    <thead><tr><th>Trip</th><th class="num">Lookups</th></tr></thead>
                    <tbody>
                        @foreach ($data['pairs'] as $row)
                            <tr><td>{{ $row['from'] }} → {{ $row['to'] }}</td><td class="num">{{ number_format($row['lookups']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-ui.card>

        {{-- Announcement reach --}}
        <x-ui.card class="span-12" flush title="Announcement views" subtitle="Times each post was opened since it was published.">
            @if (empty($data['announcements']))
                <x-ui.empty title="No announcements published yet" icon="info" />
            @else
                <table class="data-table">
                    <thead><tr><th>Announcement</th><th class="num">Views</th></tr></thead>
                    <tbody>
                        @foreach ($data['announcements'] as $row)
                            <tr><td><span class="font-semibold">{{ $row['title'] }}</span><br><span class="muted text-xs">{{ $row['category'] }} · {{ $row['published'] }}</span></td><td class="num">{{ number_format($row['views']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-ui.card>
    </div>
</x-layouts.admin>
