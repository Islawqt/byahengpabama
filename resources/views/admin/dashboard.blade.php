<x-layouts.admin title="Bus tracking" active="tracking" heading="Bus tracking" intro="Live status from Line Inspector checkpoint reports. Updates by itself every 30 seconds.">
    {{-- Without JavaScript, reload now and then; with it, ui.js updates this section in place. --}}
    <x-slot:head><noscript><meta http-equiv="refresh" content="30"></noscript></x-slot:head>
    <x-slot:actions><x-ui.button :href="route('admin.buses.index')" icon="bus">Add a bus</x-ui.button></x-slot:actions>

    @if ($newComplaints)
        <x-ui.alert tone="warn" class="mb-4" :title="$newComplaints === 1 ? '1 new complaint' : $newComplaints.' new complaints'">
            <a href="{{ route('admin.complaints.index', ['status' => 'new']) }}">Open complaints</a>
        </x-ui.alert>
    @endif
    <div id="dashboard-live" data-live="30" data-version="{{ $version }}">
    <p class="muted text-sm mb-3"><span class="live-dot" aria-hidden="true"></span><span data-updated>Updated {{ now()->format('g:i A') }}</span></p>

    <div class="bento mb-6">
        <x-ui.stat class="span-3" label="Buses in service" :value="$stats['active_buses']" />
        <x-ui.stat class="span-3" label="On the road now" :value="$stats['on_the_road']" tone="ok" :hint="collect([$stats['stopped'] ? $stats['stopped'].' stopped with a problem' : null, $stats['delayed'] ? $stats['delayed'].' delayed: no report at the next checkpoint yet' : null])->filter()->implode(' · ') ?: null" />
        <x-ui.stat class="span-3" label="Reports today" :value="$stats['reports_today']" />
        <x-ui.stat class="span-3" label="Inspectors reporting today" :value="$stats['inspectors_today']" />
    </div>

    @if ($flagged->isNotEmpty())
        <x-ui.card title="Reports to check" subtitle="Sent after the inspector was asked whether it was the right bus. Keep it, or void it if it was wrong." class="mb-6">
            <ul class="grid gap-3">
                @foreach ($flagged as $report)
                    <li class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $report->bus->label() }} at {{ $report->checkpoint->name }} · {{ $report->reported_at->format('M j, g:i A') }}</p>
                            <p class="muted text-sm">{{ $report->flag }} By {{ $report->inspector?->name ?? 'Deleted account' }}.</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('admin.reports.keep', $report) }}">@csrf @method('PATCH')<x-ui.button type="submit" variant="secondary" size="sm">Keep</x-ui.button></form>
                            <form method="POST" action="{{ route('admin.reports.void', $report) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">Void</x-ui.button></form>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    <x-ui.card flush title="Buses" data-tour="buses">
        @if ($positions->isEmpty())
            <x-ui.empty title="No buses yet" icon="bus">
                Add your buses first; inspectors can then report them at checkpoints.
                <x-slot:actions><x-ui.button size="sm" :href="route('admin.buses.index')">Add a bus</x-ui.button></x-slot:actions>
            </x-ui.empty>
        @else
            <table class="data-table" data-stack="md">
                <thead><tr><th>Bus</th><th>Route</th><th>Status</th><th>Last checkpoint</th><th>Reported by</th><th class="num">Time</th></tr></thead>
                <tbody>
                    @foreach ($positions as $position)
                        <tr style="view-transition-name: dash-bus-{{ $position->bus->id }}">
                            <td data-label="Bus" class="font-semibold">{{ $position->bus->label() }}</td>
                            <td data-label="Route">{{ $position->route?->name ?? '—' }}</td>
                            <td data-label="Status">
                                <x-ui.status-badge :status="$position->status" data-watch="status-{{ $position->bus->id }}" />
                                @if ($position->problem)
                                    <p class="text-sm mt-1"><span class="font-semibold">{{ $position->problem->label() }}</span>
                                        <span class="muted">· {{ $position->problem->reported_at->diffForHumans(short: true) }}{{ $position->problem->reporter ? ' · '.$position->problem->reporter->name : '' }}</span></p>
                                    <form method="POST" action="{{ route('admin.problems.resolve', $position->problem) }}" class="mt-1">
                                        @csrf @method('PATCH')
                                        <x-ui.button type="submit" size="sm" variant="secondary">Back on the road</x-ui.button>
                                    </form>
                                @endif
                            </td>
                            <td data-label="Last checkpoint" data-watch="at-{{ $position->bus->id }}">{{ $position->report?->checkpoint->name ?? '—' }}</td>
                            <td data-label="Reported by">{{ $position->report?->inspector?->name ?? '—' }}</td>
                            <td data-label="Time" class="num">
                                @if ($position->report)
                                    {{ $position->report->reported_at->format('g:i A') }}
                                    <span class="muted">· {{ $position->report->reported_at->diffForHumans(short: true) }}</span>
                                @else
                                    Never reported
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.card>

    <x-ui.card flush title="Latest checkpoint reports" subtitle="The ten most recent reports from all inspectors" class="mt-6">
        @if ($recent->isEmpty())
            <x-ui.empty title="No reports yet" icon="clock">Reports appear here as inspectors mark buses at checkpoints.</x-ui.empty>
        @else
            <table class="data-table">
                <thead><tr><th>Time</th><th>Bus</th><th>Checkpoint</th><th>Direction</th><th>Inspector</th></tr></thead>
                <tbody>
                    @foreach ($recent as $report)
                        <tr style="view-transition-name: dash-report-{{ $report->id }}">
                            <td data-label="Time" class="num">{{ $report->reported_at->format('M j, g:i A') }}</td>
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
        ['.bento', 'Today at a glance', 'Buses in service, buses on the road, and the reports sent today.'],
        ['[data-tour=buses]', 'Buses', 'Where each bus was last reported, by whom, and when. It updates by itself.'],
        ['.section-header .btn', 'Add a bus', 'Register a new bus and its route.'],
        ['.help-btn', 'Help', 'Tap Help on this page to see this guide again.'],
    ]" />
</x-layouts.admin>
