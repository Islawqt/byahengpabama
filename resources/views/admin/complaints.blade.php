<x-layouts.admin title="Complaints" active="complaints" heading="Complaints" intro="Filed by passengers through Ally, the chat helper. Each has a ticket number the passenger can use to check its status. Contact details are optional and only admins see them.">
    <nav class="chips mb-5" aria-label="Filter by status">
        <a class="chip" href="{{ route('admin.complaints.index') }}" @unless ($status) aria-current="true" @endunless>All ({{ $counts->sum() }})</a>
        @foreach (\App\Models\Complaint::STATUSES as $key => $label)
            <a class="chip" href="{{ route('admin.complaints.index', ['status' => $key]) }}" @if ($status === $key) aria-current="true" @endif>{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>

    @if ($complaints->isEmpty())
        <x-ui.card><x-ui.empty title="No complaints here" icon="check-circle">New complaints from Ally appear here.</x-ui.empty></x-ui.card>
    @else
        <div class="grid gap-4">
            @foreach ($complaints as $complaint)
                <x-ui.card :id="'complaint-'.$complaint->id" class="admin-jump">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-lg">{{ $complaint->ticket }} · {{ $complaint->categoryLabel() }}</p>
                            <p class="muted text-sm mt-1">
                                Filed {{ $complaint->created_at->format('M j, Y g:i A') }} ({{ $complaint->created_at->diffForHumans() }})
                                @if ($complaint->bus_number) · Bus {{ $complaint->bus_number }}@endif
                                @if ($complaint->when) · When: {{ $complaint->when }}@endif
                            </p>
                        </div>
                        <x-ui.badge :tone="$complaint->tone()">{{ $complaint->statusLabel() }}</x-ui.badge>
                    </div>
                    <p class="mt-3" style="white-space: pre-line; overflow-wrap: anywhere">{{ $complaint->details }}</p>
                    <div class="flex flex-wrap items-center gap-3 mt-2">
                        <p class="text-sm"><span class="muted">Contact:</span> {{ $complaint->contact ?: 'None given' }}</p>
                        @if ($complaint->status !== 'resolved')<x-admin.forward :complaint="$complaint" />@endif
                    </div>
                    <form method="POST" action="{{ route('admin.complaints.update', $complaint) }}" class="form-grid form-grid-2 mt-4">
                        @csrf @method('PATCH')
                        <x-ui.select label="Status" name="status" :id="'status-'.$complaint->id" :options="\App\Models\Complaint::STATUSES" :selected="$complaint->status" />
                        <x-ui.field label="Note for the team (optional)" name="admin_note" :id="'note-'.$complaint->id" :value="$complaint->admin_note" maxlength="1000" />
                        <div class="span-full"><x-ui.button type="submit" size="sm">Save</x-ui.button></div>
                    </form>
                </x-ui.card>
            @endforeach
        </div>
        <div class="mt-5">{{ $complaints->links() }}</div>
    @endif
</x-layouts.admin>
