<x-layouts.admin title="Backups" active="backups" heading="Backups" intro="A backup is a copy of everything in the database: buses, reports, routes, news, complaints and accounts. Make one before big changes, and download one now and then to keep a copy off the server.">
    @if (session('error'))<x-ui.alert tone="danger" class="mb-5" role="alert">{{ session('error') }}</x-ui.alert>@endif

    <div class="grid gap-5">
        <x-ui.card>
            <div class="backup-now">
                <div>
                    <h2 class="text-lg font-semibold">Back up now</h2>
                    @if ($newest)
                        <p class="muted">Newest backup: {{ $newest->format('M j, Y g:i A') }} ({{ $newest->diffForHumans() }}).</p>
                    @else
                        <p class="muted">No backups yet.</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.backups.store') }}">
                    @csrf
                    <x-ui.button type="submit" data-busy-label="Backing up…"><x-ui.icon name="download" />Back up now</x-ui.button>
                </form>
            </div>
            @if ($stale)
                <x-ui.alert tone="warn" class="mt-4">
                    <strong>The nightly backup doesn't seem to be running.</strong>
                    In cPanel → Cron Jobs, add one that runs once a day (for example 2:00 AM) with this command:
                    <code class="backup-cmd">cd {{ $appPath }} &amp;&amp; /usr/local/bin/php artisan app:backup &gt; /dev/null 2&gt;&amp;1</code>
                </x-ui.alert>
            @else
                <p class="muted mt-3">The nightly backup is running. The newest {{ $keep }} are kept; older ones are deleted on their own.</p>
            @endif
        </x-ui.card>

        <x-ui.card class="card-flush">
            @if ($files->isEmpty())
                <x-ui.empty title="No backups yet" icon="download">Press “Back up now” to make the first one.</x-ui.empty>
            @else
                <div class="table-scroll">
                    <table class="data-table" data-stack="md">
                        <thead><tr><th scope="col">Made</th><th scope="col">File</th><th scope="col">Size</th><th scope="col"><span class="visually-hidden">Download</span></th></tr></thead>
                        <tbody>
                            @foreach ($files as $file)
                                <tr>
                                    <td data-label="Made" class="num">{{ $file['at']->format('M j, Y g:i A') }}</td>
                                    <td data-label="File" class="muted">{{ $file['name'] }}</td>
                                    <td data-label="Size" class="num">{{ \Illuminate\Support\Number::fileSize($file['size'], 1) }}</td>
                                    <td data-label="Download"><x-ui.button variant="secondary" size="sm" :href="route('admin.backups.download', $file['name'])"><x-ui.icon name="download" />Download</x-ui.button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card>
            <h2 class="text-lg font-semibold">Keep it safe</h2>
            <ul class="backup-notes">
                <li>A backup has everyone's account and complaint details. Keep downloaded files private, and delete old ones from your computer.</li>
                <li>Every download is written to Activity.</li>
                <li>To put a backup back, ask the person who maintains the server to run <code>php artisan app:restore</code>. It saves the current data first.</li>
            </ul>
        </x-ui.card>
    </div>
</x-layouts.admin>
