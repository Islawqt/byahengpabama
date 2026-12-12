<x-layouts.admin title="Activity" active="activity" heading="Activity" intro="Sign-ins and changes to accounts, complaints and bus reports, newest first. Kept for one year.">
    <x-ui.card class="card-flush">
        @if ($logs->isEmpty())
            <x-ui.empty title="Nothing recorded yet" icon="check-circle">Sign-ins and admin changes appear here.</x-ui.empty>
        @else
            <div class="table-scroll">
                <table class="data-table" data-stack="md">
                    <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">What</th><th scope="col">On</th><th scope="col">IP address</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap">{{ $log->created_at->format('M j, g:i A') }}</td>
                                <td>{{ $log->user_name ?? '—' }}</td>
                                <td>{{ \App\Http\Controllers\Admin\ActivityController::LABELS[$log->action] ?? $log->action }}</td>
                                <td>{{ $log->target ?? '—' }}</td>
                                <td class="muted">{{ $log->ip }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
    @if ($logs->hasPages())
        <nav class="pager mt-4" aria-label="Pages">
            @if ($logs->previousPageUrl())<x-ui.button variant="secondary" :href="$logs->previousPageUrl()">Newer</x-ui.button>@else<span></span>@endif
            @if ($logs->nextPageUrl())<x-ui.button variant="secondary" :href="$logs->nextPageUrl()">Older</x-ui.button>@endif
        </nav>
    @endif
</x-layouts.admin>
