<x-layouts.admin title="Lost items" active="lost" heading="Lost items" intro="Reported by passengers with the Lost something? form. Call the passenger, then mark the item Found or Claimed. Reports, with the phone number or email, are deleted 90 days after they are sent.">
    <nav class="chips mb-5" aria-label="Filter by status">
        @foreach (\App\Models\LostItemReport::STATUSES as $key => $label)
            <a class="chip" href="{{ route('admin.lost.index', ['status' => $key]) }}" @if ($status === $key) aria-current="true" @endif>{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>

    @if ($reports->isEmpty())
        <x-ui.card><x-ui.empty title="Nothing here" icon="check-circle">Reports from the Lost something? form appear here.</x-ui.empty></x-ui.card>
    @else
        <div class="grid gap-4">
            @foreach ($reports as $report)
                <x-ui.card :id="'lost-'.$report->id" class="admin-jump">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-lg">{{ $report->itemLabel() }} · {{ $report->route?->directionLabel() }}, {{ strtolower($report->timeLabel()) }}</p>
                            <p class="muted text-sm mt-1">
                                {{ $report->ticket }} · Sent {{ $report->created_at->format('M j, Y g:i A') }} ({{ $report->created_at->diffForHumans() }})
                                · {{ $report->busLabel() ?? 'Bus not known' }}@if ($report->bus_number && ! $report->bus_id) <span title="No bus in the system has this number">(not in the bus list)</span>@endif
                            </p>
                        </div>
                        <x-ui.badge :tone="$report->tone()">{{ $report->statusLabel() }}</x-ui.badge>
                    </div>
                    <p class="mt-3" style="white-space: pre-line; overflow-wrap: anywhere">{{ $report->description }}</p>
                    <div class="flex flex-wrap items-center gap-2 mt-4">
                        @if ($report->contact)
                            <a class="btn btn-secondary btn-sm" href="{{ $report->contactLink() }}"><x-ui.icon :name="$report->contactIsEmail() ? 'mail' : 'phone'" /><span>{{ $report->contactIsEmail() ? 'Email' : 'Call' }} {{ $report->contact }}</span></a>
                        @else
                            <span class="muted text-sm">No contact details (demo site)</span>
                        @endif
                        @if ($report->status === 'looking')<x-admin.forward :lost="$report" />@endif
                        @if ($report->status === 'found')
                            <a class="btn btn-secondary btn-sm" href="{{ route('admin.announcements.create', ['from_lost' => $report->id]) }}"><x-ui.icon name="megaphone" /><span>Post on the board</span></a>
                        @endif
                        @foreach (\App\Models\LostItemReport::STATUSES as $key => $label)
                            @continue($key === $report->status)
                            <form method="POST" action="{{ route('admin.lost.update', $report) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $key }}">
                                <x-ui.button type="submit" size="sm" :variant="$key === 'found' ? 'primary' : 'secondary'">Mark {{ strtolower($label) }}</x-ui.button>
                            </form>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        <div class="mt-5">{{ $reports->links() }}</div>
    @endif
</x-layouts.admin>
