<x-layouts.admin title="Devices" active="devices" heading="Devices" intro="GPS devices that send each bus's location while it is on a trip. A bus with a fresh GPS fix shows as Live to passengers; without one, checkpoint reports are used as before.">
    @if (session('device_key'))
        <x-ui.alert tone="warn" class="mb-5" role="alert">
            <strong>Open this link once on {{ session('device_key')['name'] }}'s phone or device.</strong>
            It is shown only now. The tracker page keeps the key; anyone with the link can send locations for that bus.
            <code class="backup-cmd" data-copy>{{ session('device_key')['link'] }}</code>
        </x-ui.alert>
    @endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-5" role="alert">{{ $errors->first() }}</x-ui.alert>@endif

    <x-ui.alert tone="info" class="mb-5">Location is recorded only while a trip is running on the tracker, and trip locations are deleted after {{ $keepDays }} days (change it in Settings).</x-ui.alert>

    <div class="bento">
        <x-ui.card flush class="span-12" title="GPS devices">
            @if ($devices->isEmpty())
                <x-ui.empty title="No GPS devices yet" icon="pin">Add one, then open its link on the phone that rides the bus.</x-ui.empty>
            @else
                <div class="table-scroll">
                    <table class="data-table" data-stack="md">
                        <thead><tr><th scope="col">Device</th><th scope="col">Linked bus</th><th scope="col">Status</th><th scope="col">Last signal</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                        <tbody>
                            @foreach ($devices as $device)
                                @php
                                    $fix = $device->bus?->latestLocation;
                                    $age = $device->last_seen_at?->diffInSeconds(now());
                                    [$tone, $label] = match (true) {
                                        ! $device->bus => ['neutral', 'Not linked'],
                                        $age === null => ['neutral', 'Never used'],
                                        $fix && $fix->trip_ended => ['info', 'Trip ended'],
                                        $age <= $live => ['ok', 'Live'],
                                        default => ['warn', 'Signal lost'],
                                    };
                                @endphp
                                <tr>
                                    <td data-label="Device" class="font-semibold">{{ $device->name }}</td>
                                    <td data-label="Linked bus">
                                        <form method="POST" action="{{ route('admin.devices.update', $device) }}" class="device-link">
                                            @csrf @method('PATCH')
                                            <label class="visually-hidden" for="bus-{{ $device->id }}">Bus for {{ $device->name }}</label>
                                            <div class="select-wrap"><select id="bus-{{ $device->id }}" name="bus_id" class="select">
                                                <option value="">Not linked</option>
                                                @foreach ($buses as $b)<option value="{{ $b->id }}" @selected($device->bus_id === $b->id)>{{ $b->label() }}</option>@endforeach
                                            </select></div>
                                            <x-ui.button type="submit" variant="secondary" size="sm">Save</x-ui.button>
                                        </form>
                                    </td>
                                    <td data-label="Status"><x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge></td>
                                    <td data-label="Last signal" class="num">{{ $device->last_seen_at?->diffForHumans() ?? '—' }}</td>
                                    <td data-label="Actions">
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('admin.devices.key', $device) }}">@csrf<x-ui.button type="submit" variant="secondary" size="sm">New link</x-ui.button></form>
                                            <form method="POST" action="{{ route('admin.devices.destroy', $device) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="quiet" size="sm">Remove</x-ui.button></form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="span-6" title="Add a device">
            <form method="POST" action="{{ route('admin.devices.store') }}" class="grid gap-4">
                @csrf
                <x-ui.field label="Name" name="name" required placeholder="e.g. Phone on Bus 214" />
                <x-ui.select label="Bus" name="bus_id" :options="$buses->mapWithKeys(fn ($b) => [$b->id => $b->label()])->all()" placeholder="Link later" />
                <x-ui.button type="submit" data-busy-label="Adding…">Add device</x-ui.button>
            </form>
            <p class="muted mt-3">You get a link to open on the device. It opens the tracker page, where the conductor taps Start trip.</p>
        </x-ui.card>
    </div>
</x-layouts.admin>
